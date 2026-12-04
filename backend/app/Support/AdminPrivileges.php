<?php

namespace App\Support;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminPrivileges
{
    public const BUILT_IN = ['super-admin', 'admin', 'editor', 'data-reviewer', 'student'];

    public static function lock(): void
    {
        // All administrative account and role changes acquire the same lock first.
        Role::where('slug', 'super-admin')->lockForUpdate()->firstOrFail();
    }

    public static function actor(int $id, string $permission): User
    {
        $actor = User::findOrFail($id);
        abort_unless($actor->canAccessAdmin() && self::has($actor, $permission), 403);

        return $actor;
    }

    public static function has(User $user, string $permission): bool
    {
        return $user->roles()->whereHas('permissions', fn ($query) => $query->where('permissions.slug', $permission))->exists();
    }

    public static function superAdmin(User $user): bool
    {
        return $user->roles()->where('roles.slug', 'super-admin')->exists();
    }

    public static function manageRoles(User $actor, Collection $roles): void
    {
        abort_unless(self::canManageRoles($actor, $roles), 403, 'These roles exceed your administrative authority.');
    }

    public static function canManageRoles(User $actor, Collection $roles): bool
    {
        if (self::superAdmin($actor)) {
            return true;
        }

        $permissions = $roles->loadMissing('permissions')->flatMap->permissions->pluck('slug');
        $owned = $actor->roles()->with('permissions')->get()->flatMap->permissions->pluck('slug');

        return ! $roles->contains('slug', 'super-admin')
            && $permissions->intersect(['admin.administrators', 'admin.roles'])->isEmpty()
            && $permissions->diff($owned)->isEmpty();
    }

    public static function revoke(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)]);
        $user->auth_session_version = (int) $user->auth_session_version + 1;
        $user->save();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id', $user->id)->delete();
        }
    }
}
