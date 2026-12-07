<?php

namespace App\Support\Verification;

use App\Models\Recruitment;
use App\Support\Sources\SourceUrl;
use Illuminate\Support\Facades\DB;

final class OfficialRecruitmentMatching
{
    public function __construct(private ProposalReview $review) {}

    public function run(): int
    {
        if (! config('publishing.enabled') || ! config('publishing.match_discoveries')) {
            return 0;
        }
        $proposals = $this->review->proposals()
            ->join('sources as source', 'source.id', '=', 'items.source_id')
            ->whereIn('source.slug', ['maru-gujarat', 'freejobalert'])
            ->where('source.is_enabled', true)
            ->where('records.status', 'unverified')
            ->whereColumn('items.content_fingerprint', 'snapshots.content_fingerprint')
            ->where('records.payload->kind', 'recruitment')
            ->where('records.created_at', '>=', now()->subDays(7))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('verification_cases as cases')
                ->whereColumn('cases.extracted_record_id', 'records.id'));

        $matched = 0;
        foreach ($proposals->lazyById(100, 'records.id', 'id') as $proposal) {
            $matched += (int) DB::transaction(function () use ($proposal) {
                $row = DB::table('extracted_records')->where('id', $proposal->id)->lockForUpdate()->first();
                if (! $row || $row->status !== 'unverified' || DB::table('verification_cases')
                    ->where('extracted_record_id', $proposal->id)->exists()) {
                    return false;
                }
                $item = DB::table('discovered_items')->where('id', $proposal->discovered_item_id)->lockForUpdate()->first();
                if ($item?->content_fingerprint !== $proposal->content_fingerprint) {
                    return false;
                }

                $payload = json_decode($row->payload, true, flags: JSON_THROW_ON_ERROR);
                $metadata = json_decode($proposal->discovery_metadata, true, flags: JSON_THROW_ON_ERROR);
                $number = $payload['advertisement_number'] ?? '';
                $issuer = $this->titleKey($payload['organization'] ?? '');
                $board = match ($issuer) {
                    'gpsc', 'gujaratpublicservicecommission' => 'gpsc',
                    'smc', 'suratmunicipalcorporation' => 'smc',
                    default => null,
                };
                if (($payload['kind'] ?? null) !== 'recruitment'
                    || ! $board || ! config('publishing.'.$board.'_enabled')
                    || preg_match('/\b(?:dv|document verification|syllabus|answer key|call letter|admit card|result|response sheet|merit list|exam date|corrigendum)\b/iu', $metadata['title'] ?? '')
                    || ! preg_match('~\A[0-9]{1,6}/20[0-9]{2}(?:-[0-9]{2})?\z~', $number)) {
                    return false;
                }

                $organization = DB::table('organizations')->where('slug', $board)->value('id');
                if (! $organization) {
                    return false;
                }

                $records = Recruitment::forOrganization($organization)->verified()
                    ->whereIn('publication_status', ['approved', 'published'])
                    ->where('advertisement_number', $number)
                    ->where('application_deadline', '>=', now('Asia/Kolkata')->toDateString())
                    ->whereExists(fn ($query) => $query->selectRaw('1')->from('audit_logs')
                        ->where('action', 'crawler.'.$board.'.verified')->where('entity_type', 'recruitment')
                        ->whereColumn('entity_id', 'recruitments.id'))
                    ->limit(2)->get();
                if ($records->count() !== 1) {
                    return false;
                }
                $record = $records->first();
                if ($this->titleKey($record->title) !== $this->titleKey($payload['title'] ?? '')
                    || ($payload['vacancies'] ?? $record->total_advertised_vacancies) !== $record->total_advertised_vacancies
                    || ($payload['application_deadline'] ?? $record->application_deadline->toDateString()) !== $record->application_deadline->toDateString()
                    || (! empty($payload['apply_url']) && SourceUrl::normalize($payload['apply_url']) !== SourceUrl::normalize($record->official_application_url ?? ''))) {
                    return false;
                }
                $identity = [
                    'organization_id' => $organization, 'recruitment_year' => $record->recruitment_year,
                    'advertisement_number' => $number,
                ];
                $matches = $this->review->matches($proposal, $identity);
                if (count($matches) !== 1 || $matches[0]['id'] !== $record->id) {
                    return false;
                }

                $this->review->decide($proposal->id, null, $identity + [
                    'action' => 'link', 'reason' => 'Matched the verified official open recruitment listing.',
                    'recruitment_id' => $record->id,
                    'kind' => 'recruitment', 'title' => $record->title, 'official_url' => $record->official_notification_url,
                ]);

                return true;
            }, 3);
        }

        return $matched;
    }

    private function titleKey(string $value): string
    {
        return mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', $value));
    }
}
