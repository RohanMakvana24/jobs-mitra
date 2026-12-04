<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    private const ROOT = '/api/v1/admin/master-data';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array',
            'cache.limiter' => 'array',
        ]);
        Artisan::call('migrate');
        $this->seed(MasterDataSeeder::class);
    }

    private function login(string $role): void
    {
        $user = User::factory()->create(['account_status' => 'active']);
        $user->roles()->attach(Role::where('slug', $role)->value('id'));
        $this->actingAs($user, 'web');
    }

    public function test_student_is_forbidden(): void
    {
        $this->login('student');
        $this->getJson(self::ROOT)->assertForbidden();
        $this->postJson(self::ROOT.'/departments', ['name_en' => 'Test', 'slug' => 'test'])->assertForbidden();
    }

    public function test_hierarchy_rejects_cycles_and_archive_keeps_dependencies(): void
    {
        $this->login('super-admin');
        $url = self::ROOT.'/departments';
        $first = $this->postJson($url, ['name_en' => 'Parent', 'slug' => 'parent'])->assertCreated()->json('data.id');
        $second = $this->postJson($url, ['name_en' => 'Child', 'name_gu' => 'બાળ', 'slug' => 'child', 'parent_id' => $first])->assertCreated()->json('data.id');
        $this->putJson($url.'/'.$first, ['parent_id' => $second])->assertUnprocessable();
        $this->patchJson($url.'/'.$first.'/status', ['is_active' => false])->assertOk();
        $this->getJson($url.'/'.$first)->assertOk()->assertJsonPath('data.dependencies.0.count', 1);
        $this->getJson($url.'?q=બાળ&active=1')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson($url.'?sort=unknown')->assertUnprocessable();
        $this->assertDatabaseHas('audit_logs', ['entity_id' => $first, 'entity_type' => 'departments', 'action' => 'master-data.updated']);
    }

    public function test_aliases_preserve_original_and_conflicts_cannot_be_activated(): void
    {
        $this->login('super-admin');
        $url = self::ROOT.'/qualification-aliases';
        $id = DB::table('qualifications')->value('id');
        $record = $this->postJson($url, ['alias' => 'સ્ના-તક', 'qualification_id' => $id, 'verification_status' => 'ambiguous'])
            ->assertCreated()->assertJsonPath('data.alias', 'સ્ના-તક')->assertJsonPath('data.normalized_alias', 'સ્નાતક')->json('data.id');
        $this->postJson($url, ['alias' => 'સ્ના તક', 'qualification_id' => $id])->assertUnprocessable();
        $this->patchJson($url.'/'.$record.'/status', ['is_active' => true])->assertUnprocessable();
    }

    public function test_csv_preview_requires_confirmation_and_export_neutralizes_formulas(): void
    {
        $this->login('super-admin');
        $url = self::ROOT.'/departments';
        $file = fn () => UploadedFile::fake()->createWithContent('import.csv', "slug,name_en\nfictional-csv,=1+1\n");
        $token = $this->post($url.'/import/preview', ['mode' => 'create-only', 'file' => $file()], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.summary.create', 1)->json('data.confirmation_token');
        $this->assertDatabaseMissing('departments', ['slug' => 'fictional-csv']);
        $this->post($url.'/import', ['mode' => 'create-only', 'file' => $file(), 'confirmation_token' => $token, 'confirm' => '1'], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.summary.create', 1);
        $this->assertDatabaseHas('departments', ['slug' => 'fictional-csv', 'name_en' => '=1+1']);
        $response = $this->get($url.'/export.csv')->assertOk();
        $this->assertStringContainsString("'=1+1", $response->streamedContent());
    }
}
