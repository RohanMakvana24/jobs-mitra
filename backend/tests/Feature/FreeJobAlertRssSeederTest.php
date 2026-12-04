<?php

namespace Tests\Feature;

use App\Support\Crawler\PublicRss;
use Database\Seeders\FreeJobAlertRssSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FreeJobAlertRssSeederTest extends TestCase
{
    public function test_it_configures_and_enables_one_idempotent_rss_source(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'crawler_worker.public_rss_urls' => ['https://www.freejobalert.com/feed/']]);
        Artisan::call('migrate');
        $this->seed(FreeJobAlertRssSeeder::class);
        $this->seed(FreeJobAlertRssSeeder::class);

        $this->assertDatabaseCount('sources', 1);
        $this->assertDatabaseCount('source_crawl_configs', 1);
        $this->assertDatabaseCount('source_endpoints', 1);

        $source = DB::table('sources')->where('slug', 'freejobalert')->first();
        $this->assertSame(1, (int) $source->is_enabled);
        $this->assertSame('enabled', $source->operational_status);
        $this->assertSame('valid', $source->configuration_status);
        $this->assertSame(1, (int) $source->config_version);

        $config = DB::table('source_crawl_configs')->where('source_id', $source->id)->first();
        $this->assertSame('rss', $config->parser_adapter);
        $this->assertSame('GET', $config->request_method);
        $this->assertSame('interval', $config->schedule_mode);
        $this->assertSame(60, (int) $config->interval_minutes);
        $this->assertSame(['www.freejobalert.com'], json_decode($config->allowed_domains, true));

        $endpoint = DB::table('source_endpoints')->where('source_id', $source->id)->first();
        $this->assertSame('https://www.freejobalert.com/feed/', $endpoint->url);
        $this->assertSame('rss', $endpoint->parser_adapter);
        $this->assertSame(1, (int) $endpoint->is_enabled);
        $this->assertTrue(PublicRss::eligible($endpoint->url, $endpoint->parser_adapter, null, 60));
    }
}
