<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class ExamResourceTest extends TestCase
{
    private const ADMIN = '/api/v1/admin/exam-resources';

    private const PUBLIC = '/api/v1/exam-resources';

    public function test_independent_paper_preserves_published_attachment_through_revisions_and_archive(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array', 'cache.limiter' => 'array']);
        Artisan::call('migrate');
        $this->seed(MasterDataSeeder::class);
        $this->getJson(self::ADMIN)->assertUnauthorized();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'super-admin')->value('id'));
        $this->actingAs($admin->fresh(), 'web');
        $type = DB::table('examination_types')->insertGetId(['name_en' => 'Fictional exam', 'slug' => 'fixture-exam']);
        $draft = ['kind' => 'papers', 'exam_year' => 1984, 'examination_type_id' => $type, 'title' => 'Fictional paper',
            'evidence_url' => 'https://example.gov.in/paper', 'attachment_url' => 'https://example.gov.in/paper-v1.pdf', 'reason' => 'Initial entry'];
        $id = $this->postJson(self::ADMIN, $draft)->assertCreated()->json('data.public_id');
        $path = self::ADMIN.'/'.$id;
        $this->getJson(self::ADMIN.'?kind=papers')->assertOk()->assertJsonPath('data.0.title', 'Fictional paper');
        $this->getJson(self::PUBLIC)->assertOk()->assertJsonCount(0, 'data');
        $this->postJson($path.'/publish', ['version' => 1])->assertOk();
        $change = array_replace($draft, ['version' => 1, 'reason' => 'Corrected attachment',
            'attachment_url' => 'https://example.gov.in/paper-v2.pdf']);
        $this->postJson($path.'/revisions', $change)->assertCreated()->assertJsonPath('data.version', 2);
        $this->postJson($path.'/revisions', $change)->assertConflict();
        $this->postJson($path.'/publish', ['version' => 1])->assertConflict();
        $this->getJson(self::PUBLIC.'?year=1984')->assertOk()->assertJsonPath('data.0.attachment_url', $draft['attachment_url']);
        $this->getJson($path.'/history')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.attachment_url', $draft['attachment_url']);
        $this->postJson($path.'/publish', ['version' => 2])->assertOk();
        $this->postJson($path.'/archive')->assertOk();
        $this->getJson(self::PUBLIC)->assertOk()->assertJsonPath('data.0.public_id', $id)
            ->assertJsonPath('data.0.attachment_url', $change['attachment_url']);

        $recruitment = '/api/v1/admin/recruitments';
        $identity = ['organization_id' => DB::table('organizations')->value('id'), 'recruitment_year' => 2026];
        $first = $this->postJson($recruitment, $identity + ['title' => 'Fictional recruitment A', 'advertisement_number' => 'A-1'])
            ->assertCreated()->json('data');
        $second = $this->postJson($recruitment, $identity + ['title' => 'Fictional recruitment B', 'advertisement_number' => 'B-1'])
            ->assertCreated()->json('data');
        $stage = $this->postJson(self::ADMIN.'/stages', ['recruitment_id' => $first['id'], 'name' => 'Preliminary'])
            ->assertOk()->json('data.id');
        $scheduled = array_replace($draft, ['kind' => 'calendar', 'exam_year' => 2026,
            'recruitment_id' => $second['id'], 'recruitment_exam_stage_id' => $stage, 'exam_date' => '2026-12-30']);
        $this->postJson(self::ADMIN, $scheduled)->assertUnprocessable()->assertJsonValidationErrors('recruitment_exam_stage_id');
        $schedule = $this->postJson(self::ADMIN, array_replace($scheduled, ['recruitment_id' => $first['id']]))
            ->assertCreated()->json('data.public_id');
        $this->postJson(self::ADMIN.'/'.$schedule.'/publish', ['version' => 1])->assertOk();
        $query = self::PUBLIC.'?recruitment='.$first['slug'];
        $this->getJson($query)->assertOk()->assertJsonCount(0, 'data');
        $parent = $recruitment.'/'.$first['public_id'];
        $this->postJson($parent.'/submit-review')->assertOk();
        $this->postJson($parent.'/verify', ['evidence_url' => $draft['evidence_url']])->assertOk();
        $this->postJson($parent.'/approve')->assertOk();
        $this->postJson($parent.'/publish')->assertOk();
        $this->postJson($parent.'/archive')->assertOk();
        $this->getJson($query)->assertOk()->assertJsonPath('data.0.stage_name', 'Preliminary')
            ->assertJsonPath('data.0.exam_date', '2026-12-30');
    }
}
