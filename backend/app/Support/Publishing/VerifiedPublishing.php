<?php

namespace App\Support\Publishing;

use App\Models\Recruitment;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class VerifiedPublishing
{
    public function __construct(private PublishUpdate $updates) {}

    public function run(int $limit): array
    {
        $recruitments = Recruitment::query()->verified()->where('publication_status', 'approved')
            ->whereNotNull('official_notification_url')->orderBy('id')->limit($limit)->pluck('id');
        $published = 0;
        foreach ($recruitments as $id) {
            $published += (int) DB::transaction(function () use ($id) {
                $record = Recruitment::whereKey($id)->lockForUpdate()->firstOrFail();
                if ($record->publication_status !== 'approved' || $record->verification_status !== 'verified'
                    || ! $record->official_notification_url) {
                    return false;
                }
                $now = now();
                $record->update(['publication_status' => 'published', 'first_published_at' => $record->first_published_at ?? $now]);
                $transition = DB::table('recruitment_status_history')->insertGetId([
                    'recruitment_id' => $id, 'status_type' => 'publication', 'old_status' => 'approved',
                    'new_status' => 'published', 'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('recruitment_revisions')->insert([
                    'recruitment_id' => $id, 'field_name' => 'publication_status',
                    'old_value' => json_encode('approved', JSON_THROW_ON_ERROR),
                    'new_value' => json_encode('published', JSON_THROW_ON_ERROR),
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('outbox_events')->insert([
                    'event_type' => 'recruitment.publish', 'aggregate_type' => 'recruitment',
                    'aggregate_id' => $id, 'idempotency_key' => 'recruitment-publication:'.$transition,
                    'payload' => json_encode(['public_id' => $record->public_id], JSON_THROW_ON_ERROR),
                    'available_at' => $now, 'created_at' => $now, 'updated_at' => $now,
                ]);

                return true;
            }, 3);
        }

        $updates = $this->eligibleUpdates()->orderBy('updates.id')->limit($limit)->pluck('updates.id');
        $updated = 0;
        foreach ($updates as $id) {
            $updated += (int) DB::transaction(fn () => $this->publishUpdate($id), 3);
        }

        return ['recruitments' => $published, 'updates' => $updated];
    }

    private function eligibleUpdates(): Builder
    {
        return DB::table('recruitment_updates as updates')
            ->join('recruitments as records', 'records.id', '=', 'updates.recruitment_id')
            ->where('records.publication_status', 'published')->where('records.verification_status', 'verified')
            ->where('updates.publication_status', 'draft')->where('updates.verification_status', 'verified')
            ->whereNotNull('updates.verified_at')->whereNotNull('updates.changes->evidence_url')
            ->whereExists(fn ($query) => $query->from('verification_decisions as decision')
                ->where('decision.decision', 'linked')->whereNotNull('decision.review_payload')
                ->whereColumn('decision.review_payload->update_id', 'updates.id'));
    }

    private function publishUpdate(int $id): bool
    {
        $update = $this->eligibleUpdates()->where('updates.id', $id)->first(['updates.recruitment_id']);
        if (! $update) {
            return false;
        }
        $record = Recruitment::whereKey($update->recruitment_id)->lockForUpdate()->firstOrFail();
        $update = $this->eligibleUpdates()->where('updates.id', $id)->lockForUpdate()->first(['updates.changes']);
        if (! $update) {
            return false;
        }
        $evidence = json_decode($update->changes, true, flags: JSON_THROW_ON_ERROR)['evidence_url'];
        $this->updates->publish($record, $id, $evidence, null);

        return true;
    }

    public function backfill(int $source, int $from, int $to, int $limit): object
    {
        return DB::transaction(function () use ($source, $from, $to, $limit) {
            DB::table('sources')->where('id', $source)->lockForUpdate()->firstOrFail();
            $scope = ['source_id' => $source, 'start_year' => $from, 'end_year' => $to];
            $run = DB::table('historical_backfill_runs')->where($scope)->latest('id')->first();
            if ($run === null) {
                $run = DB::table('historical_backfill_runs')->find(
                    DB::table('historical_backfill_runs')->insertGetId($scope + [
                        'status' => 'running', 'created_at' => now(), 'updated_at' => now(),
                    ]),
                );
            }
            $cursor = DB::table('historical_backfill_checkpoints')->where('historical_backfill_run_id', $run->id)->latest('id')->first();
            if ($run->status !== 'completed') {
                $ids = $this->eligibleUpdates()->whereBetween('records.recruitment_year', [$from, $to])
                    ->where('updates.id', '>', (int) ($cursor->cursor ?? 0))
                    ->whereExists(fn ($query) => $query->from('verification_decisions as history')
                        ->join('extracted_records as proposals', 'proposals.id', '=', 'history.extracted_record_id')
                        ->join('extraction_attempts as attempts', 'attempts.id', '=', 'proposals.extraction_attempt_id')
                        ->join('extraction_jobs as jobs', 'jobs.id', '=', 'attempts.extraction_job_id')
                        ->join('discovered_items as items', 'items.id', '=', 'jobs.discovered_item_id')
                        ->where('items.source_id', $source)->where('history.decision', 'linked')
                        ->whereColumn('history.review_payload->update_id', 'updates.id'))
                    ->orderBy('updates.id')->limit($limit)->pluck('updates.id');
                foreach ($ids as $id) {
                    $this->publishUpdate($id);
                }
                $status = $ids->count() < $limit ? 'completed' : 'running';
                DB::table('historical_backfill_checkpoints')->insert([
                    'historical_backfill_run_id' => $run->id,
                    'cursor' => (string) ($ids->last() ?? $cursor->cursor ?? 0),
                    'processed_count' => ($cursor->processed_count ?? 0) + $ids->count(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('historical_backfill_runs')->where('id', $run->id)->update(['status' => $status, 'updated_at' => now()]);
                $run->status = $status;
            }

            return $run;
        }, 3);
    }
}
