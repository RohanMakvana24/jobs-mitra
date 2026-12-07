<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Support\Extraction\ExtractionQueue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ExtractionController
{
    public function __construct(private ExtractionQueue $queue) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorizeExtraction($request);
        $input = $request->validate(['per_page' => ['sometimes', 'integer', 'between:1,100']]);

        return response()->json(['success' => true, ...$this->queue->list((int) ($input['per_page'] ?? 25))]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeExtraction($request);
        $input = $request->validate(['discovered_item_id' => ['required', 'integer', 'min:1']]);

        return response()->json(['success' => true, 'data' => $this->queue->enqueue((int) $input['discovered_item_id'])]);
    }

    private function authorizeExtraction(Request $request): void
    {
        $user = $request->user('web');
        abort_unless($user?->canAccessAdmin() && $user->roles()->whereHas(
            'permissions', fn ($query) => $query->whereIn('slug', ['recruitments.update', 'admin.settings']),
        )->exists(), 403);
    }
}
