<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    public function test_dashboard_requires_a_verified_active_admin(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array',
            'cache.limiter' => 'array',
        ]);
        Artisan::call('migrate');
        $this->seed(MasterDataSeeder::class);

        $this->get('/api/v1/admin/dashboard')->assertUnauthorized();
        $user = User::factory()->create(['account_status' => 'active']);
        $user->roles()->attach(Role::where('slug', 'student')->value('id'));
        $this->actingAs($user, 'web')->getJson('/api/v1/admin/dashboard')->assertForbidden();

        $user->roles()->sync([Role::where('slug', 'admin')->value('id')]);
        $this->getJson('/api/v1/admin/dashboard?from=2026-01-01&to=2026-12-31')
            ->assertOk()
            ->assertJsonPath('data.vacancies.known_total', null)
            ->assertJsonPath('data.metrics.0.value', 0);
        $organization = DB::table('organizations')->value('id');
        foreach (['2025-12-31 18:29:59', '2025-12-31 18:30:00'] as $index => $timestamp) {
            DB::table('recruitments')->insert([
                'public_id' => Str::ulid()->toBase32(),
                'slug' => 'fixture-'.$index,
                'title' => 'Fictional recruitment',
                'organization_id' => $organization,
                'recruitment_year' => 2026,
                'created_at' => $timestamp,
                'total_advertised_vacancies' => $index === 1 ? 12 : null,
            ]);
        }
        $this->getJson('/api/v1/admin/dashboard?from=2026-01-01&to=2026-01-01')
            ->assertOk()
            ->assertJsonPath('data.metrics.0.value', 1)
            ->assertJsonPath('data.metrics.0.previous', 1)
            ->assertJsonPath('data.vacancies.known_total', 12)
            ->assertJsonPath('data.monthly.0.count', 1);
        $this->getJson('/api/v1/admin/dashboard?from=2026-02-01&to=2026-01-01')
            ->assertUnprocessable();
    }
}
