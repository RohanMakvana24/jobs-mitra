<?php

namespace App\Support\Extraction;

use App\Models\Source;
use App\Support\Crawler\PublicRss;
use App\Support\Sources\SourceConfiguration;
use App\Support\Sources\SourceUrl;
use Illuminate\Support\Facades\DB;

final class PublicDetailPolicy
{
    private const HOSTS = [
        'freejobalert' => 'www.freejobalert.com',
        'maru-gujarat' => 'www.marugujarat.in',
    ];

    public function __construct(private SourceConfiguration $configuration) {}

    public function permits(Source $source, object $item, array $snapshot): ?array
    {
        $host = self::HOSTS[$source->slug] ?? null;
        $url = SourceUrl::normalize($snapshot['url'] ?? '');
        if (! $host || ! in_array($source->slug, config('openrouter.detail_sources', []), true)
            || ! $source->is_enabled || $source->operational_status !== 'enabled' || $source->configuration_status !== 'valid'
            || $source->config_version < 1 || $source->base_url !== 'https://'.$host.'/'
            || $item->crawl_run_id === null || ($snapshot['kind'] ?? null) !== 'page'
            || $url === null || $url !== SourceUrl::normalize($item->url)
            || parse_url($url, PHP_URL_SCHEME) !== 'https' || parse_url($url, PHP_URL_HOST) !== $host
            || str_ends_with(strtolower((string) parse_url($url, PHP_URL_PATH)), '.pdf')) {
            return null;
        }

        $config = $this->configuration->config($source->id);
        if (! $config || $config['request_method'] !== 'GET' || $config['schedule_mode'] !== 'interval'
            || ($config['paused_until'] && now()->lt($config['paused_until']))
            || $this->maintenance($config['maintenance_window'])
            || ! in_array($host, $config['allowed_domains'] ?? [], true)) {
            return null;
        }

        $review = $this->configuration->latestReview($source);
        $feeds = DB::table('discovered_item_endpoints as membership')
            ->join('source_endpoints as endpoint', 'endpoint.id', '=', 'membership.source_endpoint_id')
            ->where('membership.discovered_item_id', $item->id)->where('endpoint.source_id', $source->id)
            ->where('endpoint.is_enabled', true)->where('endpoint.retired', false)
            ->get(['endpoint.url', 'endpoint.parser_adapter', 'endpoint.interval_minutes']);
        $eligible = $feeds->contains(fn ($endpoint) => parse_url($endpoint->url, PHP_URL_HOST) === $host
            && PublicRss::eligible(
                $endpoint->url,
                $endpoint->parser_adapter ?? $config['adapter'],
                $review,
                (int) ($endpoint->interval_minutes ?? $config['interval_minutes']),
            ));
        if (! $eligible) {
            return null;
        }

        return [
            'url' => $url,
            'title' => $snapshot['title'] ?? '',
            'allowed_domains' => [$host],
            'max_response_bytes' => (int) $config['max_response_bytes'],
            'request_timeout_seconds' => (int) $config['request_timeout_seconds'],
            'request_delay_ms' => (int) $config['request_delay_ms'],
        ];
    }

    private function maintenance(?array $window): bool
    {
        if ($window === null) {
            return false;
        }

        $time = now('Asia/Kolkata')->format('H:i');
        $start = $window['start'];
        $end = $window['end'];

        return $start < $end ? ($time >= $start && $time < $end) : ($time >= $start || $time < $end);
    }
}
