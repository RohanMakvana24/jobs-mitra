<?php

namespace App\Support\Sources;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

final class SourcePruner
{
    private const REFERENCING_TABLES = [
        'crawl_runs',
        'discovered_items',
        'document_source_links',
        'historical_backfill_runs',
        'qualification_aliases',
        'recruitment_source_links',
        'source_configuration_revisions',
        'source_crawl_configs',
        'source_endpoints',
        'source_permission_reviews',
        'source_sync_states',
        'verification_evidence',
    ];

    /**
     * @param  array<int, string>  $keepSlugs
     * @return array{kept: array<int, string>, deleted: int, backup: string}
     */
    public function prune(array $keepSlugs, string $backupDir): array
    {
        $keepSlugs = array_values(array_unique(array_filter(array_map('trim', $keepSlugs))));
        if ($keepSlugs === []) {
            throw new RuntimeException('Provide at least one source slug to keep.');
        }

        return DB::transaction(function () use ($keepSlugs, $backupDir) {
            $knownSlugs = DB::table('sources')->whereIn('slug', $keepSlugs)->pluck('slug')->all();
            $missing = array_values(array_diff($keepSlugs, $knownSlugs));
            if ($missing !== []) {
                throw new RuntimeException('Cannot prune: keep slug(s) not found: '.implode(', ', $missing).'.');
            }

            $targets = DB::table('sources')->whereNotIn('slug', $keepSlugs)->orderBy('id')->get();
            $ids = $targets->pluck('id')->all();

            foreach (self::REFERENCING_TABLES as $table) {
                if (! Schema::hasTable($table)) {
                    continue;
                }
                if (DB::table($table)->whereIn('source_id', $ids)->exists()) {
                    throw new RuntimeException("Cannot delete sources with rows in {$table}.");
                }
            }

            File::ensureDirectoryExists($backupDir);
            $backup = rtrim($backupDir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'sources-'.now('UTC')->format('Ymd_His').'.json';
            File::put($backup, json_encode([
                'removed_at' => now('UTC')->toIso8601String(),
                'kept' => $keepSlugs,
                'sources' => $targets->map(fn ($row) => (array) $row)->all(),
            ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

            $deleted = $ids === [] ? 0 : DB::table('sources')->whereIn('id', $ids)->delete();

            return ['kept' => $keepSlugs, 'deleted' => $deleted, 'backup' => $backup];
        });
    }
}
