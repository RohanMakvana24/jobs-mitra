<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use RuntimeException;
use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_response_is_public_and_safe(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('data.status', 'healthy')->assertDontSee('password');
    }

    public function test_api_errors_use_safe_response_shape(): void
    {
        $this->getJson('/api/v1/does-not-exist')->assertNotFound()->assertJson(['success' => false, 'message' => 'Not found'])->assertDontSee('stack');
    }

    public function test_readiness_reports_redis_failure_without_leaking_details(): void
    {
        config(['cache.limiter' => 'array']);
        DB::shouldReceive('connection->select')->with('SELECT 1')->once()->andReturn([]);
        Redis::shouldReceive('connection')->once()->andThrow(new RuntimeException('private connection details'));

        $this->getJson('/api/v1/ready')
            ->assertStatus(503)
            ->assertJsonPath('data.checks', ['database' => true, 'redis' => false])
            ->assertDontSee('private connection details');
    }
}
