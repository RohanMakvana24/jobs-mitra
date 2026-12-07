<?php

namespace App\Support\Publishing;

use App\Models\Recruitment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class OfficialRecruitments
{
    public function import(array $rows, string $board): array
    {
        return DB::transaction(function () use ($rows, $board) {
            $listing = match ($board) {
                'gpsc' => 'https://gpsc.gujarat.gov.in/RecruitmentOpen',
                'smc' => 'https://www.suratmunicipal.gov.in/Information/Recruitment',
            };
            $now = now();
            if ($board === 'smc') {
                DB::table('organizations')->insertOrIgnore([
                    'slug' => 'smc', 'name_en' => 'Surat Municipal Corporation', 'official_website_url' => 'https://www.suratmunicipal.gov.in/',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            $organization = DB::table('organizations')->where('slug', $board)->lockForUpdate()->first();
            abort_unless($organization, 409);
            $created = 0;

            foreach ($rows as $row) {
                $deadline = Carbon::parse($row['deadline']);
                $starts = isset($row['starts']) ? Carbon::parse($row['starts']) : null;
                if ($deadline->isPast() || ($starts && ($starts->isFuture() || $starts->gte($deadline)))) {
                    continue;
                }
                $number = $row['advertisement_number'];
                $year = (int) substr(explode('/', $number)[1], 0, 4);
                $normalized = str_replace(['/', '-'], '', $number);
                $identifier = DB::table('recruitment_identifiers')->where('identifier_type', 'advertisement')
                    ->where('organization_id', $organization->id)->where('recruitment_year', $year)
                    ->where('normalized_value', $normalized);
                if (Recruitment::query()->where('official_notification_url', $row['official_url'])->exists()
                    || Recruitment::forOrganization($organization->id)->inYear($year)
                        ->where(fn ($query) => $query->where('normalized_advertisement_number', $normalized)
                            ->orWhere('advertisement_number', $number)
                            ->orWhereIn('id', $identifier->select('recruitment_id')))->exists()) {
                    continue;
                }

                $now = now();
                $record = Recruitment::create([
                    'organization_id' => $organization->id, 'recruitment_year' => $year,
                    'advertisement_number' => $number, 'normalized_advertisement_number' => $normalized,
                    'title' => $row['title'],
                    'slug' => substr(Str::slug($row['title']) ?: $board.'-recruitment', 0, 130).'-'.strtolower((string) Str::ulid()),
                    'total_advertised_vacancies' => $row['vacancies'],
                    'application_start_date' => $starts?->setTimezone('Asia/Kolkata')->toDateString(),
                    'application_deadline' => $deadline->setTimezone('Asia/Kolkata')->toDateString(),
                    'official_notification_url' => $row['official_url'], 'official_application_url' => $row['apply_url'],
                    'verification_status' => 'verified', 'publication_status' => 'approved',
                    'lifecycle_status' => 'applications_open', 'last_verified_at' => $now,
                    'first_discovered_at' => $now, 'last_discovered_at' => $now,
                ]);
                DB::table('recruitment_identifiers')->insert([
                    'recruitment_id' => $record->id, 'organization_id' => $organization->id,
                    'recruitment_year' => $year, 'identifier_type' => 'advertisement', 'raw_value' => $number,
                    'normalized_value' => $normalized, 'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('audit_logs')->insert([
                    'action' => 'crawler.'.$board.'.verified', 'entity_type' => 'recruitment', 'entity_id' => $record->id,
                    'after_values' => json_encode(['listing' => $listing], JSON_THROW_ON_ERROR),
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $created++;
            }

            return ['created' => $created, 'skipped' => count($rows) - $created];
        }, 3);
    }
}
