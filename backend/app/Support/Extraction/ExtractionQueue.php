<?php

namespace App\Support\Extraction;

use App\Models\Source;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ExtractionQueue
{
    private const MAX_ATTEMPTS = 3;

    private const LEASE_SECONDS = 180;

    private const FETCH_RETRY_ERRORS = ['network', 'timeout', 'http_429', 'http_5xx'];

    private const FETCH_ERRORS = ['http_401', 'http_403', 'http_404', 'robots_denied', 'invalid_content', 'parser', 'policy', 'worker'];

    private const PROVIDER_ERRORS = ['invalid_evidence', 'no_credentials', 'credentials_rejected', 'free_rate_limited',
        'provider_unavailable', 'provider_rejected', 'invalid_output', 'unsupported_model', 'credits_required'];

    public function __construct(private PublicDetailPolicy $policy) {}

    public function enqueue(int $itemId): array
    {
        $id = $this->queueSnapshot($itemId, retryFailed: true);

        return $this->present($this->listedJobs()->where('job.id', $id)->first());
    }

    public function enqueueRecent(): int
    {
        if (! config('openrouter.execution_enabled') || ! config('openrouter.auto_queue_enabled')
            || ! DB::table('openrouter_keys')->where('enabled', true)->where('status', '!=', 'invalid')->exists()) {
            return 0;
        }

        $candidates = DB::table('discovered_items as item')
            ->join('sources as source', 'source.id', '=', 'item.source_id')
            ->join('source_snapshots as snapshot', fn ($join) => $join->on('snapshot.discovered_item_id', '=', 'item.id')
                ->on('snapshot.content_fingerprint', '=', 'item.content_fingerprint'))
            ->whereIn('source.slug', config('openrouter.detail_sources', []))
            ->where('source.is_enabled', true)->where('source.operational_status', 'enabled')
            ->where('item.discovery_kind', 'page')->whereNotNull('item.crawl_run_id')
            ->where('snapshot.captured_at', '>=', now()->subDays(7))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('extraction_jobs as job')
                ->whereColumn('job.source_snapshot_id', 'snapshot.id'))
            ->orderByDesc('snapshot.id')->limit(50)->pluck('item.id');

        $queued = 0;
        foreach ($candidates as $itemId) {
            if ($this->queueSnapshot($itemId, retryFailed: false) !== null && ++$queued === 5) {
                break;
            }
        }

        return $queued;
    }

    private function queueSnapshot(int $itemId, bool $retryFailed): ?int
    {
        return DB::transaction(function () use ($itemId, $retryFailed) {
            $item = DB::table('discovered_items')->find($itemId);
            $source = $item ? Source::whereKey($item->source_id)->lockForUpdate()->first() : null;
            $item = $source ? DB::table('discovered_items')->where('id', $itemId)->lockForUpdate()->first() : null;
            $snapshot = $item ? DB::table('source_snapshots')->where('discovered_item_id', $itemId)
                ->where('content_fingerprint', $item->content_fingerprint)->first() : null;
            if (! $snapshot || ! $this->policy->permits($source, $item, $this->metadata($snapshot))) {
                if (! $retryFailed) {
                    return null;
                }
                throw ValidationException::withMessages(['discovered_item_id' => 'Choose a page discovered through an enabled, explicitly permitted public feed.']);
            }

            $existing = DB::table('extraction_jobs')->where('source_snapshot_id', $snapshot->id)->first();
            if ($existing) {
                if (! $retryFailed) {
                    return null;
                }
                DB::table('extraction_jobs')->where('id', $existing->id)->where('status', 'failed')
                    ->where('error_code', '!=', 'provider_completion_unknown')->update([
                        'status' => 'pending', 'attempts' => 0, 'source_config_version' => $source->config_version,
                        'next_retry_at' => null, 'lease_hash' => null, 'completed_at' => null,
                        'error_code' => null, 'updated_at' => now(),
                    ]);

                return $existing->id;
            }

            return DB::table('extraction_jobs')->insertGetId([
                'discovered_item_id' => $itemId, 'source_snapshot_id' => $snapshot->id,
                'input_fingerprint' => $snapshot->content_fingerprint, 'source_config_version' => $source->config_version,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }, 3);
    }

    public function list(int $perPage): array
    {
        $page = $this->listedJobs()->orderByDesc('job.id')->paginate($perPage);

        return [
            'data' => $page->getCollection()->map($this->present(...))->all(),
            'meta' => [
                'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(), 'total' => $page->total(),
            ],
        ];
    }

    public function claim(OpenRouterGateway $gateway): ?array
    {
        $ready = DB::table('openrouter_keys')->where('enabled', true)->where('status', '!=', 'invalid')->exists();
        $quotaWait = $gateway->cooldownRemaining() > 0 || DB::table('extraction_jobs')->where('error_code', 'free_rate_limited')
            ->where('next_retry_at', '>', now())->exists();
        $candidates = $this->due(DB::table('extraction_jobs'))->whereNotNull('source_snapshot_id')
            ->when(! $ready || $quotaWait, fn ($query) => $query->whereIn('status', ['running', 'processing']))
            ->orderBy('id')->limit(25)->pluck('id');
        foreach ($candidates as $id) {
            $claim = DB::transaction(function () use ($id, $ready, $quotaWait) {
                $job = $this->due(DB::table('extraction_jobs')->where('id', $id))->lockForUpdate()->first();
                if (! $job) {
                    return null;
                }
                if ($job->status === 'processing') {
                    $this->settle($job, 'failed', 'provider_completion_unknown');

                    return null;
                }
                $detail = $this->detail($job);
                if (! $detail) {
                    $this->settle($job, 'failed', 'source_policy_revoked');

                    return null;
                }
                if ($job->status === 'running') {
                    $this->settle($job, 'failed', 'lease_expired', $job->attempts < self::MAX_ATTEMPTS);

                    return null;
                }
                if (! $ready || $quotaWait) {
                    return null;
                }
                $token = bin2hex(random_bytes(32));
                DB::table('extraction_jobs')->where('id', $id)->update([
                    'status' => 'running', 'attempts' => $job->attempts + 1, 'next_retry_at' => null,
                    'lease_hash' => hash('sha256', $token), 'lease_expires_at' => now()->addSeconds(self::LEASE_SECONDS),
                    'updated_at' => now(),
                ]);
                DB::table('extraction_attempts')->insert([
                    'extraction_job_id' => $id, 'method' => 'ai', 'gateway' => 'openrouter',
                    'prompt_version' => OpenRouterGateway::PROMPT_VERSION, 'status' => 'running',
                    'created_at' => now(), 'updated_at' => now(),
                ]);

                return ['task_id' => (int) $id, 'lease_token' => $token, ...$detail];
            }, 3);
            if ($claim !== null) {
                return $claim;
            }
        }

        return null;
    }

    public function complete(int $id, array $input, OpenRouterGateway $gateway): array
    {
        $reservation = DB::transaction(function () use ($id, $input) {
            $job = DB::table('extraction_jobs')->where('id', $id)->lockForUpdate()->first();
            $hash = hash('sha256', $input['lease_token']);
            abort_unless($job?->lease_hash && hash_equals($job->lease_hash, $hash), 409);
            if ($job->status !== 'running') {
                return ['status' => $job->status];
            }

            abort_unless($job->lease_expires_at > now()->toDateTimeString(), 409);
            $detail = $this->detail($job);
            if ($detail === null) {
                return ['status' => $this->settle($job, 'failed', 'source_policy_revoked'), 'revoked' => true];
            }
            if (isset($input['error'])) {
                $known = [...self::FETCH_ERRORS, ...self::FETCH_RETRY_ERRORS];
                $error = in_array($input['error'], $known, true) ? $input['error'] : 'worker';
                $retry = in_array($error, self::FETCH_RETRY_ERRORS, true);

                return ['status' => $this->settle($job, 'failed', $error, $retry, $input['retry_after_seconds'] ?? 0)];
            }

            DB::table('extraction_jobs')->where('id', $id)->update([
                'status' => 'processing', 'lease_expires_at' => now()->addSeconds(self::LEASE_SECONDS), 'updated_at' => now(),
            ]);

            return ['hash' => $hash, 'excerpt' => $input['text'], 'source_title' => $detail['title'],
                'source_url' => $detail['url'], 'links' => $input['links'] ?? []];
        }, 3);

        abort_if(isset($reservation['revoked']), 409);
        if (isset($reservation['status'])) {
            return $reservation;
        }

        // A crash after reservation leaves an unknown provider outcome. Expiry settles it without replaying a possible paid request.
        $hash = $reservation['hash'];
        unset($reservation['hash']);
        $result = $gateway->extract($reservation);

        return DB::transaction(function () use ($id, $hash, $result) {
            $job = DB::table('extraction_jobs')->where('id', $id)->lockForUpdate()->first();
            abort_unless($job?->lease_hash && hash_equals($job->lease_hash, $hash), 409);
            if ($job->status !== 'processing') {
                return ['status' => $job->status];
            }
            if ($result['status'] !== 'success') {
                $error = in_array($result['error'] ?? null, self::PROVIDER_ERRORS, true) ? $result['error'] : 'provider_rejected';
                $retry = ($result['status'] === 'retry' && in_array($error, ['free_rate_limited', 'provider_unavailable'], true))
                    || in_array($error, ['no_credentials', 'credentials_rejected'], true);

                return ['status' => $this->settle($job, 'failed', $error, $retry, (int) ($result['retry_after'] ?? 0))];
            }
            $attempt = $this->attempt($job)->first();
            DB::table('extracted_records')->insert([
                'extraction_attempt_id' => $attempt->id,
                'payload' => json_encode($result['payload'], JSON_THROW_ON_ERROR),
                'schema_version' => OpenRouterGateway::SCHEMA_VERSION, 'status' => 'unverified',
                'completed_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->attempt($job)->update(['model_alias' => $result['model']]);

            return ['status' => $this->settle($job, 'success')];
        }, 3);
    }

    private function settle(object $job, string $status, ?string $error = null, bool $retry = false, int $wait = 0): string
    {
        $now = now();
        if (in_array($job->status, ['running', 'processing'], true)) {
            $this->attempt($job)->update([
                'status' => $status, 'error_category' => $error, 'updated_at' => $now,
            ]);
        }

        $retry = $retry && $job->attempts < self::MAX_ATTEMPTS;
        $status = $retry ? 'pending' : $status;
        $delay = min(86400, max($wait, 60 * (2 ** min(3, $job->attempts))));
        DB::table('extraction_jobs')->where('id', $job->id)->update([
            'status' => $status, 'error_code' => $error, 'lease_expires_at' => null,
            'next_retry_at' => $retry ? $now->copy()->addSeconds($delay) : null,
            'completed_at' => $retry ? null : $now, 'updated_at' => $now,
        ]);

        return $status;
    }

    private function attempt(object $job): Builder
    {
        return DB::table('extraction_attempts')->where('extraction_job_id', $job->id)->where('status', 'running');
    }

    private function due(Builder $query): Builder
    {
        $now = now();

        return $query->where(fn ($state) => $state
            ->where(fn ($pending) => $pending->where('status', 'pending')
                ->where(fn ($retry) => $retry->whereNull('next_retry_at')->orWhere('next_retry_at', '<=', $now)))
            ->orWhere(fn ($expired) => $expired->whereIn('status', ['running', 'processing'])->where('lease_expires_at', '<=', $now)));
    }

    private function detail(object $job): ?array
    {
        $item = DB::table('discovered_items')->find($job->discovered_item_id);
        $snapshot = DB::table('source_snapshots')->find($job->source_snapshot_id);
        $source = $item ? Source::whereKey($item->source_id)->lockForUpdate()->first() : null;
        $currentFingerprint = $item
            ? DB::table('discovered_items')->where('id', $item->id)->lockForUpdate()->value('content_fingerprint')
            : null;

        return $source && $snapshot && $snapshot->content_fingerprint === $currentFingerprint
            && $source->config_version === (int) $job->source_config_version
            ? $this->policy->permits($source, $item, $this->metadata($snapshot))
            : null;
    }

    private function metadata(object $snapshot): array
    {
        return json_decode($snapshot->discovery_metadata ?? '{}', true, flags: JSON_THROW_ON_ERROR) ?? [];
    }

    private function listedJobs(): Builder
    {
        return DB::table('extraction_jobs as job')
            ->join('source_snapshots as snapshot', 'snapshot.id', '=', 'job.source_snapshot_id')
            ->leftJoin('extraction_attempts as attempt', fn ($join) => $join
                ->on('attempt.extraction_job_id', '=', 'job.id')->where('attempt.status', 'success'))
            ->leftJoin('extracted_records as record', 'record.extraction_attempt_id', '=', 'attempt.id')
            ->select('job.id', 'job.status', 'job.error_code', 'snapshot.discovery_metadata', 'record.payload', 'record.id as extracted_record_id');
    }

    private function present(object $job): array
    {
        $metadata = $this->metadata($job);

        return [
            'id' => (int) $job->id, 'status' => $job->status, 'error' => $job->error_code,
            'title' => $metadata['title'] ?? '', 'source_url' => $metadata['url'] ?? '',
            'extracted_record_id' => $job->extracted_record_id === null ? null : (int) $job->extracted_record_id,
            'proposal' => $job->payload ? json_decode($job->payload, true, flags: JSON_THROW_ON_ERROR) : null,
        ];
    }
}
