<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SourceDiscoveryTest extends TestCase
{
    public function test_capture_is_private_deduplicated_and_separate_from_crawl_runs(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array', 'cache.limiter' => 'array']);
        Artisan::call('migrate');
        $this->seed(MasterDataSeeder::class);
        $source = DB::table('sources')->insertGetId([
            'slug' => 'ojas', 'name' => 'OJAS', 'base_url' => 'https://ojas.gujarat.gov.in/',
            'source_type' => 'official', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $path = "/api/v1/admin/sources/$source/discoveries";
        $this->getJson($path)->assertUnauthorized();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'super-admin')->value('id'));
        $this->actingAs($admin->fresh(), 'web');
        $input = ['department' => 'Fixture Department', 'html' => '
            <table><tr><th>Advt No</th><th>Title</th><th>ENDS ON</th><th>Fees</th></tr>
            <tr><td>QA/01</td><td>કાલ્પનિક જાહેરાત</td><td>05/12/2026</td><td>300</td></tr></table>'];
        $this->postJson($path, $input)->assertOk()->assertJsonPath('data.changed', 1);
        $this->postJson($path, $input)->assertOk()->assertJsonPath('data.changed', 0);
        $this->getJson($path)->assertOk()->assertJsonPath('data.0.title', 'કાલ્પનિક જાહેરાત')
            ->assertJsonPath('data.0.fees', '300');
        $this->assertDatabaseCount('crawl_runs', 0);
        $this->assertDatabaseCount('recruitments', 0);
    }
}
