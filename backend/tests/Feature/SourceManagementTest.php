<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SourceManagementTest extends TestCase
{
    private const API = '/api/v1/admin/sources';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.limiter' => 'array',
            'session.driver' => 'array',
        ]);
        Artisan::call('migrate');
    }

    public function test_drafts_are_disabled_and_phase_eight_execution_is_rejected(): void
    {
        $this->actingAs($this->account(true));
        $body = $this->draft();
        $id = $this->postJson(self::API, $body)
            ->assertCreated()->assertJsonPath('data.is_enabled', false)
            ->assertJsonPath('data.config_version', 1)->json('data.id');
        $this->postJson(self::API.'/'.$id.'/activate', ['reason' => 'Test the activation gate', 'confirm' => true])
            ->assertUnprocessable();
        $this->postJson(self::API.'/'.$id.'/permission-review', [
            'config_version' => 1,
            'status' => 'approved',
            'ownership_verified' => true,
            'ownership_evidence' => 'Fixture evidence',
            'robots_status' => 'reviewed',
            'terms_status' => 'reviewed',
            'minimum_interval_minutes' => 30,
            'next_review_date' => now()->addMonth()->toDateString(),
        ])->assertCreated();
        $this->postJson(self::API.'/'.$id.'/activate', ['reason' => 'Test the planned adapter gate', 'confirm' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('adapter');
        $this->assertDatabaseHas('sources', ['id' => $id, 'is_enabled' => false]);
    }

    public function test_endpoint_ownership_deduplication_and_revision_restoration(): void
    {
        $this->actingAs($this->account(true));
        $first = $this->postJson(self::API, $this->draft())->assertCreated()->json('data');
        $second = $this->postJson(self::API, array_replace($this->draft(), [
            'slug' => 'alternative-discovery',
            'source_type' => 'unofficial',
            'endpoints' => [],
        ]))->assertCreated()->json('data');
        $endpoint = $first['endpoints'][0];
        $this->putJson(self::API.'/'.$second['id'].'/endpoints/'.$endpoint['id'], [
            'name' => 'Fixture changed',
        ])->assertNotFound();
        $this->postJson(self::API.'/'.$first['id'].'/endpoints', array_replace($this->draft()['endpoints'][0], [
            'url' => 'HTTPS://EXAMPLE.ORG:443/jobs#notice',
        ]))->assertUnprocessable()->assertJsonValidationErrors('url');
        $this->postJson(self::API.'/'.$first['id'].'/endpoints', array_replace($this->draft()['endpoints'][0], [
            'url' => 'https://example.org/results',
        ]))->assertCreated();
        $this->putJson(self::API.'/'.$first['id'], ['description' => 'Fictional updated source'])
            ->assertOk()->assertJsonPath('data.config_version', 3);
        $revisions = $this->getJson(self::API.'/'.$first['id'].'/revisions')->assertOk()->json('data');
        $initial = collect($revisions)->firstWhere('version', 1);
        $this->postJson(self::API.'/'.$first['id'].'/restore-revision', [
            'revision_id' => $initial['id'],
            'reason' => 'Restore original fixture',
        ])->assertOk()->assertJsonPath('data.config_version', 4)
            ->assertJsonPath('data.description', null);
        $this->assertDatabaseCount('source_endpoints', 2);
        $this->assertDatabaseHas('audit_logs', ['entity_id' => $first['id'], 'action' => 'admin.source.restored']);
    }

    public function test_draft_validation_rejects_unsupported_adapter_unsafe_url_and_invalid_schedule(): void
    {
        $this->actingAs($this->account(true));
        $body = $this->draft();
        $body['base_url'] = 'http://127.0.0.1/internal';
        $body['config']['adapter'] = 'run_python_code';
        $body['config']['interval_minutes'] = 2;
        $this->postJson(self::API, $body)->assertUnprocessable()
            ->assertJsonValidationErrors(['base_url', 'config.adapter', 'config.interval_minutes']);
        $body = $this->draft();
        $body['config']['parser']['code'] = 'exec()';
        $this->postJson(self::API, $body)->assertUnprocessable();
        $this->assertDatabaseCount('sources', 0);
    }

    public function test_anonymous_students_and_unprivileged_admins_cannot_manage_sources(): void
    {
        $this->getJson(self::API)->assertUnauthorized();
        $this->actingAs($this->account(false, false), 'web')->getJson(self::API)->assertForbidden();
        $this->actingAs($this->account(false), 'web');
        $this->postJson(self::API.'/100/activate', ['confirm' => true])->assertForbidden();
        $this->postJson(self::API.'/100/permission-review')->assertForbidden();
    }

    public function test_review_expires_and_configuration_edits_require_fresh_approval(): void
    {
        $this->actingAs($this->account(true));
        $source = $this->postJson(self::API, $this->draft())->assertCreated()->json('data');
        $path = self::API.'/'.$source['id'];
        $this->postJson($path.'/permission-review', [
            'config_version' => $source['config_version'],
            'status' => 'approved_with_restrictions',
            'ownership_verified' => true,
            'ownership_evidence' => 'Reviewed fixture website classification',
            'robots_status' => 'restricted',
            'terms_status' => 'reviewed',
            'minimum_interval_minutes' => 30,
            'allowed_endpoint_ids' => [$source['endpoints'][0]['id']],
            'next_review_date' => now('Asia/Kolkata')->toDateString(),
            'diagnostic_access' => true,
        ])->assertCreated();
        $this->getJson($path)->assertOk()->assertJsonPath('data.permission_status', 'approved_with_restrictions');
        $this->getJson(self::API.'?permission_status=approved_with_restrictions')->assertOk()->assertJsonCount(1, 'data');

        $this->travel(2)->days();
        $this->getJson($path)->assertOk()->assertJsonPath('data.permission_status', 'review_expired');
        $this->getJson(self::API.'?permission_status=review_expired')->assertOk()
            ->assertJsonPath('data.0.permission_status', 'review_expired');
        $this->getJson(self::API.'/overview')->assertOk()->assertJsonPath('data.awaiting_review', 1);
        $this->postJson($path.'/validate-draft', ['name' => 'Fictional edited source', 'slug' => $source['slug']])
            ->assertOk()->assertJsonPath('data.valid', true);
        $this->putJson($path, ['config' => ['schedule_mode' => 'manual']])
            ->assertOk()->assertJsonPath('data.permission_status', 'pending_review')
            ->assertJsonPath('data.planned_next_run_at', null);
        $this->postJson($path.'/permission-review', [
            'config_version' => $source['config_version'], 'status' => 'pending_review',
            'ownership_verified' => false, 'robots_status' => 'unreviewed', 'terms_status' => 'unreviewed',
        ])->assertUnprocessable()->assertJsonValidationErrors('config_version');
        $this->getJson($path.'/permissions')->assertOk()->assertJsonCount(1, 'data');
    }

    private function account(bool $manageSources, bool $admin = true): User
    {
        $role = Role::create(['name' => fake()->unique()->word(), 'slug' => fake()->unique()->lexify('role-????????')]);
        $permissions = $admin ? ['admin.access'] : [];
        if ($manageSources) {
            $permissions = [...$permissions, 'sources.view', 'sources.create', 'sources.update', 'sources.configure',
                'sources.validate', 'sources.review-permissions', 'sources.activate', 'sources.pause',
                'sources.disable', 'sources.view-history', 'sources.restore-config'];
        }
        foreach ($permissions as $permission) {
            DB::table('permissions')->insertOrIgnore(['slug' => $permission, 'name' => $permission]);
            $role->permissions()->attach(DB::table('permissions')->where('slug', $permission)->value('id'));
        }
        $user = User::factory()->create();
        $user->roles()->attach($role->id);

        return $user->fresh();
    }

    private function draft(): array
    {
        return [
            'name' => 'Fictional source',
            'slug' => 'fictional-source',
            'base_url' => 'https://example.org/',
            'source_type' => 'official',
            'config' => [
                'adapter' => 'html_listing',
                'allowed_domains' => ['example.org'],
                'parser' => ['listing' => ['item_selector' => 'article', 'title_selector' => 'h3', 'link_selector' => 'a']],
            ],
            'endpoints' => [
                ['name' => 'Recruitments', 'url' => 'https://example.org/jobs', 'endpoint_type' => 'latest_recruitment'],
            ],
        ];
    }
}
