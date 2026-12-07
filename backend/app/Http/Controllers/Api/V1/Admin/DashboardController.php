<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Requests\Admin\DashboardRange;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController
{
    public function index(DashboardRange $request): JsonResponse
    {
        [$from, $until] = $request->period();

        return $this->respond([
            'metrics' => $this->metricData($from, $until),
            ...$this->analyticsData($from, $until),
            'sources' => $this->sources(),
            'source_totals' => $this->sourceTotals(),
            'pipeline' => $this->pipeline(),
            'activity' => $this->activityRows($request),
            'from' => $from->toDateString(),
            'to' => $until->subDay()->toDateString(),
            'checked_at' => now()->toISOString(),
        ]);
    }

    public function metrics(DashboardRange $request): JsonResponse
    {
        return $this->respond($this->metricData(...$request->period()));
    }

    public function analytics(DashboardRange $request): JsonResponse
    {
        return $this->respond($this->analyticsData(...$request->period()));
    }

    public function activity(Request $request): JsonResponse
    {
        return $this->respond($this->activityRows($request, $request->query('scope') === 'account'));
    }

    private function respond(mixed $data): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data]);
    }

    private function dated(Builder $query, string $column, CarbonImmutable $from, CarbonImmutable $until): Builder
    {
        return $query->where($column, '>=', $from->utc())->where($column, '<', $until->utc());
    }

    private function metricData(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $previous = $from->subDays((int) $from->diffInDays($until));
        $students = DB::table('users')->whereExists(fn (Builder $query) => $query
            ->selectRaw('1')->from('role_user')->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->whereColumn('role_user.user_id', 'users.id')->where('roles.slug', 'student'));
        $definitions = [
            ['Total Recruitments', DB::table('recruitments'), 'created_at'],
            ['Active Applications', DB::table('recruitments')->where('lifecycle_status', 'applications_open'), null],
            ['Upcoming Recruitments', DB::table('recruitments')->where('lifecycle_status', 'upcoming'), null],
            ['Total Students', $students, 'created_at'],
            ['Pending Verification', DB::table('extracted_records')->where('status', 'unverified'), null],
            ['Active Sources', DB::table('sources')->where('is_enabled', true), null],
            ['Successful Crawl Runs', DB::table('crawl_runs')->whereIn('status', ['success', 'succeeded', 'completed']), 'completed_at'],
            ['Failed Processing Tasks', DB::table('crawl_tasks')->where('status', 'failed'), 'completed_at'],
        ];

        return array_map(function (array $definition) use ($from, $until, $previous) {
            [$label, $query, $column] = $definition;

            return [
                'label' => $label,
                'value' => $column ? $this->dated(clone $query, $column, $from, $until)->count() : $query->count(),
                'previous' => $column ? $this->dated($query, $column, $previous, $from)->count() : null,
                'scope' => $column ? 'period' : 'current',
            ];
        }, $definitions);
    }

    private function analyticsData(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $query = $this->dated(DB::table('recruitments'), 'recruitments.created_at', $from, $until);
        $monthly = [];
        for ($month = $from->startOfMonth(); $month < $until; $month = $month->addMonth()) {
            $monthly[] = [
                'month' => $month->format('Y-m'),
                'count' => $this->dated(DB::table('recruitments'), 'created_at', max($from, $month), min($until, $month->addMonth()))->count(),
            ];
        }
        $vacancies = (clone $query)->selectRaw('SUM(total_advertised_vacancies) as known_total, COUNT(*) - COUNT(total_advertised_vacancies) as unknown_recruitments')->first();

        return [
            'monthly' => $monthly,
            'statuses' => (clone $query)->selectRaw('lifecycle_status as status, COUNT(*) as count')->groupBy('lifecycle_status')->orderBy('lifecycle_status')->get(),
            'departments' => (clone $query)->leftJoin('departments', 'departments.id', '=', 'recruitments.department_id')
                ->selectRaw("COALESCE(departments.name_en, 'Unassigned') as name, COUNT(*) as count")
                ->groupBy('departments.name_en')->orderByDesc('count')->orderBy('name')->limit(10)->get(),
            'years' => (clone $query)->selectRaw('recruitment_year as year, COUNT(*) as count')->groupBy('recruitment_year')->orderBy('recruitment_year')->get(),
            'vacancies' => [
                'known_total' => $vacancies->known_total === null ? null : (int) $vacancies->known_total,
                'unknown_recruitments' => (int) $vacancies->unknown_recruitments,
            ],
        ];
    }

    private function sourceTotals(): array
    {
        $totals = DB::table('sources')->selectRaw(
            "COUNT(CASE WHEN source_type = 'official' THEN 1 END) AS official,
             COUNT(CASE WHEN source_type = 'unofficial' THEN 1 END) AS unofficial,
             COUNT(CASE WHEN is_enabled = 1 THEN 1 END) AS enabled,
             COUNT(CASE WHEN is_enabled = 0 THEN 1 END) AS disabled,
             COUNT(CASE WHEN permission_status = 'unreviewed' THEN 1 END) AS awaiting_review"
        )->first();

        return array_map('intval', (array) $totals);
    }

    private function sources(): array
    {
        return DB::table('sources')->leftJoin('source_sync_states as sync', 'sync.source_id', '=', 'sources.id')
            ->select('sources.id', 'sources.name', 'sources.source_type as kind', 'sources.is_enabled as enabled', 'sources.permission_status as review',
                'sync.last_success_at', 'sync.consecutive_failures', 'sync.next_sync_at')
            ->orderByDesc('sources.is_enabled')->orderBy('sources.name')->limit(20)->get()->map(function ($source) {
                $source->enabled = (bool) $source->enabled;
                $source->health = match (true) {
                    ! $source->enabled => 'Disabled',
                    $source->consecutive_failures >= 3 => 'Failed',
                    $source->consecutive_failures > 0 => 'Warning',
                    $source->last_success_at !== null => 'Healthy',
                    default => 'Not Configured',
                };

                return $source;
            })->all();
    }

    private function pipeline(): array
    {
        $stages = [
            'Source Discovery' => null, 'Python Crawler' => 'crawl_tasks', 'Content Change Detection' => null,
            'HTML / PDF Extraction' => 'extraction_attempts', 'OpenRouter AI Processing' => null,
            'Data Validation' => null, 'Official Verification' => 'extracted_records', 'Recruitment Matching' => null,
            'Create / Update / Skip' => null, 'Automatic Publishing' => null, 'User Notifications' => null,
        ];
        $pipeline = [];
        foreach ($stages as $stage => $table) {
            $rows = $table ? DB::table($table)->selectRaw('status, COUNT(*) as count, MAX(updated_at) as last_activity')
                ->groupBy('status')->get() : collect();
            $counts = $rows->pluck('count', 'status');
            $pipeline[] = [
                'stage' => $stage,
                'pending' => $table ? (int) $counts->get('pending') + (int) $counts->get('unverified') : null,
                'processing' => $table ? (int) $counts->get('processing') + (int) $counts->get('running') : null,
                'successful' => $table ? (int) $counts->get('success') + (int) $counts->get('completed') + (int) $counts->get('verified') : null,
                'failed' => $table ? (int) $counts->get('failed') : null,
                'last_activity_at' => $rows->max('last_activity'),
                'status' => 'Scheduled for Future Phase',
            ];
        }

        return $pipeline;
    }

    private function activityRows(Request $request, bool $accountOnly = false): array
    {
        $canAudit = $request->user()->roles()->whereHas('permissions', fn ($query) => $query->where('slug', 'admin.audit'))->exists();

        return DB::table('audit_logs as logs')->leftJoin('users as actor', 'actor.id', '=', 'logs.actor_id')
            ->when($accountOnly || ! $canAudit, fn ($query) => $query->where('logs.actor_id', $request->user()->id))
            ->when($accountOnly, fn ($query) => $query->where('logs.action', 'like', 'auth.%'))
            ->select('logs.id', 'logs.action', 'actor.name as actor', 'logs.entity_type', 'logs.entity_id', 'logs.created_at')
            ->orderByDesc('logs.id')->limit(20)->get()->all();
    }
}
