<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Requests\Admin\SourceInput;
use App\Http\Resources\Admin\SourceResource;
use App\Models\Source;
use App\Support\AdminAudit;
use App\Support\AdminPrivileges;
use App\Support\Crawler\PublicRss;
use App\Support\Sources\SourceAdapterRegistry;
use App\Support\Sources\SourceConfiguration;
use App\Support\Sources\SourceUrl;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SourceController extends ManagementController
{
    public function __construct(private readonly SourceConfiguration $configuration) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'], 'source_type' => ['in:official,unofficial'],
            'organization_id' => ['integer', 'min:1'], 'language' => ['string', 'max:8'],
            'permission_status' => ['in:unreviewed,pending_review,approved,approved_with_restrictions,not_permitted,suspended,review_expired'], 'configuration_status' => ['in:draft,valid,invalid'],
            'operational_status' => ['in:not_started,enabled,paused,disabled,blocked'],
            'adapter' => [Rule::in(array_column(SourceAdapterRegistry::all(), 'id'))], 'is_enabled' => ['boolean'],
            'sort' => ['in:name,updated_at,priority'], 'direction' => ['in:asc,desc'],
            'page' => ['integer', 'between:1,10000'], 'per_page' => ['integer', 'between:1,100'],
        ]);
        $query = Source::query()->leftJoin('source_crawl_configs as config', 'config.source_id', '=', 'sources.id')
            ->leftJoinSub(DB::table('source_permission_reviews')->selectRaw('source_id, MAX(id) AS latest_id')
                ->groupBy('source_id'), 'latest_review', 'latest_review.source_id', '=', 'sources.id')
            ->leftJoin('source_permission_reviews as review', 'review.id', '=', 'latest_review.latest_id')
            ->select('sources.*', 'config.parser_adapter as adapter', 'review.next_review_date as review_expires_at', 'review.config_version as review_version');
        if (($filters['permission_status'] ?? null) === 'review_expired') {
            $query->whereColumn('review.config_version', 'sources.config_version')
                ->where('review.next_review_date', '<', now('Asia/Kolkata')->toDateString());
        } elseif (isset($filters['permission_status'])) {
            $query->where(function ($match) {
                $match->whereNull('review.next_review_date')->orWhere('review.next_review_date', '>=', now('Asia/Kolkata')->toDateString())
                    ->orWhereColumn('review.config_version', '!=', 'sources.config_version');
            });
            if ($filters['permission_status'] === 'pending_review') {
                $query->whereIn('sources.permission_status', ['unreviewed', 'pending_review']);
            } else {
                $query->where('sources.permission_status', $filters['permission_status']);
            }
        }
        foreach (Arr::only($filters, ['source_type', 'organization_id', 'language', 'configuration_status', 'operational_status', 'is_enabled']) as $field => $value) {
            $query->where('sources.'.$field, $value);
        }
        if (isset($filters['adapter'])) {
            $query->where('config.parser_adapter', $filters['adapter']);
        }
        if (isset($filters['q'])) {
            $pattern = '%'.str_replace(['!', '_', '%'], ['!!', '!_', '!%'], $filters['q']).'%';
            $query->where(fn ($match) => $match->whereRaw("LOWER(sources.name) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                ->orWhereRaw("LOWER(sources.base_url) LIKE LOWER(?) ESCAPE '!'", [$pattern]));
        }
        $rows = $query->orderBy('sources.'.($filters['sort'] ?? 'name'), $filters['direction'] ?? 'asc')
            ->orderBy('sources.id')->paginate($filters['per_page'] ?? 20);
        $rows->through(fn (Source $row) => (new SourceResource($row))->resolve($request));

        return $this->paginated($rows);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return $this->sourceResponse($request, Source::findOrFail($id));
    }

    public function overview(): JsonResponse
    {
        $sources = Source::query();

        return $this->result([
            'total' => (clone $sources)->count(),
            'official' => (clone $sources)->where('source_type', 'official')->count(),
            'unofficial' => (clone $sources)->where('source_type', 'unofficial')->count(),
            'endpoints' => DB::table('source_endpoints')->where('retired', false)->count(),
            'awaiting_review' => (clone $sources)->where(fn ($query) => $query
                ->whereIn('permission_status', ['unreviewed', 'pending_review', 'review_expired'])
                ->orWhereExists(fn ($review) => $review->selectRaw('1')->from('source_permission_reviews as current_review')
                    ->whereColumn('current_review.source_id', 'sources.id')->whereColumn('current_review.config_version', 'sources.config_version')
                    ->where('current_review.next_review_date', '<', now('Asia/Kolkata')->toDateString())
                    ->whereNotExists(fn ($later) => $later->selectRaw('1')->from('source_permission_reviews as later_review')
                        ->whereColumn('later_review.source_id', 'current_review.source_id')
                        ->whereColumn('later_review.id', '>', 'current_review.id'))))->count(),
            'enabled' => (clone $sources)->where('is_enabled', true)->count(),
            'disabled' => (clone $sources)->where('is_enabled', false)->count(),
            'invalid' => (clone $sources)->where('configuration_status', 'invalid')->count(),
            'awaiting_adapter' => DB::table('source_crawl_configs')->whereNotNull('parser_adapter')->count(),
            'connectivity_failures' => DB::table('source_sync_states')->where('last_connectivity_status', 'failed')->count(),
        ]);
    }

    public function adapters(): JsonResponse
    {
        return $this->result(SourceAdapterRegistry::all());
    }

    public function create(SourceInput $request): JsonResponse
    {
        $data = $request->validated();
        $source = DB::transaction(function () use ($request, $data) {
            $source = new Source;
            $this->storeSource($source, $data);
            $this->storeConfiguration($request, $source, $data);
            $this->revise($request, $source, null, $data['reason'] ?? 'Draft created', 'created');

            return $source;
        }, 3);

        return $this->sourceResponse($request, $source, 201);
    }

    public function update(SourceInput $request, int $id): JsonResponse
    {
        $data = $request->validated();
        $source = $this->transaction($id, function (Source $source) use ($request, $data) {
            $before = $this->configuration->snapshot($source);
            $this->storeSource($source, $data);
            $this->storeConfiguration($request, $source, $data);
            $this->revise($request, $source, $before, $data['reason'] ?? 'Configuration updated', 'updated');

            return $source;
        });

        return $this->sourceResponse($request, $source);
    }

    public function validateDraft(SourceInput $request, ?int $id = null): JsonResponse
    {
        $data = $request->validated();
        if ($id !== null) {
            $snapshot = $this->configuration->snapshot(Source::findOrFail($id));
            if (isset($data['config'])) {
                $data['config'] += $snapshot['config'] ?? [];
            }
            $data += $snapshot;
        }

        return $this->result($this->configuration->validate($data));
    }

    public function validateStored(Request $request, int $id): JsonResponse
    {
        $validation = $this->transaction($id, function (Source $source) use ($request) {
            $result = $this->configuration->validate($this->configuration->snapshot($source));
            $source->update(['configuration_status' => $result['valid'] ? 'valid' : 'invalid']);
            AdminAudit::record($request->user()->id, 'admin.source.validated', 'source', $source->id, null, ['valid' => $result['valid']]);

            return $result;
        });

        return $this->result($validation);
    }

    private function storeSource(Source $source, array $data): void
    {
        $fields = Arr::only($data, SourceConfiguration::FIELDS);
        if (isset($fields['base_url'])) {
            $fields['base_url'] = SourceUrl::normalize($fields['base_url']);
            $fields['normalized_base_hash'] = hash('sha256', $fields['base_url']);
        }
        $source->fill($fields);
        $level = $source->trust_level;
        $source->trust_level = $source->source_type === 'official'
            ? (in_array($level, ['official_primary', 'official_supporting'], true) ? $level : 'official_supporting')
            : 'unverified_discovery';
        $source->save();
        $source->refresh();
    }

    private function storeConfiguration(Request $request, Source $source, array $data): void
    {
        if (isset($data['config']) || ! empty($data['endpoints'])) {
            abort_unless(AdminPrivileges::has($request->user(), 'sources.configure'), 403);
        }
        if (isset($data['config'])) {
            $this->configuration->storeConfig($source->id, $data['config']);
        }
        if (! empty($data['endpoints']) && DB::table('source_endpoints')->where('source_id', $source->id)->where('retired', false)->count()
            + count($data['endpoints']) > 100) {
            throw ValidationException::withMessages(['endpoints' => 'This source has reached the limit of 100 endpoints.']);
        }
        foreach ($data['endpoints'] ?? [] as $endpoint) {
            $this->configuration->saveEndpoint($source->id, $endpoint);
        }
    }

    private function revise(Request $request, Source $source, ?array $before, string $reason, string $action): void
    {
        $after = $this->configuration->snapshot($source);
        if ($after === $before && $action !== 'restored') {
            return;
        }
        $status = $this->configuration->validate($after)['valid'] ? 'valid' : 'draft';
        $source->update([
            'config_version' => $source->config_version + 1, 'configuration_status' => $status,
            'verification_status' => 'unreviewed', 'verification_evidence' => null,
            'permission_status' => 'pending_review', 'robots_review_status' => 'unreviewed', 'terms_review_status' => 'unreviewed',
            'is_enabled' => false, 'operational_status' => 'not_started',
            'trust_level' => $source->source_type === 'unofficial' ? 'unverified_discovery' : $source->trust_level,
        ]);
        $changed = array_keys(array_filter($after, fn ($value, $key) => $before === null || $value !== ($before[$key] ?? null), ARRAY_FILTER_USE_BOTH));
        DB::table('source_configuration_revisions')->insert([
            'source_id' => $source->id, 'actor_id' => $request->user()->id, 'version' => $source->config_version,
            'reason' => $reason, 'validation_status' => $status, 'changed_fields' => json_encode($changed, JSON_THROW_ON_ERROR),
            'before_config' => $before ? json_encode($before, JSON_THROW_ON_ERROR) : null,
            'after_config' => json_encode($after, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now(),
        ]);
        AdminAudit::record($request->user()->id, 'admin.source.'.$action, 'source', $source->id, null, [
            'version' => $source->config_version,
        ]);
    }

    private function transaction(int $id, Closure $operation): mixed
    {
        return DB::transaction(fn () => $operation(Source::whereKey($id)->lockForUpdate()->firstOrFail()), 3);
    }

    private function sourceResponse(Request $request, Source $source, int $status = 200): JsonResponse
    {
        return $this->result((new SourceResource($source, true))->resolve($request), $status);
    }

    public function endpoints(int $id): JsonResponse
    {
        Source::findOrFail($id);

        return $this->result($this->configuration->endpoints($id));
    }

    public function addEndpoint(Request $request, int $id): JsonResponse
    {
        return $this->mutateEndpoint($request, $id, null);
    }

    public function updateEndpoint(Request $request, int $id, int $endpointId): JsonResponse
    {
        return $this->mutateEndpoint($request, $id, $endpointId);
    }

    private function mutateEndpoint(Request $request, int $id, ?int $endpointId): JsonResponse
    {
        $endpoint = $this->transaction($id, function (Source $source) use ($request, $endpointId) {
            if ($endpointId !== null) {
                abort_unless(DB::table('source_endpoints')->where('source_id', $source->id)->where('id', $endpointId)
                    ->where('retired', false)->exists(), 404);
            } elseif (DB::table('source_endpoints')->where('source_id', $source->id)->where('retired', false)->count() >= 100) {
                throw ValidationException::withMessages(['url' => 'This source has reached the limit of 100 endpoints.']);
            }
            $data = $request->validate(SourceInput::endpointRules($endpointId === null) + ['reason' => ['nullable', 'string', 'max:500']]);
            $before = $this->configuration->snapshot($source);
            $id = $this->configuration->saveEndpoint($source->id, Arr::except($data, 'reason'), $endpointId);
            $action = $endpointId === null ? 'endpoint_created' : 'endpoint_updated';
            $this->revise($request, $source, $before, $data['reason'] ?? 'Endpoint configuration changed', $action);

            return $this->configuration->endpoint(DB::table('source_endpoints')->where('id', $id)->first());
        });

        return $this->result($endpoint, $endpointId === null ? 201 : 200);
    }

    public function permissions(int $id): JsonResponse
    {
        $source = Source::findOrFail($id);
        $data = DB::table('source_permission_reviews')->where('source_id', $source->id)->latest('id')->limit(100)->get()
            ->map(fn ($row) => $this->configuration->decode($row, ['allowed_endpoint_ids']));

        return $this->result($data);
    }

    public function review(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'config_version' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:pending_review,approved,approved_with_restrictions,not_permitted,suspended'],
            'ownership_verified' => ['required', 'boolean'],
            'ownership_evidence' => ['nullable', 'string', 'max:2000', 'required_if:ownership_verified,true'],
            'robots_status' => ['required', 'in:unreviewed,reviewed,allowed,restricted,disallowed,unavailable,not_applicable'],
            'terms_status' => ['required', 'in:unreviewed,reviewed,allowed,restricted,disallowed,unavailable,not_applicable'],
            'robots_evidence' => ['nullable', 'string', 'max:2000'],
            'terms_evidence' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'document_restrictions' => ['nullable', 'string', 'max:2000'],
            'minimum_interval_minutes' => ['nullable', 'integer', 'between:15,10080'],
            'allowed_endpoint_ids' => ['nullable', 'array', 'max:100'],
            'allowed_endpoint_ids.*' => ['integer', 'distinct', 'min:1'],
            'next_review_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.now('Asia/Kolkata')->toDateString()],
            'diagnostic_access' => ['sometimes', 'boolean'],
        ]);
        $approved = in_array($data['status'], ['approved', 'approved_with_restrictions'], true);
        if ($approved && (! $data['ownership_verified'] || empty($data['ownership_evidence'])
            || ! isset($data['minimum_interval_minutes']) || ! isset($data['next_review_date'])
            || in_array($data['robots_status'], ['unreviewed', 'disallowed'], true)
            || in_array($data['terms_status'], ['unreviewed', 'disallowed'], true))) {
            throw ValidationException::withMessages(['status' => 'Approval requires documented ownership, robots and terms review, a minimum interval, and a review date.']);
        }
        if (! $approved && ! empty($data['diagnostic_access'])) {
            throw ValidationException::withMessages(['diagnostic_access' => 'Diagnostic access requires an approved review.']);
        }

        $review = $this->transaction($id, function (Source $source) use ($request, $data) {
            if ($source->config_version !== (int) $data['config_version']) {
                throw ValidationException::withMessages(['config_version' => 'The configuration changed. Reload before recording a review.']);
            }
            $ids = $data['allowed_endpoint_ids'] ?? [];
            if ($ids && DB::table('source_endpoints')->where('source_id', $source->id)->where('retired', false)->whereIn('id', $ids)->count() !== count($ids)) {
                throw ValidationException::withMessages(['allowed_endpoint_ids' => 'Select endpoints belonging to this source.']);
            }
            $row = $data;
            $row['allowed_endpoint_ids'] = $ids ? json_encode($ids, JSON_THROW_ON_ERROR) : null;
            DB::table('source_permission_reviews')->insert([
                ...$row, 'source_id' => $source->id, 'reviewer_id' => $request->user()->id,
                'config_version' => $source->config_version, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $blocked = in_array($data['status'], ['not_permitted', 'suspended'], true);
            $source->update([
                'permission_status' => $data['status'], 'verification_status' => $data['ownership_verified'] ? 'authority_verified' : 'unreviewed',
                'verification_evidence' => $data['ownership_evidence'] ?? null,
                'trust_level' => $source->source_type === 'unofficial'
                    ? ($data['ownership_verified'] && in_array($data['status'], ['approved', 'approved_with_restrictions'], true)
                        ? 'verified_discovery' : 'unverified_discovery')
                    : $source->trust_level,
                'robots_review_status' => $data['robots_status'], 'terms_review_status' => $data['terms_status'],
                'is_enabled' => false, 'operational_status' => $blocked ? 'blocked' : 'not_started',
            ]);
            AdminAudit::record($request->user()->id, 'admin.source.permission_reviewed', 'source', $source->id, null, ['status' => $data['status']]);

            return $this->configuration->latestReview($source);
        });

        return $this->result($review, 201);
    }

    public function revisions(int $id): JsonResponse
    {
        Source::findOrFail($id);
        $records = DB::table('source_configuration_revisions')->where('source_id', $id)->latest('version')->limit(100)->get()
            ->map(fn ($row) => $this->configuration->decode($row, ['changed_fields', 'before_config', 'after_config']));

        return $this->result($records);
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['revision_id' => ['required', 'integer', 'min:1'], 'reason' => ['required', 'string', 'max:500']]);
        $source = $this->transaction($id, function (Source $source) use ($request, $data) {
            $record = DB::table('source_configuration_revisions')->where('source_id', $source->id)->where('id', $data['revision_id'])->first();
            abort_unless($record, 404);
            $after = json_decode($record->after_config, true, flags: JSON_THROW_ON_ERROR);
            $before = $this->configuration->snapshot($source);
            $fields = Arr::only($after, SourceConfiguration::FIELDS);
            $fields['slug'] = $source->slug;
            if (isset($fields['organization_id']) && ! DB::table('organizations')->where('id', $fields['organization_id'])->exists()) {
                throw ValidationException::withMessages(['revision_id' => 'The previous organization is unavailable.']);
            }
            $validUrls = collect($after['endpoints'])->every(fn ($endpoint) => isset($endpoint['url']) && SourceUrl::normalize($endpoint['url']) !== null);
            if (SourceUrl::normalize($fields['base_url']) === null || ! $validUrls) {
                throw ValidationException::withMessages(['revision_id' => 'The revision contains an incompatible URL.']);
            }
            $this->storeSource($source, $fields);
            if ($after['config'] === null) {
                DB::table('source_crawl_configs')->where('source_id', $source->id)->delete();
            } else {
                $this->configuration->storeConfig($source->id, $after['config']);
            }
            DB::table('source_endpoints')->where('source_id', $source->id)
                ->update(['retired' => true, 'is_enabled' => false, 'updated_at' => now()]);
            foreach ($after['endpoints'] as $endpoint) {
                $this->configuration->saveEndpoint($source->id, Arr::except($endpoint, 'id'), null, true);
            }
            $this->revise($request, $source, $before, $data['reason'], 'restored');

            return $source;
        });

        return $this->sourceResponse($request, $source);
    }

    public function duplicate(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', 'unique:sources,slug'],
            'name' => ['nullable', 'string', 'max:160'],
        ]);
        $copy = $this->transaction($id, function (Source $original) use ($request, $data) {
            $snapshot = $this->configuration->snapshot($original);
            if (SourceUrl::normalize($snapshot['base_url']) === null || ! collect($snapshot['endpoints'])->every(
                fn ($endpoint) => SourceUrl::normalize($endpoint['url']) !== null,
            )) {
                throw ValidationException::withMessages(['source' => 'Correct existing source and endpoint URLs before duplicating.']);
            }
            $copy = new Source;
            $this->storeSource($copy, array_replace($snapshot, [
                'slug' => $data['slug'],
                'name' => $data['name'] ?? mb_substr($original->name.' copy', 0, 160),
            ]));
            $snapshot['endpoints'] = array_map(fn ($endpoint) => Arr::except($endpoint, 'id'), $snapshot['endpoints']);
            $this->storeConfiguration($request, $copy, $snapshot);
            $this->revise($request, $copy, null, 'Duplicated source as a draft', 'duplicated');

            return $copy;
        });

        return $this->sourceResponse($request, $copy, 201);
    }

    public function pause(Request $request, int $id): JsonResponse
    {
        return $this->operationalState($request, $id, 'paused');
    }

    public function disable(Request $request, int $id): JsonResponse
    {
        return $this->operationalState($request, $id, 'disabled');
    }

    private function operationalState(Request $request, int $id, string $state): JsonResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $source = $this->transaction($id, function (Source $source) use ($request, $state, $data) {
            $before = $source->operational_status;
            $source->update(['is_enabled' => false, 'operational_status' => $state]);
            if ($before !== $state) {
                AdminAudit::record($request->user()->id, 'admin.source.'.$state, 'source', $source->id,
                    ['status' => $before], ['status' => $state, 'reason' => $data['reason'] ?? null]);
            }

            return $source;
        });

        return $this->sourceResponse($request, $source);
    }

    public function activate(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['confirm' => ['required', 'accepted'], 'reason' => ['required', 'string', 'max:500']]);
        $source = $this->transaction($id, function (Source $source) use ($request, $data) {
            $snapshot = $this->configuration->snapshot($source);
            $validation = $this->configuration->validate($snapshot);
            if (! $validation['valid']) {
                throw ValidationException::withMessages(['configuration' => $validation['errors']]);
            }
            $review = $this->configuration->latestReview($source);
            $config = $snapshot['config'];
            $endpoints = array_filter($snapshot['endpoints'], fn ($endpoint) => $endpoint['is_enabled']);
            $publicFeeds = array_filter($endpoints, fn ($endpoint) => PublicRss::eligible(
                $endpoint['url'],
                $endpoint['adapter'] ?? $config['adapter'],
                $review,
                (int) ($endpoint['interval_minutes'] ?? $config['interval_minutes']),
            ));
            if ((! $endpoints || count($publicFeeds) !== count($endpoints))
                && ! in_array($this->configuration->permissionStatus($source, $review), ['approved', 'approved_with_restrictions'], true)) {
                throw ValidationException::withMessages(['permission' => 'An approved review of the current configuration is required.']);
            }
            if (! config('crawler_worker.execution_enabled')) {
                throw ValidationException::withMessages(['adapter' => 'Crawler execution is disabled globally.']);
            }
            if (! $endpoints || $config['request_method'] !== 'GET' || $config['schedule_mode'] !== 'interval') {
                throw ValidationException::withMessages(['configuration' => 'Enable at least one GET endpoint on an interval schedule.']);
            }
            foreach ($endpoints as $index => $endpoint) {
                $mode = data_get($endpoint['parser'] ?? $config['parser'], 'pagination.type', 'none') ?? 'none';
                if ($mode !== 'none' || ! in_array($endpoint['adapter'] ?? $config['adapter'], SourceAdapterRegistry::WORKER_ADAPTERS, true)) {
                    throw ValidationException::withMessages(['adapter' => 'Choose a supported single-page worker adapter.']);
                }
                if (isset($publicFeeds[$index])) {
                    continue;
                }
                if ((! empty($review['allowed_endpoint_ids']) && ! in_array($endpoint['id'], $review['allowed_endpoint_ids'], true))
                    || ($review['status'] === 'approved_with_restrictions' && empty($review['allowed_endpoint_ids']))
                    || ($endpoint['interval_minutes'] ?? $config['interval_minutes']) < $review['minimum_interval_minutes']) {
                    throw ValidationException::withMessages(['permission' => 'Every enabled endpoint and interval must be covered by the approved review.']);
                }
            }
            if (! $source->is_enabled) {
                $source->update(['is_enabled' => true, 'configuration_status' => 'valid', 'operational_status' => 'enabled']);
                AdminAudit::record($request->user()->id, 'admin.source.activated', 'source', $source->id,
                    null, ['reason' => $data['reason']]);
            }

            return $source;
        });

        return $this->sourceResponse($request, $source);
    }

    public function runs(Request $request, int $id): JsonResponse
    {
        Source::findOrFail($id);
        $pagination = $request->validate(['page' => ['integer', 'between:1,10000'], 'per_page' => ['integer', 'between:1,100']]);

        return $this->paginated(DB::table('crawl_runs')->where('source_id', $id)->latest('id')
            ->paginate($pagination['per_page'] ?? 20, ['id', 'mode', 'status', 'started_at', 'completed_at', 'items_discovered']));
    }

    public function errors(Request $request, int $id): JsonResponse
    {
        Source::findOrFail($id);
        $pagination = $request->validate(['page' => ['integer', 'between:1,10000'], 'per_page' => ['integer', 'between:1,100']]);

        return $this->paginated($this->sourceErrors($id)->latest('crawl_errors.id')
            ->paginate($pagination['per_page'] ?? 20, ['crawl_errors.id', 'error_code', 'occurred_at']));
    }

    private function sourceErrors(int $id): Builder
    {
        return DB::table('crawl_errors')->join('crawl_tasks', 'crawl_tasks.id', '=', 'crawl_errors.crawl_task_id')
            ->join('crawl_runs', 'crawl_runs.id', '=', 'crawl_tasks.crawl_run_id')->where('crawl_runs.source_id', $id);
    }

    public function statistics(int $id): JsonResponse
    {
        Source::findOrFail($id);

        return $this->result([
            'runs' => DB::table('crawl_runs')->where('source_id', $id)->count(),
            'tasks' => DB::table('crawl_tasks')->join('crawl_runs', 'crawl_runs.id', '=', 'crawl_tasks.crawl_run_id')
                ->where('crawl_runs.source_id', $id)->count(),
            'errors' => $this->sourceErrors($id)->count(),
            'discovered' => DB::table('discovered_items')->where('source_id', $id)->count(),
        ]);
    }
}
