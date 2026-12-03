<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Recruitment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseArchitectureTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() !== 'mysql' || DB::connection()->getDatabaseName() !== 'jobsmitra_phase02_test') {
            $this->markTestSkipped('Requires isolated jobsmitra_phase02_test MySQL-compatible database');
        }
    }

    private function recruitment(string $suffix = 'one', int $year = 2026): Recruitment
    {
        $org = Organization::firstOrCreate(['slug' => 'fictional-test-org'], ['name_en' => 'FICTIONAL Test Organization']);

        return Recruitment::create(['slug' => 'fictional-test-'.$suffix, 'title' => 'કાલ્પનિક ભરતી '.$suffix, 'organization_id' => $org->id, 'recruitment_year' => $year]);
    }

    public function test_recruitment_identity_posts_and_history(): void
    {
        $recruitment = $this->recruitment();
        $this->assertNotEmpty($recruitment->public_id);
        $recruitment->posts()->create(['title' => 'Post A', 'advertised_vacancies' => null]);
        $recruitment->posts()->create(['title' => 'Post B', 'advertised_vacancies' => 10]);
        $this->assertCount(2, $recruitment->posts);
        $this->assertNull($recruitment->posts->first()->advertised_vacancies);
        $recruitment->updates()->create(['update_type' => 'result_declared', 'title' => '2027 result', 'official_publication_date' => '2027-01-10']);
        $this->assertSame(2026, $recruitment->fresh()->recruitment_year);
        $this->assertSame('કાલ્પનિક ભરતી one', $recruitment->fresh()->title);
        $this->expectException(\LogicException::class);
        $recruitment->update(['slug' => 'changed']);
    }

    public function test_scoped_identifier_and_outbox_uniqueness(): void
    {
        $a = $this->recruitment('a');
        $b = $this->recruitment('b', 2027);
        foreach ([$a, $b] as $item) {
            DB::table('recruitment_identifiers')->insert(['recruitment_id' => $item->id, 'organization_id' => $item->organization_id, 'recruitment_year' => $item->recruitment_year, 'identifier_type' => 'advertisement', 'raw_value' => 'ABC/1', 'normalized_value' => 'abc1']);
        }
        $this->assertSame(2, DB::table('recruitment_identifiers')->where('normalized_value', 'abc1')->count());
        DB::table('outbox_events')->insert(['event_type' => 'test', 'aggregate_type' => 'recruitment', 'aggregate_id' => $a->id, 'payload' => '{}', 'idempotency_key' => 'test-key']);
        $this->expectException(QueryException::class);
        DB::table('outbox_events')->insert(['event_type' => 'test', 'aggregate_type' => 'recruitment', 'aggregate_id' => $a->id, 'payload' => '{}', 'idempotency_key' => 'test-key']);
    }

    public function test_watchlist_and_saved_records_are_independent(): void
    {
        $recruitment = $this->recruitment('watch');
        $user = User::factory()->create();
        DB::table('saved_recruitments')->insert(['user_id' => $user->id, 'recruitment_id' => $recruitment->id]);
        $this->assertSame(0, DB::table('recruitment_watchlists')->where('user_id', $user->id)->count());
        DB::table('recruitment_watchlists')->insert(['user_id' => $user->id, 'recruitment_id' => $recruitment->id]);
        $this->assertSame(1, $user->watchedRecruitments()->count());
    }

    public function test_historical_paper_can_exist_without_recruitment(): void
    {
        $org = Organization::firstOrCreate(['slug' => 'fictional-test-org'], ['name_en' => 'FICTIONAL Test Organization']);
        $id = DB::table('question_papers')->insertGetId(['title' => 'FICTIONAL paper', 'organization_id' => $org->id, 'exam_year' => 2024]);
        $this->assertNull(DB::table('question_papers')->where('id', $id)->value('recruitment_exam_stage_id'));
    }

    public function test_date_revision_preserves_old_and_new_values(): void
    {
        $recruitment = $this->recruitment('date');
        $date = $recruitment->importantDates()->create(['event_type' => 'application_deadline', 'end_date' => '2027-02-15', 'precision' => 'date']);
        $date->revisions()->create(['old_end_date' => '2027-01-31', 'new_end_date' => '2027-02-15', 'reason' => 'FICTIONAL extension']);
        $this->assertSame('2027-01-31', $date->revisions->first()->old_end_date);
        $this->assertSame('2027-02-15', $date->end_date->toDateString());
        $this->assertNull($date->end_at);
    }

    public function test_same_source_url_cannot_link_two_recruitments(): void
    {
        $a = $this->recruitment('source-a');
        $b = $this->recruitment('source-b');
        $sourceId = DB::table('sources')->insertGetId(['name' => 'FICTIONAL source', 'slug' => 'fictional-source', 'base_url' => 'https://example.invalid', 'source_type' => 'unofficial']);
        $row = ['source_id' => $sourceId, 'source_url' => 'https://example.invalid/item', 'source_url_hash' => hash('sha256', 'https://example.invalid/item')];
        DB::table('recruitment_source_links')->insert($row + ['recruitment_id' => $a->id]);
        $this->expectException(QueryException::class);
        DB::table('recruitment_source_links')->insert($row + ['recruitment_id' => $b->id]);
    }

    public function test_blog_slug_is_unique(): void
    {
        DB::table('blogs')->insert(['slug' => 'fictional-post', 'title' => 'FICTIONAL article']);
        $this->expectException(QueryException::class);
        DB::table('blogs')->insert(['slug' => 'fictional-post', 'title' => 'Duplicate']);
    }
}
