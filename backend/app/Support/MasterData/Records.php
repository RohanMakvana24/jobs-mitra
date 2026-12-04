<?php

namespace App\Support\MasterData;

use App\Support\AdminAudit;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Normalizer;

class Records
{
    public static function normalizedAlias(string $alias): string
    {
        $canonical = Normalizer::normalize($alias, Normalizer::FORM_KC);

        return preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '', mb_strtolower($canonical ?: $alias)) ?? '';
    }

    public static function validate(Catalog $catalog, array $input, ?object $record): array
    {
        $id = $record?->id;
        if (($input['verification_status'] ?? null) === null) {
            unset($input['verification_status']);
        }
        $data = Validator::make($input, $catalog->rules($record !== null, $id))->validate();
        if (isset($data['official_website_url'])) {
            $url = parse_url($data['official_website_url']);
            if ($url === false || isset($url['user']) || isset($url['pass'])) {
                self::invalid('official_website_url', 'Website URLs cannot contain credentials.');
            }
        }
        if ($catalog->type === 'qualification-aliases' && isset($data['alias'])) {
            $normalized = self::normalizedAlias($data['alias']);
            if ($normalized === '' || mb_strlen($normalized) > 255) {
                self::invalid('alias', 'Enter an alias containing letters or numbers.');
            }
            if ($catalog->query()->where('normalized_alias', $normalized)->when($id !== null, fn ($q) => $q->where('id', '!=', $id))->exists()) {
                self::invalid('alias', 'This alias matches an existing mapping after normalization. Review that record before changing the mapping.');
            }
            $data['normalized_alias'] = $normalized;
        }
        if ($catalog->type === 'qualification-aliases'
            && in_array($data['verification_status'] ?? $record?->verification_status, ['ambiguous', 'rejected'], true)) {
            if (array_key_exists('is_active', $data) && (bool) $data['is_active']) {
                self::invalid('is_active', 'Resolve the alias review before activating it.');
            }
            $data['is_active'] = false;
        }
        if ($catalog->type === 'specializations' && isset($data['qualification_id']) && $record
            && (int) $data['qualification_id'] !== (int) $record->qualification_id
            && collect(self::dependencies($catalog, $id))->sum('count') > 0) {
            self::invalid('qualification_id', 'Historical records use this specialization. Create a separate specialization for the new qualification.');
        }
        if (isset($data['parent_id']) && $id !== null) {
            self::checkParent($catalog, $id, (int) $data['parent_id']);
        }

        return $data;
    }

    public static function put(Catalog $catalog, array $data, ?object $record, int $actor): int
    {
        if ($record && ! array_diff_assoc(self::comparable($data), self::comparable(Arr::only((array) $record, array_keys($data))))) {
            return $record->id;
        }

        if ($record) {
            $catalog->query()->where('id', $record->id)->update($data + ['updated_at' => now()]);
            $id = $record->id;
        } else {
            $id = $catalog->query()->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
        }

        $after = $catalog->query()->find($id);
        $safeFields = [$catalog->nameColumn(), $catalog->identity(), 'is_active', 'verification_status'];
        AdminAudit::record($actor, $record ? 'master-data.updated' : 'master-data.created', $catalog->table, $id,
            $record ? Arr::only((array) $record, $safeFields) : null, Arr::only((array) $after, $safeFields));

        return $id;
    }

    public static function comparable(array $fields): array
    {
        return array_map(fn ($v) => $v === null ? null : (string) $v, array_map(fn ($v) => is_bool($v) ? (int) $v : $v, $fields));
    }

    public static function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private static function checkParent(Catalog $catalog, int $id, int $parent): void
    {
        $visited = [$id => true];
        do {
            if (isset($visited[$parent])) {
                self::invalid('parent_id', 'The chosen parent would create a circular hierarchy.');
            }
            $visited[$parent] = true;
            $parent = $catalog->query()->where('id', $parent)->value('parent_id');
        } while ($parent !== null);
    }

    public static function dependencies(Catalog $catalog, int $id): array
    {
        $references = match ($catalog->type) {
            'departments' => ['departments.parent_id', 'organizations.department_id', 'recruitments.department_id', 'student_preferred_departments.department_id'],
            'organizations' => ['sources.organization_id', 'recruitments.organization_id', 'recruitment_identifiers.organization_id', 'question_papers.organization_id', 'syllabi.organization_id'],
            'job-categories' => ['job_categories.parent_id', 'recruitments.job_category_id', 'recruitment_posts.job_category_id', 'student_job_preferences.job_category_id', 'student_preferred_categories.job_category_id'],
            'qualifications' => ['qualification_aliases.qualification_id', 'qualification_specializations.qualification_id', 'student_educations.qualification_id', 'recruitment_post_qualifications.qualification_id'],
            'specializations' => ['student_educations.qualification_specialization_id', 'recruitment_post_qualifications.qualification_specialization_id'],
            'reservation-categories' => ['reservation_categories.parent_id', 'student_profiles.reservation_category_id', 'recruitment_post_vacancies.reservation_category_id', 'recruitment_age_relaxations.reservation_category_id', 'recruitment_application_fees.reservation_category_id', 'recruitment_cutoffs.reservation_category_id'],
            'states' => ['districts.state_id', 'student_profiles.state_id', 'recruitment_post_locations.state_id'],
            'districts' => ['student_profiles.district_id', 'student_preferred_districts.district_id', 'recruitment_post_locations.district_id'],
            'employment-types' => ['recruitments.employment_type_id', 'recruitment_posts.employment_type_id', 'student_job_preferences.employment_type_id'],
            'examination-types' => ['recruitment_exam_stages.examination_type_id', 'question_papers.examination_type_id', 'syllabi.examination_type_id'],
            default => [],
        };

        return array_map(function ($reference) use ($id) {
            [$table, $column] = explode('.', $reference, 2);

            return ['table' => $table, 'column' => $column, 'count' => DB::table($table)->where($column, $id)->count()];
        }, $references);
    }
}
