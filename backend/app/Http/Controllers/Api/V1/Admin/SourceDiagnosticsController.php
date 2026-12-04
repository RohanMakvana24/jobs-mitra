<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Support\AdminAudit;
use App\Support\SourceDiagnostics\ConnectivityProbe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class SourceDiagnosticsController
{
    public function __invoke(Request $request, int $id, ConnectivityProbe $probe): JsonResponse
    {
        [$source, $domainJson] = DB::transaction(function () use ($id) {
            $source = DB::table('sources')->where('id', $id)->lockForUpdate()->first();
            abort_unless($source, 404);
            $review = DB::table('source_permission_reviews')->where('source_id', $id)->latest('id')->first();
            $now = now('Asia/Kolkata')->toDateString();

            abort_unless($review
                && (int) $review->config_version === (int) $source->config_version
                && $review->diagnostic_access
                && in_array($review->status, ['approved', 'approved_with_restrictions'], true)
                && ($review->next_review_date === null || $review->next_review_date >= $now), 403);

            $domainJson = DB::table('source_crawl_configs')->where('source_id', $id)->value('allowed_domains');

            return [$source, $domainJson];
        }, 3);
        $domains = is_string($domainJson) ? json_decode($domainJson, true) : null;
        if (! is_array($domains) || ! array_is_list($domains) || ! $domains) {
            throw ValidationException::withMessages(['source' => 'Configure approved domains before running diagnostics.']);
        }

        try {
            $result = $probe->check($source->base_url, $domains);
        } catch (InvalidArgumentException|RuntimeException $error) {
            $this->record($request, $id, $source->config_version, 'failed');
            $message = $error instanceof InvalidArgumentException
                ? $error->getMessage()
                : 'The source could not be reached within the diagnostic limits.';
            throw ValidationException::withMessages(['source' => $message]);
        }

        $this->record($request, $id, $source->config_version, 'reachable');

        return response()->json(['success' => true, 'data' => $result]);
    }

    private function record(Request $request, int $id, int $version, string $status): void
    {
        DB::transaction(function () use ($request, $id, $version, $status) {
            $source = DB::table('sources')->where('id', $id)->lockForUpdate()->first();
            if (! $source || (int) $source->config_version !== $version) {
                return;
            }

            $now = now();
            DB::table('source_sync_states')->upsert([
                'source_id' => $id, 'last_connectivity_at' => $now, 'last_connectivity_status' => $status,
                'created_at' => $now, 'updated_at' => $now,
            ], ['source_id'], ['last_connectivity_at', 'last_connectivity_status', 'updated_at']);
            AdminAudit::record($request->user()->id, 'admin.source.connectivity_tested', 'source', $id, null, ['status' => $status]);
        }, 3);
    }
}
