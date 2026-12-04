<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Support\AdminPrivileges;
use App\Support\MasterData\Catalog;
use App\Support\MasterData\Records;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterDataCsvController extends ManagementController
{
    private const MODES = ['create-only', 'update-existing', 'create-or-update', 'skip-duplicates'];

    public function sample(string $type): StreamedResponse
    {
        return $this->download(new Catalog($type), true);
    }

    public function export(string $type): StreamedResponse
    {
        return $this->download(new Catalog($type), false);
    }

    public function preview(Request $request, string $type): JsonResponse
    {
        $catalog = new Catalog($type);
        [$mode, $rows] = $this->input($request, $catalog);
        [$details, $summary] = $this->plan($request, $catalog, $mode, $rows);

        return $this->result([
            'rows' => array_map(fn ($row) => array_intersect_key($row, array_flip(['row', 'identity', 'action', 'errors'])), $details),
            'summary' => $summary,
            'confirmation_token' => $summary['error'] ? null : $this->token($request, $catalog, $mode, $rows, $details),
        ]);
    }

    public function execute(Request $request, string $type): JsonResponse
    {
        $request->validate(['confirm' => ['accepted'], 'confirmation_token' => ['required', 'string', 'size:64']]);
        $catalog = new Catalog($type);
        [$mode, $rows] = $this->input($request, $catalog);
        $summary = DB::transaction(function () use ($request, $catalog, $mode, $rows) {
            AdminPrivileges::lock();
            $actor = AdminPrivileges::actor($request->user()->id, 'master-data.import');
            [$details, $summary] = $this->plan($request, $catalog, $mode, $rows);
            if ($summary['error'] || ! hash_equals($this->token($request, $catalog, $mode, $rows, $details), $request->input('confirmation_token'))) {
                Records::invalid('file', 'The file, mode or source records have changed. Run preview again.');
            }
            $updates = [];
            foreach ($details as $row) {
                if (in_array($row['action'], ['create', 'update'], true)) {
                    $saved = Records::put($catalog, $row['values'], $row['record'], $actor->id);
                    if (isset($row['values']['parent_id'])) {
                        $updates[] = $saved;
                    }
                }
            }
            foreach ($updates as $id) {
                $record = $catalog->query()->find($id);
                Records::validate($catalog, ['parent_id' => $record->parent_id], $record);
            }

            return $summary;
        }, 3);

        return $this->result(['summary' => $summary]);
    }

    private function input(Request $request, Catalog $catalog): array
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:512', 'extensions:csv'],
            'mode' => ['required', Rule::in(self::MODES)],
        ]);
        $file = $data['file']->openFile();
        $file->setCsvControl(',', '"', '');
        $header = $file->fgetcsv();
        if (! $header || ! is_string($header[0])) {
            Records::invalid('file', 'The CSV must have a header.');
        }
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        $header = array_map(fn ($cell) => trim((string) $cell), $header);
        $key = $catalog->type === 'qualification-aliases' ? 'alias' : 'slug';
        if (array_diff($header, array_keys($catalog->fields())) || count($header) !== count(array_unique($header)) || ! in_array($key, $header, true)) {
            Records::invalid('file', 'The CSV has unsupported or duplicate headers, or is missing its identity column.');
        }
        $rows = [];
        $number = 1;
        while (! $file->eof()) {
            $number++;
            $cells = $file->fgetcsv();
            if (! $cells || $cells === [null]) {
                continue;
            }
            if (count($rows) >= 500 || count($cells) !== count($header)) {
                Records::invalid('file', 'Use at most 500 data rows and ensure all rows match the header.');
            }
            $values = [];
            foreach ($cells as $index => $value) {
                $column = $header[$index];
                $value = trim((string) $value);
                if (! mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                    Records::invalid('file', 'Use UTF-8 plain text.');
                }
                $values[$column] = $value === '' ? null : $value;
            }
            $rows[] = ['row' => $number, 'values' => $values];
        }
        if (! $rows) {
            Records::invalid('file', 'The CSV must include at least one record.');
        }

        return [$data['mode'], $rows];
    }

    private function plan(Request $request, Catalog $catalog, string $mode, array $rows): array
    {
        $summary = ['create' => 0, 'update' => 0, 'skip' => 0, 'error' => 0];
        $details = [];
        $seen = [];
        $actor = $request->user();
        $can = [];
        foreach (['create', 'update', 'archive'] as $operation) {
            $can[$operation] = AdminPrivileges::has($actor, 'master-data.'.$operation);
        }

        foreach ($rows as $row) {
            $values = $row['values'];
            $identity = $catalog->type === 'qualification-aliases' ? Records::normalizedAlias($values['alias'] ?? '') : ($values['slug'] ?? '');
            $current = $identity === '' ? null : $catalog->query()->where($catalog->identity(), $identity)->first();
            $errors = [];
            $action = $current ? 'update' : 'create';
            try {
                if ($identity === '' || isset($seen[$identity])) {
                    Records::invalid('identity', 'Each row needs a unique normalized alias or slug.');
                }
                $seen[$identity] = true;
                if ($current && $mode === 'skip-duplicates') {
                    $action = 'skip';
                } elseif (($current && $mode === 'create-only') || (! $current && $mode === 'update-existing')) {
                    Records::invalid('identity', 'The selected mode does not allow this record.');
                } elseif (! $can[$action]) {
                    Records::invalid('permission', 'Your account cannot perform this operation.');
                } else {
                    $values = Records::validate($catalog, $values, $current);
                    if ($current && array_key_exists('is_active', $values) && (bool) $values['is_active'] !== (bool) $current->is_active && ! $can['archive']) {
                        Records::invalid('is_active', 'Your account cannot change activation status.');
                    }
                    if ($current && $catalog->type === 'qualification-aliases' && (int) ($values['qualification_id'] ?? $current->qualification_id) !== (int) $current->qualification_id) {
                        Records::invalid('qualification_id', 'Review and change an existing alias mapping in its detail page.');
                    }
                }
            } catch (ValidationException $exception) {
                $action = 'error';
                $errors = array_merge(...array_values($exception->errors()));
            }
            $summary[$action]++;
            $details[] = ['row' => $row['row'], 'identity' => $identity, 'action' => $action, 'errors' => $errors, 'record' => $current, 'values' => $values];
        }

        return [$details, $summary];
    }

    private function token(Request $request, Catalog $catalog, string $mode, array $rows, array $details): string
    {
        return hash_hmac('sha256', serialize([$request->user()->id, $catalog->type, $mode, $rows, $details]), config('app.key'));
    }

    private function download(Catalog $catalog, bool $sample): StreamedResponse
    {
        $headers = array_keys($catalog->fields());

        return response()->streamDownload(function () use ($catalog, $sample, $headers) {
            $stream = fopen('php://output', 'wb');
            fputcsv($stream, $headers, ',', '"', '');
            if (! $sample) {
                foreach ($catalog->query()->select(['id', ...$headers])->lazyById(500, 'id') as $record) {
                    $cells = array_map(function ($field) use ($record) {
                        $value = (string) $record->{$field};

                        return preg_match('/^(?:[\t\r\n]|\s*[=+\-@])/u', $value) ? "'".$value : $value;
                    }, $headers);
                    fputcsv($stream, $cells, ',', '"', '');
                }
            }
            fclose($stream);
        }, $catalog->type.($sample ? '-sample.csv' : '.csv'), [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
