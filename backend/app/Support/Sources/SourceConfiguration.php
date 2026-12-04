<?php

namespace App\Support\Sources;

use App\Models\Source;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SourceConfiguration
{
    public const FIELDS = ['name', 'slug', 'base_url', 'source_type', 'organization_id', 'description', 'language', 'languages', 'priority', 'trust_level'];

    public const CONFIG = ['adapter', 'request_method', 'schedule_mode', 'interval_minutes', 'request_timeout_seconds', 'max_retries',
        'max_concurrency', 'max_pages_per_run', 'max_documents_per_run', 'request_delay_ms', 'allowed_domains',
        'allowed_document_types', 'max_response_bytes', 'max_document_bytes', 'jitter_seconds', 'paused_until', 'maintenance_window', 'parser'];

    public const ENDPOINT = ['name', 'url', 'endpoint_type', 'adapter', 'content_format', 'is_enabled', 'priority', 'interval_minutes',
        'parser', 'historical_archive', 'allowed_document_types', 'metadata'];

    public function snapshot(Source $source): array
    {
        return $source->only(self::FIELDS) + [
            'config' => $this->config($source->id),
            'endpoints' => $this->endpoints($source->id),
        ];
    }

    public function config(int $id): ?array
    {
        $row = DB::table('source_crawl_configs')->where('source_id', $id)->first();
        if (! $row) {
            return null;
        }
        $record = $this->decode($row, ['allowed_domains', 'allowed_document_types', 'maintenance_window', 'parser']);
        $record['adapter'] = $row->parser_adapter;
        if ($record['paused_until']) {
            $record['paused_until'] = Carbon::parse($record['paused_until'], 'UTC')->format('Y-m-d\TH:i:s\Z');
        }

        return Arr::only($record, self::CONFIG);
    }

    public function endpoints(int $id): array
    {
        return DB::table('source_endpoints')->where('source_id', $id)->where('retired', false)->orderBy('id')->limit(100)
            ->get()->map(fn ($row) => $this->endpoint($row))->all();
    }

    public function endpoint(object $row): array
    {
        $record = $this->decode($row, ['parser', 'historical_archive', 'allowed_document_types', 'metadata']);
        $record['adapter'] = $row->parser_adapter;
        $record['is_enabled'] = (bool) $row->is_enabled;

        return Arr::only($record, ['id', ...self::ENDPOINT]);
    }

    public function decode(object $row, array $json): array
    {
        $record = (array) $row;
        foreach ($json as $field) {
            $record[$field] = isset($record[$field]) ? json_decode($record[$field], true, flags: JSON_THROW_ON_ERROR) : null;
        }

        return $record;
    }

    public function storeConfig(int $id, array $data): void
    {
        if (array_key_exists('allowed_domains', $data) && $data['allowed_domains'] !== null) {
            $data['allowed_domains'] = array_values(array_unique(array_map(SourceUrl::host(...), $data['allowed_domains'])));
        }
        if (array_key_exists('adapter', $data)) {
            $data['parser_adapter'] = $data['adapter'];
            unset($data['adapter']);
        }
        if (! empty($data['paused_until'])) {
            $data['paused_until'] = Carbon::parse($data['paused_until'], 'UTC')->toDateTimeString();
        }
        $data = $this->encode($data, ['allowed_domains', 'allowed_document_types', 'maintenance_window', 'parser']);

        DB::table('source_crawl_configs')->upsert(['source_id' => $id, ...$data, 'created_at' => now(), 'updated_at' => now()],
            ['source_id'], [...array_keys($data), 'updated_at']);
    }

    public function saveEndpoint(int $id, array $data, ?int $endpointId = null, bool $restore = false): int
    {
        if (isset($data['url'])) {
            $data['url'] = SourceUrl::normalize($data['url']);
            $data['url_hash'] = hash('sha256', $data['url']);
            $duplicate = DB::table('source_endpoints')->where('source_id', $id)->where('url_hash', $data['url_hash'])
                ->when($endpointId, fn ($query) => $query->where('id', '!=', $endpointId))->first();
            if ($duplicate && ! ($restore && $duplicate->retired)) {
                throw ValidationException::withMessages(['url' => 'This endpoint URL already belongs to the source.']);
            }
            if ($duplicate) {
                $endpointId = $duplicate->id;
            }
        }
        if (array_key_exists('adapter', $data)) {
            $data['parser_adapter'] = $data['adapter'];
            unset($data['adapter']);
        }
        $data = $this->encode($data, ['parser', 'historical_archive', 'allowed_document_types', 'metadata']);
        $data['retired'] = false;
        $data['updated_at'] = now();

        if ($endpointId !== null) {
            DB::table('source_endpoints')->where('source_id', $id)->where('id', $endpointId)->update($data);

            return $endpointId;
        }

        return DB::table('source_endpoints')->insertGetId(['source_id' => $id, ...$data, 'created_at' => now()]);
    }

    private function encode(array $record, array $json): array
    {
        foreach ($json as $field) {
            if (isset($record[$field])) {
                $record[$field] = json_encode($record[$field], JSON_THROW_ON_ERROR);
            }
        }

        return $record;
    }

    public function validate(array $snapshot): array
    {
        $errors = [];
        $warnings = [];
        $config = $snapshot['config'] ?? [];
        $endpoints = $snapshot['endpoints'] ?? [];
        $domains = array_map(SourceUrl::host(...), $config['allowed_domains'] ?? []);
        $urls = array_map(fn ($endpoint) => SourceUrl::normalize($endpoint['url']), $endpoints);
        if (count($urls) !== count(array_unique($urls))) {
            $errors[] = 'Endpoint URLs must be unique for this source.';
        }
        if (! $domains || ! in_array(SourceUrl::host(parse_url($snapshot['base_url'], PHP_URL_HOST) ?: ''), $domains, true)) {
            $errors[] = 'Add the source hostname to the allowed domains.';
        }
        if (! $endpoints) {
            $errors[] = 'Add at least one endpoint.';
        }
        $adapter = SourceAdapterRegistry::find($config['adapter'] ?? null);
        if (! $adapter) {
            $errors[] = 'Choose a supported source adapter.';
        }
        foreach ($endpoints as $index => $endpoint) {
            $label = 'Endpoint '.($index + 1);
            if (! in_array(SourceUrl::host(parse_url($endpoint['url'], PHP_URL_HOST) ?: ''), $domains, true)) {
                $errors[] = "$label must use an allowed hostname.";
            }
            $effective = SourceAdapterRegistry::find($endpoint['adapter'] ?? $adapter['id'] ?? null);
            if (! $effective) {
                continue;
            }
            $parser = $endpoint['parser'] ?? $config['parser'] ?? [];
            if (isset($parser['adapter']) && $parser['adapter'] !== $effective['id']) {
                $errors[] = "$label parser adapter does not match the configured adapter.";
            }
            if (isset($endpoint['content_format']) && ! in_array($endpoint['content_format'], $effective['content_formats'], true)) {
                $errors[] = "$label content format does not match the adapter.";
            }
            foreach ($effective['required_fields'] as $field) {
                if (! data_get($parser, $field)) {
                    $errors[] = "$label parser requires $field.";
                }
            }
            $mode = data_get($parser, 'pagination.type', 'none') ?? 'none';
            if (! in_array($mode, $effective['pagination_types'], true) ||
                ($mode === 'next_link' && ! data_get($parser, 'pagination.next_selector')) ||
                ($mode === 'page_parameter' && ! data_get($parser, 'pagination.parameter'))) {
                $errors[] = "$label pagination is incomplete or unsupported.";
            }
        }
        if ($adapter && ! in_array($adapter['id'], SourceAdapterRegistry::WORKER_ADAPTERS, true)) {
            $warnings[] = 'The configured adapter is planned for a future phase.';
        }
        $duplicate = DB::table('sources')->where('normalized_base_hash', hash('sha256', SourceUrl::normalize($snapshot['base_url']) ?? ''))
            ->where('source_type', $snapshot['source_type'])->where('organization_id', $snapshot['organization_id'] ?? null)
            ->where('slug', '!=', $snapshot['slug'])->exists();
        if ($duplicate) {
            $warnings[] = 'Another source uses the same normalized URL, source type and organization.';
        }

        return ['valid' => ! $errors, 'errors' => $errors, 'warnings' => $warnings];
    }

    public function latestReview(Source $source): ?array
    {
        $review = DB::table('source_permission_reviews')->where('source_id', $source->id)->latest('id')->first();
        if (! $review) {
            return null;
        }
        $record = $this->decode($review, ['allowed_endpoint_ids']);
        $record['diagnostic_access'] = (bool) $review->diagnostic_access;
        $record['ownership_verified'] = (bool) $review->ownership_verified;

        return $record;
    }

    public function permissionStatus(Source $source, ?array $review): string
    {
        if (! $review || (int) $review['config_version'] !== (int) $source->config_version) {
            return 'pending_review';
        }
        if ($review['next_review_date'] !== null && $review['next_review_date'] < now('Asia/Kolkata')->toDateString()) {
            return 'review_expired';
        }

        return $review['status'];
    }
}
