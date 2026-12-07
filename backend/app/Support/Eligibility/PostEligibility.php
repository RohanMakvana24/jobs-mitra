<?php

namespace App\Support\Eligibility;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class PostEligibility
{
    public function evaluate(Collection $posts, ?object $profile, Collection $education): array
    {
        $ids = $posts->pluck('id');
        $qualifications = DB::table('recruitment_post_qualifications')->whereIn('recruitment_post_id', $ids)->get()->groupBy('recruitment_post_id');
        $relaxations = DB::table('recruitment_age_relaxations')->whereIn('recruitment_post_id', $ids)->get()->groupBy('recruitment_post_id');
        $experience = DB::table('recruitment_experience_requirements')->whereIn('recruitment_post_id', $ids)->get()->groupBy('recruitment_post_id');
        $groups = DB::table('eligibility_rule_groups')->whereIn('recruitment_post_id', $ids)->pluck('recruitment_post_id')->flip();

        return $posts->map(function ($post) use ($profile, $education, $qualifications, $relaxations, $experience, $groups) {
            $checks = [];
            if ($post->minimum_age !== null || $post->maximum_age !== null) {
                $checks['age'] = $this->age($post, $profile, $relaxations->get($post->id, collect()));
            }
            $required = $qualifications->get($post->id, collect());
            if ($required->isNotEmpty()) {
                // Multiple legacy rows do not define whether credentials are alternatives or cumulative.
                $checks['qualification'] = $required->count() === 1 && ! $required->first()->eligibility_rule_group_id
                    ? $this->qualification($required->first(), $education) : 'unknown';
            }
            if ($post->experience_months !== null) {
                $checks['experience'] = $profile?->experience_months === null
                    ? 'unknown' : ($profile->experience_months >= $post->experience_months ? 'met' : 'not_met');
            }
            if ($experience->has($post->id) || $groups->has($post->id) || filled($post->additional_requirements)) {
                $checks['other_conditions'] = 'unknown';
            }
            if (! $checks) {
                $checks['official_criteria'] = 'unknown';
            }
            $status = in_array('not_met', $checks, true) ? 'not_met'
                : (in_array('unknown', $checks, true) ? 'uncertain' : 'recorded_criteria_met');

            return ['id' => (int) $post->id, 'title' => $post->title, 'status' => $status, 'checks' => $checks];
        })->all();
    }

    private function age(object $post, ?object $profile, Collection $relaxations): string
    {
        if (! $profile?->date_of_birth || ! $post->age_cutoff_date) {
            return 'unknown';
        }
        $birth = CarbonImmutable::parse($profile->date_of_birth, 'Asia/Kolkata');
        $cutoff = CarbonImmutable::parse($post->age_cutoff_date, 'Asia/Kolkata');
        if ($birth->gt($cutoff) || ($post->minimum_age !== null && $birth->addYearsNoOverflow($post->minimum_age)->gt($cutoff))) {
            return 'not_met';
        }
        if ($post->maximum_age === null) {
            return 'met';
        }
        if ($relaxations->isNotEmpty() && $profile->reservation_category_id === null) {
            return 'unknown';
        }
        $relaxation = $relaxations->firstWhere('reservation_category_id', $profile->reservation_category_id);
        if ($relaxation && ($relaxation->years === null || filled($relaxation->official_text))) {
            return 'unknown';
        }
        $limit = $post->maximum_age + ($relaxation->years ?? 0);

        return $birth->addYearsNoOverflow($limit + 1)->lte($cutoff) ? 'not_met' : 'met';
    }

    private function qualification(object $rule, Collection $education): string
    {
        if (filled($rule->official_text)) {
            return 'unknown';
        }
        $matching = $education->where('completion_status', 'completed')->where('qualification_id', $rule->qualification_id);
        if ($rule->qualification_specialization_id !== null) {
            $matching = $matching->where('qualification_specialization_id', $rule->qualification_specialization_id);
        }
        foreach ($matching as $record) {
            if ($rule->minimum_marks === null || ($record->score_type === 'percent' && $record->score !== null && $record->score >= $rule->minimum_marks)) {
                return 'met';
            }
        }

        // Missing credentials, score conversions and equivalence require review of the original notice.
        return 'unknown';
    }
}
