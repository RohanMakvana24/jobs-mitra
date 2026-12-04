<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Support\AdminAudit;
use App\Support\AdminPrivileges;
use App\Support\MasterData\Catalog;
use App\Support\MasterData\Records;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MasterDataController extends ManagementController
{
    public function schema(): JsonResponse
    {
        return $this->result(array_map(fn ($type) => (new Catalog($type))->metadata(), array_keys(Catalog::TYPES)));
    }

    public function overview(): JsonResponse
    {
        $counts = [];
        foreach (Catalog::TYPES as $type => $label) {
            $catalog = new Catalog($type);
            $row = $catalog->query()->selectRaw('COUNT(*) AS total, SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active')->first();
            $counts[] = ['type' => $type, 'label' => $label, 'total' => (int) $row->total, 'active' => (int) $row->active, 'inactive' => (int) $row->total - (int) $row->active];
        }

        return $this->result([
            'counts' => $counts,
            'active' => array_sum(array_column($counts, 'active')),
            'inactive' => array_sum(array_column($counts, 'inactive')),
            'activity' => $this->activity(),
        ]);
    }

    public function index(Request $request, string $type): JsonResponse
    {
        $catalog = new Catalog($type);
        $sorts = ['id', $catalog->nameColumn(), $catalog->identity(), 'created_at', 'updated_at'];
        if (isset($catalog->fields()['sort_order'])) {
            $sorts[] = 'sort_order';
        }
        $relations = array_filter($catalog->fields(), fn ($field) => $field[0] === 'relation');
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'active' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in($sorts)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            ...array_fill_keys(array_keys($relations), ['nullable', 'integer', 'min:1']),
        ]);
        $query = $catalog->query();
        if (isset($filters['q'])) {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';
            $columns = $type === 'qualification-aliases' ? ['alias', 'normalized_alias'] : ['name_en', 'name_gu', 'slug'];
            $query->where(function ($search) use ($pattern, $columns) {
                foreach ($columns as $column) {
                    $search->orWhereRaw("LOWER($column) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
                }
            });
        }
        if (isset($filters['active'])) {
            $query->where('is_active', $filters['active']);
        }
        foreach (array_intersect_key($filters, $relations) as $column => $value) {
            if ($value !== null) {
                $query->where($column, $value);
            }
        }

        return $this->paginated($query->orderBy($filters['sort'] ?? $catalog->nameColumn(), $filters['direction'] ?? 'asc')->orderBy('id')->paginate($filters['per_page'] ?? 20));
    }

    public function show(string $type, int $id): JsonResponse
    {
        $catalog = new Catalog($type);
        $record = $catalog->query()->find($id);
        abort_unless($record, 404);

        return $this->result((array) $record + [
            'dependencies' => Records::dependencies($catalog, $id),
            'activity' => $this->activity($catalog, $id),
        ]);
    }

    public function store(Request $request, string $type): JsonResponse
    {
        return $this->save($request, new Catalog($type), null, 'create', $request->all());
    }

    public function update(Request $request, string $type, int $id): JsonResponse
    {
        return $this->save($request, new Catalog($type), $id, 'update', $request->all());
    }

    public function status(Request $request, string $type, int $id): JsonResponse
    {
        return $this->save($request, new Catalog($type), $id, 'archive', $request->validate(['is_active' => ['required', 'boolean']]));
    }

    private function save(Request $request, Catalog $catalog, ?int $id, string $operation, array $input): JsonResponse
    {
        $record = DB::transaction(function () use ($request, $catalog, $id, $input, $operation) {
            AdminPrivileges::lock();
            $actor = AdminPrivileges::actor($request->user()->id, 'master-data.'.$operation);
            $previous = $id === null ? null : $catalog->query()->where('id', $id)->lockForUpdate()->first();
            abort_if($id !== null && $previous === null, 404);
            $data = Records::validate($catalog, $input, $previous);
            if ($previous && array_key_exists('is_active', $data) && (bool) $data['is_active'] !== (bool) $previous->is_active) {
                abort_unless(AdminPrivileges::has($actor, 'master-data.archive'), 403);
            }
            $saved = Records::put($catalog, $data, $previous, $actor->id);

            return $catalog->query()->find($saved);
        }, 3);

        return $this->result($record, $id === null ? 201 : 200);
    }

    private function activity(?Catalog $catalog = null, ?int $id = null): array
    {
        return AdminAudit::query()->where('audit_logs.action', 'like', 'master-data.%')
            ->when($catalog, fn ($q) => $q->where('entity_type', $catalog->table)->where('entity_id', $id))
            ->latest('audit_logs.id')->limit(20)->get()->map(AdminAudit::normalize(...))->all();
    }
}
