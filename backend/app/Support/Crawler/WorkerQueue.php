<?php

namespace App\Support\Crawler;

use App\Models\Source;
use App\Support\Sources\SourceAdapterRegistry;
use App\Support\Sources\SourceConfiguration;
use App\Support\Sources\SourceUrl;
use Illuminate\Support\Facades\DB;

final class WorkerQueue
{
    private const LEASE_SECONDS = 180;

    private const PERMANENT_ERRORS = ['http_401', 'http_403', 'http_404', 'robots_denied', 'invalid_content', 'parser', 'policy'];

    private const RETRYABLE_ERRORS = ['network', 'timeout', 'http_429', 'http_5xx', 'worker', 'lease_expired'];

    public function __construct(private SourceConfiguration $configuration) {}

    public function enqueueDue(int $sourceId, int $actorId): array
    {
        return DB::transaction(function () use ($sourceId, $actorId) {
            $source = Source::whereKey($sourceId)->lockForUpdate()->firstOrFail();
            $now = now();
            $queued = [];
            $endpoints = DB::table('source_endpoints')->where('source_id', $sourceId)
                ->where('is_enabled', true)->where('retired', false)
                ->where(fn ($query) => $query->whereNull('next_crawl_at')->orWhere('next_crawl_at', '<=', $now))
                ->orderBy('priority')->orderBy('id')->limit(200)->get();

            foreach ($endpoints as $endpoint) {
                if (! $this->eligible($source, $endpoint) || DB::table('crawl_tasks')
                    ->where('source_endpoint_id', $endpoint->id)->where('configuration_version', $source->config_version)
                    ->whereIn('status', ['pending', 'running'])->exists()) {
                    continue;
                }

                $run = DB::table('crawl_runs')->insertGetId([
                    'source_id' => $sourceId, 'mode' => 'manual', 'status' => 'pending',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('crawl_tasks')->insert([
                    'crawl_run_id' => $run, 'source_endpoint_id' => $endpoint->id,
                    'configuration_version' => $source->config_version, 'status' => 'pending',
                    'next_retry_at' => $now, 'created_at' => $now, 'updated_at' => $now,
                ]);
                $queued[] = $run;
            }

            if ($queued !== []) {
                DB::table('audit_logs')->insert([
                    'actor_id' => $actorId, 'action' => 'crawler.source.manual',
                    'entity_type' => 'source', 'entity_id' => $sourceId,
                    'after_values' => json_encode(['run_ids' => $queued], JSON_THROW_ON_ERROR),
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            return $queued;
        }, 3);
    }

    public function claim(): ?array
    {
        $this->settleRevokedTasks();
        $now = now();
        $endpoints = DB::table('source_endpoints as endpoint')->join('sources as source', 'source.id', '=', 'endpoint.source_id')
            ->join('source_crawl_configs as config', 'config.source_id', '=', 'source.id')
            ->leftJoin('source_permission_reviews as review', 'review.id', '=', DB::raw('(SELECT MAX(current_review.id) FROM source_permission_reviews AS current_review WHERE current_review.source_id = source.id)'))
            ->where('source.is_enabled', true)->where('source.operational_status', 'enabled')
            ->where('source.configuration_status', 'valid')
            ->where(fn ($eligibility) => $eligibility
                ->where(fn ($review) => $review->whereColumn('source.config_version', 'review.config_version')
                    ->whereIn('review.status', ['approved', 'approved_with_restrictions'])
                    ->where('review.next_review_date', '>=', now('Asia/Kolkata')->toDateString()))
                ->orWhere(fn ($feed) => $feed->whereNull('review.id')
                    ->whereIn('endpoint.url', config('crawler_worker.public_rss_urls', []))))
            ->where('config.schedule_mode', 'interval')
            ->where(fn ($query) => $query->whereNull('config.paused_until')->orWhere('config.paused_until', '<=', $now))
            ->where('endpoint.is_enabled', true)->where('endpoint.retired', false)
            ->where(fn ($query) => $query->whereNull('endpoint.next_crawl_at')->orWhere('endpoint.next_crawl_at', '<=', $now)
                ->orWhereExists(fn ($retry) => $retry->selectRaw('1')->from('crawl_tasks as retry')
                    ->whereColumn('retry.source_endpoint_id', 'endpoint.id')
                    ->whereColumn('retry.configuration_version', 'source.config_version')
                    ->where(fn ($state) => $state
                        ->where(fn ($pending) => $pending->where('retry.status', 'pending')->where('retry.next_retry_at', '<=', $now))
                        ->orWhere(fn ($stale) => $stale->where('retry.status', 'running')->where('retry.lease_expires_at', '<=', $now)))))
            ->orderBy('source.priority')->orderBy('endpoint.priority')->orderBy('endpoint.next_crawl_at')->orderBy('endpoint.id')
            ->limit(200)->get(['endpoint.id', 'endpoint.source_id']);

        foreach ($endpoints as $candidate) {
            $claim = DB::transaction(function () use ($candidate) {
                $source = Source::whereKey($candidate->source_id)->lockForUpdate()->first();
                $endpoint = DB::table('source_endpoints')->where('source_id', $candidate->source_id)
                    ->where('id', $candidate->id)->first();
                $eligible = $source && $endpoint ? $this->eligible($source, $endpoint) : null;

                return $eligible ? $this->claimEndpoint($source, $endpoint, $eligible) : null;
            }, 3);
            if ($claim !== null) {
                return $claim;
            }
        }

        return null;
    }

    private function settleRevokedTasks(): void
    {
        $candidates = DB::table('crawl_tasks as task')
            ->join('crawl_runs as run', 'run.id', '=', 'task.crawl_run_id')
            ->join('sources as source', 'source.id', '=', 'run.source_id')
            ->whereIn('task.status', ['pending', 'running'])->whereNotNull('task.configuration_version')
            ->where(fn ($state) => $state->where('source.is_enabled', false)
                ->orWhereColumn('task.configuration_version', '!=', 'source.config_version'))
            ->orderBy('task.id')->limit(20)->get(['task.id', 'run.source_id']);
        foreach ($candidates as $candidate) {
            DB::transaction(function () use ($candidate) {
                $source = Source::whereKey($candidate->source_id)->lockForUpdate()->firstOrFail();
                $task = DB::table('crawl_tasks')->where('id', $candidate->id)->lockForUpdate()->first();
                if (! $task || ! in_array($task->status, ['pending', 'running'], true)
                    || ($source->is_enabled && $source->config_version === (int) $task->configuration_version)) {
                    return;
                }
                $now = now();
                DB::table('crawl_errors')->insert([
                    'crawl_task_id' => $task->id, 'error_code' => 'configuration_revoked',
                    'safe_message' => 'The source was disabled or its configuration changed.',
                    'occurred_at' => $now, 'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('crawl_tasks')->where('id', $task->id)->update(['lease_hash' => null]);
                $this->finish($task, 'failed', 0, $now);
            }, 3);
        }
    }

    private function eligible(Source $source, object $endpoint): ?array
    {
        if (! $source->is_enabled || $source->operational_status !== 'enabled' || $source->configuration_status !== 'valid'
            || $source->config_version < 1 || ! $endpoint->is_enabled || $endpoint->retired) {
            return null;
        }
        $config = $this->configuration->config($source->id);
        if (! $config || $config['schedule_mode'] !== 'interval'
            || ($config['paused_until'] && now()->lt($config['paused_until']))
            || ($config['maintenance_window'] && $this->maintenance($config['maintenance_window']))) {
            return null;
        }
        $domains = $config['allowed_domains'] ?? [];
        $url = $this->allowedUrl($endpoint->url, $domains);
        $adapter = $endpoint->parser_adapter ?? $config['adapter'];
        $interval = (int) ($endpoint->interval_minutes ?? $config['interval_minutes']);
        $review = $this->configuration->latestReview($source);
        if (! PublicRss::eligible($endpoint->url, $adapter, $review, $interval)
            && (! in_array($this->configuration->permissionStatus($source, $review), ['approved', 'approved_with_restrictions'], true)
            || $review['next_review_date'] === null || ! $review['minimum_interval_minutes']
            || ! in_array($review['robots_status'], ['reviewed', 'allowed', 'restricted'], true)
            || ! in_array($review['terms_status'], ['reviewed', 'allowed', 'restricted'], true)
            || ($review['allowed_endpoint_ids'] !== null && ! in_array((int) $endpoint->id, array_map('intval', $review['allowed_endpoint_ids']), true))
            || ($review['status'] === 'approved_with_restrictions' && $review['allowed_endpoint_ids'] === null))) {
            return null;
        }
        $parser = $endpoint->parser ? json_decode($endpoint->parser, true, flags: JSON_THROW_ON_ERROR) : ($config['parser'] ?? []);
        if ($url === null || ! in_array($adapter, SourceAdapterRegistry::WORKER_ADAPTERS, true) || $config['request_method'] !== 'GET'
            || (data_get($parser, 'pagination.type') ?? 'none') !== 'none') {
            return null;
        }

        return [
            'url' => $url,
            'allowed_domains' => array_values($domains),
            'adapter' => $adapter,
            'parser' => $parser,
            'request_delay_ms' => (int) $config['request_delay_ms'],
            'max_response_bytes' => (int) $config['max_response_bytes'],
            'request_timeout_seconds' => (int) $config['request_timeout_seconds'],
            'interval' => max($interval, (int) ($review['minimum_interval_minutes'] ?? 0)),
            'retry_limit' => (int) $config['max_retries'],
            'jitter_seconds' => (int) $config['jitter_seconds'],
        ];
    }

    private function maintenance(array $window): bool
    {
        $time = now('Asia/Kolkata')->format('H:i');
        $start = $window['start'];
        $end = $window['end'];

        return $start < $end ? ($time >= $start && $time < $end) : ($time >= $start || $time < $end);
    }

    private function claimEndpoint(Source $source, object $endpoint, array $config): ?array
    {
        $now = now();
        $active = DB::table('crawl_tasks')->where('source_endpoint_id', $endpoint->id)
            ->where('configuration_version', $source->config_version)->whereIn('status', ['pending', 'running'])
            ->latest('id')->first();
        if ($active && ($active->status === 'running' ? $active->lease_expires_at > $now->toDateTimeString() : $active->next_retry_at > $now->toDateTimeString())) {
            return null;
        }

        if (DB::table('crawl_tasks')->join('crawl_runs', 'crawl_runs.id', '=', 'crawl_tasks.crawl_run_id')
            ->where('crawl_runs.source_id', $source->id)->where('crawl_tasks.status', 'running')
            ->where('crawl_tasks.lease_expires_at', '>', $now)->exists()) {
            return null;
        }
        if ($active && $active->attempts > $config['retry_limit']) {
            $this->failure($active, $source->id, 'lease_expired', false, null, $now);

            return null;
        }
        if (! $active && $endpoint->next_crawl_at > $now->toDateTimeString()) {
            return null;
        }

        $run = $active?->crawl_run_id ?? DB::table('crawl_runs')->insertGetId([
            'source_id' => $source->id, 'mode' => 'scheduled', 'status' => 'running',
            'started_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $taskId = $active?->id ?? DB::table('crawl_tasks')->insertGetId([
            'crawl_run_id' => $run, 'source_endpoint_id' => $endpoint->id, 'configuration_version' => $source->config_version,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        $token = bin2hex(random_bytes(32));
        $expires = $now->copy()->addSeconds(self::LEASE_SECONDS);
        DB::table('crawl_tasks')->where('id', $taskId)->update([
            'status' => 'running', 'attempts' => ($active?->attempts ?? 0) + 1, 'next_retry_at' => null,
            'lease_hash' => hash('sha256', $token), 'lease_expires_at' => $expires,
            'started_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('crawl_runs')->where('id', $run)->update(['status' => 'running', 'updated_at' => $now]);
        if (! $active || (int) $active->attempts === 0) {
            DB::table('crawl_runs')->where('id', $run)->whereNull('started_at')->update(['started_at' => $now]);
            $next = $now->copy()->addMinutes($config['interval'])->addSeconds(random_int(0, $config['jitter_seconds']));
            DB::table('source_endpoints')->where('id', $endpoint->id)->update(['next_crawl_at' => $next]);
            $this->sync($source->id, ['next_sync_at' => $next], $now);
        }

        return [
            'task_id' => $taskId, 'lease_token' => $token, 'source_id' => $source->id,
            'endpoint_id' => $endpoint->id, 'configuration_version' => $source->config_version,
            'url' => $config['url'], 'allowed_domains' => $config['allowed_domains'], 'adapter' => $config['adapter'],
            'parser' => $config['parser'] ?: (object) [],
            'max_response_bytes' => $config['max_response_bytes'], 'request_timeout_seconds' => $config['request_timeout_seconds'],
            'request_delay_ms' => $config['request_delay_ms'],
        ];
    }

    public function complete(int $id, array $data): array
    {
        return DB::transaction(function () use ($id, $data) {
            $sourceId = DB::table('crawl_tasks')->join('crawl_runs', 'crawl_runs.id', '=', 'crawl_tasks.crawl_run_id')
                ->where('crawl_tasks.id', $id)->value('crawl_runs.source_id');
            $source = $sourceId ? Source::whereKey($sourceId)->lockForUpdate()->first() : null;
            $task = $source ? DB::table('crawl_tasks')->where('id', $id)->lockForUpdate()->first() : null;
            abort_unless($task && $task->lease_hash && hash_equals($task->lease_hash, hash('sha256', $data['lease_token'])), 409);
            if ($task->status === 'success' || $task->status === 'failed' || $task->status === 'pending') {
                return ['status' => $task->status];
            }

            $now = now();
            abort_unless($task->status === 'running' && $task->lease_expires_at > $now->toDateTimeString(), 409);
            $endpoint = DB::table('source_endpoints')->where('source_id', $source->id)->where('id', $task->source_endpoint_id)->first();
            $config = $endpoint ? $this->eligible($source, $endpoint) : null;
            abort_unless($config !== null && (int) $task->configuration_version === $source->config_version, 409);

            if (! empty($data['error'])) {
                $error = in_array($data['error'], [...self::PERMANENT_ERRORS, ...self::RETRYABLE_ERRORS], true) ? $data['error'] : 'worker';
                $retry = in_array($error, self::RETRYABLE_ERRORS, true) && $task->attempts <= $config['retry_limit'];

                return ['status' => $this->failure($task, $source->id, $error, $retry, $data['retry_after_seconds'] ?? null, $now)];
            }

            $count = 0;
            foreach ($data['items'] ?? [] as $item) {
                $url = $this->allowedUrl($item['url'], $config['allowed_domains']);
                if ($url !== null && $this->saveDiscovery($source->id, $task, $url, $item, $now)) {
                    $count++;
                }
            }
            $this->finish($task, 'success', $count, $now);
            $this->sync($source->id, ['last_success_at' => $now, 'consecutive_failures' => 0], $now);

            return ['status' => 'success', 'items_discovered' => $count];
        }, 3);
    }

    private function saveDiscovery(int $source, object $task, string $url, array $item, $now): bool
    {
        $urlHash = hash('sha256', $url);
        $title = mb_substr(trim(strip_tags($item['title'] ?? '')), 0, 255);
        $kind = $item['kind'];
        $metadata = ['url' => $url, 'title' => $title, 'kind' => $kind];
        $fingerprint = hash('sha256', json_encode($metadata, JSON_THROW_ON_ERROR));
        $query = DB::table('discovered_items')->where('source_id', $source)->where('url_hash', $urlHash);
        $existing = $query->first();
        $changed = $existing?->content_fingerprint !== $fingerprint;
        $values = [
            'crawl_run_id' => $task->crawl_run_id, 'content_fingerprint' => $fingerprint, 'discovery_title' => $title,
            'discovery_kind' => $kind, 'updated_at' => $now,
        ];
        if ($existing) {
            if ($changed) {
                $query->update($values);
            }
            $id = $existing->id;
        } else {
            $id = DB::table('discovered_items')->insertGetId($values + [
                'source_id' => $source, 'url' => $url, 'url_hash' => $urlHash, 'discovered_at' => $now, 'created_at' => $now,
            ]);
        }
        DB::table('discovered_item_endpoints')->insertOrIgnore([
            'discovered_item_id' => $id, 'source_endpoint_id' => $task->source_endpoint_id,
        ]);
        if (! $changed) {
            return false;
        }
        DB::table('source_snapshots')->insertOrIgnore([
            'discovered_item_id' => $id, 'content_fingerprint' => $fingerprint,
            'discovery_metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
            'captured_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);

        return true;
    }

    private function failure(object $task, int $source, string $error, bool $retry, ?int $wait, $now): string
    {
        DB::table('crawl_errors')->insert([
            'crawl_task_id' => $task->id, 'error_code' => $error, 'safe_message' => 'The crawl attempt did not complete.',
            'occurred_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $failures = (int) DB::table('source_sync_states')->where('source_id', $source)->value('consecutive_failures');
        $this->sync($source, ['last_failure_at' => $now, 'consecutive_failures' => $failures + 1], $now);
        if (! $retry) {
            $this->finish($task, 'failed', 0, $now);
            if (in_array($error, ['robots_denied', 'http_401', 'http_403'], true)) {
                DB::table('sources')->where('id', $source)->update([
                    'is_enabled' => false, 'operational_status' => 'blocked', 'updated_at' => $now,
                ]);
                DB::table('audit_logs')->insert([
                    'action' => 'crawler.source.blocked', 'entity_type' => 'source', 'entity_id' => $source,
                    'after_values' => json_encode(['reason' => $error], JSON_THROW_ON_ERROR),
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            return 'failed';
        }
        $seconds = max($wait ?? 0, min(3600, 30 * 2 ** min(7, $task->attempts) + random_int(0, 30)));
        DB::table('crawl_tasks')->where('id', $task->id)->update([
            'status' => 'pending', 'lease_expires_at' => null,
            'next_retry_at' => $now->copy()->addSeconds($seconds), 'updated_at' => $now,
        ]);
        DB::table('crawl_runs')->where('id', $task->crawl_run_id)->update(['status' => 'pending', 'updated_at' => $now]);

        return 'pending';
    }

    private function finish(object $task, string $status, int $count, $now): void
    {
        $values = ['status' => $status, 'completed_at' => $now, 'updated_at' => $now];
        DB::table('crawl_tasks')->where('id', $task->id)->update($values + ['lease_expires_at' => null]);
        DB::table('crawl_runs')->where('id', $task->crawl_run_id)->update($values + ['items_discovered' => $count]);
    }

    private function sync(int $source, array $values, $now): void
    {
        DB::table('source_sync_states')->upsert(
            $values + ['source_id' => $source, 'created_at' => $now, 'updated_at' => $now],
            ['source_id'],
            [...array_keys($values), 'updated_at'],
        );
    }

    private function allowedUrl(string $input, array $domains): ?string
    {
        $url = SourceUrl::normalize($input);

        return $url && in_array(parse_url($url, PHP_URL_HOST), $domains, true) ? $url : null;
    }
}
