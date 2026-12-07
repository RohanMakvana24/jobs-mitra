<?php

namespace App\Support\Publishing;

use App\Models\Recruitment;
use App\Support\AdminAudit;
use Illuminate\Support\Facades\DB;

final class PublishUpdate
{
    // The caller holds the recruitment lock and owns the transaction.
    public function publish(Recruitment $record, int $id, string $evidence, ?int $actor): object
    {
        $updates = DB::table('recruitment_updates')->where('recruitment_id', $record->id)->where('id', $id);
        $update = $updates->first();
        abort_unless($update, 404);
        abort_unless($record->publication_status === 'published' && $record->verification_status === 'verified', 409);
        if ($update->publication_status === 'published') {
            return $update;
        }

        $now = now();
        $changes = json_decode($update->changes ?? '{}', true, flags: JSON_THROW_ON_ERROR);
        $changes['evidence_url'] = $evidence;
        (clone $updates)->update([
            'publication_status' => 'published', 'verification_status' => 'verified',
            'verified_at' => $update->verified_at ?? $now, 'published_at' => $now, 'updated_at' => $now,
            'changes' => json_encode($changes, JSON_THROW_ON_ERROR),
        ]);
        DB::table('recruitment_timeline_events')->insert([
            'recruitment_id' => $record->id, 'recruitment_update_id' => $id,
            'event_type' => $update->update_type, 'title' => $update->title,
            'event_at' => $now, 'precision' => 'datetime', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $record->update(['last_material_update_at' => $now]);
        if ($actor !== null) {
            AdminAudit::record($actor, 'recruitment.update.published', 'recruitment', $record->id, null, null);
        }
        DB::table('outbox_events')->insert([
            'event_type' => 'recruitment.update.published', 'aggregate_type' => 'recruitment',
            'aggregate_id' => $record->id, 'idempotency_key' => 'recruitment-update:'.$id,
            'payload' => json_encode(['public_id' => $record->public_id, 'update_id' => $id], JSON_THROW_ON_ERROR),
            'available_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);

        return $updates->first();
    }
}
