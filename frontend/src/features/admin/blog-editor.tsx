'use client';

import { useState, type FormEvent } from 'react';
import { Alert, Button, Card, Field, Input } from '@/components/ui';
import { LoadState, PageIntro } from './management-ui';
import { adminRequest, useAdminData } from './requests';

type Draft = {
  id: number | null;
  title: string;
  content: string | null;
  excerpt?: string | null;
  seo_title?: string | null;
  seo_description?: string | null;
  blog_category_id?: number | null;
  tag_ids?: number[];
  recruitment_ids?: number[];
};
type Blog = {
  id: number;
  slug: string;
  status: string;
  draft: Draft;
  scheduled_at: string | null;
  published_revision_id: number | null;
  scheduled_revision_id: number | null;
};
type Option = { id: number; name: string };
type Options = { categories: Option[]; tags: Option[]; recruitments: Option[] };
const endpoint = 'admin/blogs';

export function BlogEditor({ section, canPublish }: { section: string; canPublish: boolean }) {
  const [selected, setSelected] = useState<Blog>();
  const [page, setPage] = useState(1);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const [history, setHistory] = useState<Draft[]>();
  const blogs = useAdminData<Blog[]>(endpoint + '?page=' + page);
  const options = useAdminData<Options>(endpoint + '/options');
  const taxonomy = section === 'categories' || section === 'tags' ? section : null;

  async function save(path: string, body: unknown) {
    setBusy(true);
    setError('');
    try {
      await adminRequest(path, 'POST', body);
      blogs.reload();
      options.reload();
      return true;
    } catch (problem) {
      setError(problem instanceof Error ? problem.message : 'Unable to save.');
      return false;
    } finally {
      setBusy(false);
    }
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const values = new FormData(form);
    if (taxonomy) {
      if (await save(endpoint + '/taxonomy/' + taxonomy, Object.fromEntries(values))) form.reset();
      return;
    }
    const body = {
      title: values.get('title'),
      content: values.get('content'),
      excerpt: values.get('excerpt') || null,
      seo_title: values.get('seo_title') || null,
      seo_description: values.get('seo_description') || null,
      blog_category_id: values.get('blog_category_id') || null,
      tag_ids: values.getAll('tag_ids').map(Number),
      recruitment_ids: values.getAll('recruitment_ids').map(Number),
    };
    if (
      await save(selected ? endpoint + '/' + selected.id + '/revisions' : endpoint, {
        ...body,
        ...(selected ? { revision_id: selected.draft.id } : { slug: values.get('slug') }),
      })
    ) {
      form.reset();
      setSelected(undefined);
      setHistory(undefined);
    }
  }

  async function showHistory(id: number) {
    setError('');
    try {
      setHistory((await adminRequest<Draft[]>(endpoint + '/' + id + '/history')).data);
    } catch (problem) {
      setError(problem instanceof Error ? problem.message : 'Unable to load history.');
    }
  }

  const draft = selected?.draft;
  return (
    <div className="space-y-5">
      <PageIntro
        title={
          taxonomy === 'categories' ? 'Blog Categories' : taxonomy === 'tags' ? 'Tags' : 'Blogs'
        }
      />
      {error && <Alert tone="error">{error}</Alert>}
      <Card className="space-y-3">
        <h2 className="font-semibold">
          {taxonomy ? 'Add term' : selected ? 'Edit draft' : 'New blog'}
        </h2>
        <form key={selected?.id ?? 'new'} className="grid max-w-2xl gap-3" onSubmit={submit}>
          {taxonomy ? (
            <Field id="blog-name" label="Name">
              <Input id="blog-name" name="name" required maxLength={120} />
            </Field>
          ) : (
            <Field id="blog-title" label="Title">
              <Input
                id="blog-title"
                name="title"
                defaultValue={draft?.title}
                required
                maxLength={255}
              />
            </Field>
          )}
          {!selected && (
            <Field id="blog-slug" label="URL slug">
              <Input
                id="blog-slug"
                name="slug"
                required
                maxLength={120}
                pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
              />
            </Field>
          )}
          {!taxonomy && (
            <>
              <Field id="blog-content" label="Content (Markdown)">
                <textarea
                  className="jm-control w-full"
                  id="blog-content"
                  name="content"
                  rows={8}
                  required
                  maxLength={50000}
                  defaultValue={draft?.content ?? ''}
                />
              </Field>
              <Field id="blog-excerpt" label="Excerpt">
                <Input
                  id="blog-excerpt"
                  name="excerpt"
                  defaultValue={draft?.excerpt ?? ''}
                  maxLength={500}
                />
              </Field>
              <Field id="blog-category" label="Category">
                <select
                  className="jm-control w-full"
                  id="blog-category"
                  name="blog_category_id"
                  defaultValue={draft?.blog_category_id ?? ''}
                >
                  <option value="">Choose category</option>
                  {options.result?.data.categories.map((row) => (
                    <option value={row.id} key={row.id}>
                      {row.name}
                    </option>
                  ))}
                </select>
              </Field>
              <fieldset className="space-y-2">
                <legend>Tags</legend>
                <div className="flex flex-wrap gap-3">
                  {options.result?.data.tags.map((row) => (
                    <label key={row.id} className="inline-flex items-center gap-2">
                      <input
                        type="checkbox"
                        name="tag_ids"
                        value={row.id}
                        defaultChecked={draft?.tag_ids?.includes(row.id)}
                      />
                      {row.name}
                    </label>
                  ))}
                </div>
              </fieldset>
              <Field id="blog-recruitments" label="Related recruitments">
                <select
                  className="jm-control w-full"
                  id="blog-recruitments"
                  name="recruitment_ids"
                  multiple
                  defaultValue={draft?.recruitment_ids?.map(String) ?? []}
                >
                  {draft?.recruitment_ids
                    ?.filter(
                      (id) => !options.result?.data.recruitments.some((row) => row.id === id),
                    )
                    .map((id) => (
                      <option key={id} value={id}>
                        Recruitment #{id}
                      </option>
                    ))}
                  {options.result?.data.recruitments.map((row) => (
                    <option value={row.id} key={row.id}>
                      {row.name}
                    </option>
                  ))}
                </select>
              </Field>
              <Field id="seo-title" label="SEO title">
                <Input
                  id="seo-title"
                  name="seo_title"
                  defaultValue={draft?.seo_title ?? ''}
                  maxLength={70}
                />
              </Field>
              <Field id="seo-description" label="SEO description">
                <Input
                  id="seo-description"
                  name="seo_description"
                  defaultValue={draft?.seo_description ?? ''}
                  maxLength={160}
                />
              </Field>
            </>
          )}
          <div className="flex gap-2">
            <Button type="submit" disabled={busy}>
              {taxonomy ? 'Add' : 'Save draft'}
            </Button>
            {selected && (
              <Button type="button" variant="outline" onClick={() => setSelected(undefined)}>
                Cancel
              </Button>
            )}
          </div>
        </form>
      </Card>
      {taxonomy ? (
        !options.result ? (
          <LoadState {...options} />
        ) : (
          options.result.data[taxonomy].map((row) => <Card key={row.id}>{row.name}</Card>)
        )
      ) : !blogs.result ? (
        <LoadState {...blogs} />
      ) : (
        blogs.result.data.map((blog) => (
          <Card key={blog.id} className="space-y-3">
            <h2 className="font-semibold">{blog.draft.title}</h2>
            <p className="text-sm text-text-secondary">
              {blog.status}{' '}
              {blog.scheduled_at &&
                ' · Scheduled ' +
                  new Intl.DateTimeFormat('en-IN', {
                    dateStyle: 'medium',
                    timeStyle: 'short',
                    timeZone: 'Asia/Kolkata',
                  }).format(new Date(blog.scheduled_at)) +
                  ' IST'}
            </p>
            <div className="flex flex-wrap gap-2">
              {blog.status !== 'archived' && (
                <Button variant="outline" onClick={() => setSelected(blog)}>
                  Edit draft
                </Button>
              )}
              <Button variant="outline" onClick={() => void showHistory(blog.id)}>
                History
              </Button>
              {blog.status === 'published' && (
                <a className="underline" href={'/blogs/' + blog.slug}>
                  View blog
                </a>
              )}
            </div>
            {canPublish && blog.status !== 'archived' && (
              <form
                className="space-y-3"
                onSubmit={(event) => {
                  event.preventDefault();
                  const date = new FormData(event.currentTarget).get('publish_at');
                  void save(endpoint + '/' + blog.id + '/publication', {
                    action: 'schedule',
                    revision_id: blog.draft.id,
                    publish_at: date,
                  });
                }}
              >
                {blog.draft.id !== null && blog.draft.id !== blog.published_revision_id && (
                  <>
                    <Field id={'publish-at-' + blog.id} label="Schedule for India time (IST)">
                      <Input
                        id={'publish-at-' + blog.id}
                        name="publish_at"
                        type="datetime-local"
                        required
                      />
                    </Field>
                    <Button type="submit" disabled={busy}>
                      Schedule
                    </Button>{' '}
                    <Button
                      type="button"
                      disabled={busy}
                      onClick={() =>
                        void save(endpoint + '/' + blog.id + '/publication', {
                          action: 'publish',
                          revision_id: blog.draft.id,
                        })
                      }
                    >
                      Publish now
                    </Button>{' '}
                  </>
                )}
                {blog.scheduled_at && (
                  <Button
                    type="button"
                    variant="outline"
                    disabled={busy}
                    onClick={() =>
                      void save(endpoint + '/' + blog.id + '/publication', { action: 'cancel' })
                    }
                  >
                    Cancel schedule
                  </Button>
                )}{' '}
                <Button
                  type="button"
                  variant="outline"
                  disabled={busy}
                  onClick={() =>
                    void save(endpoint + '/' + blog.id + '/publication', { action: 'archive' })
                  }
                >
                  Archive
                </Button>
              </form>
            )}
          </Card>
        ))
      )}
      {!taxonomy && (blogs.result?.meta?.last_page ?? 1) > 1 && (
        <div className="flex gap-2">
          <Button variant="outline" disabled={page <= 1} onClick={() => setPage(page - 1)}>
            Previous
          </Button>
          <Button
            variant="outline"
            disabled={page >= (blogs.result?.meta?.last_page ?? 1)}
            onClick={() => setPage(page + 1)}
          >
            Next
          </Button>
        </div>
      )}
      {history && (
        <Card className="space-y-3">
          <h2 className="font-semibold">Revision history</h2>
          {history.map((revision) => (
            <details key={revision.id}>
              <summary>
                {revision.title} · Revision {revision.id}
              </summary>
              <p className="whitespace-pre-wrap break-words">{revision.content}</p>
            </details>
          ))}
          <Button variant="outline" onClick={() => setHistory(undefined)}>
            Close history
          </Button>
        </Card>
      )}
    </div>
  );
}
