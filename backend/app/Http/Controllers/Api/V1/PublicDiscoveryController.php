<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Recruitment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class PublicDiscoveryController
{
    private const PER_PAGE = 500;

    public function recruitmentSlug(string $slug)
    {
        $published = Recruitment::published()->verified();
        if ((clone $published)->where('slug', $slug)->exists()) {
            return response()->noContent();
        }
        $target = $published->whereIn('id', DB::table('recruitment_slug_redirects')->select('recruitment_id')
            ->where('old_slug', $slug))->value('slug');

        return $target ? redirect('/jobs/'.$target, 301) : response()->noContent(404);
    }

    public function filters()
    {
        $data = ['years' => Recruitment::published()->verified()->distinct()
            ->orderByDesc('recruitment_year')->pluck('recruitment_year')];
        foreach (['departments', 'qualifications', 'categories', 'districts'] as $type) {
            $data[$type] = DB::table($type === 'categories' ? 'job_categories' : $type)
                ->orderBy('name_en')->get(['slug', 'name_en as name']);
        }

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function sitemap(Request $request, ?string $kind = null)
    {
        $jobs = DB::table('recruitments as job')->where('job.publication_status', 'published')->where('job.verification_status', 'verified');
        $blogs = DB::table('blogs as blog')->where('blog.publication_status', 'published')->whereNull('blog.archived_at')
            ->where('blog.published_at', '<=', now());
        if ($kind === null) {
            return response()->json(['data' => ['jobs' => (int) ceil($jobs->count() / self::PER_PAGE),
                'blogs' => (int) ceil($blogs->count() / self::PER_PAGE)]]);
        }

        $input = $request->validate(['page' => 'sometimes|integer|between:1,100000']);
        $query = $kind === 'jobs'
            ? $jobs->orderBy('job.id')->select('job.slug', 'job.updated_at')->addSelect([
                'update_at' => DB::table('recruitment_updates as notice')->selectRaw('MAX(notice.published_at)')
                    ->whereColumn('notice.recruitment_id', 'job.id')
                    ->where('notice.publication_status', 'published')->where('notice.verification_status', 'verified'),
            ])
            : $blogs->orderBy('blog.id')->select('blog.slug', 'blog.published_at as updated_at',
                'blog.public_content_modified_at as update_at');
        $page = $query->forPage((int) ($input['page'] ?? 1), self::PER_PAGE)->get()
            ->map(fn ($row) => [
                'slug' => $row->slug,
                'last_modified' => $kind === 'blogs' ? ($row->update_at ?? $row->updated_at) : max($row->update_at, $row->updated_at),
            ]);

        return response()->json(['data' => $page]);
    }
}
