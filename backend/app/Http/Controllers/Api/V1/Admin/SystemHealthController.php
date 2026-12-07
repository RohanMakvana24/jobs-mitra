<?php

namespace App\Http\Controllers\Api\V1\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use PDO;
use Throwable;

class SystemHealthController
{
    public function __invoke(): JsonResponse
    {
        $checked = now()->toISOString();
        $services = [
            ['name' => 'Laravel API', 'status' => 'Healthy', 'checked_at' => $checked, 'response_ms' => null],
            $this->probe('MySQL', function () {
                $configuration = DB::connection()->getConfig();
                $configuration['options'][PDO::ATTR_TIMEOUT] = 2;
                $connection = DB::connectUsing('admin-health-probe', $configuration);

                try {
                    return $connection->selectOne('SELECT 1 AS healthy')->healthy == 1;
                } finally {
                    DB::purge('admin-health-probe');
                }
            }),
            $this->probe('Redis', fn () => Redis::connection('health')->ping() !== false),
        ];

        foreach (['Python crawler', 'Celery workers', 'Celery Beat', 'OpenRouter'] as $service) {
            $services[] = ['name' => $service, 'status' => 'Not Checked', 'checked_at' => null, 'response_ms' => null];
        }

        return response()->json(['success' => true, 'data' => $services]);
    }

    private function probe(string $name, callable $check): array
    {
        $started = hrtime(true);
        try {
            $healthy = $check();
        } catch (Throwable) {
            $healthy = false;
        }

        return [
            'name' => $name,
            'status' => $healthy ? 'Healthy' : 'Unavailable',
            'checked_at' => now()->toISOString(),
            'response_ms' => (int) round((hrtime(true) - $started) / 1e6),
        ];
    }
}
