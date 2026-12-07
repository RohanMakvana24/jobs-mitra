<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Role;
use App\Models\User;
use App\Support\AdminPrivileges;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function register(Request $request): JsonResponse
    {
        $request->merge(['email' => is_string($request->email) ? strtolower(trim($request->email)) : null]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::min(12)],
            'accept_terms' => ['accepted'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create(collect($data)->only(['name', 'email', 'password'])->all());
            $user->roles()->attach(Role::where('slug', 'student')->firstOrFail()->id);
            $user->studentProfile()->create([]);

            return $user;
        });

        event(new Registered($user));
        $this->audit('auth.registered', $user);

        return response()->json(['success' => true, 'message' => 'Check your email to verify your account.'], 201);
    }

    public function login(Request $request): JsonResponse
    {
        return $this->authenticate($request, false);
    }

    public function adminLogin(Request $request): JsonResponse
    {
        return $this->authenticate($request, true);
    }

    private function authenticate(Request $request, bool $admin): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:72'],
            'remember' => ['sometimes', 'boolean'],
        ]);
        $credentials = ['email' => strtolower(trim($data['email'])), 'password' => $data['password'], 'account_status' => 'active'];

        $eligible = fn (User $user) => $admin ? $user->canAccessAdmin() : $user->roles()->where('slug', 'student')->exists();
        if (! Auth::guard('web')->attemptWhen($credentials, $eligible, ! $admin && ($data['remember'] ?? false))) {
            $this->audit($admin ? 'auth.admin_login_failed' : 'auth.login_failed');
            throw ValidationException::withMessages(['email' => ['The credentials could not be accepted.']]);
        }

        $request->session()->regenerate();
        $request->session()->put('password_hash_web', $request->user()->getAuthPassword());
        $request->session()->put('auth_session_version', (int) $request->user()->auth_session_version);
        $request->user()->forceFill(['last_login_at' => now()])->save();
        $this->audit($admin ? 'auth.admin_login' : 'auth.login', $request->user());

        return $this->me($request);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->account_status === 'active', 403);

        return response()->json(['success' => true, 'data' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified' => $user->hasVerifiedEmail(),
            'admin_access' => $user->canAccessAdmin(),
            'super_admin' => AdminPrivileges::superAdmin($user),
        ]])->header('Cache-Control', 'no-store');
    }

    public function permissions(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->account_status === 'active', 403);
        $permissions = $user->roles()->with('permissions')->get()
            ->flatMap(fn (Role $role) => $role->permissions->pluck('slug'))->unique()->values();

        return response()->json(['success' => true, 'data' => $permissions])->header('Cache-Control', 'no-store');
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:254']]);
        PasswordBroker::sendResetLink(['email' => strtolower(trim($data['email'])), 'account_status' => 'active']);

        return response()->json(['success' => true, 'message' => 'If an account exists for this email address, reset instructions will be sent.']);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'token' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::min(12)],
        ]);
        $data['email'] = strtolower(trim($data['email']));
        $status = PasswordBroker::reset($data + ['account_status' => 'active'], function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
            $this->audit('auth.password_reset', $user);
        });
        if ($status !== PasswordBroker::PASSWORD_RESET) {
            throw ValidationException::withMessages(['token' => ['This reset link is invalid or expired.']]);
        }

        return response()->json(['success' => true]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::min(12), 'different:current_password'],
        ]);
        $user = $request->user();
        abort_unless($user->account_status === 'active', 403);
        $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        event(new PasswordReset($user));
        $this->audit('auth.password_changed', $user);

        return $this->logout($request);
    }

    public function logoutOtherDevices(Request $request): JsonResponse
    {
        $data = $request->validate(['current_password' => ['required', 'current_password:web']]);
        $user = $request->user();
        abort_unless($user->account_status === 'active', 403);
        Auth::guard('web')->logoutOtherDevices($data['current_password']);
        $user->forceFill(['remember_token' => Str::random(60)])->save();
        $this->forgetDatabaseSessions($user, $request->session()->getId());
        $request->session()->regenerate(true);

        return response()->json(['success' => true]);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $data = $request->validate(['current_password' => ['required', 'current_password:web']]);
        Auth::guard('web')->logoutOtherDevices($data['current_password']);
        $this->forgetDatabaseSessions($request->user());

        return $this->logout($request);
    }

    public function sessions(Request $request): JsonResponse
    {
        abort_unless($request->user()->account_status === 'active', 403);
        $current = $request->session()->getId();
        $supported = config('session.driver') === 'database';
        $sessions = $supported ? $this->sessionRows($request)->orderByDesc('last_activity')->get()
            ->map(fn ($session) => [
                'id' => $this->sessionReference($session->id),
                'device' => Str::limit($session->user_agent ?: 'Unknown device', 160),
                'last_activity' => $session->last_activity,
                'current' => $session->id === $current,
            ]) : [];

        return response()->json(['success' => true, 'data' => ['supported' => $supported, 'sessions' => $sessions]])
            ->header('Cache-Control', 'no-store');
    }

    public function revokeSession(Request $request, string $session): JsonResponse
    {
        abort_unless($request->user()->account_status === 'active', 403);
        abort_unless(config('session.driver') === 'database', 404);
        $match = $this->sessionRows($request)->get(['id'])->first(
            fn ($row) => hash_equals($this->sessionReference($row->id), $session)
        );
        abort_if(! $match || $match->id === $request->session()->getId(), 404);
        $this->sessionRows($request)->where('id', $match->id)->delete();

        return response()->json(['success' => true]);
    }

    private function forgetDatabaseSessions(User $user, ?string $except = null): void
    {
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))
                ->where('user_id', $user->id)
                ->when($except !== null, fn (Builder $query) => $query->where('id', '!=', $except))
                ->delete();
        }
    }

    private function sessionRows(Request $request): Builder
    {
        return DB::connection(config('session.connection'))->table(config('session.table'))
            ->where('user_id', $request->user()->id)
            ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->timestamp);
    }

    private function sessionReference(string $id): string
    {
        return hash_hmac('sha256', $id, config('app.key'));
    }

    public function resend(Request $request): JsonResponse
    {
        abort_unless($request->user()->account_status === 'active', 403);
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return response()->json(['success' => true]);
    }

    public function verify(string $id, string $hash): JsonResponse
    {
        $user = User::findOrFail($id);
        abort_unless($user->account_status === 'active' && hash_equals(sha1($user->getEmailForVerification()), $hash), 403);
        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return response()->json(['success' => true]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->audit('auth.logout', $request->user());
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['success' => true]);
    }

    private function audit(string $action, ?User $user = null): void
    {
        DB::table('audit_logs')->insert([
            'action' => $action,
            'entity_type' => 'user',
            'actor_id' => $user?->id,
            'entity_id' => $user?->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
