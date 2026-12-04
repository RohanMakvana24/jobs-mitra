<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminAudit;
use App\Support\AdminPrivileges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RoleController extends ManagementController
{
    public function index(): JsonResponse
    {
        return $this->result($this->roles()->orderBy('name')->get()->map(fn (Role $role) => $this->summary($role)));
    }

    public function show(int $id): JsonResponse
    {
        $role = $this->roles()->findOrFail($id);
        $users = $this->assignedUsers($role)->orderBy('name')->orderBy('id')->limit(50)->get(['id', 'name', 'account_status']);

        return $this->result($this->summary($role) + ['users' => $users]);
    }

    public function store(Request $request): JsonResponse
    {
        return $this->saveRole($request, null);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        return $this->saveRole($request, $id);
    }

    public function permissions(): JsonResponse
    {
        return $this->result(Permission::orderBy('slug')->get(['id', 'name', 'slug'])->map(
            fn (Permission $permission) => $permission->only(['id', 'name', 'slug']) + [
                'group' => str_starts_with($permission->slug, 'admin.') ? 'Administration' : 'Operations',
            ],
        ));
    }

    public function updatePermissions(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'permission_ids' => ['present', 'array', 'max:100'],
            'permission_ids.*' => ['required', 'integer', 'distinct', 'exists:permissions,id'],
        ]);

        DB::transaction(function () use ($request, $id, $data) {
            AdminPrivileges::lock();
            $actor = AdminPrivileges::actor($request->user()->id, 'admin.roles');
            $role = $this->getMutableRole($actor, $id);
            $permissions = Permission::whereIn('id', $data['permission_ids'])->orderBy('id')->get();
            abort_unless($permissions->count() === count($data['permission_ids']), 422, 'A selected permission is unavailable.');

            if (! AdminPrivileges::superAdmin($actor)) {
                $owned = $actor->roles()->with('permissions')->get()->flatMap->permissions->pluck('id');
                abort_if(
                    $permissions->pluck('id')->diff($owned)->isNotEmpty()
                    || $permissions->pluck('slug')->intersect(['admin.roles', 'admin.administrators'])->isNotEmpty(),
                    403,
                    'These permissions exceed your administrative authority.'
                );
            }

            $before = $role->permissions()->orderBy('permissions.id')->pluck('permissions.id')->all();
            $after = $permissions->modelKeys();
            if ($before === $after) {
                return;
            }

            if ($role->permissions->contains('slug', 'admin.access') && ! $permissions->contains('slug', 'admin.access')) {
                $wouldLoseAccess = $this->assignedUsers($role)->whereDoesntHave('roles', fn (Builder $roles) => $roles
                    ->where('roles.id', '!=', $role->id)
                    ->whereHas('permissions', fn (Builder $perms) => $perms->where('permissions.slug', 'admin.access')))
                    ->exists();
                abort_if($wouldLoseAccess, 422, 'Assign another administrative role to affected accounts before removing administrative access.');
            }

            AdminAudit::record($actor->id, 'admin.role.permissions_changed', 'role', $role->id,
                ['permission_ids' => $before], ['permission_ids' => $after]);
            $role->permissions()->sync($after);
            if (array_diff($before, $after)) {
                $this->assignedUsers($role)->chunkById(200, function ($users) {
                    foreach ($users as $user) {
                        AdminPrivileges::revoke($user);
                    }
                });
            }
        }, 3);

        return $this->show($id);
    }

    private function saveRole(Request $request, ?int $id): JsonResponse
    {
        $role = DB::transaction(function () use ($request, $id) {
            AdminPrivileges::lock();
            $actor = AdminPrivileges::actor($request->user()->id, 'admin.roles');
            $role = $id === null ? new Role : $this->getMutableRole($actor, $id);
            $data = $request->validate([
                'name' => ['required', 'string', 'min:2', 'max:120', Rule::unique('roles')->ignore($role->id)],
                'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D', Rule::notIn(AdminPrivileges::BUILT_IN), Rule::unique('roles')->ignore($role->id)],
            ]);

            $before = $role->exists ? $role->only(['name', 'slug']) : null;
            $role->fill($data)->save();
            if ($before !== $data) {
                AdminAudit::record($actor->id, $id === null ? 'admin.role.created' : 'admin.role.updated',
                    'role', $role->id, $before, $data);
            }

            return $role;
        }, 3);

        return $this->result($this->summary($this->roles()->findOrFail($role->id)), $id === null ? 201 : 200);
    }

    private function getMutableRole(User $actor, int $id): Role
    {
        $role = Role::with('permissions')->lockForUpdate()->findOrFail($id);
        abort_if(in_array($role->slug, AdminPrivileges::BUILT_IN, true), 403, 'Built-in roles are protected.');
        abort_if($actor->roles()->whereKey($id)->exists(), 403, 'You cannot modify a role assigned to your own account.');
        AdminPrivileges::manageRoles($actor, $role->newCollection([$role]));

        return $role;
    }

    private function roles(): Builder
    {
        return Role::with('permissions')->addSelect([
            'users_count' => DB::table('role_user')->selectRaw('COUNT(*)')->whereColumn('role_user.role_id', 'roles.id'),
        ]);
    }

    private function assignedUsers(Role $role): Builder
    {
        return User::whereHas('roles', fn (Builder $query) => $query->where('roles.id', $role->id));
    }

    private function summary(Role $role): array
    {
        return $role->only(['id', 'name', 'slug', 'users_count']) + [
            'protected' => in_array($role->slug, AdminPrivileges::BUILT_IN, true),
            'permissions' => $role->permissions->sortBy('slug')->map->only(['id', 'name', 'slug'])->values(),
        ];
    }
}
