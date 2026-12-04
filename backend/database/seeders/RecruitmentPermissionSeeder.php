<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RecruitmentPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $role = DB::table('roles')->where('slug', 'super-admin')->value('id');
        foreach ([
            'recruitments.view', 'recruitments.create', 'recruitments.update', 'recruitments.submit-review',
            'recruitments.verify', 'recruitments.approve', 'recruitments.publish', 'recruitments.unpublish', 'recruitments.archive', 'recruitments.change-slug',
            'recruitments.posts.manage', 'recruitments.dates.manage', 'recruitments.updates.manage',
        ] as $slug) {
            DB::table('permissions')->insertOrIgnore([
                'slug' => $slug, 'name' => Str::headline($slug), 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($role) {
                DB::table('permission_role')->insertOrIgnore([
                    'permission_id' => DB::table('permissions')->where('slug', $slug)->value('id'),
                    'role_id' => $role,
                ]);
            }
        }
    }
}
