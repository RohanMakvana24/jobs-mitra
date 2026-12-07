<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Admin\ManagementController;
use App\Models\Recruitment;
use App\Support\Eligibility\PostEligibility;
use App\Support\Students\StudentAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class StudentProfileController extends ManagementController
{
    private const PREFERENCES = [
        'district_ids' => ['student_preferred_districts', 'district_id', 'districts'],
        'category_ids' => ['student_preferred_categories', 'job_category_id', 'job_categories'],
        'department_ids' => ['student_preferred_departments', 'department_id', 'departments'],
    ];

    public function show(Request $request)
    {
        $profile = DB::table('student_profiles')->where('user_id', StudentAccess::id($request))->first();
        $output = $profile ? array_intersect_key((array) $profile, array_flip([
            'date_of_birth', 'reservation_category_id', 'district_id', 'preferred_language', 'experience_months',
        ])) : [];
        $output['education'] = $profile ? DB::table('student_educations')->where('student_profile_id', $profile->id)
            ->orderBy('id')->get(['id', 'qualification_id', 'qualification_specialization_id', 'passing_year', 'completion_status', 'score', 'score_type']) : [];
        foreach (self::PREFERENCES as $key => [$table, $column]) {
            $output[$key] = $profile ? DB::table($table)->where('student_profile_id', $profile->id)->pluck($column) : [];
        }

        return $this->result($output);
    }

    public function options(Request $request)
    {
        StudentAccess::id($request);
        $lookups = [];
        foreach (['qualifications', 'reservation_categories', 'districts', 'job_categories', 'departments'] as $table) {
            $lookups[$table] = DB::table($table)->where('is_active', true)->orderBy('name_en')->get(['id', 'name_en as name']);
        }
        $lookups['specializations'] = DB::table('qualification_specializations')->orderBy('name_en')->get(['id', 'qualification_id', 'name_en as name']);

        return $this->result($lookups);
    }

    public function save(Request $request)
    {
        $user = StudentAccess::id($request);
        $year = now('Asia/Kolkata')->year;
        $rules = [
            'date_of_birth' => 'sometimes|nullable|date_format:Y-m-d|before_or_equal:'.now('Asia/Kolkata')->toDateString(),
            'reservation_category_id' => 'sometimes|nullable|integer|exists:reservation_categories,id',
            'district_id' => 'sometimes|nullable|integer|exists:districts,id',
            'preferred_language' => 'sometimes|required|in:en,gu',
            'experience_months' => 'sometimes|nullable|integer|between:0,1200',
            'education' => 'sometimes|array|max:30',
            'education.*' => 'array:id,qualification_id,qualification_specialization_id,passing_year,completion_status,score,score_type',
            'education.*.id' => 'nullable|integer|min:1|distinct',
            'education.*.qualification_id' => 'required|integer|exists:qualifications,id',
            'education.*.qualification_specialization_id' => 'nullable|integer|exists:qualification_specializations,id',
            'education.*.passing_year' => 'nullable|integer|between:1900,'.($year + 10),
            'education.*.completion_status' => 'required|in:completed,in_progress',
            'education.*.score' => 'nullable|numeric|between:0,100',
            'education.*.score_type' => 'nullable|in:percent,cgpa',
        ];
        foreach (self::PREFERENCES as $key => [, , $table]) {
            $rules[$key] = 'sometimes|array|max:50';
            $rules[$key.'.*'] = 'integer|distinct|exists:'.$table.',id';
        }
        $data = $request->validate($rules);
        DB::transaction(function () use ($user, $data, $year) {
            DB::table('users')->where('id', $user)->lockForUpdate()->firstOrFail();
            $profile = DB::table('student_profiles')->where('user_id', $user);
            $id = $profile->value('id') ?? DB::table('student_profiles')->insertGetId([
                'user_id' => $user, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $values = array_diff_key($data, array_flip(['education', ...array_keys(self::PREFERENCES)]));
            if ($values) {
                $profile->update($values + ['updated_at' => now()]);
            }
            foreach (self::PREFERENCES as $key => [$table, $column]) {
                if (! array_key_exists($key, $data)) {
                    continue;
                }
                DB::table($table)->where('student_profile_id', $id)->whereNotIn($column, $data[$key])->delete();
                foreach ($data[$key] as $value) {
                    DB::table($table)->insertOrIgnore(['student_profile_id' => $id, $column => $value]);
                }
            }
            if (array_key_exists('education', $data)) {
                $this->saveEducation($id, $data['education'], $year);
            }
        }, 3);

        return $this->show($request);
    }

    private function saveEducation(int $profile, array $education, int $year): void
    {
        $table = DB::table('student_educations')->where('student_profile_id', $profile);
        $retained = [];
        foreach ($education as $index => $entry) {
            if (isset($entry['qualification_specialization_id']) && ! DB::table('qualification_specializations')
                ->where('id', $entry['qualification_specialization_id'])->where('qualification_id', $entry['qualification_id'])->exists()) {
                throw ValidationException::withMessages(["education.$index.qualification_specialization_id" => 'Choose a specialization for this qualification.']);
            }
            if (($entry['completion_status'] === 'completed' && ($entry['passing_year'] ?? 0) > $year)
                || (isset($entry['score']) && (! isset($entry['score_type']) || ($entry['score_type'] === 'cgpa' && $entry['score'] > 10)))) {
                throw ValidationException::withMessages(["education.$index" => 'Check the completion year and score scale.']);
            }
            $id = $entry['id'] ?? null;
            unset($entry['id']);
            $entry += array_fill_keys(['qualification_specialization_id', 'passing_year', 'score', 'score_type'], null);
            if ($id !== null) {
                $record = (clone $table)->where('id', $id);
                if (! $record->exists()) {
                    throw ValidationException::withMessages(["education.$index.id" => 'This education record is unavailable.']);
                }
                $record->update($entry + ['updated_at' => now()]);
            } else {
                $id = DB::table('student_educations')->insertGetId($entry + ['student_profile_id' => $profile,
                    'created_at' => now(), 'updated_at' => now()]);
            }
            $retained[] = $id;
        }
        $table->whereNotIn('id', $retained)->delete();
    }

    public function eligibility(Request $request, string $slug, PostEligibility $engine)
    {
        $user = StudentAccess::id($request);
        $job = Recruitment::published()->verified()->where('slug', $slug)->firstOrFail();
        $profile = DB::table('student_profiles')->where('user_id', $user)->first();
        $education = $profile ? DB::table('student_educations')->where('student_profile_id', $profile->id)->get() : collect();
        $posts = $job->posts()->orderBy('id')->paginate(30);

        return $this->paginated($posts->setCollection(
            collect($engine->evaluate($posts->getCollection(), $profile, $education)),
        ));
    }

    public function recommendations(Request $request)
    {
        $user = StudentAccess::id($request);
        $id = DB::table('student_profiles')->where('user_id', $user)->value('id');
        $categories = DB::table('student_preferred_categories')->where('student_profile_id', $id)->pluck('job_category_id');
        $departments = DB::table('student_preferred_departments')->where('student_profile_id', $id)->pluck('department_id');
        $districts = DB::table('student_preferred_districts')->where('student_profile_id', $id)->pluck('district_id');
        $date = now('Asia/Kolkata')->toDateString();
        $page = Recruitment::published()->verified()->whereNull('archived_at')
            ->whereNotIn('lifecycle_status', ['cancelled', 'completed', 'postponed'])
            ->where('application_deadline', '>=', $date)
            ->where(fn ($query) => $query->whereHas('posts', fn ($post) => $post->whereIn('job_category_id', $categories))
                ->orWhereIn('organization_id', DB::table('organizations')->select('id')->whereIn('department_id', $departments))
                ->orWhereHas('posts', fn ($post) => $post->whereExists(fn ($location) => $location
                    ->selectRaw('1')->from('recruitment_post_locations')->whereColumn('recruitment_post_id', 'recruitment_posts.id')
                    ->whereIn('district_id', $districts))))
            ->orderBy('application_deadline')->orderByDesc('id')
            ->paginate(20, ['public_id', 'title', 'slug', 'application_deadline']);

        return $this->paginated($page);
    }
}
