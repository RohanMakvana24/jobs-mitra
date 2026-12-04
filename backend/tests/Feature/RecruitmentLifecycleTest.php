<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RecruitmentLifecycleTest extends TestCase
{
    public function test_manual_publication_preserves_identity_and_hides_drafts(): void
    {
        config([
            'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array', 'cache.limiter' => 'array',
        ]);
        Artisan::call('migrate');
        $this->seed(MasterDataSeeder::class);
        $api = '/api/v1/admin/recruitments';
        $this->getJson($api)->assertUnauthorized();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'super-admin')->value('id'));
        $this->actingAs($admin->fresh(), 'web');
        $data = [
            'title' => 'Fictional recruitment', 'title_gu' => 'કાલ્પનિક ભરતી',
            'organization_id' => DB::table('organizations')->value('id'),
            'recruitment_year' => 2026, 'advertisement_number' => 'QA/2026/07',
        ];
        $draft = $this->postJson($api, $data)->assertCreated()->json('data');
        $this->postJson($api, $data)->assertOk()->assertJsonPath('data.decision', 'SKIP');
        $this->getJson('/api/v1/recruitments/'.$draft['slug'])->assertNotFound();
        $path = $api.'/'.$draft['public_id'];
        $this->patchJson($path, ['title' => 'Fictional amended title'])->assertOk()->assertJsonPath('data.slug', $draft['slug']);
        $this->postJson($path.'/publish')->assertUnprocessable();
        $this->postJson($path.'/posts', ['title' => 'Fictional Officer'])->assertCreated()
            ->assertJsonPath('data.advertised_vacancies', null);
        $date = $this->postJson($path.'/dates', ['title' => 'Application', 'event_type' => 'application', 'start_date' => '2026-12-05'])->assertCreated()
            ->assertJsonPath('data.precision', 'date')->json('data.id');
        $this->patchJson($path.'/dates/'.$date, ['start_date' => '2026-12-06', 'reason' => 'Fixture correction'])->assertOk();
        $this->assertDatabaseHas('recruitment_date_revisions', ['recruitment_important_date_id' => $date, 'old_start_date' => '2026-12-05']);
        $this->postJson($path.'/submit-review')->assertOk();
        $this->postJson($path.'/verify', ['evidence_url' => 'https://example.org/notice'])->assertOk();
        $this->postJson($path.'/approve')->assertOk();
        $this->postJson($path.'/publish')->assertOk();
        $update = $this->postJson($path.'/updates', ['title' => 'Fictional update', 'update_type' => 'corrigendum'])
            ->assertCreated()->json('data.id');
        $public = '/api/v1/recruitments/'.$draft['slug'];
        $this->getJson($public.'/updates')->assertOk()->assertJsonCount(0, 'data');
        $this->postJson($path.'/updates/'.$update.'/publish', ['evidence_url' => 'https://example.org/update'])
            ->assertOk()->assertJsonPath('data.publication_status', 'published');
        $this->getJson($public.'/updates')->assertOk()->assertJsonPath('data.0.title', 'Fictional update');
        $this->postJson($path.'/archive')->assertOk();
        $this->getJson('/api/v1/recruitments/'.$draft['slug'])->assertOk()
            ->assertJsonPath('data.public_id', $draft['public_id'])
            ->assertJsonPath('data.total_advertised_vacancies', null);
        $this->postJson($path.'/change-slug', ['slug' => 'fictional-new-url'])->assertOk();
        $this->getJson('/api/v1/recruitments/'.$draft['slug'])->assertStatus(301);
        $this->getJson('/api/v1/recruitments/fictional-new-url')->assertOk()->assertJsonPath('data.public_id', $draft['public_id']);
        $this->assertDatabaseHas('outbox_events', ['event_type' => 'recruitment.publish']);
        $this->assertDatabaseHas('recruitment_revisions', ['field_name' => 'title']);
    }
}
