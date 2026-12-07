<?php

namespace Database\Seeders;

use App\Support\Crawler\PublicRss;
use App\Support\Sources\SourceConfiguration;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MaruGujaratRssSeeder extends Seeder
{
    public const FEEDS = [
        'ojas-jobs' => 'OJAS Jobs',
        'gpsc' => 'GPSC',
        'gsssb' => 'GSSSB',
        'gpssb' => 'GPSSB',
        'gujarat-police' => 'Gujarat Police',
        'teaching-jobs' => 'Teaching Jobs',
        'supervisor-instructor' => 'Supervisor Instructor',
        'tet' => 'TET',
        'tat' => 'TAT',
        'htat' => 'HTAT',
    ];

    private const BASE_URL = 'https://www.marugujarat.in/';

    public static function feedUrl(string $category): string
    {
        return self::BASE_URL.'category/'.$category.'/feed/';
    }

    public function run(): void
    {
        DB::transaction(function () {
            $enabled = collect(array_keys(self::FEEDS))->contains(
                fn (string $category) => PublicRss::eligible(self::feedUrl($category), 'rss', null, PublicRss::MINIMUM_INTERVAL),
            );
            $created = DB::table('sources')->insertOrIgnore([
                'slug' => 'maru-gujarat',
                'name' => 'Maru Gujarat',
                'base_url' => self::BASE_URL,
                'normalized_base_hash' => hash('sha256', self::BASE_URL),
                'source_type' => 'unofficial',
                'trust_level' => 'unverified_discovery',
                'permission_status' => 'pending_review',
                'is_enabled' => $enabled,
                'operational_status' => $enabled ? 'enabled' : 'not_started',
                'configuration_status' => 'valid',
                'config_version' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            if (! $created) {
                return;
            }

            $sourceId = (int) DB::table('sources')->where('slug', 'maru-gujarat')->value('id');
            $configuration = app(SourceConfiguration::class);
            $configuration->storeConfig($sourceId, [
                'adapter' => 'rss',
                'request_method' => 'GET',
                'schedule_mode' => 'interval',
                'interval_minutes' => PublicRss::MINIMUM_INTERVAL,
                'allowed_domains' => ['www.marugujarat.in'],
                'max_concurrency' => 1,
                'request_delay_ms' => 2000,
                'max_pages_per_run' => 1,
                'parser' => ['pagination' => ['type' => 'none']],
            ]);

            foreach (self::FEEDS as $category => $name) {
                $configuration->saveEndpoint($sourceId, [
                    'name' => $name,
                    'url' => self::feedUrl($category),
                    'endpoint_type' => 'feed',
                    'adapter' => 'rss',
                    'content_format' => 'rss',
                    'is_enabled' => true,
                    'interval_minutes' => PublicRss::MINIMUM_INTERVAL,
                ]);
            }
        }, 3);
    }
}
