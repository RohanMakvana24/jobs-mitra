<?php

namespace App\Support\Verification;

use App\Models\Recruitment;
use App\Support\AdminAudit;
use App\Support\Sources\SourceUrl;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ProposalReview
{
    public const KINDS = ['recruitment', 'exam_date', 'syllabus', 'call_letter', 'answer_key', 'result', 'other'];

    public function proposals(): Builder
    {
        return DB::table('extracted_records as records')
            ->join('extraction_attempts as attempts', 'attempts.id', '=', 'records.extraction_attempt_id')
            ->join('extraction_jobs as jobs', 'jobs.id', '=', 'attempts.extraction_job_id')
            ->join('source_snapshots as snapshots', 'snapshots.id', '=', 'jobs.source_snapshot_id')
            ->join('discovered_items as items', 'items.id', '=', 'jobs.discovered_item_id')
            ->select('records.id', 'records.payload', 'items.id as discovered_item_id', 'items.source_id', 'items.url', 'items.url_hash',
                'snapshots.content_fingerprint',
                'snapshots.discovery_metadata')
            ->where('attempts.status', 'success');
    }

    public function matches(object $proposal, array $identity): array
    {
        $linked = DB::table('recruitment_source_links')->where('source_id', $proposal->source_id)
            ->where('source_url_hash', $proposal->url_hash)->value('recruitment_id');
        $matches = isset($identity['organization_id'], $identity['recruitment_year'], $identity['advertisement_number'])
            ? $this->identityMatches($identity) : collect();
        $byId = $matches->keyBy('id')->map(fn ($record) => $this->match($record, 'identity'));
        if ($linked && ! $byId->has($linked)) {
            $record = Recruitment::find($linked);
            if ($record) {
                $byId->put($linked, $this->match($record, 'linked_source'));
            }
        }

        return $byId->values()->all();
    }

    private function match(Recruitment $record, string $method): array
    {
        return $record->only(['id', 'public_id', 'title', 'advertisement_number', 'organization_id', 'recruitment_year'])
            + ['match' => $method];
    }

    private function identityMatches(array $identity)
    {
        $normalized = $this->normalizedReference($identity['advertisement_number']);
        if ($normalized === '') {
            return collect();
        }

        return Recruitment::forOrganization($identity['organization_id'])->inYear($identity['recruitment_year'])
            ->where(fn ($query) => $query->where('normalized_advertisement_number', $normalized)
                ->orWhere('advertisement_number', $identity['advertisement_number'])
                ->orWhereIn('id', DB::table('recruitment_identifiers')->select('recruitment_id')
                    ->where('identifier_type', 'advertisement')->where('normalized_value', $normalized)
                    ->where('organization_id', $identity['organization_id'])->where('recruitment_year', $identity['recruitment_year'])))
            ->orderBy('id')->limit(20)->get();
    }

    public function reviews(array $ids): array
    {
        return DB::table('verification_decisions')->whereIn('extracted_record_id', $ids)
            ->whereIn('id', DB::table('verification_decisions')->selectRaw('MAX(id)')
                ->whereIn('extracted_record_id', $ids)->groupBy('extracted_record_id'))
            ->get(['extracted_record_id', 'decision', 'reason', 'review_payload'])
            ->mapWithKeys(fn ($row) => [$row->extracted_record_id => [
                'status' => $row->decision, 'reason' => $row->reason,
                ...json_decode($row->review_payload ?? '{}', true, flags: JSON_THROW_ON_ERROR),
            ]])->all();
    }

    public function decide(int $id, ?int $actor, array $data): array
    {
        return DB::transaction(function () use ($id, $actor, $data) {
            abort_unless(DB::table('extracted_records')->where('id', $id)->lockForUpdate()->first(), 404);
            $proposal = $this->proposals()->where('records.id', $id)->first();
            abort_unless($proposal, 404);
            $status = ['hold' => 'pending', 'reject' => 'rejected', 'link' => 'linked'][$data['action']];
            $review = array_diff_key($data, array_flip(['action', 'reason']));
            if ($status === 'linked') {
                $review['official_url'] = $this->officialUrl($review['official_url']);
                $review['recruitment_id'] = (int) $review['recruitment_id'];
                $review['organization_id'] = (int) $review['organization_id'];
                $review['recruitment_year'] = (int) $review['recruitment_year'];
                if (isset($review['apply_url'])) {
                    $review['apply_url'] = $this->officialUrl($review['apply_url'], 'apply_url');
                }
                if (isset($review['vacancies'])) {
                    $review['vacancies'] = (int) $review['vacancies'];
                }
            }
            $previous = $this->reviews([$id])[$id] ?? null;
            if ($previous && $previous['status'] === $status && $previous['reason'] === $data['reason']
                && array_diff_key($previous, array_flip(['status', 'reason', 'update_id'])) == $review) {
                return $previous;
            }
            abort_if(in_array($previous['status'] ?? null, ['linked', 'rejected'], true), 409);
            $case = DB::table('verification_cases')->where('extracted_record_id', $id)->latest('id')->first();
            $now = now();
            $values = ['reviewer_id' => $actor, 'status' => $status, 'proposed_decision' => $data['action'], 'updated_at' => $now];
            $caseId = $case?->id ?? DB::table('verification_cases')->insertGetId($values + [
                'extracted_record_id' => $id, 'created_at' => $now,
            ]);
            if ($status === 'linked') {
                $review['update_id'] = $this->link($proposal, $review, $caseId);
                $values['recruitment_id'] = $review['recruitment_id'];
            }
            DB::table('verification_cases')->where('id', $caseId)->update($values);
            DB::table('verification_decisions')->insert([
                'extracted_record_id' => $id, 'reviewer_id' => $actor, 'decision' => $status,
                'reason' => $data['reason'], 'review_payload' => json_encode($review, JSON_THROW_ON_ERROR),
                'created_at' => $now, 'updated_at' => $now,
            ]);
            AdminAudit::record($actor, ($actor === null ? 'crawler.verification.' : 'admin.verification.').$status, 'verification_case', $caseId,
                null, ['extracted_record_id' => $id, 'recruitment_id' => $review['recruitment_id'] ?? null]);

            return ['status' => $status, 'reason' => $data['reason'], ...$review];
        }, 3);
    }

    private function officialUrl(string $url, string $field = 'official_url'): string
    {
        $normalized = SourceUrl::normalize($url);
        $host = $normalized ? parse_url($normalized, PHP_URL_HOST) : null;
        if (! $normalized || ! str_starts_with($normalized, 'https://')
            || ! preg_match('/\.(?:gov\.in|nic\.in)$/D', $host ?? '')) {
            throw ValidationException::withMessages([$field => 'Enter an official government HTTPS URL.']);
        }

        return $normalized;
    }

    private function link(object $proposal, array $review, int $caseId): ?int
    {
        $item = DB::table('discovered_items')->where('id', $proposal->discovered_item_id)->lockForUpdate()->first();
        abort_unless($item?->content_fingerprint === $proposal->content_fingerprint, 409);
        DB::table('organizations')->where('id', $review['organization_id'])->lockForUpdate()->first();
        $record = Recruitment::whereKey($review['recruitment_id'])->lockForUpdate()->firstOrFail();
        $matches = $this->identityMatches($review);
        if ($matches->count() !== 1 || $matches->first()->id !== $record->id) {
            throw ValidationException::withMessages(['recruitment_id' => 'The confirmed organization, year and advertisement number must identify exactly this recruitment.']);
        }
        $existing = DB::table('recruitment_source_links')->where('source_id', $proposal->source_id)
            ->where('source_url_hash', $proposal->url_hash)->lockForUpdate()->first();
        abort_if($existing && (int) $existing->recruitment_id !== $record->id, 409);
        $now = now();
        if (! $existing) {
            DB::table('recruitment_source_links')->insert([
                'recruitment_id' => $record->id, 'source_id' => $proposal->source_id,
                'source_url' => $proposal->url, 'source_url_hash' => $proposal->url_hash,
                'first_seen_at' => $now, 'last_seen_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        DB::table('verification_evidence')->insert([
            'verification_case_id' => $caseId, 'source_url' => $review['official_url'], 'is_official' => true,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $extracted = json_decode($proposal->payload, true, flags: JSON_THROW_ON_ERROR);
        foreach (['advertisement_number', 'application_deadline', 'vacancies', 'apply_url'] as $field) {
            $proposed = $extracted[$field] ?? null;
            $confirmed = $review[$field] ?? null;
            if ($proposed === null || $confirmed === null
                || ($field === 'advertisement_number'
                    ? $this->normalizedReference((string) $proposed) === $this->normalizedReference($confirmed)
                    : $proposed === $confirmed)) {
                continue;
            }
            DB::table('verification_conflicts')->insert([
                'extracted_record_id' => $proposal->id, 'recruitment_id' => $record->id,
                'field_name' => $field, 'status' => 'resolved',
                'proposed_value' => json_encode($proposed, JSON_THROW_ON_ERROR),
                'official_value' => json_encode($confirmed, JSON_THROW_ON_ERROR),
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        if ($review['kind'] === 'recruitment') {
            return null;
        }
        $fingerprint = hash('sha256', "phase10\n{$review['kind']}\n{$review['official_url']}");
        $update = DB::table('recruitment_updates')->where('recruitment_id', $record->id)
            ->where('content_fingerprint', $fingerprint)->first();
        if ($update && $update->title !== $review['title']) {
            throw ValidationException::withMessages(['title' => 'This official notice is already linked with a different title. Confirm the existing update first.']);
        }

        return $update?->id ?? DB::table('recruitment_updates')->insertGetId([
            'recruitment_id' => $record->id, 'update_type' => $review['kind'], 'title' => $review['title'],
            'changes' => json_encode(['evidence_url' => $review['official_url']], JSON_THROW_ON_ERROR),
            'content_fingerprint' => $fingerprint, 'verification_status' => 'verified', 'verified_at' => $now,
            'publication_status' => 'draft',
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    private function normalizedReference(string $reference): string
    {
        return mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', $reference));
    }
}
