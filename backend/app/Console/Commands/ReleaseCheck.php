<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

final class ReleaseCheck extends Command
{
    protected $signature = 'jobsmitra:release-check';

    protected $description = 'Check production configuration and service readiness without changing data';

    public function handle(): int
    {
        $failures = [];
        $required = [
            'Production application environment' => app()->environment('production'),
            'Debug disabled' => config('app.debug') === false,
            'Encryption key configured' => filled(config('app.key')),
            'HTTPS application and frontend URLs' => $this->https(config('app.url')) && $this->https(config('app.frontend_url')),
            'Secure session cookie' => config('session.secure') === true,
            'MySQL connection selected' => config('database.default') === 'mysql',
            'Redis cache selected' => config('cache.default') === 'redis',
        ];
        if (config('crawler_worker.execution_enabled') || config('openrouter.execution_enabled')) {
            $required['Dedicated worker credential configured'] = strlen((string) config('crawler_worker.token')) >= 32;
        }

        foreach ($required as $label => $passed) {
            if (! $passed) {
                $failures[] = $label;
            }
        }
        try {
            $version = DB::selectOne('SELECT VERSION() AS server_version')->server_version;
            if (! preg_match('/^8\./', $version) || stripos($version, 'MariaDB') !== false) {
                $failures[] = 'MySQL 8 server required';
            }
            $files = app('migrator')->getMigrationFiles(database_path('migrations'));
            if (array_diff(array_keys($files), DB::table('migrations')->pluck('migration')->all())) {
                $failures[] = 'Pending database migrations';
            }
        } catch (Throwable) {
            $failures[] = 'MySQL or migration tracking unavailable';
        }
        try {
            if (Redis::connection('cache')->ping() === false) {
                $failures[] = 'Redis cache connection unavailable';
            }
        } catch (Throwable) {
            $failures[] = 'Redis cache connection unavailable';
        }

        if ($failures) {
            foreach ($failures as $failure) {
                $this->error($failure);
            }

            return self::FAILURE;
        }

        $this->info('Production configuration, MySQL migrations and Redis checks passed.');

        return self::SUCCESS;
    }

    private function https(mixed $url): bool
    {
        return is_string($url) && filter_var($url, FILTER_VALIDATE_URL)
            && parse_url($url, PHP_URL_SCHEME) === 'https';
    }
}
