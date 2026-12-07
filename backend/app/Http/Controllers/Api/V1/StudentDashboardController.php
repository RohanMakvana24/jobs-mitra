<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Admin\ManagementController;
use App\Models\Recruitment;
use App\Support\Exams\ExamResources;
use App\Support\Students\StudentAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class StudentDashboardController extends ManagementController
{
    public const TYPES = ['updates', 'deadline', 'matches'];

    public function jobs(Request $request, string $kind)
    {
        $user = StudentAccess::id($request);
        $table = $kind === 'saved' ? 'saved_recruitments' : 'recruitment_watchlists';
        $fields = ['job.public_id', 'job.title', 'job.slug', 'job.application_deadline'];
        if ($kind === 'watchlist') {
            $fields[] = 'item.notifications_enabled';
        }

        return $this->paginated(DB::table($table.' as item')->join('recruitments as job', 'job.id', '=', 'item.recruitment_id')
            ->where('item.user_id', $user)->where('job.publication_status', 'published')->where('job.verification_status', 'verified')
            ->orderByDesc('item.created_at')->orderByDesc('item.recruitment_id')->paginate(20, $fields));
    }

    public function jobState(Request $request, string $slug)
    {
        $user = StudentAccess::id($request);
        $job = $this->job($slug);
        $keys = ['user_id' => $user, 'recruitment_id' => $job->id];
        $watch = DB::table('recruitment_watchlists')->where($keys)->first();

        return $this->result(['saved' => DB::table('saved_recruitments')->where($keys)->exists(),
            'following' => $watch !== null, 'alerts' => $watch ? (bool) $watch->notifications_enabled : false,
            'application' => DB::table('student_applications')->where($keys)->whereNull('recruitment_post_id')->orderBy('id')
                ->first(['status', 'applied_on', 'private_notes']),
        ]);
    }

    public function setJob(Request $request, string $slug)
    {
        $user = StudentAccess::id($request);
        $data = $request->validate(['saved' => 'sometimes|boolean', 'following' => 'sometimes|boolean', 'alerts' => 'sometimes|boolean']);
        DB::transaction(function () use ($data, $user, $slug) {
            DB::table('users')->where('id', $user)->lockForUpdate()->firstOrFail();
            $job = $this->job($slug);
            $keys = ['user_id' => $user, 'recruitment_id' => $job->id];
            $now = now();
            if (array_key_exists('saved', $data)) {
                if ($data['saved']) {
                    DB::table('saved_recruitments')->insertOrIgnore($keys + ['created_at' => $now, 'updated_at' => $now]);
                } else {
                    DB::table('saved_recruitments')->where($keys)->delete();
                }
            }
            if (array_key_exists('following', $data)) {
                if ($data['following']) {
                    DB::table('recruitment_watchlists')->insertOrIgnore($keys + ['created_at' => $now, 'updated_at' => $now]);
                } else {
                    DB::table('recruitment_watchlists')->where($keys)->delete();
                }
            }
            if (array_key_exists('alerts', $data)) {
                DB::table('recruitment_watchlists')->where($keys)->update(['notifications_enabled' => $data['alerts'], 'updated_at' => $now]);
            }
        }, 3);

        return $this->jobState($request, $slug);
    }

    public function deadlines(Request $request)
    {
        $user = StudentAccess::id($request);
        $today = now('Asia/Kolkata')->toDateString();

        return $this->paginated(Recruitment::published()->verified()->whereNull('archived_at')
            ->whereNotIn('lifecycle_status', ['cancelled', 'completed', 'postponed'])
            ->where('application_deadline', '>=', $today)
            ->where(fn ($query) => $query->whereIn('id', DB::table('saved_recruitments')->select('recruitment_id')->where('user_id', $user))
                ->orWhereIn('id', DB::table('recruitment_watchlists')->select('recruitment_id')->where('user_id', $user)))
            ->orderBy('application_deadline')->orderBy('id')->paginate(20, ['public_id', 'title', 'slug', 'application_deadline']));
    }

    public function exams(Request $request, ExamResources $resources)
    {
        $user = StudentAccess::id($request);

        return $this->paginated($resources->listing(['kind' => 'calendar'], true)->whereNull('resource.archived_at')
            ->whereNull('recruitment.archived_at')->whereNotIn('recruitment.lifecycle_status', ['cancelled', 'postponed', 'completed'])
            ->where('revision.exam_date', '>=', now('Asia/Kolkata')->toDateString())
            ->where(fn ($query) => $query->whereIn('resource.recruitment_id', DB::table('saved_recruitments')->select('recruitment_id')->where('user_id', $user))
                ->orWhereIn('resource.recruitment_id', DB::table('recruitment_watchlists')->select('recruitment_id')->where('user_id', $user)))
            ->addSelect('recruitment.slug as slug')->reorder()->orderBy('revision.exam_date')->orderBy('resource.id')->paginate(20));
    }

    public function notifications(Request $request)
    {
        $user = StudentAccess::id($request);

        return $this->paginated(DB::table('notifications as notice')->leftJoin('recruitments as job', 'job.id', '=', 'notice.recruitment_id')
            ->where('notice.user_id', $user)->where('notice.in_app', true)->orderByDesc('notice.id')
            ->paginate(20, ['notice.id', 'notice.title', 'notice.body', 'notice.type', 'notice.read_at', 'notice.created_at',
                DB::raw("CASE WHEN job.publication_status = 'published' AND job.verification_status = 'verified' THEN job.slug END AS slug")]));
    }

    public function markRead(Request $request, int $id)
    {
        $query = DB::table('notifications')->where('id', $id)->where('user_id', StudentAccess::id($request))->where('in_app', true);
        abort_unless($query->exists(), 404);
        $query->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]);

        return $this->result(['read' => true]);
    }

    public function preferences(Request $request)
    {
        $saved = DB::table('notification_preferences')->where('user_id', StudentAccess::id($request))->get()->keyBy('notification_type');

        return $this->result(collect(self::TYPES)->mapWithKeys(fn ($type) => [$type => [
            'in_app' => (bool) ($saved[$type]->in_app_enabled ?? true), 'email' => (bool) ($saved[$type]->email_enabled ?? false),
        ]]));
    }

    public function savePreferences(Request $request)
    {
        $user = StudentAccess::id($request);
        $rules = ['alerts' => 'required|array:'.implode(',', self::TYPES)];
        foreach (self::TYPES as $type) {
            $rules['alerts.'.$type] = 'required|array:in_app,email';
            $rules['alerts.'.$type.'.in_app'] = 'required|boolean';
            $rules['alerts.'.$type.'.email'] = 'required|boolean';
        }
        $input = $request->validate($rules);
        $rows = [];
        foreach ($input['alerts'] as $type => $channels) {
            $rows[] = ['user_id' => $user, 'notification_type' => $type, 'in_app_enabled' => $channels['in_app'],
                'email_enabled' => $channels['email'], 'created_at' => now(), 'updated_at' => now()];
        }
        DB::table('notification_preferences')->upsert($rows, ['user_id', 'notification_type'], ['in_app_enabled', 'email_enabled', 'updated_at']);

        return $this->preferences($request);
    }

    public function applications(Request $request)
    {
        $user = StudentAccess::id($request);

        return $this->paginated(DB::table('student_applications as item')->join('recruitments as job', 'job.id', '=', 'item.recruitment_id')
            ->where('item.user_id', $user)->orderByDesc('item.updated_at')->orderByDesc('item.id')
            ->paginate(20, ['item.id', 'item.status', 'item.applied_on', 'item.private_notes', 'job.title',
                DB::raw("CASE WHEN job.publication_status = 'published' AND job.verification_status = 'verified' THEN job.slug END AS slug")]));
    }

    public function track(Request $request, string $slug)
    {
        $user = StudentAccess::id($request);
        $input = $request->validate([
            'status' => 'required|in:interested,applied,shortlisted,exam_completed,selected,not_selected,withdrawn',
            'applied_on' => 'nullable|date_format:Y-m-d|before_or_equal:'.now('Asia/Kolkata')->toDateString(),
            'private_notes' => 'nullable|string|max:2000',
        ]);

        return DB::transaction(function () use ($user, $input, $slug) {
            DB::table('users')->where('id', $user)->lockForUpdate()->firstOrFail();
            $keys = ['user_id' => $user, 'recruitment_id' => $this->job($slug)->id];
            $table = DB::table('student_applications');
            $existing = (clone $table)->where($keys)->whereNull('recruitment_post_id')->orderBy('id')->first();
            $time = now();
            if ($existing) {
                $id = $existing->id;
                (clone $table)->where('id', $id)->update($input + ['updated_at' => $time]);
            } else {
                $id = $table->insertGetId($keys + $input + ['created_at' => $time, 'updated_at' => $time]);
            }
            if ($existing?->status !== $input['status']) {
                DB::table('student_application_status_history')->insert([
                    'student_application_id' => $id, 'old_status' => $existing?->status, 'new_status' => $input['status'],
                    'created_at' => $time, 'updated_at' => $time,
                ]);
            }

            return $this->result(['id' => $id, 'status' => $input['status']]);
        }, 3);
    }

    private function job(string $slug): Recruitment
    {
        return Recruitment::published()->verified()->where('slug', $slug)->firstOrFail(['id']);
    }
}
