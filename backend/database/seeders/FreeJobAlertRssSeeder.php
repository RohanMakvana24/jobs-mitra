<?php

namespace Database\Seeders;

use App\Support\Sources\SourceConfiguration;
use App\Support\Sources\SourceUrl;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FreeJobAlertRssSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SourceRegistrySeeder::class);

        $configuration = app(SourceConfiguration::class);
        $baseUrl = 'https://www.freejobalert.com/';
        $feedUrl = 'https://www.freejobalert.com/feed/';

        $source = DB::table('sources')->where('slug', 'freejobalert')->first();
        $values = [
            'name' => 'FreeJobAlert',
            'base_url' => $baseUrl,
            'normalized_base_hash' => hash('sha256', (string) SourceUrl::normalize($baseUrl)),
            'source_type' => 'unofficial',
            'language' => 'en',
            'verification_status' => 'unreviewed',
            'permission_status' => 'pending_review',
            'robots_review_status' => 'allowed',
            'terms_review_status' => 'unreviewed',
            'trust_level' => 'unverified_discovery',
            'is_enabled' => true,
            'operational_status' => 'enabled',
            'configuration_status' => 'valid',
            'config_version' => 1,
            'updated_at' => now(),
        ];

        if ($source) {
            DB::table('sources')->where('id', $source->id)->update($values);
            $sourceId = (int) $source->id;
        } else {
            $sourceId = (int) DB::table('sources')->insertGetId($values + [
                'slug' => 'freejobalert',
                'created_at' => now(),
            ]);
        }

        $configuration->storeConfig($sourceId, [
            'adapter' => 'rss',
            'request_method' => 'GET',
            'schedule_mode' => 'interval',
            'interval_minutes' => 60,
            'request_timeout_seconds' => 30,
            'max_retries' => 2,
            'max_concurrency' => 1,
            'max_pages_per_run' => 1,
            'max_documents_per_run' => 20,
            'request_delay_ms' => 2000,
            'jitter_seconds' => 30,
            'allowed_domains' => ['www.freejobalert.com'],
            'max_response_bytes' => 1048576,
            'max_document_bytes' => 10485760,
            'parser' => ['pagination' => ['type' => 'none']],
        ]);

        $endpoint = [
            'name' => 'FreeJobAlert RSS',
            'url' => $feedUrl,
            'endpoint_type' => 'feed',
            'adapter' => 'rss',
            'content_format' => 'rss',
            'is_enabled' => true,
            'priority' => 10,
            'interval_minutes' => 60,
            'parser' => ['pagination' => ['type' => 'none']],
        ];

        $normalized = (string) SourceUrl::normalize($feedUrl);
        $existing = DB::table('source_endpoints')->where('source_id', $sourceId)
            ->where('url_hash', hash('sha256', $normalized))->first();

        $configuration->saveEndpoint($sourceId, $endpoint, $existing ? (int) $existing->id : null);
    }
}
