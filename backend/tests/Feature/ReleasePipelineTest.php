<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\FreeJobAlertRssSeeder;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class ReleasePipelineTest extends TestCase
{
    private const CRAWLER = '/api/v1/internal/crawler';

    private const EXTRACTION = '/api/v1/internal/extraction';

    private const TOKEN = 'release-test-only-worker-token-123456';

    private const FEED = 'https://www.freejobalert.com/feed/';

    private const DISCOVERY_URL = 'https://www.freejobalert.com/fictional-release-test/';

    private const OFFICIAL_URL = 'https://example.gujarat.gov.in/fictional-release-test.pdf';

    private const TITLE = 'Fictional recruitment syllabus';

    private const ADVERTISEMENT = 'QA/2026/01';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'cache.limiter' => 'array',
            'session.driver' => 'array',
            'crawler_worker.token' => self::TOKEN,
            'crawler_worker.execution_enabled' => true,
            'crawler_worker.public_rss_urls' => [],
            'openrouter.execution_enabled' => true,
            'openrouter.detail_sources' => [],
            'publishing.enabled' => true,
        ]);
        Http::preventStrayRequests();
        $this->artisan('migrate')->assertExitCode(0);
        $this->seed([MasterDataSeeder::class, FreeJobAlertRssSeeder::class]);
        $this->freezeTime();
    }

    public function test_discovered_notice_is_reviewed_published_and_delivered_once_to_a_follower(): void
    {
        $discovery = $this->discoverNotice();
        $this->assertDatabaseCount('recruitments', 0);

        $admin = $this->userWithRole('super-admin');
        $this->actingAs($admin, 'web');
        $proposal = $this->extractNotice($discovery);

        $identity = [
            'organization_id' => DB::table('organizations')->value('id'),
            'recruitment_year' => 2026,
            'advertisement_number' => self::ADVERTISEMENT,
        ];
        $adminRecruitments = '/api/v1/admin/recruitments';
        $record = $this->postJson($adminRecruitments, $identity + ['title' => 'Fictional board recruitment'])
            ->assertCreated()->json('data');
        $workflow = $adminRecruitments.'/'.$record['public_id'];
        $public = '/api/v1/recruitments/'.$record['slug'];
        $this->getJson($public)->assertNotFound();

        $this->postJson($workflow.'/submit-review')->assertOk();
        $this->postJson($workflow.'/verify', ['evidence_url' => self::OFFICIAL_URL])->assertOk();
        $this->postJson($workflow.'/approve')->assertOk();
        $this->artisan('jobsmitra:publish-verified')->assertExitCode(0);
        $this->getJson($public)->assertOk()->assertJsonPath('data.public_id', $record['public_id']);

        $student = $this->userWithRole('student');
        $this->actingAs($student, 'web');
        $this->patchJson('/api/v1/student/job/'.$record['slug'], ['following' => true])
            ->assertOk()->assertJsonPath('data.following', true);
        $this->patchJson('/api/v1/student/preferences', [
            'alerts' => [
                'updates' => ['in_app' => true, 'email' => true],
                'deadline' => ['in_app' => false, 'email' => false],
                'matches' => ['in_app' => false, 'email' => false],
            ],
        ])->assertOk();

        $this->actingAs($admin, 'web');
        $decision = $identity + [
            'action' => 'link',
            'reason' => 'Fictional board notice confirms the syllabus and reference.',
            'title' => self::TITLE,
            'kind' => 'syllabus',
            'recruitment_id' => $record['id'],
            'official_url' => self::OFFICIAL_URL,
        ];
        $decisionPath = '/api/v1/admin/verification/'.$proposal.'/decision';
        $update = $this->postJson($decisionPath, $decision)->assertOk()
            ->assertJsonPath('data.status', 'linked')->json('data.update_id');
        $this->postJson($decisionPath, $decision)->assertOk()->assertJsonPath('data.update_id', $update);
        $this->getJson($public.'/updates')->assertOk()->assertJsonCount(0, 'data');

        Mail::shouldReceive('raw')->once()->andReturnNull();
        $this->artisan('jobsmitra:student-alerts')->assertExitCode(0);
        $this->assertDatabaseCount('notifications', 0);

        $this->artisan('jobsmitra:publish-verified')->assertExitCode(0);
        $this->artisan('jobsmitra:student-alerts')->assertExitCode(0);
        $this->artisan('jobsmitra:publish-verified')->assertExitCode(0);
        $this->artisan('jobsmitra:student-alerts')->assertExitCode(0);

        $this->getJson($public.'/updates')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', self::TITLE);
        $this->getJson($public)->assertOk()->assertJsonPath('data.public_id', $record['public_id']);
        $this->assertDatabaseCount('recruitments', 1);
        $this->assertDatabaseCount('recruitment_source_links', 1);

        $this->actingAs($student, 'web');
        $this->getJson('/api/v1/student/notifications')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'updates')->assertJsonPath('data.0.slug', $record['slug'])
            ->assertJsonPath('data.0.title', self::TITLE);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $student->id,
            'recruitment_update_id' => $update,
        ]);
        $this->assertDatabaseCount('notification_deliveries', 1);
        $this->assertDatabaseHas('notification_deliveries', ['status' => 'sent', 'attempts' => 1]);
    }

    public function test_official_intake_matches_a_discovery_without_duplicating_the_public_recruitment(): void
    {
        $discovery = $this->discoverNotice();
        $this->actingAs($this->userWithRole('super-admin'), 'web');
        $proposal = $this->extractNotice($discovery);
        config(['publishing.gpsc_enabled' => true, 'publishing.match_discoveries' => true]);
        $advertisement = '999/2026-27';
        $title = 'Fictional GPSC vacancy';
        $official = 'https://gpsc.gujarat.gov.in/AdvertisementDetail?no=999&tab=Advertisement';
        $deadline = now('Asia/Kolkata')->addWeek();
        $this->postJson(self::CRAWLER.'/gpsc-recruitments', ['records' => [[
            'advertisement_number' => $advertisement, 'title' => $title,
            'vacancies' => 3, 'deadline' => $deadline->toIso8601String(), 'official_url' => $official,
            'apply_url' => 'https://gpsc-ojas.gujarat.gov.in/AdvtList.aspx?type=fixture',
        ]]], ['Authorization' => 'Bearer '.self::TOKEN])->assertOk()->assertJsonPath('data.created', 1);

        $payload = [
            'kind' => 'recruitment', 'title' => $title, 'organization' => 'GPSC',
            'advertisement_number' => $advertisement, 'vacancies' => 2,
        ];
        DB::table('extracted_records')->where('id', $proposal)->update(['payload' => json_encode($payload)]);
        $command = 'jobsmitra:match-official-recruitments';
        $this->artisan($command)->expectsOutput('Matched 0 discoveries to verified official recruitments.')->assertExitCode(0);
        DB::table('source_snapshots')->where('discovered_item_id', $discovery)->update([
            'discovery_metadata' => json_encode(['title' => $title]),
        ]);
        $this->artisan($command)->expectsOutput('Matched 0 discoveries to verified official recruitments.')->assertExitCode(0);
        DB::table('extracted_records')->where('id', $proposal)->update([
            'payload' => json_encode(array_replace($payload, ['vacancies' => 3])),
        ]);
        $this->artisan($command)->expectsOutput('Matched 1 discoveries to verified official recruitments.')->assertExitCode(0);
        $this->artisan($command)->expectsOutput('Matched 0 discoveries to verified official recruitments.')->assertExitCode(0);
        $this->artisan('jobsmitra:publish-verified')->assertExitCode(0);
        $this->assertDatabaseCount('recruitments', 1);
        $this->assertDatabaseCount('recruitment_source_links', 1);
        $this->assertDatabaseCount('recruitment_updates', 0);
        $this->assertDatabaseHas('verification_decisions', [
            'extracted_record_id' => $proposal, 'decision' => 'linked', 'reviewer_id' => null,
        ]);
        $this->assertDatabaseHas('recruitments', ['official_notification_url' => $official, 'publication_status' => 'published']);
    }

    private function discoverNotice(): int
    {
        $this->postJson(self::CRAWLER.'/claim')->assertUnauthorized();
        $headers = ['Authorization' => 'Bearer '.self::TOKEN];
        $this->postJson(self::CRAWLER.'/claim', [], $headers)->assertOk()->assertJsonPath('data', null);

        config(['crawler_worker.public_rss_urls' => [self::FEED]]);
        $claim = $this->postJson(self::CRAWLER.'/claim', [], $headers)->assertOk()
            ->assertJsonPath('data.url', self::FEED)->json('data');
        $this->postJson(self::CRAWLER.'/tasks/'.$claim['task_id'].'/complete', [
            'lease_token' => $claim['lease_token'],
            'items' => [['url' => self::DISCOVERY_URL, 'title' => self::TITLE, 'kind' => 'page']],
        ], $headers)->assertOk()->assertJsonPath('data.items_discovered', 1);

        $this->assertDatabaseCount('source_snapshots', 1);

        return DB::table('discovered_items')->where('url', self::DISCOVERY_URL)->value('id');
    }

    private function extractNotice(int $discovery): int
    {
        DB::table('openrouter_keys')->insert([
            'label' => 'Release fixture key',
            'encrypted_key' => Crypt::encryptString('release-fixture-key'),
            'last_four' => '-key',
            'enabled' => true,
        ]);
        $queue = '/api/v1/admin/extraction/queue';
        $payload = ['discovered_item_id' => $discovery];
        $this->postJson($queue, $payload)->assertUnprocessable();
        config(['openrouter.detail_sources' => ['freejobalert'], 'openrouter.auto_queue_enabled' => true]);
        $this->artisan('jobsmitra:queue-discoveries')->expectsOutput('Queued 1 recent discoveries for extraction.')->assertExitCode(0);
        $this->artisan('jobsmitra:queue-discoveries')->expectsOutput('Queued 0 recent discoveries for extraction.')->assertExitCode(0);
        $job = DB::table('extraction_jobs')->where('discovered_item_id', $discovery)->value('id');
        $headers = ['Authorization' => 'Bearer '.self::TOKEN];
        $claim = $this->postJson(self::EXTRACTION.'/claim', [], $headers)->assertOk()
            ->assertJsonPath('data.task_id', $job)->json('data');

        Http::fake(['https://openrouter.ai/api/v1/chat/completions' => Http::sequence()->push([
            'model' => 'test/example:free',
            'usage' => ['cost' => 0],
            'choices' => [[
                'finish_reason' => 'stop',
                'message' => ['content' => json_encode([
                    'kind' => 'other',
                    'title' => self::TITLE,
                    'advertisement_number' => self::ADVERTISEMENT,
                    'organization' => null,
                    'vacancies' => null,
                    'application_deadline' => null,
                    'apply_url' => null,
                ], JSON_THROW_ON_ERROR)],
            ]],
        ])]);
        $completion = self::EXTRACTION.'/tasks/'.$job.'/complete';
        $evidence = [
            'lease_token' => $claim['lease_token'],
            'text' => self::TITLE.' for advertisement '.self::ADVERTISEMENT.'.',
        ];
        $this->postJson($completion, $evidence, $headers)->assertOk()->assertJsonPath('data.status', 'success');
        $this->postJson($completion, $evidence, $headers)->assertOk()->assertJsonPath('data.status', 'success');
        $this->assertDatabaseCount('extracted_records', 1);
        $this->assertDatabaseHas('extracted_records', ['status' => 'unverified']);
        $this->assertDatabaseCount('recruitments', 0);

        return $this->getJson('/api/v1/admin/extraction')->assertOk()
            ->assertJsonPath('data.0.proposal.title', self::TITLE)->json('data.0.extracted_record_id');
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', $role)->value('id'));

        return $user->fresh();
    }
}
