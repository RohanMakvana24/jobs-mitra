<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Recruitment;
use Illuminate\Http\Request;

class RecruitmentReadController
{
    private const FIELDS = [
        'public_id', 'slug', 'title', 'title_gu', 'description', 'advertisement_number',
        'recruitment_year', 'total_advertised_vacancies', 'official_notification_url',
        'application_start_date', 'application_deadline', 'first_published_at', 'archived_at',
    ];

    public function index(Request $request, ?string $view = null)
    {
        $filters = $request->validate(['year' => 'nullable|integer|between:1900,2100']);
        $query = Recruitment::published()->verified()
            ->when($filters['year'] ?? null, fn ($query, $year) => $query->inYear($year));
        $now = now('Asia/Kolkata');
        if ($view === 'upcoming') {
            $query->whereNull('archived_at')->whereDate('application_start_date', '>', $now->toDateString());
        }
        if ($view === 'closing-soon') {
            $query->whereNull('archived_at')->whereDate('application_start_date', '<=', $now->toDateString())
                ->whereBetween('application_deadline', [$now->toDateString(), $now->copy()->addDays(7)->toDateString()])
                ->whereNotIn('lifecycle_status', ['cancelled', 'completed']);
        }
        if ($view === 'years') {
            return response()->json(['success' => true, 'data' => $query->distinct()->orderByDesc('recruitment_year')->pluck('recruitment_year')]);
        }

        $page = $query->latest('first_published_at')->latest('id')->paginate(20, self::FIELDS);

        return response()->json(['success' => true, 'data' => $page->items(), 'meta' => [
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(),
        ]]);
    }

    public function updates(string $slug)
    {
        $record = Recruitment::published()->verified()->where('slug', $slug)->firstOrFail(['id']);
        $page = $record->updates()->where('publication_status', 'published')->where('verification_status', 'verified')
            ->latest('published_at')->latest('id')->paginate(20, ['title', 'summary', 'update_type', 'official_publication_date', 'published_at']);

        return response()->json(['success' => true, 'data' => $page->items(), 'meta' => [
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(),
        ]]);
    }

    public function show(string $slug)
    {
        $query = Recruitment::published()->verified();
        $record = (clone $query)->where('slug', $slug)->first(self::FIELDS);
        if (! $record) {
            $target = $query->whereIn('id', fn ($redirects) => $redirects->select('recruitment_id')
                ->from('recruitment_slug_redirects')->where('old_slug', $slug))->firstOrFail(['slug']);

            return redirect('/api/v1/recruitments/'.$target->slug, 301);
        }

        return response()->json(['success' => true, 'data' => $record]);
    }
}
