<?php

namespace Tests\Feature;

use Database\Seeders\MasterDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SourceRegistrySeederTest extends TestCase
{
    public function test_master_data_seeds_only_freejobalert_as_a_source(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        Artisan::call('migrate');
        $this->seed(MasterDataSeeder::class);

        $this->assertDatabaseCount('sources', 1);
        $this->assertDatabaseHas('sources', [
            'slug' => 'freejobalert',
            'source_type' => 'unofficial',
            'trust_level' => 'unverified_discovery',
            'is_enabled' => false,
        ]);
        $this->assertDatabaseCount('source_endpoints', 0);
    }
}
