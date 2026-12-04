<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\SourceDiagnostics\ConnectivityProbe;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SourceDiagnosticsTest extends TestCase
{
    public function test_only_current_nonexpired_approval_allows_a_diagnostic(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.limiter' => 'array',
            'session.driver' => 'array',
        ]);
        Artisan::call('migrate');
        $this->seed(MasterDataSeeder::class);

        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'super-admin')->value('id'));
        $this->actingAs($admin->fresh(), 'web');
        $source = DB::table('sources')->insertGetId([
            'name' => 'Fixture', 'slug' => 'diagnostics-fixture', 'source_type' => 'official',
            'base_url' => 'https://example.org/', 'config_version' => 1,
        ]);
        DB::table('source_crawl_configs')->insert(['source_id' => $source, 'allowed_domains' => '["example.org"]']);
        $this->mock(ConnectivityProbe::class)->shouldReceive('check')->once()->with('https://example.org/', ['example.org'])
            ->andReturn(['status_code' => 200, 'content_type' => 'text/html', 'elapsed_ms' => 5, 'redirects' => 0, 'https' => true]);
        $path = "/api/v1/admin/sources/$source/test-connectivity";

        $this->postJson($path)->assertForbidden();
        $review = DB::table('source_permission_reviews')->insertGetId([
            'source_id' => $source, 'config_version' => 1, 'status' => 'approved', 'diagnostic_access' => true,
            'robots_status' => 'reviewed', 'terms_status' => 'reviewed', 'next_review_date' => now()->subDay()->toDateString(),
        ]);
        $this->postJson($path)->assertForbidden();
        DB::table('source_permission_reviews')->where('id', $review)->update(['next_review_date' => now()->addDay()->toDateString()]);
        $this->postJson($path)->assertOk()->assertJsonPath('data.status_code', 200);
        $this->assertDatabaseHas('source_sync_states', ['source_id' => $source, 'last_connectivity_status' => 'reachable']);
        DB::table('sources')->where('id', $source)->update(['config_version' => 2]);
        $this->postJson($path)->assertForbidden();
    }
}
