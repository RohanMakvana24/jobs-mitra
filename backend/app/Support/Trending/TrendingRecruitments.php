<?php

namespace App\Support\Trending;

use App\Models\Recruitment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class TrendingRecruitments
{
    public const WEIGHTS = ['view' => 1, 'apply_click' => 3, 'watchlist' => 4, 'verified_update' => 6, 'freshness' => 2];

    public function settings(): array
    {
        $row = DB::table('trending_configurations')->where('is_active', true)->orderByRaw('CASE WHEN name = ? THEN 0 ELSE 1 END', ['jobsmitra'])->latest('id')->first();
        $stored = $row ? json_decode($row->weights, true, flags: JSON_THROW_ON_ERROR) : [];

        return ['window_days' => $row ? max(1, min(30, (int) $row->window_days)) : 7,
            'weights' => collect(self::WEIGHTS)->map(fn ($default, $key) => max(0, min(100, (float) ($stored[$key] ?? $default))))->all()];
    }

    public function visible(): Builder
    {
        return Recruitment::query()->published()->verified()
            ->whereNull('recruitments.archived_at')->whereNotIn('recruitments.lifecycle_status', ['cancelled', 'completed']);
    }

    public function ranked(): Builder
    {
        $settings = $this->settings();
        $now = now();
        $start = $now->copy()->subDays($settings['window_days']);
        $recent = $now->copy()->subHours($settings['window_days'] * 12);
        $events = DB::table('analytics_events')->whereBetween('occurred_at', [$start, $now])
            ->where('bot_suspected', false)->whereNotNull('dedupe_hash')
            ->whereIn('event_type', ['view', 'apply_click'])->groupBy('recruitment_id')->select('recruitment_id');
        foreach (['view', 'apply_click'] as $type) {
            $events->selectRaw("COUNT(DISTINCT CASE WHEN event_type = ? THEN dedupe_hash END) AS {$type}_count", [$type])
                ->selectRaw("COUNT(DISTINCT CASE WHEN event_type = ? AND occurred_at >= ? THEN dedupe_hash END) AS {$type}_recent", [$type, $recent]);
        }
        $watch = DB::table('recruitment_watchlists')->whereBetween('created_at', [$start, $now])
            ->groupBy('recruitment_id')->select('recruitment_id')->selectRaw('COUNT(*) AS total')
            ->selectRaw('SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) AS recent', [$recent]);
        $updates = DB::table('recruitment_updates')->where('publication_status', 'published')->where('verification_status', 'verified')
            ->whereBetween('published_at', [$start, $now])->groupBy('recruitment_id')->select('recruitment_id')
            ->selectRaw('COUNT(*) AS total')->selectRaw('SUM(CASE WHEN published_at >= ? THEN 1 ELSE 0 END) AS recent', [$recent]);
        $score = '(COALESCE(activity.view_count, 0) + COALESCE(activity.view_recent, 0)) * ? / 2.0'
            .' + (COALESCE(activity.apply_click_count, 0) + COALESCE(activity.apply_click_recent, 0)) * ? / 2.0'
            .' + (COALESCE(watch.total, 0) + COALESCE(watch.recent, 0)) * ? / 2.0'
            .' + (COALESCE(notices.total, 0) + COALESCE(notices.recent, 0)) * ? / 2.0'
            .' + CASE WHEN recruitments.first_published_at BETWEEN ? AND ? THEN ?'
            .' WHEN recruitments.first_published_at BETWEEN ? AND ? THEN ? / 2.0 ELSE 0 END';
        $weight = $settings['weights'];

        return $this->visible()
            ->leftJoinSub($events, 'activity', 'activity.recruitment_id', '=', 'recruitments.id')
            ->leftJoinSub($watch, 'watch', 'watch.recruitment_id', '=', 'recruitments.id')
            ->leftJoinSub($updates, 'notices', 'notices.recruitment_id', '=', 'recruitments.id')
            ->select('recruitments.public_id', 'recruitments.slug', 'recruitments.title', 'recruitments.application_deadline')
            ->selectRaw($score.' AS score', [$weight['view'], $weight['apply_click'], $weight['watchlist'], $weight['verified_update'],
                $recent, $now, $weight['freshness'], $start, $now, $weight['freshness']])
            ->orderByDesc('score')->orderByDesc('recruitments.first_published_at')->orderByDesc('recruitments.id');
    }
}
