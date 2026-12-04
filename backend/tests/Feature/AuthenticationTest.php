<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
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
        Notification::fake();
    }

    public function test_student_registration_cannot_assign_admin_role(): void
    {
        $student = Role::create(['name' => 'Student', 'slug' => 'student']);
        Role::create(['name' => 'Admin', 'slug' => 'admin']);

        $password = 'A private test passphrase';
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Test Student',
            'email' => 'STUDENT@example.test',
            'password' => $password,
            'password_confirmation' => $password,
            'accept_terms' => true,
            'role' => 'admin',
        ])->assertCreated();

        $user = User::where('email', 'student@example.test')->firstOrFail();
        $this->assertSame([$student->id], $user->roles()->pluck('roles.id')->all());
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->postJson('/api/v1/auth/admin/login', ['email' => $user->email, 'password' => $password])->assertUnprocessable();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => $password])
            ->assertOk()->assertJsonPath('data.admin_access', false);
    }

    public function test_password_reset_token_is_consumed_and_unknown_email_gets_same_response(): void
    {
        $user = User::factory()->create();
        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk()->json();
        Notification::assertSentTo($user, ResetPassword::class);
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'unknown@example.test'])
            ->assertOk()->assertExactJson($known);

        $payload = [
            'email' => $user->email,
            'token' => Password::createToken($user),
            'password' => 'A different private passphrase',
            'password_confirmation' => 'A different private passphrase',
        ];
        $this->postJson('/api/v1/auth/reset-password', $payload)->assertOk();
        $this->postJson('/api/v1/auth/reset-password', $payload)->assertUnprocessable();
    }

    public function test_logging_out_other_devices_clears_database_session_rows(): void
    {
        config(['session.driver' => 'database']);
        $password = 'A private test passphrase';
        $user = User::factory()->create(['account_status' => 'active', 'password' => $password]);
        DB::table('sessions')->insert([
            'id' => 'test-other-device',
            'user_id' => $user->id,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($user, 'web')->postJson('/api/v1/auth/logout-other-devices', ['current_password' => $password])
            ->assertOk();

        $this->assertDatabaseMissing('sessions', ['id' => 'test-other-device']);
    }
}
