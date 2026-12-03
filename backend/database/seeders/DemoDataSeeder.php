<?php

namespace Database\Seeders;

use App\Models\Recruitment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Fictional demo data is forbidden in production');
        }
        $this->call(MasterDataSeeder::class);
        $organizationId = DB::table('organizations')->where('slug', 'gpsc')->value('id');
        foreach ([2024 => 'completed', 2025 => 'completed', 2026 => 'applications_open', 2027 => 'upcoming'] as $year => $status) {
            $slug = "fictional-development-recruitment-{$year}";
            $recruitment = Recruitment::firstOrCreate(['slug' => $slug], ['title' => "FICTIONAL DEVELOPMENT RECRUITMENT {$year}", 'organization_id' => $organizationId, 'recruitment_year' => $year, 'lifecycle_status' => $status, 'publication_status' => 'draft', 'verification_status' => 'unverified']);
            if ($year === 2026) {
                foreach (['IT Officer', 'System Analyst', 'Programmer'] as $post) {
                    DB::table('recruitment_posts')->updateOrInsert(['recruitment_id' => $recruitment->id, 'title' => $post], ['advertised_vacancies' => null, 'updated_at' => now(), 'created_at' => now()]);
                }
                DB::table('recruitment_updates')->updateOrInsert(['recruitment_id' => $recruitment->id, 'content_fingerprint' => hash('sha256', $slug.'-deadline-extension')], ['update_type' => 'deadline_extended', 'title' => 'FICTIONAL deadline extension', 'verification_status' => 'unverified', 'publication_status' => 'draft', 'updated_at' => now(), 'created_at' => now()]);
            }
        }
        DB::table('question_papers')->updateOrInsert(['title' => 'FICTIONAL historical question paper'], ['organization_id' => $organizationId, 'exam_year' => 2024, 'updated_at' => now(), 'created_at' => now()]);
    }
}
