<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EditorialPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $grants = [
            'admin.access' => ['Access admin workspace', ['editor']],
            'content.edit' => ['Write editorial content', ['super-admin', 'admin', 'editor']],
            'content.publish' => ['Publish editorial content', ['super-admin', 'admin']],
        ];
        foreach ($grants as $slug => [$name, $roles]) {
            DB::table('permissions')->insertOrIgnore(['slug' => $slug, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);
            $id = DB::table('permissions')->where('slug', $slug)->value('id');
            foreach (DB::table('roles')->whereIn('slug', $roles)->pluck('id') as $role) {
                DB::table('permission_role')->insertOrIgnore(['permission_id' => $id, 'role_id' => $role]);
            }
        }
    }
}
