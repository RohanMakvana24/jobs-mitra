<?php

namespace App\Http\Controllers\Api\V1\Internal;

use App\Support\Crawler\WorkerQueue;
use App\Support\Sources\SourceAdapterRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class CrawlerWorkerController
{
    public function __construct(private WorkerQueue $queue) {}

    public function configuration(Request $request): JsonResponse
    {
        $this->authenticate($request);

        return $this->result([
            'schema_version' => 1,
            'execution_enabled' => $this->enabled(),
            'supported_adapters' => SourceAdapterRegistry::WORKER_ADAPTERS,
        ]);
    }

    public function claim(Request $request): JsonResponse
    {
        $this->authenticate($request);
        abort_unless($this->enabled(), 403);

        return $this->result($this->queue->claim());
    }

    public function complete(Request $request, int $id): JsonResponse
    {
        $this->authenticate($request);
        abort_unless($this->enabled(), 403);
        $data = $request->validate([
            'lease_token' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D'],
            'error' => ['nullable', 'string', 'max:64'],
            'retry_after_seconds' => ['nullable', 'integer', 'between:0,86400'],
            'items' => ['array', 'max:200'],
            'items.*' => ['array:url,title,kind'],
            'items.*.url' => ['required', 'string', 'max:2048'],
            'items.*.title' => ['nullable', 'string', 'max:255'],
            'items.*.kind' => ['required', 'string', 'regex:/^[a-z][a-z0-9_]{0,31}$/D'],
        ]);

        if (! array_key_exists('items', $data) && empty($data['error'])) {
            throw ValidationException::withMessages(['items' => 'Provide results or an error code.']);
        }

        return $this->result($this->queue->complete($id, $data));
    }

    private function authenticate(Request $request): void
    {
        $token = config('crawler_worker.token');
        abort_unless(is_string($token) && strlen($token) >= 32 && hash_equals($token, $request->bearerToken() ?? ''), 401);
    }

    private function enabled(): bool
    {
        return config('crawler_worker.execution_enabled') === true;
    }

    private function result(mixed $data): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data])->header('Cache-Control', 'private, no-store');
    }
}
