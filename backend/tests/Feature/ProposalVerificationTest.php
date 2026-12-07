<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class ProposalVerificationTest extends TestCase
{
    private const API = '/api/v1/admin/verification';

    public function test_verified_identity_links_two_sources_to_one_draft_update(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array', 'cache.limiter' => 'array']);
        Artisan::call('migrate');
        $this->seed(MasterDataSeeder::class);
        $this->getJson(self::API)->assertUnauthorized();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'super-admin')->value('id'));
        $this->actingAs($admin->fresh(), 'web');

        $identity = ['organization_id' => DB::table('organizations')->value('id'),
            'recruitment_year' => 2026, 'advertisement_number' => 'QA/2026/01'];
        $record = $this->postJson('/api/v1/admin/recruitments', $identity + ['title' => 'Fictional recruitment'])
            ->assertCreated()->json('data');
        $other = $this->postJson('/api/v1/admin/recruitments', array_replace($identity, [
            'title' => 'Separate fictional recruitment', 'advertisement_number' => 'QA/2026/02',
        ]))->assertCreated()->json('data');
        $first = $this->proposal('fixture-a', 'https://a.example.org/notice');
        $duplicate = $this->proposal('fixture-b', 'https://b.example.org/notice');

        $this->getJson(self::API.'/organizations')->assertOk()->assertJsonStructure(['data' => [['id', 'name']]]);
        $this->getJson(self::API.'?id='.$first)->assertOk()->assertJsonPath('data.0.proposal.kind', 'exam_date');
        $this->getJson(self::API.'/'.$first.'/matches?'.http_build_query(array_replace($identity, [
            'advertisement_number' => 'QA-2026-01',
        ])))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.public_id', $record['public_id']);

        $firstDecision = self::API.'/'.$first.'/decision';
        $this->postJson($firstDecision, ['action' => 'hold', 'reason' => 'Confirm the board notice.'])
            ->assertOk()->assertJsonPath('data.status', 'pending');
        $decision = $identity + [
            'action' => 'link', 'reason' => 'Government syllabus confirms the advert.',
            'title' => 'Fictional syllabus', 'kind' => 'syllabus', 'recruitment_id' => $record['id'],
            'official_url' => 'https://example.gujarat.gov.in/notice/1.pdf',
        ];
        $this->postJson($firstDecision, array_replace($decision, ['recruitment_id' => $other['id']]))
            ->assertUnprocessable();
        $this->postJson($firstDecision, array_replace($decision, ['official_url' => 'https://example.com/fake']))
            ->assertUnprocessable();
        $update = $this->postJson($firstDecision, $decision)->assertOk()
            ->assertJsonPath('data.status', 'linked')->json('data.update_id');
        $this->postJson($firstDecision, $decision)->assertOk()->assertJsonPath('data.update_id', $update);
        $this->postJson(self::API.'/'.$duplicate.'/decision', $decision)->assertOk()
            ->assertJsonPath('data.update_id', $update);
        $this->postJson($firstDecision, ['action' => 'reject', 'reason' => 'Attempt to replace a final decision.'])
            ->assertConflict();

        $this->assertDatabaseCount('recruitments', 2);
        $this->assertDatabaseCount('recruitment_source_links', 2);
        $this->assertDatabaseCount('verification_decisions', 3);
        $this->assertDatabaseCount('verification_evidence', 2);
        $this->assertDatabaseHas('verification_conflicts', ['extracted_record_id' => $first, 'field_name' => 'advertisement_number']);
        $this->assertDatabaseCount('recruitment_updates', 1);

        $this->assertDatabaseHas('recruitment_updates', [
            'id' => $update, 'recruitment_id' => $record['id'], 'update_type' => 'syllabus',
            'publication_status' => 'draft', 'published_at' => null,
        ]);
        $public = '/api/v1/recruitments/'.$record['slug'];
        $workflow = '/api/v1/admin/recruitments/'.$record['public_id'];
        $this->postJson($workflow.'/submit-review')->assertOk();
        $this->postJson($workflow.'/verify', ['evidence_url' => $decision['official_url']])->assertOk();
        $this->postJson($workflow.'/approve')->assertOk();
        config(['publishing.enabled' => false]);
        $this->artisan('jobsmitra:publish-verified')->assertExitCode(1);
        config(['publishing.enabled' => true]);
        // Publish the parent separately to exercise checkpointed notice publication.
        $this->postJson($workflow.'/publish')->assertOk();
        $this->getJson($public.'/updates')->assertOk()->assertJsonCount(0, 'data');
        $command = ['source' => 'fixture-a', 'from' => 2026, 'to' => 2026, '--limit' => 1];
        $this->artisan('jobsmitra:backfill-verified', $command)->assertExitCode(0);
        $this->assertDatabaseHas('historical_backfill_runs', ['status' => 'running']);
        $this->assertDatabaseHas('historical_backfill_checkpoints', ['cursor' => (string) $update, 'processed_count' => 1]);
        $this->artisan('jobsmitra:backfill-verified', $command)->assertExitCode(0);
        $this->artisan('jobsmitra:backfill-verified', $command)->assertExitCode(0);
        $this->assertDatabaseHas('historical_backfill_runs', ['status' => 'completed']);
        $this->assertDatabaseCount('historical_backfill_checkpoints', 2);
        $this->getJson($public.'/updates')->assertOk()->assertJsonCount(1, 'data');
        $this->assertDatabaseHas('outbox_events', ['idempotency_key' => 'recruitment-update:'.$update]);
        $this->assertDatabaseCount('recruitment_timeline_events', 1);
        $this->postJson($workflow.'/archive')->assertOk();
        $this->getJson($public)->assertOk()->assertJsonPath('data.public_id', $record['public_id']);

        $otherWorkflow = '/api/v1/admin/recruitments/'.$other['public_id'];
        $this->postJson($otherWorkflow.'/submit-review')->assertOk();
        $this->postJson($otherWorkflow.'/verify', ['evidence_url' => $decision['official_url']])->assertOk();
        $this->postJson($otherWorkflow.'/approve')->assertOk();
        $this->artisan('jobsmitra:publish-verified')->expectsOutput('Published 1 recruitments and 0 updates.')->assertExitCode(0);
        $this->artisan('jobsmitra:publish-verified')->expectsOutput('Published 0 recruitments and 0 updates.')->assertExitCode(0);
        $this->getJson('/api/v1/recruitments/'.$other['slug'])->assertOk()->assertJsonPath('data.public_id', $other['public_id']);
        $this->assertDatabaseHas('recruitments', ['id' => $record['id'], 'slug' => $record['slug'], 'public_id' => $record['public_id']]);

        $distinct = $this->proposal('fixture-c', 'https://c.example.org/other-notice');
        $this->postJson(self::API.'/'.$distinct.'/decision', array_replace($decision, [
            'recruitment_id' => $other['id'], 'advertisement_number' => 'QA/2026/02',
            'kind' => 'recruitment', 'title' => 'Separate fictional recruitment',
            'application_deadline' => '2026-12-31', 'vacancies' => 12,
            'apply_url' => 'https://example.gujarat.gov.in/apply/2',
        ]))->assertOk()->assertJsonPath('data.recruitment_id', $other['id'])
            ->assertJsonPath('data.application_deadline', '2026-12-31')
            ->assertJsonPath('data.update_id', null);
        $this->assertDatabaseHas('recruitments', ['id' => $other['id'], 'application_deadline' => null]);
        $this->assertDatabaseCount('recruitment_updates', 1);
    }

    private function proposal(string $slug, string $url): int
    {
        $source = DB::table('sources')->insertGetId(['slug' => $slug, 'name' => $slug,
            'base_url' => $url, 'source_type' => 'unofficial']);
        $payload = json_encode(['title' => 'Fictional syllabus', 'kind' => 'exam_date',
            'advertisement_number' => 'WRONG/02'], JSON_THROW_ON_ERROR);
        $fingerprint = hash('sha256', $payload);
        $item = DB::table('discovered_items')->insertGetId(['source_id' => $source, 'url' => $url,
            'url_hash' => hash('sha256', $url), 'content_fingerprint' => $fingerprint, 'discovered_at' => now()]);
        $snapshot = DB::table('source_snapshots')->insertGetId(['discovered_item_id' => $item,
            'content_fingerprint' => $fingerprint, 'discovery_metadata' => $payload, 'captured_at' => now()]);
        $job = DB::table('extraction_jobs')->insertGetId(['discovered_item_id' => $item,
            'source_snapshot_id' => $snapshot, 'status' => 'success']);
        $attempt = DB::table('extraction_attempts')->insertGetId(['extraction_job_id' => $job, 'status' => 'success', 'method' => 'ai']);

        return DB::table('extracted_records')->insertGetId(['extraction_attempt_id' => $attempt,
            'payload' => $payload, 'schema_version' => '1']);
    }
}
