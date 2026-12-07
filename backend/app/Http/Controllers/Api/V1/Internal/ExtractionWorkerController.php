<?php

namespace App\Http\Controllers\Api\V1\Internal;

use App\Support\Extraction\ExtractionQueue;
use App\Support\Extraction\OpenRouterGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class ExtractionWorkerController
{
    public function __construct(private ExtractionQueue $queue) {}

    public function claim(Request $request, OpenRouterGateway $gateway): JsonResponse
    {
        $this->authorizeWorker($request);

        return $this->result($this->queue->claim($gateway));
    }

    public function complete(Request $request, int $id, OpenRouterGateway $gateway): JsonResponse
    {
        $this->authorizeWorker($request);
        abort_if(strlen($request->getContent()) > 262144, 413);
        $input = $request->validate([
            'lease_token' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D'],
            'text' => ['required_without:error', 'prohibits:error', 'string', 'max:16000'],
            'links' => ['array', 'max:50', Rule::prohibitedIf($request->filled('error'))],
            'links.*' => ['required', 'string', 'max:2048'],
            'error' => ['required_without:text', 'prohibits:text', 'string', 'regex:/^[a-z0-9_]{1,64}$/D'],
            'retry_after_seconds' => ['integer', 'between:0,86400', Rule::prohibitedIf($request->filled('text'))],
        ]);

        return $this->result($this->queue->complete($id, $input, $gateway));
    }

    private function authorizeWorker(Request $request): void
    {
        $token = config('crawler_worker.token');
        abort_unless(is_string($token) && strlen($token) >= 32 && hash_equals($token, $request->bearerToken() ?? ''), 401);
        abort_unless(config('openrouter.execution_enabled') === true, 403);
    }

    private function result(mixed $data): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data])->header('Cache-Control', 'private, no-store');
    }
}
