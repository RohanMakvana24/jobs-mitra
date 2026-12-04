<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CrawlAdminTest extends TestCase
{
    public function test_crawl_inspection_uses_actual_counts_and_hides_internal_details(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.limiter' => 'array',
            'session.driver' => 'array',
        ]);
        Artisan::call('migrate');
        $this->seed(MasterDataSeeder::class);
        $path = '/api/v1/admin/crawler';
        $this->getJson($path.'/runs')->assertUnauthorized();

        $source = DB::table('sources')->value('id');
        $run = DB::table('crawl_runs')->insertGetId([
            'source_id' => $source, 'mode' => 'manual', 'status' => 'failed', 'items_discovered' => 2,
        ]);
        $task = DB::table('crawl_tasks')->insertGetId([
            'crawl_run_id' => $run, 'status' => 'failed', 'attempts' => 2,
        ]);
        DB::table('crawl_errors')->insert([
            'crawl_task_id' => $task, 'error_code' => 'timeout',
            'safe_message' => 'Do not expose internal payload.', 'occurred_at' => now(),
        ]);

        $student = User::factory()->create(['account_status' => 'active']);
        $this->actingAs($student, 'web')->getJson($path.'/runs')->assertForbidden();
        $admin = User::factory()->create(['account_status' => 'active']);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->value('id'));
        $this->actingAs($admin, 'web');

        DB::table('crawl_runs')->insert(['source_id' => $source, 'mode' => 'manual', 'status' => 'success']);
        $this->getJson($path.'/overview')->assertOk()
            ->assertJsonPath('data.failed_tasks', 1)->assertJsonPath('data.success_percentage', 50);
        $this->getJson($path.'/runs?q=NoMatchingSource')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson($path.'/runs?status=failed')->assertOk()
            ->assertJsonPath('data.0.id', $run)->assertJsonPath('data.0.items_discovered', 2);
        $this->getJson($path.'/runs/'.$run)->assertOk()->assertJsonPath('data.failed_requests', 1);
        $this->getJson($path.'/tasks?run='.$run)->assertOk()->assertJsonPath('data.0.attempts', 2);
        $this->getJson($path.'/errors?run='.$run)->assertOk()
            ->assertJsonPath('data.0.error_code', 'timeout')->assertJsonMissingPath('data.0.safe_message');
        $this->getJson($path.'/runs?per_page=501')->assertUnprocessable();
        $this->getJson($path.'/runs/9999')->assertNotFound();
    }
}
