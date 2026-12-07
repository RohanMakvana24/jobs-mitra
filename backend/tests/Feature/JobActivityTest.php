<?php

namespace Tests\Feature;

use App\Models\Recruitment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class JobActivityTest extends TestCase
{
    public function test_deduplicated_signals_decay_and_private_notices_stay_hidden(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array', 'cache.limiter' => 'array']);
        Artisan::call('migrate');
        $this->seed(MasterDataSeeder::class);
        $this->freezeTime();
        $settings = '/api/v1/admin/trending/settings';
        $api = '/api/v1/job-activity/';
        $recent = $this->recruitment('recent');
        $older = $this->recruitment('older');
        $hidden = $this->recruitment('hidden', 'unverified');
        $noEvidence = $this->recruitment('unannounced');
        $noEvidence->update(['official_notification_url' => null]);
        $this->getJson($settings)->assertUnauthorized();
        $this->withHeader('User-Agent', 'Fixture browser')->postJson($api.'recent/events', ['event' => 'view'])->assertNoContent();
        $this->postJson($api.'recent/events', ['event' => 'view'])->assertNoContent();
        $this->withHeader('User-Agent', 'FixtureBot')->postJson($api.'recent/events', ['event' => 'view'])->assertNoContent();
        $this->postJson($api.'hidden/events', ['event' => 'view'])->assertNotFound();
        $this->assertDatabaseCount('analytics_events', 1);
        foreach ([$older, $hidden] as $record) {
            DB::table('analytics_events')->insert(['recruitment_id' => $record->id, 'event_type' => 'view',
                'dedupe_hash' => str_repeat('a', 64), 'occurred_at' => now()->subDays(5)]);
        }
        DB::table('recruitment_updates')->insert([
            ['recruitment_id' => $recent->id, 'title' => 'Verified fixture update', 'update_type' => 'syllabus',
                'publication_status' => 'published', 'verification_status' => 'verified', 'published_at' => now()],
            ['recruitment_id' => $hidden->id, 'title' => 'Hidden fixture update', 'update_type' => 'syllabus',
                'publication_status' => 'published', 'verification_status' => 'verified', 'published_at' => now()],
            ['recruitment_id' => $older->id, 'title' => 'Unverified fixture update', 'update_type' => 'syllabus',
                'publication_status' => 'published', 'verification_status' => 'unverified', 'published_at' => now()],
        ]);
        $this->getJson($api.'updates')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'recent');
        $this->getJson('/api/v1/recruitments/upcoming')->assertOk()->assertJsonCount(2, 'data');

        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'super-admin')->value('id'));
        $this->actingAs($admin->fresh(), 'web');
        $this->patchJson($settings, ['window_days' => 7, 'weights' => [
            'view' => 10, 'apply_click' => 0, 'watchlist' => 0, 'verified_update' => 0, 'freshness' => 0,
        ]])->assertOk();
        $ranking = $this->getJson($api.'trending')->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.slug', 'recent')->assertJsonPath('data.1.slug', 'older')->json('data');
        $this->assertEquals(10, $ranking[0]['score']);
        $this->assertEquals(5, $ranking[1]['score']);
    }

    private function recruitment(string $slug, string $verification = 'verified'): Recruitment
    {
        return Recruitment::create(['title' => 'Fixture '.$slug, 'slug' => $slug,
            'organization_id' => DB::table('organizations')->value('id'), 'recruitment_year' => 2026,
            'publication_status' => 'published', 'verification_status' => $verification,
            'first_published_at' => now()->subDays(10),
            'official_notification_url' => 'https://example.gov.in/notice',
            'application_start_date' => now('Asia/Kolkata')->addDays(2)->toDateString()]);
    }
}
