<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AdminPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $grants = [
            'admin.students' => ['Manage students', ['super-admin', 'admin']],
            'admin.administrators' => ['Manage administrators', ['super-admin']],
            'admin.roles' => ['Manage roles and permissions', ['super-admin']],
            'admin.audit' => ['View audit logs', ['super-admin']],
            'admin.settings' => ['Manage platform settings', ['super-admin']],
        ];

        foreach ($grants as $slug => [$name, $roles]) {
            DB::table('permissions')->insertOrIgnore([
                'slug' => $slug, 'name' => $name, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $permission = DB::table('permissions')->where('slug', $slug)->value('id');
            foreach (DB::table('roles')->whereIn('slug', $roles)->pluck('id') as $role) {
                DB::table('permission_role')->insertOrIgnore(['permission_id' => $permission, 'role_id' => $role]);
            }
        }
    }
}
