<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Admin\ManagementController;
use App\Support\AdminAudit;
use App\Support\Sources\SourceUrl;
use App\Support\Trending\TrendingRecruitments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class JobActivityController extends ManagementController
{
    public function trending(TrendingRecruitments $trending)
    {
        return $this->paginated($trending->ranked()->paginate(20));
    }

    public function latestUpdates()
    {
        $page = DB::table('recruitment_updates as notice')->join('recruitments as job', 'job.id', '=', 'notice.recruitment_id')
            ->where('job.publication_status', 'published')->where('job.verification_status', 'verified')
            ->where('notice.publication_status', 'published')->where('notice.verification_status', 'verified')
            ->where('notice.published_at', '<=', now())
            ->orderByDesc('notice.published_at')->orderByDesc('notice.id')
            ->paginate(20, ['notice.id', 'notice.title', 'notice.update_type', 'notice.published_at', 'job.slug', 'job.title as recruitment_title']);

        return $this->paginated($page);
    }

    public function record(Request $request, string $slug, TrendingRecruitments $trending)
    {
        $data = $request->validate(['event' => 'required|in:view,apply_click']);
        $record = $trending->visible()->where('slug', $slug)->firstOrFail(['id', 'official_application_url']);
        $agent = substr((string) $request->userAgent(), 0, 512);

        if ($agent === '' || preg_match('/bot|crawl|spider|headless|curl|wget|preview/i', $agent)) {
            return response()->noContent();
        }
        if ($data['event'] === 'apply_click' && ! self::applicationLink($record->official_application_url)) {
            return response()->noContent();
        }

        $now = now();
        $day = $now->copy()->tz('Asia/Kolkata')->toDateString();
        $visitor = hash_hmac('sha256', $day."\n".$request->ip()."\n".$agent, config('app.key'));
        $key = hash('sha256', $record->id."\n".$data['event']."\n".$visitor);
        DB::table('analytics_events')->insertOrIgnore([
            'recruitment_id' => $record->id, 'event_type' => $data['event'], 'dedupe_hash' => $visitor,
            'activity_key' => $key, 'bot_suspected' => false, 'occurred_at' => $now,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        return response()->noContent();
    }

    public static function applicationLink(?string $value): ?string
    {
        $url = SourceUrl::normalize($value ?? '');

        return $url && str_starts_with($url, 'https://') ? $url : null;
    }

    public function settings(TrendingRecruitments $trending)
    {
        return $this->result($trending->settings());
    }

    public function updateSettings(Request $request, TrendingRecruitments $trending)
    {
        $keys = array_keys(TrendingRecruitments::WEIGHTS);
        $rules = ['window_days' => 'required|integer|between:1,30',
            'weights' => 'required|array:'.implode(',', $keys)];
        foreach ($keys as $key) {
            $rules['weights.'.$key] = 'required|numeric|between:0,100';
        }
        $data = $request->validate($rules);
        DB::transaction(function () use ($request, $data, $trending) {
            AdminAudit::record($request->user()->id, 'admin.trending.settings', 'trending_configuration', 0,
                $trending->settings(), $data);
            DB::table('trending_configurations')->upsert([
                'name' => 'jobsmitra', 'weights' => json_encode($data['weights'], JSON_THROW_ON_ERROR),
                'window_days' => $data['window_days'], 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ], ['name'], ['weights', 'window_days', 'is_active', 'updated_at']);
        }, 3);

        return $this->result($trending->settings());
    }
}
