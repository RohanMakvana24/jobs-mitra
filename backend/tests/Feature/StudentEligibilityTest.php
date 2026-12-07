<?php

namespace Tests\Feature;

use App\Models\Recruitment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class StudentEligibilityTest extends TestCase
{
    public function test_student_profile_is_private_and_matching_preserves_uncertainty(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array', 'cache.limiter' => 'array']);
        Artisan::call('migrate');
        $this->seed(MasterDataSeeder::class);
        $path = '/api/v1/student/';
        $this->getJson($path.'profile')->assertUnauthorized();
        $student = User::factory()->create();
        $role = Role::where('slug', 'student')->value('id');
        $student->roles()->attach($role);
        $this->actingAs($student->fresh(), 'web');
        $qualification = DB::table('qualifications')->value('id');
        $category = DB::table('job_categories')->value('id');
        $job = Recruitment::create(['title' => 'Fictional vacancy', 'slug' => 'fictional-vacancy',
            'organization_id' => DB::table('organizations')->value('id'), 'recruitment_year' => 2026,
            'publication_status' => 'published', 'verification_status' => 'verified',
            'application_deadline' => now('Asia/Kolkata')->addDays(2)->toDateString()]);
        $post = $job->posts()->create(['title' => 'Fictional post', 'job_category_id' => $category, 'minimum_age' => 18,
            'maximum_age' => 30, 'age_cutoff_date' => '2026-12-07', 'experience_months' => 12]);
        DB::table('recruitment_post_qualifications')->insert(['recruitment_post_id' => $post->id,
            'qualification_id' => $qualification, 'minimum_marks' => 55]);
        $this->getJson($path.'profile/options')->assertOk();
        $this->getJson($path.'eligibility/'.$job->slug)->assertOk()->assertJsonPath('data.0.status', 'uncertain');
        $input = ['date_of_birth' => '2008-12-07', 'experience_months' => 12, 'category_ids' => [$category],
            'education' => [['qualification_id' => $qualification, 'completion_status' => 'completed',
                'score' => 55, 'score_type' => 'percent', 'passing_year' => 2026]]];
        $educationId = $this->patchJson($path.'profile', $input)->assertOk()
            ->assertJsonPath('data.date_of_birth', '2008-12-07')->json('data.education.0.id');
        $this->getJson($path.'recommendations')->assertOk()->assertJsonPath('data.0.slug', $job->slug);
        $this->getJson($path.'eligibility/'.$job->slug)->assertOk()->assertJsonPath('data.0.status', 'recorded_criteria_met');
        $this->patchJson($path.'profile', ['date_of_birth' => '2008-12-08'])->assertOk();
        $this->getJson($path.'eligibility/'.$job->slug)->assertOk()->assertJsonPath('data.0.checks.age', 'not_met');
        $this->patchJson($path.'profile', ['date_of_birth' => '1996-12-07'])->assertOk();
        $this->getJson($path.'eligibility/'.$job->slug)->assertOk()->assertJsonPath('data.0.checks.age', 'met');
        $this->patchJson($path.'profile', ['date_of_birth' => '1995-12-07'])->assertOk();
        $this->getJson($path.'eligibility/'.$job->slug)->assertOk()->assertJsonPath('data.0.checks.age', 'not_met');
        $post->update(['age_cutoff_date' => null]);
        $this->getJson($path.'eligibility/'.$job->slug)->assertOk()->assertJsonPath('data.0.status', 'uncertain');
        $job->update(['verification_status' => 'unverified']);
        $this->getJson($path.'eligibility/'.$job->slug)->assertNotFound();

        $other = User::factory()->create();
        $other->roles()->attach($role);
        $this->actingAs($other->fresh(), 'web');
        $this->getJson($path.'profile')->assertOk()->assertJsonCount(0, 'data.education');
        $this->patchJson($path.'profile', ['education' => [['id' => $educationId, ...$input['education'][0]]]])
            ->assertUnprocessable();
        $this->assertDatabaseHas('student_educations', ['id' => $educationId, 'passing_year' => 2026]);
    }
}
