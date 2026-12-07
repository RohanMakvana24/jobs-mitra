<?php

namespace Tests\Feature;

use App\Models\Recruitment;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class PublicDiscoveryTest extends TestCase
{
    public function test_public_discovery_keeps_archived_urls_and_suppresses_expired_job_markup(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.limiter' => 'array']);
        Artisan::call('migrate');
        $this->seed(MasterDataSeeder::class);
        $this->freezeTime();
        $now = now('Asia/Kolkata');
        $job = Recruitment::create([
            'title' => 'Fictional officer vacancy', 'title_gu' => 'કાલ્પનિક ભરતી', 'slug' => 'fictional-officer',
            'organization_id' => DB::table('organizations')->value('id'), 'recruitment_year' => $now->year,
            'verification_status' => 'verified', 'publication_status' => 'published',
            'first_published_at' => now(), 'advertisement_number' => 'FIX-042',
            'official_publication_date' => $now->copy()->subDays(2)->toDateString(),
            'application_start_date' => $now->copy()->subDay()->toDateString(),
            'application_deadline' => $now->copy()->addDay()->toDateString(),
            'official_application_url' => 'https://example.gov.in/apply',
            'official_notification_url' => 'https://example.gov.in/notice',
            'description' => 'Fictional official job description.',
        ]);
        $category = DB::table('job_categories')->first();
        $district = DB::table('districts')->first();
        $qualification = DB::table('qualifications')->first();
        $post = $job->posts()->create(['title' => 'Fictional officer', 'job_category_id' => $category->id]);
        DB::table('recruitment_post_locations')->insert(['recruitment_post_id' => $post->id, 'district_id' => $district->id]);
        DB::table('recruitment_post_qualifications')->insert(['recruitment_post_id' => $post->id, 'qualification_id' => $qualification->id]);
        DB::table('recruitment_slug_redirects')->insert(['recruitment_id' => $job->id, 'old_slug' => 'old-officer']);
        Recruitment::create(['title' => 'Hidden fixture', 'slug' => 'hidden-fixture',
            'organization_id' => $job->organization_id, 'recruitment_year' => $job->recruitment_year]);
        $root = '/api/v1/recruitments';
        $this->getJson($root.'?'.http_build_query(['scope' => 'open', 'q' => 'કાલ્પનિક', 'qualification' => $qualification->slug,
            'district' => $district->slug, 'category' => $category->slug]))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.public_id', $job->public_id);
        $this->getJson($root.'?q=FIX-042')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($root.'?category=fixture-other')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($root.'/old-officer')->assertRedirect($root.'/'.$job->slug)->assertStatus(301);
        $this->getJson($root.'/'.$job->slug)->assertOk()->assertJsonPath('data.job_posting.@type', 'JobPosting')
            ->assertJsonPath('data.job_posting.jobLocation.0.address.addressLocality', $district->name_en);

        $probe = '/api/v1/recruitment-discovery/slug/';
        $this->call('HEAD', $probe.$job->slug)->assertNoContent();
        $this->call('HEAD', $probe.'old-officer')->assertStatus(301)->assertRedirect('/jobs/'.$job->slug);
        $this->call('HEAD', $probe.'hidden-fixture')->assertNotFound();
        $this->call('HEAD', $probe.'missing-fixture')->assertNotFound();

        $this->travel(2)->days();
        $this->getJson($root.'/'.$job->slug)->assertOk()->assertJsonPath('data.job_posting', null);
        $this->getJson($root.'?scope=archive')->assertOk()->assertJsonPath('data.0.slug', $job->slug);
        $this->getJson('/api/v1/recruitment-discovery/filters')->assertOk()->assertJsonPath('data.years.0', $now->year);
        $sitemap = '/api/v1/recruitment-discovery/sitemap';
        $this->getJson($sitemap)->assertOk()->assertJsonPath('data.jobs', 1);
        $this->getJson($sitemap.'/jobs')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', $job->slug);
    }
}
