<?php

namespace Database\Seeders;

use App\Support\MasterData\Records;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        foreach (['Super Admin', 'Admin', 'Editor', 'Data Reviewer', 'Student'] as $name) {
            DB::table('roles')->insertOrIgnore(['slug' => Str::slug($name), 'name' => $name, 'updated_at' => $now, 'created_at' => $now]);
        }
        foreach (['admin.access', 'review-recruitments', 'publish-recruitments', 'manage-sources', 'manage-users', 'manage-blogs'] as $slug) {
            DB::table('permissions')->insertOrIgnore(['slug' => $slug, 'name' => Str::headline($slug), 'updated_at' => $now, 'created_at' => $now]);
        }
        $adminPermission = DB::table('permissions')->where('slug', 'admin.access')->value('id');
        foreach (DB::table('roles')->whereIn('slug', ['super-admin', 'admin'])->pluck('id') as $roleId) {
            DB::table('permission_role')->insertOrIgnore(['permission_id' => $adminPermission, 'role_id' => $roleId]);
        }
        $this->call(AdminPermissionSeeder::class);
        $this->call(PhaseSixPermissionSeeder::class);
        $this->call(RecruitmentPermissionSeeder::class);
        DB::table('states')->insertOrIgnore(['slug' => 'gujarat', 'name_en' => 'Gujarat', 'name_gu' => 'ગુજરાત', 'code' => 'GJ', 'updated_at' => $now, 'created_at' => $now]);
        $stateId = DB::table('states')->where('slug', 'gujarat')->value('id');
        foreach (['Ahmedabad', 'Gandhinagar', 'Surat', 'Vadodara', 'Rajkot', 'Amreli', 'Anand', 'Arvalli', 'Banaskantha', 'Bharuch', 'Bhavnagar', 'Botad', 'Chhotaudepur', 'Dahod', 'Dang'] as $name) {
            DB::table('districts')->insertOrIgnore(['slug' => Str::slug($name), 'state_id' => $stateId, 'name_en' => $name, 'updated_at' => $now, 'created_at' => $now]);
        }
        DB::table('departments')->insertOrIgnore([
            'slug' => 'revenue', 'name_en' => 'Revenue Department', 'name_gu' => 'મહેસૂલ વિભાગ',
            'official_website_url' => 'https://revenuedepartment.gujarat.gov.in/',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        foreach (['General', 'SEBC', 'SC', 'ST', 'EWS'] as $name) {
            DB::table('reservation_categories')->insertOrIgnore(['slug' => Str::slug($name), 'name_en' => $name, 'updated_at' => $now, 'created_at' => $now]);
        }
        foreach (['Permanent', 'Contract', 'Apprenticeship'] as $name) {
            DB::table('employment_types')->insertOrIgnore(['slug' => Str::slug($name), 'name_en' => $name, 'updated_at' => $now, 'created_at' => $now]);
        }
        foreach (['Preliminary', 'Main', 'Written', 'Interview', 'Physical', 'Document Verification'] as $name) {
            DB::table('examination_types')->insertOrIgnore(['slug' => Str::slug($name), 'name_en' => $name, 'updated_at' => $now, 'created_at' => $now]);
        }
        foreach (['SSC', 'HSC', 'ITI', 'Diploma', 'Graduate', 'Postgraduate', 'BCA', 'MCA', 'B.Sc.', 'M.Sc.', 'B.Tech', 'M.Tech', 'M.Sc. IT'] as $name) {
            DB::table('qualifications')->insertOrIgnore(['slug' => Str::slug($name), 'name_en' => $name, 'updated_at' => $now, 'created_at' => $now]);
        }
        DB::table('qualification_specializations')->insertOrIgnore([
            'qualification_id' => DB::table('qualifications')->where('slug', Str::slug('B.Tech'))->value('id'),
            'slug' => 'b-tech-computer-science-and-engineering', 'name_en' => 'Computer Science and Engineering',
            'is_active' => false, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $msc = DB::table('qualifications')->where('slug', Str::slug('M.Sc. IT'))->value('id');
        foreach (['MSc IT', 'M.Sc IT', 'M.Sc. Information Technology', 'Master of Science in Information Technology'] as $alias) {
            DB::table('qualification_aliases')->insertOrIgnore(['normalized_alias' => Records::normalizedAlias($alias), 'qualification_id' => $msc, 'alias' => $alias, 'updated_at' => $now, 'created_at' => $now]);
        }
        foreach (['Administration', 'Information Technology', 'Education', 'Police'] as $name) {
            DB::table('job_categories')->insertOrIgnore(['slug' => Str::slug($name), 'name_en' => $name, 'updated_at' => $now, 'created_at' => $now]);
        }
        foreach (['GPSC', 'GSSSB', 'GPSSB', 'Gujarat Police', 'Gujarat High Court', 'State Examination Board'] as $name) {
            $slug = Str::slug($name);
            DB::table('organizations')->insertOrIgnore(['slug' => $slug, 'name_en' => $name, 'updated_at' => $now, 'created_at' => $now]);
            DB::table('sources')->insertOrIgnore(['slug' => $slug, 'organization_id' => DB::table('organizations')->where('slug', $slug)->value('id'), 'name' => $name, 'base_url' => 'https://example.invalid/source-review-required', 'source_type' => 'official', 'verification_status' => 'unreviewed', 'permission_status' => 'unreviewed', 'is_enabled' => false, 'updated_at' => $now, 'created_at' => $now]);
        }
        $this->call(SourceRegistrySeeder::class);
    }
}
