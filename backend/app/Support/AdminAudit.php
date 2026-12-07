<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminAudit
{
    public static function record(?int $actor, string $action, string $entity, int $id, ?array $before, ?array $after): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $actor,
            'action' => $action,
            'entity_type' => $entity,
            'entity_id' => $id,
            'before_values' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR),
            'after_values' => $after === null ? null : json_encode($after, JSON_THROW_ON_ERROR),
            'correlation_id' => (string) Str::uuid(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public static function query(): Builder
    {
        return DB::table('audit_logs')
            ->leftJoin('users as actor', 'actor.id', '=', 'audit_logs.actor_id')
            ->select('audit_logs.id', 'audit_logs.actor_id', 'actor.name as actor', 'action', 'entity_type', 'entity_id', 'audit_logs.created_at', 'correlation_id');
    }

    public static function normalize(object $record): object
    {
        $record->created_at = $record->created_at === null ? null : Carbon::parse($record->created_at, 'UTC')->toISOString();

        return $record;
    }

    public static function safeValues(string $action, ?string $json): ?array
    {
        $values = $json === null ? null : json_decode($json, true);
        if (! is_array($values)) {
            return null;
        }

        $allowed = match ($action) {
            'admin.student.status_changed', 'admin.administrator.status_changed' => ['account_status' => 'string'],
            'admin.administrator.invited', 'admin.administrator.roles_changed' => ['role_ids' => 'ids'],
            'admin.role.created', 'admin.role.updated' => ['name' => 'string', 'slug' => 'string'],
            'admin.role.permissions_changed' => ['permission_ids' => 'ids'],
            'admin.settings.updated' => ['key' => 'string'],
            default => [],
        };
        $safe = [];
        foreach ($allowed as $field => $type) {
            $value = $values[$field] ?? null;
            if ($type === 'string' && is_string($value) && strlen($value) <= 480) {
                $safe[$field] = $value;
            }
            if ($type === 'ids' && is_array($value) && array_is_list($value) && count($value) <= 100
                && count(array_filter($value, fn ($id): bool => is_int($id) && $id > 0)) === count($value)) {
                $safe[$field] = $value;
            }
        }

        return $safe ?: null;
    }
}
