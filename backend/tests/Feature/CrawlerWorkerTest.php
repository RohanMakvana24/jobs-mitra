<?php

namespace Tests\Feature;

use App\Models\Recruitment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\PhaseSixPermissionSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CrawlerWorkerTest extends TestCase
{
    private const API = '/api/v1/internal/crawler';

    private const TOKEN = 'test-only-internal-worker-token-at-least-32-characters';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.limiter' => 'array',
            'crawler_worker.token' => self::TOKEN,
            'crawler_worker.execution_enabled' => true,
        ]);
        Artisan::call('migrate');
    }

    public function test_admin_can_queue_a_due_endpoint_only_once_and_worker_keeps_its_interval(): void
    {
        $source = $this->source();
        $path = '/api/v1/admin/sources/'.$source.'/crawl';
        $this->postJson($path)->assertUnauthorized();
        $this->seed([MasterDataSeeder::class, PhaseSixPermissionSeeder::class]);
        $admin = User::factory()->create(['account_status' => 'active']);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->value('id'));
        $this->actingAs($admin, 'web');

        $this->postJson($path)->assertOk()->assertJsonPath('data.queued', 0);
        $this->review($source);
        $run = $this->postJson($path)->assertAccepted()->assertJsonPath('data.queued', 1)->json('data.run_ids.0');
        $this->postJson($path)->assertOk()->assertJsonPath('data.queued', 0);
        $this->assertDatabaseHas('crawl_runs', ['id' => $run, 'status' => 'pending', 'mode' => 'manual']);

        $claim = $this->worker()->postJson(self::API.'/claim')->assertOk()->json('data');
        $this->worker()->postJson(self::API.'/tasks/'.$claim['task_id'].'/complete', [
            'lease_token' => $claim['lease_token'], 'items' => [],
        ])->assertOk()->assertJsonPath('data.status', 'success');
        $this->assertDatabaseHas('crawl_runs', ['id' => $run, 'status' => 'success', 'mode' => 'manual']);
        $this->postJson($path)->assertOk()->assertJsonPath('data.queued', 0);
        $this->assertDatabaseCount('crawl_runs', 1);
    }

    public function test_official_gpsc_intake_publishes_once_with_minimal_provenance(): void
    {
        $this->seed(MasterDataSeeder::class);
        $path = self::API.'/gpsc-recruitments';
        config(['publishing.enabled' => true, 'publishing.gpsc_enabled' => false]);
        $record = [
            'advertisement_number' => '9999/2026-27',
            'title' => 'Fictional GPSC intake fixture',
            'vacancies' => 2,
            'deadline' => now('Asia/Kolkata')->addDays(7)->toIso8601String(),
            'official_url' => 'https://gpsc.gujarat.gov.in/AdvertisementDetail?no=9999&tab=Advertisement',
            'apply_url' => 'https://gpsc-ojas.gujarat.gov.in/AdvtList.aspx?type=fixture',
        ];
        $this->postJson($path, ['records' => [$record]])->assertUnauthorized();
        $this->worker()->postJson($path, ['records' => [$record]])->assertForbidden();
        config(['publishing.gpsc_enabled' => true]);
        $this->worker()->postJson($path, ['records' => [array_replace($record, [
            'official_url' => 'https://example.org/fake-advertisement',
        ])]])->assertUnprocessable();
        $this->worker()->postJson($path, ['records' => [$record]])->assertOk()->assertJsonPath('data.created', 1);
        $this->travel(1)->minutes();
        $this->worker()->postJson($path, ['records' => [$record]])->assertOk()->assertJsonPath('data.created', 0);
        $this->artisan('jobsmitra:publish-verified')->assertExitCode(0);
        $this->assertDatabaseHas('recruitments', [
            'advertisement_number' => $record['advertisement_number'],
            'official_notification_url' => $record['official_url'],
            'publication_status' => 'published',
        ]);
        $this->assertDatabaseCount('recruitments', 1);
        $this->assertDatabaseCount('source_snapshots', 0);
    }

    public function test_smc_official_advertisement_is_published_once(): void
    {
        config(['publishing.enabled' => true, 'publishing.smc_enabled' => true]);
        $path = self::API.'/smc-recruitments';
        $now = now('Asia/Kolkata');
        $data = ['records' => [[
            'advertisement_number' => '999/2026', 'title' => 'Fictional municipal recruitment',
            'vacancies' => 2, 'starts' => $now->copy()->subDay()->toIso8601String(),
            'deadline' => $now->copy()->addWeek()->toIso8601String(),
            'official_url' => 'https://www.suratmunicipal.gov.in/Contents/Jobs/Opening/999.pdf',
            'apply_url' => 'https://www.suratmunicipal.gov.in/recruitment/',
        ]]];
        $this->worker()->postJson($path, $data)->assertOk()->assertJsonPath('data.created', 1);
        $this->worker()->postJson($path, $data)->assertOk()->assertJsonPath('data.created', 0);
        $this->artisan('jobsmitra:publish-verified')->assertExitCode(0);
        $this->assertDatabaseHas('recruitments', [
            'advertisement_number' => '999/2026', 'publication_status' => 'published',
            'total_advertised_vacancies' => 2,
        ]);
        $this->assertDatabaseCount('recruitments', 1);
        $this->assertSame($now->copy()->subDay()->toDateString(), Recruitment::sole()->application_start_date->toDateString());
    }

    public function test_worker_claim_requires_a_current_review_and_matching_lease(): void
    {
        $source = $this->source();
        $this->postJson(self::API.'/claim')->assertUnauthorized();
        $this->worker()->postJson(self::API.'/claim')->assertOk()->assertJsonPath('data', null);
        $this->review($source);
        $claim = $this->worker()->postJson(self::API.'/claim')->assertOk()
            ->assertJsonPath('data.url', 'https://example.org/jobs')->json('data');
        $this->worker()->postJson(self::API.'/claim')->assertOk()->assertJsonPath('data', null);
        $path = self::API.'/tasks/'.$claim['task_id'].'/complete';
        $this->worker()->postJson($path, ['lease_token' => str_repeat('a', 64), 'items' => []])->assertConflict();
        $items = [
            ['url' => 'https://EXAMPLE.org/jobs/one#notice', 'title' => 'Fixture', 'kind' => 'html'],
            ['url' => 'http://127.0.0.1/jobs/two', 'title' => 'Private', 'kind' => 'html'],
        ];
        $this->worker()->postJson($path, ['lease_token' => $claim['lease_token'], 'items' => $items])
            ->assertOk()->assertJsonPath('data.status', 'success');
        $this->worker()->postJson($path, ['lease_token' => $claim['lease_token'], 'items' => $items])
            ->assertOk()->assertJsonPath('data.status', 'success');
        $this->assertDatabaseCount('recruitments', 0);
        $this->assertDatabaseCount('discovered_items', 1);
        $this->assertDatabaseHas('discovered_items', ['source_id' => $source, 'url' => 'https://example.org/jobs/one']);
        $this->assertDatabaseCount('source_snapshots', 1);
    }

    public function test_expiry_reclaims_work_and_revision_change_rejects_old_discoveries(): void
    {
        $source = $this->source();
        $this->review($source);
        $claim = $this->worker()->postJson(self::API.'/claim')->assertOk()->json('data');
        DB::table('crawl_tasks')->where('id', $claim['task_id'])->update(['lease_expires_at' => now()->subSecond()]);
        $new = $this->worker()->postJson(self::API.'/claim')->assertOk()
            ->assertJsonPath('data.task_id', $claim['task_id'])->json('data');
        self::assertNotSame($claim['lease_token'], $new['lease_token']);
        DB::table('sources')->where('id', $source)->update(['config_version' => 2]);
        $path = self::API.'/tasks/'.$claim['task_id'].'/complete';
        $this->worker()->postJson($path, ['lease_token' => $claim['lease_token'], 'items' => []])->assertConflict();
        $this->worker()->postJson($path, ['lease_token' => $new['lease_token'], 'items' => []])->assertConflict();
        $this->worker()->postJson(self::API.'/claim')->assertOk()->assertJsonPath('data', null);
        $this->assertDatabaseHas('crawl_tasks', ['id' => $claim['task_id'], 'status' => 'failed', 'lease_hash' => null]);
        $this->assertDatabaseCount('discovered_items', 0);
    }

    public function test_global_execution_gate_cannot_be_overridden_by_worker(): void
    {
        config(['crawler_worker.execution_enabled' => false]);
        $this->worker()->getJson(self::API.'/config')->assertOk()->assertJsonPath('data.execution_enabled', false);
        $this->worker()->postJson(self::API.'/claim')->assertForbidden();
        $this->assertDatabaseCount('crawl_runs', 0);
    }

    public function test_retry_backoff_and_raw_metadata_revision_preserve_identity(): void
    {
        $source = $this->source();
        $this->review($source);
        $claim = $this->worker()->postJson(self::API.'/claim')->assertOk()->json('data');
        $path = self::API.'/tasks/'.$claim['task_id'].'/complete';
        $this->worker()->postJson($path, [
            'lease_token' => $claim['lease_token'], 'error' => 'http_429', 'retry_after_seconds' => 600,
        ])->assertOk()->assertJsonPath('data.status', 'pending');
        $retryDate = DB::table('crawl_tasks')->where('id', $claim['task_id'])->value('next_retry_at');
        self::assertGreaterThanOrEqual(now()->addMinutes(9)->toDateTimeString(), $retryDate);
        $this->worker()->postJson(self::API.'/claim')->assertOk()->assertJsonPath('data', null);
        $this->travel(11)->minutes();
        $retry = $this->worker()->postJson(self::API.'/claim')->assertOk()
            ->assertJsonPath('data.task_id', $claim['task_id'])->json('data');
        $this->worker()->postJson($path, [
            'lease_token' => $retry['lease_token'], 'items' => [
                ['url' => 'https://example.org/notice', 'title' => 'First title', 'kind' => 'html'],
            ],
        ])->assertOk();
        $this->travel(2)->hours();
        $new = $this->worker()->postJson(self::API.'/claim')->assertOk()->json('data');
        self::assertNotSame($new['task_id'], $claim['task_id']);
        $this->worker()->postJson(self::API.'/tasks/'.$new['task_id'].'/complete', [
            'lease_token' => $new['lease_token'], 'items' => [
                ['url' => 'https://example.org/notice', 'title' => 'New title', 'kind' => 'html'],
            ],
        ])->assertOk()->assertJsonPath('data.items_discovered', 1);
        $this->assertDatabaseCount('discovered_items', 1);
        $this->assertDatabaseCount('source_snapshots', 2);
        $this->assertDatabaseHas('source_sync_states', ['source_id' => $source, 'consecutive_failures' => 0]);

        $this->travel(2)->hours();
        $repeat = $this->worker()->postJson(self::API.'/claim')->assertOk()->json('data');
        $this->worker()->postJson(self::API.'/tasks/'.$repeat['task_id'].'/complete', [
            'lease_token' => $repeat['lease_token'], 'items' => [
                ['url' => 'https://example.org/notice', 'title' => 'New title', 'kind' => 'html'],
            ],
        ])->assertOk()->assertJsonPath('data.status', 'success');
        $this->assertDatabaseCount('discovered_items', 1);
        $this->assertDatabaseCount('source_snapshots', 2);
    }

    public function test_maintenance_and_endpoint_review_scope_gate_claims(): void
    {
        $source = $this->source();
        $this->review($source);
        DB::table('source_permission_reviews')->where('source_id', $source)->update([
            'status' => 'approved_with_restrictions', 'allowed_endpoint_ids' => '[]',
        ]);
        $this->worker()->postJson(self::API.'/claim')->assertOk()->assertJsonPath('data', null);
        DB::table('source_permission_reviews')->where('source_id', $source)->update([
            'allowed_endpoint_ids' => json_encode([DB::table('source_endpoints')->value('id')], JSON_THROW_ON_ERROR),
        ]);
        $window = [
            'start' => now('Asia/Kolkata')->subMinute()->format('H:i'),
            'end' => now('Asia/Kolkata')->addMinute()->format('H:i'),
        ];
        DB::table('source_crawl_configs')->where('source_id', $source)->update([
            'maintenance_window' => json_encode($window, JSON_THROW_ON_ERROR),
        ]);
        $this->worker()->postJson(self::API.'/claim')->assertOk()->assertJsonPath('data', null);
        $this->travel(2)->minutes();
        $this->worker()->postJson(self::API.'/claim')->assertOk()->assertJsonPath('data.source_id', $source);
    }

    public function test_robots_denial_blocks_repeat_automatic_access(): void
    {
        $source = $this->source();
        $this->review($source);
        $claim = $this->worker()->postJson(self::API.'/claim')->assertOk()->json('data');
        $this->worker()->postJson(self::API.'/tasks/'.$claim['task_id'].'/complete', [
            'lease_token' => $claim['lease_token'], 'error' => 'robots_denied',
        ])->assertOk()->assertJsonPath('data.status', 'failed');
        $this->assertDatabaseHas('sources', ['id' => $source, 'is_enabled' => false, 'operational_status' => 'blocked']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'crawler.source.blocked', 'entity_id' => $source]);
        $this->travel(2)->hours();
        $this->worker()->postJson(self::API.'/claim')->assertOk()->assertJsonPath('data', null);
        $this->assertDatabaseCount('crawl_runs', 1);
    }

    public function test_configured_public_rss_can_complete_without_a_manual_review(): void
    {
        $source = $this->source();
        config(['crawler_worker.public_rss_urls' => ['https://example.org/feed/']]);
        $this->worker()->postJson(self::API.'/claim')->assertOk()->assertJsonPath('data', null);
        DB::table('source_endpoints')->where('source_id', $source)->update([
            'url' => 'https://example.org/feed/', 'interval_minutes' => 30,
        ]);
        $this->worker()->postJson(self::API.'/claim')->assertOk()->assertJsonPath('data', null);
        DB::table('source_endpoints')->where('source_id', $source)->update(['interval_minutes' => 60]);
        $claim = $this->worker()->postJson(self::API.'/claim')->assertOk()
            ->assertJsonPath('data.url', 'https://example.org/feed/')->json('data');
        $this->worker()->postJson(self::API.'/tasks/'.$claim['task_id'].'/complete', [
            'lease_token' => $claim['lease_token'],
            'items' => [['url' => 'https://example.org/notice', 'title' => 'Notice', 'kind' => 'html']],
        ])->assertOk()->assertJsonPath('data.items_discovered', 1);
        $this->assertDatabaseCount('source_permission_reviews', 0);

        $secondUrl = 'https://example.org/second/feed/';
        config(['crawler_worker.public_rss_urls' => ['https://example.org/feed/', $secondUrl]]);
        $secondEndpoint = DB::table('source_endpoints')->insertGetId([
            'source_id' => $source, 'endpoint_type' => 'feed', 'url' => $secondUrl,
            'url_hash' => hash('sha256', $secondUrl), 'is_enabled' => true, 'interval_minutes' => 60,
        ]);
        $second = $this->worker()->postJson(self::API.'/claim')->assertOk()
            ->assertJsonPath('data.endpoint_id', $secondEndpoint)->json('data');
        $this->worker()->postJson(self::API.'/tasks/'.$second['task_id'].'/complete', [
            'lease_token' => $second['lease_token'],
            'items' => [['url' => 'https://example.org/notice', 'title' => 'Notice', 'kind' => 'html']],
        ])->assertOk()->assertJsonPath('data.items_discovered', 0);
        $this->assertDatabaseCount('discovered_items', 1);
        $this->assertDatabaseCount('source_snapshots', 1);
        $this->assertDatabaseCount('discovered_item_endpoints', 2);
    }

    private function worker(): static
    {
        return $this->withToken(self::TOKEN);
    }

    private function source(): int
    {
        $source = DB::table('sources')->insertGetId([
            'name' => 'Fixture source', 'slug' => 'fixture', 'base_url' => 'https://example.org/',
            'source_type' => 'official', 'is_enabled' => true, 'config_version' => 1,
            'configuration_status' => 'valid', 'operational_status' => 'enabled',
        ]);
        DB::table('source_endpoints')->insert([
            'source_id' => $source, 'endpoint_type' => 'recruitment', 'url' => 'https://example.org/jobs',
            'url_hash' => hash('sha256', 'https://example.org/jobs'), 'is_enabled' => true,
        ]);
        DB::table('source_crawl_configs')->insert([
            'source_id' => $source, 'parser_adapter' => 'rss', 'allowed_domains' => '["example.org"]', 'interval_minutes' => 30,
        ]);

        return $source;
    }

    private function review(int $source): void
    {
        DB::table('source_permission_reviews')->insert([
            'source_id' => $source, 'status' => 'approved', 'config_version' => 1,
            'robots_status' => 'allowed', 'terms_status' => 'allowed', 'minimum_interval_minutes' => 30,
            'next_review_date' => now('Asia/Kolkata')->addWeek()->toDateString(),
        ]);
    }
}
