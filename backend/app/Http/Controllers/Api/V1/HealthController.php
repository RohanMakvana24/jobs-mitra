<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

class HealthController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json(['success' => true, 'message' => 'JobsMitra API is operational', 'data' => ['service' => 'jobsmitra-backend', 'version' => '1.0.0', 'status' => 'healthy']]);
    }

    public function ready(): JsonResponse
    {
        $checks = ['database' => false, 'redis' => false];
        try {
            DB::connection()->select('SELECT 1');
            $checks['database'] = true;
        } catch (Throwable) {
        }
        try {
            $checks['redis'] = Redis::connection()->ping() !== false;
        } catch (Throwable) {
        }
        $ready = ! in_array(false, $checks, true);

        return response()->json(['success' => $ready, 'message' => $ready ? 'JobsMitra API is ready' : 'Dependency unavailable', 'data' => ['status' => $ready ? 'ready' : 'unavailable', 'checks' => $checks]], $ready ? 200 : 503);
    }
}
