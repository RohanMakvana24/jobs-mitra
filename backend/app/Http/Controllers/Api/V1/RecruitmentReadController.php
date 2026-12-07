<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Recruitment;
use App\Support\PublicSite\JobPosting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecruitmentReadController
{
    private const FIELDS = [
        'public_id', 'slug', 'title', 'title_gu', 'description', 'advertisement_number',
        'recruitment_year', 'total_advertised_vacancies', 'official_notification_url',
        'application_start_date', 'application_deadline', 'first_published_at', 'archived_at',
    ];

    public function index(Request $request, ?string $view = null)
    {
        $filters = $request->validate([
            'year' => 'nullable|integer|between:1,9999', 'q' => 'nullable|string|max:100',
            'scope' => 'nullable|in:all,open,archive',
            'department' => 'nullable|alpha_dash|max:120', 'qualification' => 'nullable|alpha_dash|max:120',
            'category' => 'nullable|alpha_dash|max:120', 'district' => 'nullable|alpha_dash|max:120',
        ]);
        $query = Recruitment::published()->verified()
            ->when($filters['year'] ?? null, fn ($query, $year) => $query->inYear($year))
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(fn ($search) => $search
                ->whereLike('title', '%'.$term.'%')->orWhereLike('title_gu', '%'.$term.'%')
                ->orWhereLike('advertisement_number', '%'.$term.'%')
                ->orWhereHas('organization', fn ($organization) => $organization
                    ->whereLike('name_en', '%'.$term.'%')->orWhereLike('name_gu', '%'.$term.'%'))))
            ->when($filters['department'] ?? null, fn ($query, $slug) => $query->whereHas('organization', fn ($organization) => $organization
                ->whereIn('department_id', DB::table('departments')->select('id')->where('slug', $slug))));
        $postFilters = [
            'qualification' => ['recruitment_post_qualifications', 'qualifications', 'qualification_id'],
            'district' => ['recruitment_post_locations', 'districts', 'district_id'],
        ];
        if (array_intersect_key(array_filter($filters), array_flip(['qualification', 'district', 'category']))) {
            $query->whereHas('posts', function ($post) use ($filters, $postFilters) {
                $post->when($filters['category'] ?? null, fn ($post, $slug) => $post
                    ->whereIn('job_category_id', DB::table('job_categories')->select('id')->where('slug', $slug)));
                foreach ($postFilters as $key => [$table, $lookup, $column]) {
                    $post->when($filters[$key] ?? null, fn ($post, $slug) => $post->whereExists(fn ($link) => $link
                        ->selectRaw('1')->from($table.' as attribute')->join($lookup.' as term', 'term.id', '=', 'attribute.'.$column)
                        ->whereColumn('attribute.recruitment_post_id', 'recruitment_posts.id')->where('term.slug', $slug)));
                }
            });
        }
        $now = now('Asia/Kolkata');
        $today = $now->toDateString();
        $inactive = ['cancelled', 'closed', 'completed'];
        if (($filters['scope'] ?? null) === 'open') {
            $query->whereNull('archived_at')->whereDate('application_start_date', '<=', $today)
                ->whereDate('application_deadline', '>=', $today)->whereNotIn('lifecycle_status', [...$inactive, 'postponed']);
        }
        if (($filters['scope'] ?? null) === 'archive') {
            $query->where(fn ($archive) => $archive->whereNotNull('archived_at')->orWhereIn('lifecycle_status', $inactive)
                ->orWhereDate('application_deadline', '<', $today));
        }
        if ($view === 'upcoming') {
            $query->whereNull('archived_at')->whereDate('application_start_date', '>', $now->toDateString())
                ->whereNotIn('lifecycle_status', ['cancelled', 'completed', 'postponed'])
                ->where('official_notification_url', 'like', 'https://%')
                ->orderBy('application_start_date');
        }
        if ($view === 'closing-soon') {
            $query->whereNull('archived_at')->whereDate('application_start_date', '<=', $now->toDateString())
                ->whereBetween('application_deadline', [$now->toDateString(), $now->copy()->addDays(7)->toDateString()])
                ->whereNotIn('lifecycle_status', ['cancelled', 'completed']);
        }
        if ($view === 'years') {
            return response()->json(['success' => true, 'data' => $query->distinct()->orderByDesc('recruitment_year')->pluck('recruitment_year')]);
        }

        $page = $query->select(self::FIELDS)->addSelect(['lifecycle_status', 'organization_name' => DB::table('organizations')
            ->select('name_en')->whereColumn('organizations.id', 'recruitments.organization_id')])
            ->latest('first_published_at')->latest('id')->paginate(20);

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

    public function show(string $slug, JobPosting $posting)
    {
        $query = Recruitment::published()->verified();
        $record = (clone $query)->where('slug', $slug)->select([...self::FIELDS, 'id', 'official_application_url',
            'official_publication_date', 'updated_at', 'lifecycle_status', 'publication_status', 'verification_status'])
            ->addSelect(['organization_name' => DB::table('organizations')->select('name_en')
                ->whereColumn('organizations.id', 'recruitments.organization_id')])->withCount('posts')->first();
        if (! $record) {
            $target = $query->whereIn('id', fn ($redirects) => $redirects->select('recruitment_id')
                ->from('recruitment_slug_redirects')->where('old_slug', $slug))->firstOrFail(['slug']);

            return redirect('/api/v1/recruitments/'.$target->slug, 301);
        }

        $record->official_application_url = JobActivityController::applicationLink($record->official_application_url);

        $record->official_notification_url = JobActivityController::applicationLink($record->official_notification_url);
        $locations = DB::table('recruitment_post_locations as location')
            ->join('recruitment_posts as post', 'post.id', '=', 'location.recruitment_post_id')
            ->leftJoin('districts as district', 'district.id', '=', 'location.district_id')
            ->leftJoin('states as state', 'state.id', '=', DB::raw('COALESCE(location.state_id, district.state_id)'))
            ->where('post.recruitment_id', $record->id)->distinct()->get(['district.name_en as district', 'state.name_en as state']);
        $record->locations = $locations;
        $record->job_posting = $posting->forRecruitment($record, $locations, $record->posts_count);

        return response()->json(['success' => true, 'data' => $record->makeHidden(['id', 'posts_count', 'publication_status', 'verification_status'])]);
    }
}
