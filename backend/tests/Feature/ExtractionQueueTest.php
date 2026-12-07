<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\Extraction\ExtractionQueue;
use App\Support\Extraction\OpenRouterGateway;
use Database\Seeders\FreeJobAlertRssSeeder;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExtractionQueueTest extends TestCase
{
    private const ADMIN = '/api/v1/admin/extraction';

    private const WORKER = '/api/v1/internal/extraction';

    private const TOKEN = 'test-only-extraction-worker-token-123456';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.limiter' => 'array',
            'crawler_worker.token' => self::TOKEN,
            'crawler_worker.public_rss_urls' => ['https://www.freejobalert.com/feed/'],
            'openrouter.execution_enabled' => true,
            'openrouter.detail_sources' => ['freejobalert'],
        ]);
        Http::preventStrayRequests();
        Artisan::call('migrate');
        $this->seed([MasterDataSeeder::class, FreeJobAlertRssSeeder::class]);
        DB::table('openrouter_keys')->insert([
            'label' => 'Fixture key', 'encrypted_key' => Crypt::encryptString('never-send-fixture-token'),
            'enabled' => true, 'status' => 'unverified', 'last_four' => 'oken',
        ]);
    }

    public function test_admin_queues_one_public_snapshot_and_worker_stores_only_an_unverified_proposal(): void
    {
        $item = $this->discovery();
        $this->postJson(self::ADMIN.'/queue', ['discovered_item_id' => $item])->assertUnauthorized();
        $this->actingAs(User::factory()->create(['account_status' => 'active']), 'web')
            ->postJson(self::ADMIN.'/queue', ['discovered_item_id' => $item])->assertForbidden();
        $this->asAdmin();

        $job = $this->postJson(self::ADMIN.'/queue', ['discovered_item_id' => $item])->assertSuccessful()->json('data.id');
        $this->postJson(self::ADMIN.'/queue', ['discovered_item_id' => $item])->assertSuccessful()->assertJsonPath('data.id', $job);
        $this->assertDatabaseCount('extraction_jobs', 1);
        $this->postJson(self::WORKER.'/claim')->assertUnauthorized();
        config(['openrouter.execution_enabled' => false]);
        $this->worker()->postJson(self::WORKER.'/claim')->assertForbidden();
        config(['openrouter.execution_enabled' => true]);
        $claim = $this->worker()->postJson(self::WORKER.'/claim')->assertOk()->assertJsonPath('data.task_id', $job)->json('data');
        $this->worker()->postJson(self::WORKER.'/claim')->assertOk()->assertJsonPath('data', null);

        $this->mock(OpenRouterGateway::class, fn ($gateway) => $gateway->shouldReceive('extract')
            ->once()->with([
                'excerpt' => 'Fixture notice', 'source_title' => 'Fixture notice',
                'source_url' => 'https://www.freejobalert.com/example/', 'links' => [],
            ])->andReturn([
                'status' => 'success', 'model' => 'openrouter/free', 'payload' => ['title' => 'Fixture notice'],
            ]));
        $path = self::WORKER.'/tasks/'.$job.'/complete';
        $this->worker()->postJson($path, ['lease_token' => str_repeat('a', 64), 'text' => 'Fixture notice'])->assertConflict();
        $payload = ['lease_token' => $claim['lease_token'], 'text' => 'Fixture notice'];
        $this->worker()->postJson($path, $payload)->assertOk()->assertJsonPath('data.status', 'success');
        $this->worker()->postJson($path, $payload)->assertOk()->assertJsonPath('data.status', 'success');
        $this->assertDatabaseCount('extraction_attempts', 1);
        $this->assertDatabaseCount('extracted_records', 1);
        $this->assertDatabaseHas('extracted_records', ['status' => 'unverified']);
        $this->assertDatabaseCount('verification_decisions', 0);
        $this->assertDatabaseCount('recruitments', 0);
        $this->getJson(self::ADMIN)->assertOk()->assertJsonPath('data.0.proposal.title', 'Fixture notice');
    }

    public function test_policy_changes_prevent_active_leases_from_using_extraction(): void
    {
        $item = $this->discovery();
        $this->asAdmin();
        config(['openrouter.detail_sources' => []]);
        $this->postJson(self::ADMIN.'/queue', ['discovered_item_id' => $item])->assertUnprocessable();
        config(['openrouter.detail_sources' => ['freejobalert']]);
        $this->postJson(self::ADMIN.'/queue', ['discovered_item_id' => $item])->assertSuccessful();
        $claim = $this->worker()->postJson(self::WORKER.'/claim')->assertOk()->json('data');
        config(['openrouter.detail_sources' => []]);
        $this->worker()->postJson(self::WORKER.'/tasks/'.$claim['task_id'].'/complete', [
            'lease_token' => $claim['lease_token'], 'text' => 'Fixture notice',
        ])->assertConflict();
        $this->assertDatabaseCount('extracted_records', 0);
        Http::assertNothingSent();
    }

    public function test_rate_limit_wait_and_manual_requeue_preserve_attempt_history(): void
    {
        $item = $this->discovery();
        $this->asAdmin();
        $job = $this->postJson(self::ADMIN.'/queue', ['discovered_item_id' => $item])->assertSuccessful()->json('data.id');
        DB::table('openrouter_keys')->update(['enabled' => false]);
        $this->worker()->postJson(self::WORKER.'/claim')->assertOk()->assertJsonPath('data', null);
        $this->assertDatabaseHas('extraction_jobs', ['id' => $job, 'status' => 'pending', 'attempts' => 0]);
        DB::table('openrouter_keys')->update(['enabled' => true]);
        $gateway = $this->mock(OpenRouterGateway::class);
        $gateway->shouldReceive('cooldownRemaining')->andReturn(240, 0);
        $this->worker()->postJson(self::WORKER.'/claim')->assertOk()->assertJsonPath('data', null);
        $gateway->shouldReceive('extract')->twice()->andReturn(
            ['status' => 'retry', 'error' => 'free_rate_limited', 'retry_after' => 600],
            ['status' => 'failed', 'error' => 'invalid_output'],
        );
        $claim = $this->worker()->postJson(self::WORKER.'/claim')->assertOk()->json('data');
        $path = self::WORKER.'/tasks/'.$job.'/complete';
        $this->worker()->postJson($path, ['lease_token' => $claim['lease_token'], 'text' => 'Fixture notice'])
            ->assertOk()->assertJsonPath('data.status', 'pending');
        $this->worker()->postJson(self::WORKER.'/claim')->assertOk()->assertJsonPath('data', null);
        $this->travel(11)->minutes();
        $retry = $this->worker()->postJson(self::WORKER.'/claim')->assertOk()->json('data');
        $this->assertNotSame($claim['lease_token'], $retry['lease_token']);
        $this->worker()->postJson($path, ['lease_token' => $retry['lease_token'], 'text' => 'Fixture notice'])
            ->assertOk()->assertJsonPath('data.status', 'failed');
        $this->postJson(self::ADMIN.'/queue', ['discovered_item_id' => $item])->assertSuccessful()
            ->assertJsonPath('data.id', $job)->assertJsonPath('data.status', 'pending');
        $this->assertDatabaseCount('extraction_attempts', 2);
        $this->assertDatabaseCount('extracted_records', 0);
    }

    public function test_second_completion_observes_the_durable_provider_reservation(): void
    {
        $item = $this->discovery();
        $this->asAdmin();
        $job = $this->postJson(self::ADMIN.'/queue', ['discovered_item_id' => $item])->assertSuccessful()->json('data.id');
        $claim = $this->worker()->postJson(self::WORKER.'/claim')->assertOk()->json('data');
        $payload = ['lease_token' => $claim['lease_token'], 'text' => 'Fixture notice'];
        $gateway = $this->mock(OpenRouterGateway::class);
        $gateway->shouldReceive('extract')->once()->andReturnUsing(function () use ($job, $payload, $gateway) {
            $duplicate = app(ExtractionQueue::class)->complete($job, $payload, $gateway);
            $this->assertSame(['status' => 'processing'], $duplicate);

            return ['status' => 'success', 'model' => 'openrouter/free', 'payload' => ['title' => 'Fixture notice']];
        });

        $this->worker()->postJson(self::WORKER.'/tasks/'.$job.'/complete', $payload)
            ->assertOk()->assertJsonPath('data.status', 'success');
        $this->assertDatabaseCount('extracted_records', 1);
    }

    private function asAdmin(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);
        $user->roles()->attach(Role::where('slug', 'super-admin')->value('id'));
        $this->actingAs($user, 'web');
    }

    private function worker(): static
    {
        return $this->withToken(self::TOKEN);
    }

    private function discovery(): int
    {
        $source = DB::table('sources')->where('slug', 'freejobalert')->value('id');
        $endpoint = DB::table('source_endpoints')->where('source_id', $source)->value('id');
        $run = DB::table('crawl_runs')->insertGetId(['source_id' => $source, 'mode' => 'scheduled', 'status' => 'success']);
        $url = 'https://www.freejobalert.com/example/';
        $metadata = ['url' => $url, 'title' => 'Fixture notice', 'kind' => 'page'];
        $fingerprint = hash('sha256', json_encode($metadata));
        $item = DB::table('discovered_items')->insertGetId([
            'source_id' => $source, 'crawl_run_id' => $run, 'url' => $url, 'url_hash' => hash('sha256', $url),
            'content_fingerprint' => $fingerprint, 'discovered_at' => now(), 'discovery_kind' => 'page',
            'discovery_title' => 'Fixture notice',
        ]);
        DB::table('source_snapshots')->insert([
            'discovered_item_id' => $item, 'content_fingerprint' => $fingerprint,
            'discovery_metadata' => json_encode($metadata), 'captured_at' => now(),
        ]);
        DB::table('discovered_item_endpoints')->insert(['discovered_item_id' => $item, 'source_endpoint_id' => $endpoint]);

        return $item;
    }
}
