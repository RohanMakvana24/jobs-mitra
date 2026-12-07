<?php

namespace App\Support\Students;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

final class StudentAlerts
{
    public function collect(): int
    {
        $today = now('Asia/Kolkata');
        $now = now();
        $count = 0;
        $watch = DB::table('recruitment_watchlists as watch')->join('recruitments as job', 'job.id', '=', 'watch.recruitment_id')
            ->where('watch.notifications_enabled', true)->where('job.publication_status', 'published')
            ->where('job.verification_status', 'verified');
        $updates = (clone $watch)->join('recruitment_updates as notice', 'notice.recruitment_id', '=', 'job.id')
            ->where('notice.publication_status', 'published')->where('notice.verification_status', 'verified')
            ->whereBetween('notice.published_at', [$now->copy()->subDays(7), $now])
            ->whereColumn('notice.published_at', '>=', 'watch.created_at')
            ->select('watch.user_id', 'job.id as job_id', 'job.title as job_title', 'notice.id as update_id', 'notice.title');
        $this->withRecipients($updates, 'watch.user_id', 'updates')->orderBy('notice.id')->orderBy('watch.id')->chunk(200,
            function ($rows) use (&$count) {
                foreach ($rows as $row) {
                    $count += (int) $this->notify($row, 'updates', 'update:'.$row->update_id, $row->title, $row->job_title, $row->update_id);
                }
            });
        $deadlines = (clone $watch)->whereNull('job.archived_at')->whereNotIn('job.lifecycle_status', ['cancelled', 'completed', 'postponed'])
            ->where('job.application_deadline', '>=', $today->toDateString())
            ->where('job.application_deadline', '<', $today->copy()->addDays(2)->toDateString())
            ->select('watch.user_id', 'job.id as job_id', 'job.title', 'job.application_deadline');
        $this->withRecipients($deadlines, 'watch.user_id', 'deadline')->orderBy('watch.id')->chunk(200,
            function ($rows) use (&$count) {
                foreach ($rows as $row) {
                    $count += (int) $this->notify($row, 'deadline', 'deadline:'.$row->job_id.':'.substr($row->application_deadline, 0, 10),
                        'Application deadline approaching', $row->title.' · '.substr($row->application_deadline, 0, 10).' IST');
                }
            });

        $matches = DB::table('student_profiles as profile')->crossJoin('recruitments as job')
            ->where('job.publication_status', 'published')->where('job.verification_status', 'verified')->whereNull('job.archived_at')
            ->whereNotIn('job.lifecycle_status', ['cancelled', 'completed', 'postponed'])
            ->whereBetween('job.first_published_at', [$now->copy()->subDays(7), $now])
            ->where('job.application_deadline', '>=', $today->toDateString())
            ->where(fn ($query) => $query
                ->whereExists(fn ($category) => $category->from('student_preferred_categories as interest')
                    ->join('recruitment_posts as post', 'post.job_category_id', '=', 'interest.job_category_id')
                    ->whereColumn('interest.student_profile_id', 'profile.id')->whereColumn('post.recruitment_id', 'job.id'))
                ->orWhereExists(fn ($department) => $department->from('student_preferred_departments as interest')
                    ->join('organizations as organization', 'organization.department_id', '=', 'interest.department_id')
                    ->whereColumn('interest.student_profile_id', 'profile.id')->whereColumn('organization.id', 'job.organization_id'))
                ->orWhereExists(fn ($district) => $district->from('student_preferred_districts as interest')
                    ->join('recruitment_post_locations as location', 'location.district_id', '=', 'interest.district_id')
                    ->join('recruitment_posts as post', 'post.id', '=', 'location.recruitment_post_id')
                    ->whereColumn('interest.student_profile_id', 'profile.id')->whereColumn('post.recruitment_id', 'job.id')))
            ->select('profile.user_id', 'job.id as job_id', 'job.title');
        $this->withRecipients($matches, 'profile.user_id', 'matches')->orderBy('job.id')->orderBy('profile.id')->chunk(200,
            function ($rows) use (&$count) {
                foreach ($rows as $row) {
                    $count += (int) $this->notify($row, 'matches', 'match:'.$row->job_id, 'New job matching your preferences', $row->title);
                }
            });

        return $count;
    }

    private function withRecipients(Builder $query, string $owner, string $type): Builder
    {
        return $query->join('users as recipient', 'recipient.id', '=', $owner)
            ->where('recipient.account_status', 'active')->whereNotNull('recipient.email_verified_at')
            ->whereExists(fn ($roles) => $roles->from('role_user')->join('roles', 'roles.id', '=', 'role_user.role_id')
                ->whereColumn('role_user.user_id', 'recipient.id')->where('roles.slug', 'student'))
            ->leftJoin('notification_preferences as preference', fn ($join) => $join->on('preference.user_id', '=', 'recipient.id')
                ->where('preference.notification_type', $type))
            ->where(fn ($pref) => $pref->whereNull('preference.id')->orWhere('preference.in_app_enabled', true)->orWhere('preference.email_enabled', true))
            ->addSelect('preference.in_app_enabled', 'preference.email_enabled');
    }

    private function notify(object $row, string $type, string $signal, string $title, string $body, ?int $update = null): bool
    {
        return DB::transaction(function () use ($row, $type, $signal, $title, $body, $update) {
            $key = hash('sha256', $row->user_id.':'.$signal);
            $now = now();
            $inserted = DB::table('notifications')->insertOrIgnore([
                'user_id' => $row->user_id, 'recruitment_id' => $row->job_id, 'recruitment_update_id' => $update,
                'type' => $type, 'title' => $title, 'body' => $body, 'event_key' => $key,
                'in_app' => $row->in_app_enabled ?? true, 'created_at' => $now, 'updated_at' => $now,
            ]);
            if ($inserted && $row->email_enabled) {
                DB::table('notification_deliveries')->insert([
                    'notification_id' => DB::table('notifications')->where('event_key', $key)->value('id'),
                    'channel' => 'email', 'scheduled_at' => $now, 'idempotency_key' => $key.':email',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            return (bool) $inserted;
        }, 3);
    }

    public function deliver(): int
    {
        $now = now();
        DB::table('notification_deliveries')->where('channel', 'email')->where('status', 'sending')
            ->where('updated_at', '<', $now->copy()->subMinutes(15))
            ->update(['status' => 'failed', 'failed_at' => $now, 'safe_failure_reason' => 'delivery_outcome_unknown', 'updated_at' => $now]);
        $ids = DB::table('notification_deliveries')->where('channel', 'email')->where('status', 'pending')
            ->where('scheduled_at', '<=', $now)->orderBy('scheduled_at')->orderBy('id')->limit(50)->pluck('id');

        $sent = 0;
        foreach ($ids as $id) {
            $sent += (int) $this->deliverOne($id);
        }

        return $sent;
    }

    private function deliverOne(int $id): bool
    {
        $attempt = DB::transaction(function () use ($id) {
            $delivery = DB::table('notification_deliveries')->where('id', $id)->lockForUpdate()->first();
            if ($delivery?->status !== 'pending' || $delivery->scheduled_at > now()->toDateTimeString()) {
                return null;
            }
            $notice = DB::table('notifications')->find($delivery->notification_id);
            $user = DB::table('users')->where('account_status', 'active')->whereNotNull('email_verified_at')->find($notice->user_id);
            $allowed = DB::table('notification_preferences')->where('user_id', $notice->user_id)
                ->where('notification_type', $notice->type)->where('email_enabled', true)->exists();
            $job = DB::table('recruitments')->where('publication_status', 'published')->where('verification_status', 'verified')->find($notice->recruitment_id);
            $watch = $notice->type === 'matches' || DB::table('recruitment_watchlists')
                ->where('user_id', $notice->user_id)->where('recruitment_id', $notice->recruitment_id)->where('notifications_enabled', true)->exists();
            if (! $user || ! $allowed || ! $job || ! $watch) {
                DB::table('notification_deliveries')->where('id', $id)->update(['status' => 'cancelled', 'updated_at' => now()]);

                return null;
            }
            DB::table('notification_deliveries')->where('id', $id)->update([
                'status' => 'sending', 'attempts' => $delivery->attempts + 1, 'updated_at' => now(),
            ]);

            return [$user, $notice, $job, $delivery->attempts + 1];
        }, 3);
        if (! $attempt) {
            return false;
        }

        [$user, $notice, $job, $attempts] = $attempt;
        $query = DB::table('notification_deliveries')->where('id', $id)->where('status', 'sending');
        $url = rtrim(config('app.frontend_url'), '/').'/jobs/'.rawurlencode($job->slug);
        try {
            Mail::raw($notice->body."\n\n".$url, fn ($message) => $message->to($user->email)->subject($notice->title));
        } catch (TransportExceptionInterface) {
            $retry = $attempts < 3;
            $query->update(['status' => $retry ? 'pending' : 'failed',
                'scheduled_at' => $retry ? now()->addMinutes(5 * $attempts) : null,
                'failed_at' => $retry ? null : now(), 'safe_failure_reason' => 'mail_transport_error', 'updated_at' => now()]);

            return false;
        }
        $query->update(['status' => 'sent', 'sent_at' => now(), 'safe_failure_reason' => null, 'updated_at' => now()]);

        return true;
    }
}
