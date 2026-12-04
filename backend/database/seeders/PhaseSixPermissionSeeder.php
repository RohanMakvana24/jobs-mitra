<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PhaseSixPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'master-data.view', 'master-data.create', 'master-data.update', 'master-data.archive',
            'master-data.import', 'master-data.export', 'sources.view', 'sources.create', 'sources.update',
            'sources.configure', 'sources.validate', 'sources.test', 'sources.review-permissions',
            'sources.activate', 'sources.pause', 'sources.disable', 'sources.view-history', 'sources.restore-config',
        ];
        DB::transaction(function () use ($permissions) {
            $roles = DB::table('roles')->whereIn('slug', ['super-admin', 'admin'])->pluck('id', 'slug');
            foreach ($permissions as $slug) {
                DB::table('permissions')->insertOrIgnore(['slug' => $slug, 'name' => Str::headline($slug), 'created_at' => now(), 'updated_at' => now()]);
                $id = DB::table('permissions')->where('slug', $slug)->value('id');
                foreach ($roles as $role => $roleId) {
                    if ($role === 'super-admin' || in_array($slug, ['master-data.view', 'sources.view'], true)) {
                        DB::table('permission_role')->insertOrIgnore(['permission_id' => $id, 'role_id' => $roleId]);
                    }
                }
            }
        });
    }
}
