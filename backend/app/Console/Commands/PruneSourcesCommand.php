<?php

namespace App\Console\Commands;

use App\Support\Sources\SourcePruner;
use Illuminate\Console\Command;

class PruneSourcesCommand extends Command
{
    protected $signature = 'sources:prune
        {--keep=freejobalert : Source slug(s) to keep, comma separated}
        {--force : Allow pruning in production}';

    protected $description = 'Delete sources except the named ones after a JSON backup';

    public function handle(SourcePruner $pruner): int
    {
        if (app()->environment('production') && ! $this->option('force')) {
            $this->error('Refusing to prune sources in production without --force.');

            return self::FAILURE;
        }

        $keep = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('keep')))));
        if ($keep === []) {
            $this->error('Provide at least one --keep=slug.');

            return self::FAILURE;
        }

        $result = $pruner->prune($keep, storage_path('app/source-backups'));

        $this->info(sprintf(
            'Kept %s; deleted %d source(s). Backup: %s',
            implode(', ', $result['kept']),
            $result['deleted'],
            $result['backup'],
        ));

        return self::SUCCESS;
    }
}
