<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Support\Crawler\WorkerQueue;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CrawlInspectorController extends ManagementController
{
    private const STATUSES = ['pending', 'queued', 'running', 'processing', 'completed', 'success', 'successful', 'failed', 'retry', 'retrying', 'cancelled', 'dead_letter'];

    public function enqueue(Request $request, int $id, WorkerQueue $queue): JsonResponse
    {
        if (! config('crawler_worker.execution_enabled')) {
            return response()->json(['success' => false, 'message' => 'Crawler execution is disabled.'], 409);
        }

        $runs = $queue->enqueueDue($id, $request->user()->id);

        return $this->result(['queued' => count($runs), 'run_ids' => $runs], $runs === [] ? 200 : 202);
    }

    public function overview(): JsonResponse
    {
        $runs = DB::table('crawl_runs')->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $tasks = DB::table('crawl_tasks')->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $completed = (int) $runs->get('completed', 0) + (int) $runs->get('successful', 0) + (int) $runs->get('success', 0);
        $failed = (int) $runs->get('failed', 0);
        $start = now('Asia/Kolkata')->startOfDay()->utc();

        return $this->result([
            'enabled_sources' => DB::table('sources')->where('is_enabled', true)->count(),
            'running_runs' => (int) $runs->get('running', 0) + (int) $runs->get('processing', 0),
            'pending_tasks' => (int) $tasks->get('pending', 0) + (int) $tasks->get('queued', 0),
            'failed_tasks' => (int) $tasks->get('failed', 0) + (int) $tasks->get('dead_letter', 0),
            'discoveries_today' => DB::table('discovered_items')->where('discovered_at', '>=', $start)->count(),
            'success_percentage' => $completed + $failed === 0 ? null : round($completed * 100 / ($completed + $failed), 1),
        ]);
    }

    public function runs(Request $request): JsonResponse
    {
        $filters = $this->filters($request);

        return $this->paginated($this->runQuery()
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('runs.status', $filters['status']))
            ->when(isset($filters['source']), fn (Builder $query) => $query->where('runs.source_id', $filters['source']))
            ->when(isset($filters['q']), fn (Builder $query) => $query->whereLike('sources.name', '%'.$filters['q'].'%'))
            ->orderByDesc('runs.id')->paginate($filters['per_page'] ?? 20));
    }

    public function run(int $run): JsonResponse
    {
        $row = $this->runQuery()->where('runs.id', $run)->first();
        abort_unless($row, 404);
        $row->failed_requests = DB::table('crawl_errors as errors')
            ->join('crawl_tasks as tasks', 'tasks.id', '=', 'errors.crawl_task_id')
            ->where('tasks.crawl_run_id', $run)->count();

        return $this->result($row);
    }

    public function tasks(Request $request): JsonResponse
    {
        $filters = $this->filters($request);

        return $this->paginated(DB::table('crawl_tasks as tasks')
            ->join('crawl_runs as runs', 'runs.id', '=', 'tasks.crawl_run_id')
            ->join('sources', 'sources.id', '=', 'runs.source_id')
            ->select('tasks.id', 'tasks.crawl_run_id', 'tasks.source_endpoint_id', 'tasks.status', 'tasks.attempts',
                'tasks.started_at', 'tasks.completed_at', 'tasks.next_retry_at', 'sources.name as source_name')
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('tasks.status', $filters['status']))
            ->when(isset($filters['run']), fn (Builder $query) => $query->where('tasks.crawl_run_id', $filters['run']))
            ->when(isset($filters['q']), fn (Builder $query) => $query->whereLike('sources.name', '%'.$filters['q'].'%'))
            ->orderByDesc('tasks.id')->paginate($filters['per_page'] ?? 20));
    }

    public function errors(Request $request): JsonResponse
    {
        $filters = $this->filters($request);

        return $this->paginated(DB::table('crawl_errors as errors')
            ->join('crawl_tasks as tasks', 'tasks.id', '=', 'errors.crawl_task_id')
            ->join('crawl_runs as runs', 'runs.id', '=', 'tasks.crawl_run_id')
            ->join('sources', 'sources.id', '=', 'runs.source_id')
            ->select('errors.id', 'errors.crawl_task_id', 'errors.error_code', 'errors.occurred_at',
                'tasks.crawl_run_id', 'sources.name as source_name')
            ->when(isset($filters['run']), fn (Builder $query) => $query->where('tasks.crawl_run_id', $filters['run']))
            ->when(isset($filters['q']), fn (Builder $query) => $query->whereLike('sources.name', '%'.$filters['q'].'%'))
            ->when(isset($filters['q']), fn (Builder $query) => $query->whereLike('sources.name', '%'.$filters['q'].'%'))
            ->orderByDesc('errors.id')->paginate($filters['per_page'] ?? 20));
    }

    private function runQuery(): Builder
    {
        return DB::table('crawl_runs as runs')->join('sources', 'sources.id', '=', 'runs.source_id')
            ->select('runs.id', 'runs.source_id', 'sources.name as source_name', 'runs.status', 'runs.mode',
                'runs.started_at', 'runs.completed_at', 'runs.items_discovered');
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'q' => ['nullable', 'string', 'max:120'],
            'source' => ['nullable', 'integer', 'min:1'],
            'run' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'between:1,10000'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ]);
    }
}
