<?php

namespace App\Support\Editorial;

use App\Models\Blog;
use App\Support\AdminAudit;
use Illuminate\Support\Facades\DB;

final class BlogPublisher
{
    public function publish(Blog $blog, int $revisionId, ?int $actor): void
    {
        $revision = DB::table('blog_revisions')->where('blog_id', $blog->id)->whereNotNull('editorial_data')->find($revisionId);
        abort_unless($revision && ! $blog->archived_at, 409);
        if ((int) $blog->published_revision_id === $revisionId) {
            $blog->update(['scheduled_revision_id' => null, 'scheduled_at' => null]);

            return;
        }

        $data = json_decode($revision->editorial_data, true, flags: JSON_THROW_ON_ERROR);
        $tags = $data['tag_ids'] ?? [];
        $related = $data['recruitment_ids'] ?? [];
        unset($data['tag_ids'], $data['recruitment_ids']);
        $blog->update($data + [
            'title' => $revision->title, 'content' => $revision->content, 'publication_status' => 'published',
            'published_revision_id' => $revisionId, 'published_at' => $blog->published_at ?? now(),
            'public_content_modified_at' => now(),
            'scheduled_revision_id' => null, 'scheduled_at' => null,
        ]);
        $blog->tags()->sync($tags);
        DB::table('blog_related_recruitments')->where('blog_id', $blog->id)->whereNotIn('recruitment_id', $related)->delete();
        if ($related) {
            DB::table('blog_related_recruitments')->insertOrIgnore(array_map(
                fn ($id) => ['blog_id' => $blog->id, 'recruitment_id' => $id], $related,
            ));
        }
        if ($actor !== null) {
            AdminAudit::record($actor, 'admin.blog.published', 'blog', $blog->id, null, ['revision_id' => $revisionId]);
        }
    }

    public function publishDue(): int
    {
        $due = Blog::query()->whereNull('archived_at')->whereNotNull('scheduled_revision_id')
            ->where('scheduled_at', '<=', now())->orderBy('scheduled_at')->orderBy('id')->limit(50)->pluck('id');
        $count = 0;
        foreach ($due as $id) {
            $count += (int) DB::transaction(function () use ($id) {
                $blog = Blog::whereKey($id)->lockForUpdate()->firstOrFail();
                if ($blog->archived_at || ! $blog->scheduled_revision_id || ! $blog->scheduled_at || $blog->scheduled_at->isFuture()) {
                    return false;
                }
                $this->publish($blog, (int) $blog->scheduled_revision_id, null);

                return true;
            }, 3);
        }

        return $count;
    }
}
