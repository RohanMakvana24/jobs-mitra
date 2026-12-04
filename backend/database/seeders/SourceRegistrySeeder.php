<?php

namespace Database\Seeders;

use App\Support\Sources\SourceUrl;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SourceRegistrySeeder extends Seeder
{
    public function run(): void
    {
        $entries = [
            ['ojas', 'OJAS Gujarat', 'https://ojas.gujarat.gov.in/', 'official', null, 'https://gsssb.gujarat.gov.in/Index'],
            ['gsssb', 'GSSSB', 'https://gsssb.gujarat.gov.in/', 'official', 'gsssb', 'https://gsssb.gujarat.gov.in/Index'],
            ['gpssb', 'GPSSB', 'https://gpssb.gujarat.gov.in/', 'official', 'gpssb', 'https://gpssb.gujarat.gov.in/'],
            ['gujarat-high-court', 'Gujarat High Court', 'https://gujarathighcourt.nic.in/', 'official', 'gujarat-high-court', 'https://gujarathighcourt.nic.in/currentopenings'],
            ['state-examination-board', 'State Examination Board', 'https://www.sebexam.org/', 'official', 'state-examination-board', 'https://www.sebexam.org/'],
            ['maru-gujarat', 'Maru Gujarat', 'https://www.marugujarat.in/', 'unofficial', null, null],
            ['freejobalert', 'FreeJobAlert', 'https://www.freejobalert.com/', 'unofficial', null, null],
        ];
        foreach ($entries as [$slug, $name, $url, $type, $organization, $evidence]) {
            $values = [
                'base_url' => $url,
                'normalized_base_hash' => hash('sha256', SourceUrl::normalize($url)),
                'verification_status' => $evidence ? 'authority_verified' : 'unreviewed',
                'verification_evidence' => $evidence,
                'permission_status' => 'pending_review',
                'trust_level' => $type === 'official' ? 'official_primary' : 'unverified_discovery',
                'updated_at' => now(),
            ];
            DB::table('sources')->insertOrIgnore($values + [
                'slug' => $slug, 'name' => $name, 'source_type' => $type,
                'organization_id' => $organization ? DB::table('organizations')->where('slug', $organization)->value('id') : null,
                'is_enabled' => false, 'created_at' => now(),
            ]);
            DB::table('sources')->where('slug', $slug)->where('base_url', 'https://example.invalid/source-review-required')
                ->where('config_version', 0)->where('permission_status', 'unreviewed')->where('is_enabled', false)
                ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('source_crawl_configs')
                    ->whereColumn('source_crawl_configs.source_id', 'sources.id'))
                ->update($values);
        }
    }
}
