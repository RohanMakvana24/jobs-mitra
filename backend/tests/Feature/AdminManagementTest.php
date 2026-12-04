<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    private const API = '/api/v1/admin';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array',
            'cache.limiter' => 'array',
        ]);
        Artisan::call('migrate');
        $this->seed(MasterDataSeeder::class);
    }

    public function test_student_cannot_read_admin_records(): void
    {
        $this->actingAs($this->user('student'))
            ->getJson(self::API.'/students')->assertForbidden();
    }

    public function test_student_status_change_revokes_existing_sessions_and_audits_it(): void
    {
        $admin = $this->user('super-admin');
        $student = $this->user('student');
        $path = self::API.'/students/'.$student->id;
        $this->actingAs($admin)->getJson(self::API.'/students?q='.urlencode($student->email))
            ->assertOk()->assertJsonPath('meta.total', 1);
        $this->patchJson($path.'/status', ['status' => 'suspended'])
            ->assertOk()->assertJsonPath('data.account_status', 'suspended');
        $this->patchJson($path.'/status', ['status' => 'active'])->assertOk();
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'entity_id' => $student->id,
            'action' => 'admin.student.status_changed',
        ]);
        $this->actingAs($student->fresh(), 'web')->withSession(['auth_session_version' => 0])
            ->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_admin_can_invite_through_existing_password_setup_without_disclosing_password(): void
    {
        Notification::fake();
        $admin = $this->user('super-admin');
        $roleId = Role::where('slug', 'admin')->value('id');
        $this->actingAs($admin)->postJson(self::API.'/administrators', [
            'name' => 'Invited Admin', 'email' => 'invited@example.test', 'role_ids' => [$roleId],
        ])->assertCreated()->assertJsonMissingPath('data.password');

        $user = User::where('email', 'invited@example.test')->firstOrFail();
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, ResetPassword::class);
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->postJson(self::API.'/administrators/'.$user->id.'/invitation')
            ->assertOk()->assertJsonPath('data.verification_sent', true)
            ->assertJsonMissingPath('data.password');
        Notification::assertSentToTimes($user, VerifyEmail::class, 2);
    }

    public function test_super_admin_cannot_suspend_self_or_modify_built_in_role(): void
    {
        $admin = $this->user('super-admin');
        $roleId = Role::where('slug', 'super-admin')->value('id');

        $this->actingAs($admin)->patchJson(self::API.'/administrators/'.$admin->id.'/status', [
            'status' => 'disabled',
        ])->assertForbidden();
        $this->putJson(self::API.'/roles/'.$roleId.'/permissions', ['permission_ids' => []])->assertForbidden();
    }

    public function test_audit_discards_unknown_sensitive_payloads_and_settings_reject_unknown_keys(): void
    {
        $row = DB::table('audit_logs')->insertGetId([
            'action' => 'external.event',
            'entity_type' => 'user',
            'after_values' => json_encode(['password' => 'private secret', 'nested' => ['api_key' => 'private secret']]),
            'created_at' => now(),
        ]);
        $this->actingAs($this->user('super-admin'))
            ->getJson(self::API.'/audit-logs/'.$row)->assertOk()->assertJsonPath('data.after_values', null)
            ->assertDontSee('private secret');
        $this->patchJson(self::API.'/settings', [
            'section' => 'general',
            'values' => ['database_password' => 'private secret'],
        ])->assertUnprocessable();
    }

    public function test_role_permissions_persist_and_revocation_invalidates_affected_sessions(): void
    {
        $actor = $this->user('super-admin');
        $account = $this->user('admin');
        $access = DB::table('permissions')->where('slug', 'admin.access')->value('id');
        $audit = DB::table('permissions')->where('slug', 'admin.audit')->value('id');

        $id = $this->actingAs($actor)->postJson(self::API.'/roles', ['name' => 'Operations Reviewer', 'slug' => 'operations-reviewer'])
            ->assertCreated()->json('data.id');
        $this->getJson(self::API.'/roles/'.$id)->assertOk()->assertJsonPath('data.slug', 'operations-reviewer');
        $this->putJson(self::API.'/roles/'.$id.'/permissions', ['permission_ids' => [$access, $audit]])->assertOk();
        $this->putJson(self::API.'/administrators/'.$account->id.'/roles', ['role_ids' => [$id]])->assertOk();
        $this->putJson(self::API.'/roles/'.$id.'/permissions', ['permission_ids' => [$access]])->assertOk();
        $this->assertDatabaseHas('users', ['id' => $account->id, 'auth_session_version' => 2]);

        Auth::forgetGuards();
        $this->actingAs($account->fresh(), 'web')->withSession(['auth_session_version' => 1])
            ->getJson(self::API.'/audit-logs')->assertUnauthorized();
    }

    public function test_delegated_admin_cannot_assign_or_manage_super_admin(): void
    {
        $delegate = $this->user('admin');
        $super = $this->user('super-admin');
        $role = Role::create(['name' => 'Administrator Delegate', 'slug' => 'administrator-delegate']);
        $role->permissions()->attach(DB::table('permissions')->where('slug', 'admin.administrators')->value('id'));
        $delegate->roles()->attach($role->id);

        $this->actingAs($delegate)->getJson(self::API.'/administrators/assignable-roles')
            ->assertOk()->assertJsonMissing(['slug' => 'super-admin']);
        $this->patchJson(self::API.'/administrators/'.$super->id.'/status', ['status' => 'suspended'])->assertForbidden();
        $this->putJson(self::API.'/administrators/'.$this->user('admin')->id.'/roles', [
            'role_ids' => [Role::where('slug', 'super-admin')->value('id')],
        ])->assertForbidden();
    }

    public function test_search_and_settings_respect_permissions_and_constraints(): void
    {
        $student = $this->user('student');
        $admin = $this->user('admin');
        $super = $this->user('super-admin');

        $this->actingAs($admin)->getJson(self::API.'/search?q='.urlencode($student->email))
            ->assertOk()->assertJsonPath('data.0.type', 'students');
        $this->getJson(self::API.'/search?q='.urlencode($super->email))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson(self::API.'/settings')->assertForbidden();

        Auth::forgetGuards();
        $this->actingAs($super, 'web')->patchJson(self::API.'/settings', [
            'section' => 'general', 'values' => ['website_name' => 'JobsMitra Workspace', 'default_language' => 'gu'],
        ])->assertOk()->assertJsonPath('data.general.default_language', 'gu');
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $super->id, 'action' => 'admin.settings.updated']);
    }

    private function user(string $slug): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', $slug)->value('id'));

        return $user->fresh();
    }
}
