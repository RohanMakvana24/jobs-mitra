<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Requests\Admin\AuditFilters;
use App\Support\AdminAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class AuditController extends ManagementController
{
    public function index(AuditFilters $request): JsonResponse
    {
        $filters = $request->validated();
        $query = AdminAudit::query();
        foreach (['actor_id', 'action', 'entity_type'] as $column) {
            if (isset($filters[$column])) {
                $query->where('audit_logs.'.$column, $filters[$column]);
            }
        }
        if (isset($filters['q'])) {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';
            $query->where(fn ($fields) => $fields
                ->whereRaw("LOWER(actor.name) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                ->orWhereRaw("LOWER(action) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                ->orWhereRaw("LOWER(entity_type) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                ->orWhereRaw("LOWER(correlation_id) LIKE LOWER(?) ESCAPE '!'", [$pattern]));
        }
        if (isset($filters['from'])) {
            $query->where('audit_logs.created_at', '>=', Carbon::parse($filters['from'], 'Asia/Kolkata')->utc());
        }
        if (isset($filters['to'])) {
            $query->where('audit_logs.created_at', '<', Carbon::parse($filters['to'], 'Asia/Kolkata')->addDay()->utc());
        }

        return $this->paginated($query->latest('audit_logs.created_at')->orderByDesc('audit_logs.id')
            ->paginate($filters['per_page'] ?? 20)->through(AdminAudit::normalize(...)));
    }

    public function show(int $id): JsonResponse
    {
        $record = AdminAudit::query()->addSelect(['before_values', 'after_values'])->where('audit_logs.id', $id)->first();
        abort_unless($record, 404);
        $record->before_values = AdminAudit::safeValues($record->action, $record->before_values);
        $record->after_values = AdminAudit::safeValues($record->action, $record->after_values);

        return $this->result(AdminAudit::normalize($record));
    }
}
