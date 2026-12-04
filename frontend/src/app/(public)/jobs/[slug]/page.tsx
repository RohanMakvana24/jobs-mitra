import { Suspense } from 'react';
import { notFound, permanentRedirect } from 'next/navigation';
import { Card } from '@/components/ui';

type Job = {
  title: string;
  title_gu: string | null;
  description: string | null;
  advertisement_number: string | null;
};
type Params = Promise<{ slug: string }>;

async function JobRecord({ params }: { params: Params }) {
  const { slug } = await params;
  const backend = process.env.BACKEND_ORIGIN ?? 'http://127.0.0.1:8000';
  const response = await fetch(backend + '/api/v1/recruitments/' + encodeURIComponent(slug), {
    cache: 'no-store',
    redirect: 'manual',
    headers: { Accept: 'application/json' },
  });
  if (response.status === 301) {
    const path = new URL(response.headers.get('location') ?? '', backend).pathname;
    const target = path.match(/^\/api\/v1\/recruitments\/([a-z0-9-]+)$/)?.[1];
    if (target) permanentRedirect('/jobs/' + target);
  }
  if (response.status === 404) notFound();
  if (!response.ok) throw new Error('The recruitment could not be loaded.');
  const { data }: { data: Job } = await response.json();
  const activity = await fetch(
    backend + '/api/v1/recruitments/' + encodeURIComponent(slug) + '/updates',
    {
      cache: 'no-store',
      headers: { Accept: 'application/json' },
    },
  );
  if (!activity.ok) throw new Error('The recruitment updates could not be loaded.');
  const {
    data: updates,
  }: { data: { title: string; summary: string | null; published_at: string }[] } =
    await activity.json();
  return (
    <main className="mx-auto max-w-4xl p-5 sm:p-10">
      <Card className="space-y-4">
        <h1 className="text-3xl font-semibold">{data.title}</h1>
        {data.title_gu && <p lang="gu">{data.title_gu}</p>}
        {data.advertisement_number && (
          <p className="text-sm text-text-secondary">{data.advertisement_number}</p>
        )}
        {data.description && <p className="whitespace-pre-wrap">{data.description}</p>}
      </Card>
      {updates.length > 0 && (
        <Card className="mt-4 space-y-3">
          <h2 className="text-xl font-semibold">Official updates</h2>
          {updates.map((update, index) => (
            <article
              key={update.published_at + ':' + index}
              className="border-t border-border pt-3"
            >
              <h3 className="font-semibold">{update.title}</h3>
              {update.summary && <p className="whitespace-pre-wrap">{update.summary}</p>}
            </article>
          ))}
        </Card>
      )}
    </main>
  );
}

export default function Page({ params }: { params: Params }) {
  return (
    <Suspense fallback={<p className="p-5">Loading recruitment…</p>}>
      <JobRecord params={params} />
    </Suspense>
  );
}
