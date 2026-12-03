<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        foreach (['Super Admin', 'Admin', 'Editor', 'Data Reviewer', 'Student'] as $name) {
            DB::table('roles')->updateOrInsert(['slug' => Str::slug($name)], ['name' => $name, 'updated_at' => $now, 'created_at' => $now]);
        }
        foreach (['admin.access', 'review-recruitments', 'publish-recruitments', 'manage-sources', 'manage-users', 'manage-blogs'] as $slug) {
            DB::table('permissions')->updateOrInsert(['slug' => $slug], ['name' => Str::headline($slug), 'updated_at' => $now, 'created_at' => $now]);
        }
        $adminPermission = DB::table('permissions')->where('slug', 'admin.access')->value('id');
        foreach (DB::table('roles')->whereIn('slug', ['super-admin', 'admin'])->pluck('id') as $roleId) {
            DB::table('permission_role')->insertOrIgnore(['permission_id' => $adminPermission, 'role_id' => $roleId]);
        }
        DB::table('states')->updateOrInsert(['slug' => 'gujarat'], ['name_en' => 'Gujarat', 'name_gu' => 'ગુજરાત', 'code' => 'GJ', 'updated_at' => $now, 'created_at' => $now]);
        $stateId = DB::table('states')->where('slug', 'gujarat')->value('id');
        foreach (['Ahmedabad', 'Gandhinagar', 'Surat', 'Vadodara', 'Rajkot'] as $name) {
            DB::table('districts')->updateOrInsert(['slug' => Str::slug($name)], ['state_id' => $stateId, 'name_en' => $name, 'updated_at' => $now, 'created_at' => $now]);
        }
        foreach (['General', 'SEBC', 'SC', 'ST', 'EWS'] as $name) {
            DB::table('reservation_categories')->updateOrInsert(['slug' => Str::slug($name)], ['name_en' => $name, 'updated_at' => $now, 'created_at' => $now]);
        }
        foreach (['Permanent', 'Contract', 'Apprenticeship'] as $name) {
            DB::table('employment_types')->updateOrInsert(['slug' => Str::slug($name)], ['name_en' => $name, 'updated_at' => $now, 'created_at' => $now]);
        }
        foreach (['Preliminary', 'Main', 'Written', 'Interview', 'Physical', 'Document Verification'] as $name) {
            DB::table('examination_types')->updateOrInsert(['slug' => Str::slug($name)], ['name_en' => $name, 'updated_at' => $now, 'created_at' => $now]);
        }
        foreach (['SSC', 'HSC', 'ITI', 'Diploma', 'Graduate', 'Postgraduate', 'BCA', 'MCA', 'B.Sc.', 'M.Sc.', 'B.Tech', 'M.Tech', 'M.Sc. IT'] as $name) {
            DB::table('qualifications')->updateOrInsert(['slug' => Str::slug($name)], ['name_en' => $name, 'updated_at' => $now, 'created_at' => $now]);
        }
        $msc = DB::table('qualifications')->where('slug', Str::slug('M.Sc. IT'))->value('id');
        foreach (['MSc IT', 'M.Sc IT', 'M.Sc. Information Technology', 'Master of Science in Information Technology'] as $alias) {
            DB::table('qualification_aliases')->updateOrInsert(['normalized_alias' => Str::lower(preg_replace('/[^a-z0-9]/i', '', $alias))], ['qualification_id' => $msc, 'alias' => $alias, 'updated_at' => $now, 'created_at' => $now]);
        }
        foreach (['Administration', 'Information Technology', 'Education', 'Police'] as $name) {
            DB::table('job_categories')->updateOrInsert(['slug' => Str::slug($name)], ['name_en' => $name, 'updated_at' => $now, 'created_at' => $now]);
        }
        foreach (['GPSC', 'GSSSB', 'GPSSB', 'Gujarat Police', 'Gujarat High Court', 'State Examination Board'] as $name) {
            $slug = Str::slug($name);
            DB::table('organizations')->updateOrInsert(['slug' => $slug], ['name_en' => $name, 'updated_at' => $now, 'created_at' => $now]);
            DB::table('sources')->updateOrInsert(['slug' => $slug], ['organization_id' => DB::table('organizations')->where('slug', $slug)->value('id'), 'name' => $name, 'base_url' => 'https://example.invalid/source-review-required', 'source_type' => 'official', 'verification_status' => 'unreviewed', 'permission_status' => 'unreviewed', 'is_enabled' => false, 'updated_at' => $now, 'created_at' => $now]);
        }
    }
}
