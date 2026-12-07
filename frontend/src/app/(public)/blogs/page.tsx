import Link from 'next/link';
import { Suspense } from 'react';
import { Card } from '@/components/ui';

type Query = Promise<{ page?: string; category?: string; tag?: string }>;
type Taxonomy = { id: number; name: string; slug: string };

async function Index({ searchParams }: { searchParams: Query }) {
  const query = await searchParams;
  const params = new URLSearchParams();
  for (const key of ['category', 'tag'] as const) {
    if (typeof query[key] === 'string' && /^[a-z0-9-]{1,120}$/.test(query[key]))
      params.set(key, query[key]);
  }
  if (typeof query.page === 'string' && /^\d{1,8}$/.test(query.page))
    params.set('page', query.page);
  const backend = process.env.BACKEND_ORIGIN ?? 'http://127.0.0.1:8000';
  const result = await fetch(backend + '/api/v1/blogs?' + params.toString(), { cache: 'no-store' });
  if (!result.ok) throw new Error('Blogs could not be loaded.');
  const {
    data,
    meta,
  }: {
    data: {
      id: number;
      title: string;
      slug: string;
      excerpt: string | null;
      category: Taxonomy | null;
      tags: Taxonomy[];
    }[];
    meta: { current_page: number; last_page: number };
  } = await result.json();
  const page = (number: number) => {
    const next = new URLSearchParams(params);
    next.set('page', String(number));
    return '/blogs?' + next.toString();
  };
  return (
    <main className="mx-auto max-w-4xl space-y-5 p-6 sm:p-10">
      <h1 className="text-3xl font-semibold">Blogs</h1>
      {(params.has('category') || params.has('tag')) && (
        <Link className="underline" href="/blogs">
          All articles
        </Link>
      )}
      {!data.length && <p>No articles have been published for this selection.</p>}
      {data.map((article) => (
        <Card key={article.id} className="space-y-2">
          <h2 className="text-xl font-semibold">
            <Link href={'/blogs/' + article.slug}>{article.title}</Link>
          </h2>
          {article.excerpt && <p>{article.excerpt}</p>}
          <div className="flex flex-wrap gap-3 text-sm">
            {article.category && (
              <Link className="underline" href={'/blogs?category=' + article.category.slug}>
                {article.category.name}
              </Link>
            )}
            {article.tags.map((tag) => (
              <Link className="underline" key={tag.id} href={'/blogs?tag=' + tag.slug}>
                {tag.name}
              </Link>
            ))}
          </div>
        </Card>
      ))}
      <nav aria-label="Blog pages" className="flex gap-3">
        {meta.current_page > 1 && (
          <Link className="underline" href={page(meta.current_page - 1)}>
            Previous
          </Link>
        )}
        {meta.current_page < meta.last_page && (
          <Link className="underline" href={page(meta.current_page + 1)}>
            Next
          </Link>
        )}
      </nav>
    </main>
  );
}

export default function Page({ searchParams }: { searchParams: Query }) {
  return (
    <Suspense fallback={<p>Loading blogs…</p>}>
      <Index searchParams={searchParams} />
    </Suspense>
  );
}
