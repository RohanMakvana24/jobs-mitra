<?php

namespace Database\Seeders;

use App\Support\Sources\SourceUrl;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SourceRegistrySeeder extends Seeder
{
    public function run(): void
    {
        $url = 'https://www.freejobalert.com/';
        $values = [
            'base_url' => $url,
            'normalized_base_hash' => hash('sha256', (string) SourceUrl::normalize($url)),
            'verification_status' => 'unreviewed',
            'verification_evidence' => null,
            'permission_status' => 'pending_review',
            'robots_review_status' => 'allowed',
            'terms_review_status' => 'unreviewed',
            'trust_level' => 'unverified_discovery',
            'updated_at' => now(),
        ];

        DB::table('sources')->insertOrIgnore($values + [
            'slug' => 'freejobalert',
            'name' => 'FreeJobAlert',
            'source_type' => 'unofficial',
            'organization_id' => null,
            'is_enabled' => false,
            'created_at' => now(),
        ]);

        DB::table('sources')->where('slug', 'freejobalert')
            ->where('config_version', 0)
            ->where('is_enabled', false)
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('source_crawl_configs')
                ->whereColumn('source_crawl_configs.source_id', 'sources.id'))
            ->update($values);
    }
}
