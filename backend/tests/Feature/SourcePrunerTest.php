<?php

namespace Tests\Feature;

use App\Support\Sources\SourcePruner;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class SourcePrunerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        Artisan::call('migrate');
    }

    public function test_it_keeps_the_named_source_and_deletes_others_with_a_backup(): void
    {
        $keep = DB::table('sources')->insertGetId(['slug' => 'freejobalert', 'name' => 'FreeJobAlert', 'base_url' => 'https://www.freejobalert.com/', 'source_type' => 'unofficial']);
        DB::table('sources')->insert(['slug' => 'ojas', 'name' => 'OJAS', 'base_url' => 'https://ojas.gujarat.gov.in/', 'source_type' => 'official']);

        $result = app(SourcePruner::class)->prune(['freejobalert'], storage_path('app/test-backups'));

        $this->assertSame(1, $result['deleted']);
        $this->assertDatabaseCount('sources', 1);
        $this->assertDatabaseHas('sources', ['id' => $keep, 'slug' => 'freejobalert']);
        $this->assertFileExists($result['backup']);
    }

    public function test_it_aborts_and_deletes_nothing_when_a_child_row_exists(): void
    {
        DB::table('sources')->insert(['slug' => 'freejobalert', 'name' => 'FreeJobAlert', 'base_url' => 'https://www.freejobalert.com/', 'source_type' => 'unofficial']);
        $doomed = DB::table('sources')->insertGetId(['slug' => 'ojas', 'name' => 'OJAS', 'base_url' => 'https://ojas.gujarat.gov.in/', 'source_type' => 'official']);
        DB::table('source_endpoints')->insert(['source_id' => $doomed, 'endpoint_type' => 'listing', 'url' => 'https://ojas.gujarat.gov.in/', 'url_hash' => hash('sha256', 'https://ojas.gujarat.gov.in/')]);

        try {
            app(SourcePruner::class)->prune(['freejobalert'], storage_path('app/test-backups'));
            $this->fail('Expected the pruner to abort.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('source_endpoints', $exception->getMessage());
        }

        $this->assertDatabaseCount('sources', 2);
    }

    public function test_it_aborts_when_a_requested_keep_slug_does_not_exist(): void
    {
        DB::table('sources')->insert(['slug' => 'ojas', 'name' => 'OJAS', 'base_url' => 'https://ojas.gujarat.gov.in/', 'source_type' => 'official']);

        try {
            app(SourcePruner::class)->prune(['freejobalert'], storage_path('app/test-backups'));
            $this->fail('Expected the pruner to abort on an unknown keep slug.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('freejobalert', $exception->getMessage());
        }

        $this->assertDatabaseCount('sources', 1);
    }

    public function test_it_aborts_when_a_soft_referencing_child_row_exists(): void
    {
        DB::table('sources')->insert(['slug' => 'freejobalert', 'name' => 'FreeJobAlert', 'base_url' => 'https://www.freejobalert.com/', 'source_type' => 'unofficial']);
        $doomed = DB::table('sources')->insertGetId(['slug' => 'ojas', 'name' => 'OJAS', 'base_url' => 'https://ojas.gujarat.gov.in/', 'source_type' => 'official']);
        $qualification = DB::table('qualifications')->insertGetId(['name_en' => 'Graduate', 'slug' => 'graduate']);
        DB::table('qualification_aliases')->insert([
            'qualification_id' => $qualification,
            'alias' => 'Any Graduate',
            'normalized_alias' => 'any graduate',
            'source_id' => $doomed,
        ]);

        try {
            app(SourcePruner::class)->prune(['freejobalert'], storage_path('app/test-backups'));
            $this->fail('Expected the pruner to abort.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('qualification_aliases', $exception->getMessage());
        }

        $this->assertDatabaseCount('sources', 2);
        $this->assertDatabaseHas('qualification_aliases', ['source_id' => $doomed]);
    }
}
