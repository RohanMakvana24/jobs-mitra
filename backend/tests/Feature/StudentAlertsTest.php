<?php

namespace Tests\Feature;

use App\Models\Recruitment;
use App\Models\Role;
use App\Models\User;
use App\Support\Students\StudentAlerts;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

final class StudentAlertsTest extends TestCase
{
    public function test_dashboard_and_alerts_respect_preferences_and_retry_once_per_delivery(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array', 'cache.limiter' => 'array']);
        Artisan::call('migrate');
        $this->seed(MasterDataSeeder::class);
        $this->freezeTime();
        $api = '/api/v1/student/';
        $this->getJson($api.'notifications')->assertUnauthorized();
        $role = Role::where('slug', 'student')->value('id');
        $student = User::factory()->create();
        $student->roles()->attach($role);
        $this->actingAs($student->fresh(), 'web');

        $job = Recruitment::create(['title' => 'Fictional role', 'slug' => 'fictional-role',
            'organization_id' => DB::table('organizations')->value('id'), 'recruitment_year' => 2026,
            'publication_status' => 'published', 'verification_status' => 'verified', 'first_published_at' => now(),
            'application_deadline' => now('Asia/Kolkata')->addDay()->toDateString()]);
        $category = DB::table('job_categories')->value('id');
        $job->posts()->create(['title' => 'Fictional post', 'job_category_id' => $category]);
        $this->patchJson($api.'profile', ['category_ids' => [$category]])->assertOk();
        $state = $api.'job/'.$job->slug;
        $this->patchJson($state, ['saved' => true, 'following' => true])->assertOk()->assertJsonPath('data.following', true);
        $this->patchJson($state, ['saved' => true, 'following' => true])->assertOk();
        $this->assertDatabaseCount('saved_recruitments', 1);
        $this->assertDatabaseCount('recruitment_watchlists', 1);
        $this->getJson($api.'deadlines')->assertOk()->assertJsonCount(1, 'data');
        $exam = DB::table('exam_resources')->insertGetId([
            'public_id' => (string) Str::ulid(), 'kind' => 'calendar',
            'recruitment_id' => $job->id, 'exam_year' => 2026, 'published_version' => 1,
        ]);
        DB::table('exam_resource_revisions')->insert([
            'exam_resource_id' => $exam, 'version' => 1, 'title' => 'Fictional exam',
            'exam_date' => now('Asia/Kolkata')->addDays(2)->toDateString(),
            'evidence_url' => 'https://example.gov.in/exam', 'reason' => 'Fixture',
        ]);
        $this->getJson($api.'exams')->assertOk()->assertJsonPath('data.0.slug', $job->slug);
        $this->putJson($api.'applications/'.$job->slug, ['status' => 'applied', 'private_notes' => 'Private fixture'])
            ->assertOk();
        $this->putJson($api.'applications/'.$job->slug, ['status' => 'applied'])->assertOk();
        $this->assertDatabaseCount('student_application_status_history', 1);
        $this->getJson($state)->assertOk()->assertJsonPath('data.application.private_notes', 'Private fixture');

        $this->patchJson($api.'preferences', ['alerts' => [
            'updates' => ['in_app' => false, 'email' => true],
            'deadline' => ['in_app' => true, 'email' => false],
            'matches' => ['in_app' => true, 'email' => false],
        ]])->assertOk();
        $job->updates()->create(['title' => 'Fictional syllabus', 'update_type' => 'syllabus',
            'publication_status' => 'published', 'verification_status' => 'verified', 'published_at' => now()]);
        $alerts = app(StudentAlerts::class);
        $collected = $alerts->collect();
        $this->assertSame(3, $collected, DB::table('notifications')->pluck('type')->implode(', '));
        $this->assertSame(0, $alerts->collect());
        $this->assertDatabaseCount('notification_deliveries', 1);
        $id = $this->getJson($api.'notifications')->assertOk()->assertJsonCount(2, 'data')->json('data.0.id');

        Mail::shouldReceive('raw')->once()->andThrow(new TransportException('Fixture SMTP error'));
        Mail::shouldReceive('raw')->once()->andReturnNull();
        $this->assertSame(0, $alerts->deliver());
        $this->assertDatabaseHas('notification_deliveries', ['status' => 'pending', 'attempts' => 1]);
        $this->assertSame(0, $alerts->deliver());
        $this->travel(5)->minutes();
        $this->assertSame(1, $alerts->deliver());
        $this->assertSame(0, $alerts->deliver());
        $this->assertDatabaseHas('notification_deliveries', ['status' => 'sent', 'attempts' => 2]);
        $this->patchJson($api.'notifications/'.$id.'/read')->assertOk();

        $other = User::factory()->create();
        $other->roles()->attach($role);
        $this->actingAs($other->fresh(), 'web');
        $this->patchJson($api.'notifications/'.$id.'/read')->assertNotFound();
        $this->getJson($api.'applications')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($api.'jobs/saved')->assertOk()->assertJsonCount(0, 'data');
    }
}
