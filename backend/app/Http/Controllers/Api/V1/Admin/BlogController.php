<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\Blog;
use App\Support\AdminAudit;
use App\Support\Editorial\BlogPublisher;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class BlogController extends ManagementController
{
    public function index()
    {
        $page = Blog::query()->orderByDesc('id')->paginate(20);
        $ids = $page->getCollection()->pluck('id');
        $drafts = DB::table('blog_revisions')->whereIn('id', DB::table('blog_revisions')->selectRaw('MAX(id)')
            ->whereIn('blog_id', $ids)->whereNotNull('editorial_data')->groupBy('blog_id'))->get()->keyBy('blog_id');

        return $this->paginated($page->through(fn (Blog $blog) => [
            'id' => $blog->id, 'slug' => $blog->slug, 'status' => $blog->publication_status,
            'scheduled_at' => $blog->scheduled_at?->toISOString(),
            'published_revision_id' => $blog->published_revision_id,
            'scheduled_revision_id' => $blog->scheduled_revision_id,
            'draft' => isset($drafts[$blog->id]) ? $this->revision($drafts[$blog->id]) : [
                'id' => null, ...$blog->only(['title', 'content', 'excerpt', 'seo_title', 'seo_description', 'blog_category_id']),
                'tag_ids' => [], 'recruitment_ids' => [],
            ],
        ]));
    }

    public function options()
    {
        return $this->result([
            'categories' => DB::table('blog_categories')->orderBy('name')->get(['id', 'name']),
            'tags' => DB::table('blog_tags')->orderBy('name')->get(['id', 'name']),
            'recruitments' => DB::table('recruitments')->where('publication_status', 'published')
                ->where('verification_status', 'verified')->latest('id')->limit(50)->get(['id', 'title as name']),
        ]);
    }

    public function taxonomy(Request $request, string $type)
    {
        $table = $type === 'tags' ? 'blog_tags' : 'blog_categories';
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', Rule::unique($table, 'slug')],
        ]);
        $id = DB::table($table)->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);

        return $this->result(['id' => $id, ...$data], 201);
    }

    public function store(Request $request)
    {
        $slug = $request->validate(['slug' => 'required|string|max:140|regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D|unique:blogs,slug'])['slug'];
        $data = $this->fields($request);

        return DB::transaction(function () use ($request, $slug, $data) {
            $blog = Blog::create(['title' => $data['title'], 'slug' => $slug, 'author_id' => $request->user()->id]);

            return $this->result(['id' => $blog->id, 'revision_id' => $this->append($blog, $request->user()->id, $data)], 201);
        }, 3);
    }

    public function revise(Request $request, int $id)
    {
        $data = $this->fields($request);
        $expected = $request->validate(['revision_id' => 'present|nullable|integer|min:1'])['revision_id'];

        return DB::transaction(function () use ($request, $id, $data, $expected) {
            $blog = Blog::whereKey($id)->lockForUpdate()->firstOrFail();
            $latest = DB::table('blog_revisions')->where('blog_id', $id)->whereNotNull('editorial_data')->max('id');
            abort_if($blog->archived_at || (int) $latest !== (int) $expected, 409);

            return $this->result(['revision_id' => $this->append($blog, $request->user()->id, $data)], 201);
        }, 3);
    }

    public function history(int $id)
    {
        Blog::findOrFail($id);

        return $this->paginated(DB::table('blog_revisions')->where('blog_id', $id)->latest('id')->paginate(20)
            ->through(fn ($row) => $this->revision($row)));
    }

    public function act(Request $request, int $id, BlogPublisher $publisher)
    {
        $input = $request->validate([
            'action' => 'required|in:publish,schedule,cancel,archive',
            'revision_id' => 'required_if:action,publish,schedule|integer|min:1',
            'publish_at' => 'required_if:action,schedule|date_format:Y-m-d\TH:i',
        ]);

        return DB::transaction(function () use ($request, $id, $publisher, $input) {
            $blog = Blog::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($blog->archived_at, 409);
            $action = $input['action'];
            if (in_array($action, ['schedule', 'publish'], true)) {
                $version = (int) $input['revision_id'];
                abort_unless(DB::table('blog_revisions')->where('blog_id', $id)->whereNotNull('editorial_data')->where('id', $version)->exists(), 409);
                if ($action === 'publish') {
                    $publisher->publish($blog, $version, $request->user()->id);

                    return $this->result(['status' => 'published']);
                }
                $at = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $input['publish_at'], 'Asia/Kolkata')->utc();
                abort_unless($at->isFuture(), 422);
                $blog->update(['scheduled_revision_id' => $version, 'scheduled_at' => $at]);
            } else {
                $blog->update(['scheduled_revision_id' => null, 'scheduled_at' => null] + ($action === 'archive'
                    ? ['archived_at' => now(), 'publication_status' => 'archived'] : []));
            }
            AdminAudit::record($request->user()->id, 'admin.blog.'.$action, 'blog', $id, null,
                ['revision_id' => $blog->scheduled_revision_id]);

            return $this->result(['status' => $blog->publication_status]);
        }, 3);
    }

    public function publicIndex(Request $request)
    {
        $input = $request->validate(['category' => 'nullable|alpha_dash|max:120', 'tag' => 'nullable|alpha_dash|max:120']);
        $page = $this->publicBlogs()->with(['category:id,name,slug', 'tags:id,name,slug'])
            ->when($input['category'] ?? null, fn ($query, $slug) => $query->whereHas('category', fn ($category) => $category->where('slug', $slug)))
            ->when($input['tag'] ?? null, fn ($query, $slug) => $query->whereHas('tags', fn ($tag) => $tag->where('slug', $slug)))
            ->latest('published_at')->latest('id')->paginate(20, ['id', 'blog_category_id', 'title', 'slug', 'excerpt', 'published_at']);

        return $this->paginated($page);
    }

    public function publicShow(string $slug)
    {
        $blog = $this->publicBlogs()->where('slug', $slug)->with(['category:id,name,slug', 'tags:id,name,slug'])->firstOrFail();
        $related = $this->publicBlogs()->where('id', '!=', $blog->id);
        if ($blog->blog_category_id) {
            $related->where('blog_category_id', $blog->blog_category_id);
        }

        return $this->result($blog->only(['title', 'slug', 'excerpt', 'published_at', 'seo_title', 'seo_description']) + [
            'category' => $blog->category, 'tags' => $blog->tags,
            'html' => Str::markdown($blog->content ?? '', ['html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 20]),
            'related' => $related->latest('published_at')->latest('id')->limit(4)->get(['title', 'slug']),
            'recruitments' => DB::table('blog_related_recruitments as relation')
                ->join('recruitments as recruitment', 'recruitment.id', '=', 'relation.recruitment_id')
                ->where('relation.blog_id', $blog->id)->where('recruitment.publication_status', 'published')
                ->where('recruitment.verification_status', 'verified')->get(['recruitment.title', 'recruitment.slug']),
        ]);
    }

    private function publicBlogs()
    {
        return Blog::query()->where('publication_status', 'published')->whereNotNull('published_at')
            ->where('published_at', '<=', now())->whereNull('archived_at');
    }

    private function fields(Request $request): array
    {
        $input = $request->validate([
            'title' => 'required|string|max:255', 'content' => 'required|string|max:50000',
            'excerpt' => 'nullable|string|max:500', 'seo_title' => 'nullable|string|max:70',
            'seo_description' => 'nullable|string|max:160',
            'blog_category_id' => 'nullable|integer|exists:blog_categories,id',
            'tag_ids' => 'sometimes|array|max:20', 'tag_ids.*' => 'integer|distinct|exists:blog_tags,id',
            'recruitment_ids' => 'sometimes|array|max:10', 'recruitment_ids.*' => 'integer|distinct|exists:recruitments,id',
        ]);

        return $input + array_fill_keys(['excerpt', 'seo_title', 'seo_description', 'blog_category_id'], null);
    }

    private function append(Blog $blog, int $actor, array $data): int
    {
        $id = DB::table('blog_revisions')->insertGetId([
            'blog_id' => $blog->id, 'editor_id' => $actor, 'title' => $data['title'], 'content' => $data['content'],
            'editorial_data' => json_encode(array_diff_key($data, array_flip(['title', 'content'])), JSON_THROW_ON_ERROR),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        AdminAudit::record($actor, 'admin.blog.revised', 'blog', $blog->id, null, ['revision_id' => $id]);

        return $id;
    }

    private function revision(object $row): array
    {
        return ['id' => $row->id, 'title' => $row->title, 'content' => $row->content, 'created_at' => $row->created_at,
            ...json_decode($row->editorial_data ?? '{}', true, flags: JSON_THROW_ON_ERROR)];
    }
}
