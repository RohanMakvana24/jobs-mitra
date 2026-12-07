<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Support\AdminAudit;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SourceDiscoveryController extends ManagementController
{
    private const LISTING = 'https://ojas.gujarat.gov.in/AdvtList.aspx?type=lCxUjNjnTp8%3D';

    public function index(Request $request, int $id)
    {
        abort_unless(DB::table('sources')->where('id', $id)->exists(), 404);
        $filters = $request->validate(['endpoint' => 'sometimes|integer|min:1']);
        $page = DB::table('discovered_items as item')->where('item.source_id', $id)
            ->when(isset($filters['endpoint']), fn ($query) => $query->whereExists(fn ($endpoint) => $endpoint
                ->selectRaw('1')->from('discovered_item_endpoints as link')
                ->whereColumn('link.discovered_item_id', 'item.id')
                ->where('link.source_endpoint_id', $filters['endpoint'])))
            ->leftJoin('source_snapshots as snapshot', function ($join) {
                $join->on('snapshot.discovered_item_id', '=', 'item.id')
                    ->on('snapshot.content_fingerprint', '=', 'item.content_fingerprint');
            })->latest('item.updated_at')->orderByDesc('item.id')
            ->paginate(20, ['item.id', 'item.url', 'item.discovery_title', 'item.discovery_kind', 'snapshot.discovery_metadata']);

        $categories = DB::table('discovered_item_endpoints as link')
            ->join('source_endpoints as endpoint', 'endpoint.id', '=', 'link.source_endpoint_id')
            ->whereIn('link.discovered_item_id', $page->getCollection()->pluck('id'))
            ->orderBy('endpoint.name')->get(['link.discovered_item_id', 'endpoint.name'])
            ->groupBy('discovered_item_id');

        return $this->paginated($page->through(function ($row) use ($categories) {
            $metadata = json_decode($row->discovery_metadata ?? '{}', true);

            return [
                'id' => $row->id, 'url' => $row->url, 'title' => $row->discovery_title,
                'kind' => $row->discovery_kind, 'department' => $metadata['department'] ?? null,
                'categories' => ($categories[$row->id] ?? collect())->pluck('name')->filter()->values()->all(),
                'advertisement_number' => $metadata['advertisement_number'] ?? null,
                'deadline' => $metadata['deadline'] ?? null, 'fees' => $metadata['fees'] ?? null,
            ];
        }));
    }

    public function store(Request $request, int $id)
    {
        $input = $request->validate(['department' => 'required|string|max:160', 'html' => 'required|string|max:500000']);
        abort_unless(DB::table('sources')->where('id', $id)->where('slug', 'ojas')->where('source_type', 'official')->exists(), 404);
        $rows = $this->parse($input['html']);
        if (! $rows) {
            throw ValidationException::withMessages(['html' => 'No OJAS advertisements were found in the selected department HTML.']);
        }

        $changed = DB::transaction(function () use ($request, $id, $input, $rows) {
            abort_unless(DB::table('sources')->where('id', $id)->where('slug', 'ojas')->lockForUpdate()->first(), 404);
            $changed = 0;
            $now = now();
            foreach ($rows as $row) {
                $metadata = ['department' => $input['department'], ...$row];
                $identity = hash('sha256', 'ojas:manual:'.mb_strtolower($input['department']).':'.mb_strtolower($row['advertisement_number']));
                $payload = json_encode($metadata, JSON_THROW_ON_ERROR);
                $fingerprint = hash('sha256', $payload);
                $existing = DB::table('discovered_items')->where('source_id', $id)->where('url_hash', $identity)->first();
                if ($existing?->content_fingerprint === $fingerprint) {
                    continue;
                }
                $values = ['content_fingerprint' => $fingerprint, 'discovery_title' => $row['title'],
                    'discovery_kind' => 'manual_capture', 'updated_at' => $now];
                if ($existing) {
                    DB::table('discovered_items')->where('id', $existing->id)->update($values);
                    $item = $existing->id;
                } else {
                    $item = DB::table('discovered_items')->insertGetId($values + [
                        'source_id' => $id, 'url' => self::LISTING, 'url_hash' => $identity,
                        'external_identifier' => $row['advertisement_number'], 'discovered_at' => $now, 'created_at' => $now,
                    ]);
                }
                DB::table('source_snapshots')->insertOrIgnore([
                    'discovered_item_id' => $item, 'content_fingerprint' => $fingerprint,
                    'discovery_metadata' => $payload, 'captured_at' => $now, 'created_at' => $now, 'updated_at' => $now,
                ]);
                $changed++;
            }
            if ($changed) {
                AdminAudit::record($request->user()->id, 'admin.source.discoveries_imported', 'source', $id, null, ['count' => $changed]);
            }

            return $changed;
        }, 3);

        return $this->result(['changed' => $changed, 'rows' => count($rows)]);
    }

    private function parse(string $html): array
    {
        $document = new DOMDocument;
        $document->loadHTML('<meta charset="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $results = [];
        foreach ($xpath->query('//table') as $table) {
            $columns = null;
            foreach ($xpath->query('./tr | ./tbody/tr | ./thead/tr', $table) as $row) {
                $cells = [];
                foreach ($xpath->query('./td | ./th', $row) as $cell) {
                    $cells[] = trim(preg_replace('/\s+/u', ' ', $cell->textContent) ?? '');
                }
                $labels = array_map('strtolower', $cells);
                $number = array_search('advt no', $labels, true);
                $title = array_search('title', $labels, true);
                $fees = array_search('fees', $labels, true);
                $deadline = null;
                foreach ($labels as $index => $label) {
                    if (str_starts_with($label, 'ends on')) {
                        $deadline = $index;
                        break;
                    }
                }
                if ($number !== false && $title !== false && $fees !== false && $deadline !== null) {
                    $columns = [$number, $title, $deadline, $fees];

                    continue;
                }
                if (! $columns || count($cells) <= max($columns)) {
                    continue;
                }
                [$number, $title, $deadline, $fees] = array_map(fn ($index) => $cells[$index], $columns);
                if (! preg_match('~^[A-Z0-9][A-Z0-9 /._-]{0,99}$~iD', $number) || $title === '') {
                    continue;
                }
                $results[mb_strtolower($number)] ??= [
                    'advertisement_number' => $number, 'title' => mb_substr($title, 0, 255),
                    'deadline' => mb_substr($deadline, 0, 80), 'fees' => mb_substr($fees, 0, 80),
                ];
                if (count($results) >= 200) {
                    break 2;
                }
            }
        }

        return $results;
    }
}
