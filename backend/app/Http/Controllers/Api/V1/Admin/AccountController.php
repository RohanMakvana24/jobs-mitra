<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Requests\Admin\AccountListRequest;
use App\Http\Resources\Admin\AccountResource;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminAudit;
use App\Support\AdminPrivileges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AccountController extends ManagementController
{
    public function index(AccountListRequest $request): JsonResponse
    {
        $administrators = $request->route('accountType') === 'administrators';
        $filters = $request->validated();
        $users = $this->accounts($administrators)->with(['roles', 'studentProfile']);

        if (isset($filters['q'])) {
            $this->matchNameOrEmail($users, $filters['q']);
        }
        if (isset($filters['status'])) {
            $users->where('account_status', $filters['status']);
        }
        if (isset($filters['verified'])) {
            $users->whereNull('email_verified_at', 'and', (bool) $filters['verified']);
        }
        if ($administrators && isset($filters['role'])) {
            $users->whereHas('roles', fn (Builder $query) => $query->where('roles.slug', $filters['role']));
        }

        $page = $users->orderBy($filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc')
            ->orderByDesc('id')->paginate($filters['per_page'] ?? 20);
        $page->through(fn (User $user) => (new AccountResource($user))->resolve($request));

        return $this->paginated($page);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $administrators = $request->route('accountType') === 'administrators';
        $user = $this->accounts($administrators)->with(['roles', 'studentProfile'])->findOrFail($id);
        $payload = (new AccountResource($user))->resolve($request);
        if (! $administrators) {
            $payload += $this->studentDetails($user);
        }

        $payload['activity'] = AdminAudit::query()
            ->where(function ($query) use ($user) {
                $query->where('audit_logs.actor_id', $user->id)
                    ->orWhere(fn ($entity) => $entity->where('entity_type', 'user')->where('entity_id', $user->id));
            })
            ->where(function ($query) {
                $query->where('action', 'like', 'auth.%')->orWhere('action', 'like', 'admin.%');
            })
            ->latest('audit_logs.created_at')->orderByDesc('audit_logs.id')->limit(10)->get()->map(AdminAudit::normalize(...));

        return $this->result($payload);
    }

    public function status(Request $request, int $id): JsonResponse
    {
        $type = $request->route('accountType');
        $administrators = $type === 'administrators';
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended', 'disabled'])]]);

        $user = DB::transaction(function () use ($request, $type, $administrators, $id, $data) {
            AdminPrivileges::lock();
            $actor = AdminPrivileges::actor($request->user()->id, 'admin.'.$type);
            $user = $this->accounts($administrators)->with(['roles', 'studentProfile'])->lockForUpdate()->findOrFail($id);
            $before = $user->account_status;
            if ($before === $data['status']) {
                return $user;
            }

            abort_if($actor->is($user), 403, 'You cannot change your own account status.');
            if ($administrators) {
                AdminPrivileges::manageRoles($actor, $user->roles);
                if ($data['status'] !== 'active') {
                    $this->protectSuperAdmin($user);
                }
            }

            $user->account_status = $data['status'];
            $user->suspended_at = $data['status'] === 'suspended' ? now() : null;
            $user->suspension_reason = null;
            AdminPrivileges::revoke($user);

            AdminAudit::record($actor->id, $administrators ? 'admin.administrator.status_changed' : 'admin.student.status_changed',
                'user', $user->id, ['account_status' => $before], ['account_status' => $user->account_status]);

            return $user;
        }, 3);

        return $this->result((new AccountResource($user))->resolve($request));
    }

    public function invite(Request $request): JsonResponse
    {
        $request->merge(['email' => is_string($request->email) ? Str::lower(trim($request->email)) : null]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            ...$this->roleRules(),
        ]);

        $user = DB::transaction(function () use ($request, $data) {
            AdminPrivileges::lock();
            $actor = AdminPrivileges::actor($request->user()->id, 'admin.administrators');
            $roles = $this->assignableRoles($actor, $data['role_ids']);
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => Str::random(64)]);
            $user->roles()->attach($roles->modelKeys());
            AdminAudit::record($actor->id, 'admin.administrator.invited', 'user', $user->id, null, ['role_ids' => $roles->modelKeys()]);

            return $user->load(['roles', 'studentProfile']);
        }, 3);

        return $this->deliverInvitation($request, $user, 201);
    }

    public function resendInvitation(Request $request, int $id): JsonResponse
    {
        $user = DB::transaction(function () use ($request, $id) {
            AdminPrivileges::lock();
            $actor = AdminPrivileges::actor($request->user()->id, 'admin.administrators');
            $user = $this->accounts(true)->with(['roles.permissions', 'studentProfile'])->findOrFail($id);
            AdminPrivileges::manageRoles($actor, $user->roles);
            abort_unless($user->account_status === 'active' && ! $user->hasVerifiedEmail(), 422);

            AdminAudit::record($actor->id, 'admin.administrator.invitation_resent', 'user', $user->id, null, null);

            return $user;
        }, 3);

        return $this->deliverInvitation($request, $user, 200);
    }

    private function deliverInvitation(Request $request, User $user, int $status): JsonResponse
    {
        $setupSent = false;
        $verificationSent = false;

        try {
            $setupSent = Password::sendResetLink(['email' => $user->email, 'account_status' => 'active']) === Password::RESET_LINK_SENT;
        } catch (\Throwable $exception) {
            report($exception);
        }

        try {
            $user->sendEmailVerificationNotification();
            $verificationSent = true;
        } catch (\Throwable $exception) {
            report($exception);
        }

        return $this->result((new AccountResource($user))->resolve($request) + [
            'setup_sent' => $setupSent,
            'verification_sent' => $verificationSent,
        ], $status);
    }

    public function updateRoles(Request $request, int $id): JsonResponse
    {
        $data = $request->validate($this->roleRules());

        $user = DB::transaction(function () use ($request, $id, $data) {
            AdminPrivileges::lock();
            $actor = AdminPrivileges::actor($request->user()->id, 'admin.administrators');
            $user = $this->accounts(true)->with('roles')->lockForUpdate()->findOrFail($id);
            abort_if($actor->is($user), 403, 'You cannot change your own roles.');
            AdminPrivileges::manageRoles($actor, $user->roles);
            $roles = $this->assignableRoles($actor, $data['role_ids']);
            $before = $user->roles->modelKeys();
            $after = $roles->modelKeys();
            if ($before === $after) {
                return $user->load('studentProfile');
            }
            if (! $roles->contains('slug', 'super-admin')) {
                $this->protectSuperAdmin($user);
            }
            $user->roles()->sync($after);
            AdminPrivileges::revoke($user);
            AdminAudit::record($actor->id, 'admin.administrator.roles_changed', 'user', $user->id,
                ['role_ids' => $before], ['role_ids' => $after]);

            return $user->load(['roles', 'studentProfile']);
        }, 3);

        return $this->result((new AccountResource($user))->resolve($request));
    }

    public function roleOptions(Request $request): JsonResponse
    {
        $actor = $request->user();
        $roles = Role::with('permissions')->where('slug', '!=', 'student')->orderBy('name')->get();
        $superAdmin = AdminPrivileges::superAdmin($actor);
        $owned = $superAdmin ? collect() : $actor->roles()->with('permissions')->get()->flatMap->permissions->pluck('slug');
        $visible = $roles->filter(function (Role $role) use ($superAdmin, $owned) {
            $slugs = $role->permissions->pluck('slug');

            return $superAdmin || ($role->slug !== 'super-admin' && $slugs->diff($owned)->isEmpty()
                && $slugs->intersect(['admin.administrators', 'admin.roles'])->isEmpty());
        });

        return $this->result($visible->values()->map(fn (Role $role) => $role->only(['id', 'name', 'slug']) + [
            'permissions' => $role->permissions->map->only(['id', 'name', 'slug'])->values(),
        ]));
    }

    public function search(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $results = collect();
        foreach (['students', 'administrators'] as $type) {
            if (! AdminPrivileges::has($request->user(), 'admin.'.$type)) {
                continue;
            }

            $users = $this->accounts($type === 'administrators');
            $this->matchNameOrEmail($users, $data['q']);
            $results = $results->concat($users->orderBy('name')->orderBy('id')->limit(6)
                ->get(['id', 'name', 'email'])->map(fn (User $user) => $user->only('id', 'name', 'email') + ['type' => $type]));
        }

        return $this->result($results);
    }

    private function accounts(bool $administrators): Builder
    {
        $adminAccess = fn (Builder $roles) => $roles->whereHas('permissions',
            fn (Builder $permissions) => $permissions->where('permissions.slug', 'admin.access'));

        return $administrators
            ? User::query()->whereHas('roles', $adminAccess)
            : User::query()->whereHas('roles', fn (Builder $roles) => $roles->where('roles.slug', 'student'))
                ->whereDoesntHave('roles', $adminAccess);
    }

    private function matchNameOrEmail(Builder $query, string $value): void
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value).'%';
        $query->where(fn (Builder $fields) => $fields->whereRaw("LOWER(name) LIKE LOWER(?) ESCAPE '!'", [$pattern])
            ->orWhereRaw("LOWER(email) LIKE LOWER(?) ESCAPE '!'", [$pattern]));
    }

    private function roleRules(): array
    {
        return [
            'role_ids' => ['required', 'array', 'min:1', 'max:20'],
            'role_ids.*' => ['required', 'integer', 'distinct', 'exists:roles,id'],
        ];
    }

    private function assignableRoles(User $actor, array $ids): Collection
    {
        $roles = Role::with('permissions')->whereIn('id', $ids)->orderBy('id')->get();
        abort_unless($roles->count() === count($ids), 422, 'A selected role is unavailable.');
        abort_if($roles->contains('slug', 'student') || ! $roles->flatMap->permissions->contains('slug', 'admin.access'),
            422, 'Select at least one role with administrative access and exclude the Student role.');
        AdminPrivileges::manageRoles($actor, $roles);

        return $roles;
    }

    private function protectSuperAdmin(User $user): void
    {
        if ($user->account_status !== 'active' || ! $user->hasVerifiedEmail() || ! $user->roles->contains('slug', 'super-admin')) {
            return;
        }

        $another = User::query()->whereKeyNot($user->id)->where('account_status', 'active')->whereNotNull('email_verified_at')
            ->whereHas('roles', fn (Builder $roles) => $roles->where('roles.slug', 'super-admin'))->exists();
        abort_unless($another, 403, 'The final active Super Admin must retain access.');
    }

    private function studentDetails(User $user): array
    {
        $profile = $user->studentProfile;

        return [
            'profile' => $profile?->only(['preferred_language', 'experience_months', 'completion_percent']),
            'education' => $profile?->educations()->join('qualifications', 'qualifications.id', '=', 'student_educations.qualification_id')
                ->orderByDesc('passing_year')->limit(50)
                ->get(['qualifications.name_en as qualification', 'passing_year', 'completion_status']) ?? [],
            'preferences' => [
                'language' => $user->preferred_language,
                'timezone' => $user->timezone,
                'notifications' => DB::table('notification_preferences')->where('user_id', $user->id)->orderBy('notification_type')->limit(50)
                    ->get(['notification_type', 'in_app_enabled', 'email_enabled']),
            ],
            'counts' => [
                'saved' => DB::table('saved_recruitments')->where('user_id', $user->id)->count(),
                'watchlist' => $user->watchedRecruitments()->count(),
                'applications' => $user->applications()->count(),
                'notifications' => $user->notifications()->count(),
                'unread_notifications' => $user->notifications()->whereNull('read_at')->count(),
            ],
        ];
    }
}
