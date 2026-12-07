'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { Alert, Button, Card } from '@/components/ui';

const labels = {
  trending: 'Trending jobs',
  upcoming: 'Upcoming jobs',
  updates: 'Live updates',
} as const;
type View = keyof typeof labels;
type Row = {
  id?: number;
  slug: string;
  title: string;
  recruitment_title?: string;
  public_id?: string;
  application_start_date?: string | null;
  application_deadline?: string | null;
  published_at?: string;
};
type Result = { data: Row[]; meta: { last_page: number } };
const date = new Intl.DateTimeFormat('en-IN', { dateStyle: 'medium', timeZone: 'Asia/Kolkata' });

export function JobsActivity() {
  const [view, setView] = useState<View>('trending');
  const [page, setPage] = useState(1);
  const [state, setState] = useState<{ key: string; result?: Result; error?: boolean }>();
  const key = view + ':' + page;

  useEffect(() => {
    const controller = new AbortController();
    const endpoint = view === 'upcoming' ? 'recruitments/upcoming' : 'job-activity/' + view;
    async function load() {
      try {
        const response = await fetch('/api/v1/' + endpoint + '?page=' + page, {
          cache: 'no-store',
          signal: controller.signal,
          headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error();
        const result = (await response.json()) as Result;
        if (!controller.signal.aborted) setState({ key, result });
      } catch {
        if (!controller.signal.aborted) setState({ key, error: true });
      }
    }
    void load();
    const refresh =
      view === 'updates' && page === 1 ? window.setInterval(() => void load(), 60000) : undefined;
    return () => {
      controller.abort();
      window.clearInterval(refresh);
    };
  }, [view, page, key]);

  const current = state?.key === key ? state : undefined;
  return (
    <main className="mx-auto max-w-4xl space-y-5 p-5 sm:p-10">
      <h1 className="text-3xl font-semibold">Job activity</h1>
      <div className="flex flex-wrap gap-2">
        {(Object.keys(labels) as View[]).map((tab) => (
          <Button
            key={tab}
            variant={tab === view ? 'primary' : 'outline'}
            aria-pressed={tab === view}
            onClick={() => {
              setView(tab);
              setPage(1);
            }}
          >
            {labels[tab]}
          </Button>
        ))}
      </div>
      <h2 className="text-xl font-semibold">{labels[view]}</h2>
      {!current && <p role="status">Loading…</p>}
      {current?.error && <Alert tone="error">Job activity could not be loaded.</Alert>}
      {current?.result?.data.length === 0 && <p>No verified entries to display.</p>}
      {current?.result?.data.map((row) => (
        <Card key={row.id ?? row.public_id} className="space-y-2">
          <Link className="font-semibold underline" href={'/jobs/' + row.slug}>
            {row.title}
          </Link>
          {row.recruitment_title && (
            <p className="text-sm text-text-secondary">{row.recruitment_title}</p>
          )}
          {row.application_start_date && (
            <p className="text-sm">Opens {date.format(new Date(row.application_start_date))}</p>
          )}
          {row.application_deadline && (
            <p className="text-sm">Apply by {date.format(new Date(row.application_deadline))}</p>
          )}
          {row.published_at && (
            <time dateTime={row.published_at} className="text-sm">
              {date.format(new Date(row.published_at))}
            </time>
          )}
        </Card>
      ))}
      {(current?.result?.meta.last_page ?? 1) > 1 && (
        <div className="flex gap-2">
          <Button variant="outline" disabled={page === 1} onClick={() => setPage(page - 1)}>
            Previous
          </Button>
          <Button
            variant="outline"
            disabled={page >= (current?.result?.meta.last_page ?? 1)}
            onClick={() => setPage(page + 1)}
          >
            Next
          </Button>
        </div>
      )}
    </main>
  );
}

export function JobEngagement({ slug, applyUrl }: { slug: string; applyUrl: string | null }) {
  function send(event: 'view' | 'apply_click') {
    void fetch('/api/v1/job-activity/' + encodeURIComponent(slug) + '/events', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ event }),
      keepalive: true,
    }).catch(() => {});
  }
  useEffect(() => {
    void fetch('/api/v1/job-activity/' + encodeURIComponent(slug) + '/events', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: '{"event":"view"}',
      keepalive: true,
    }).catch(() => {});
  }, [slug]);

  return applyUrl ? (
    <a
      className="inline-block font-semibold underline"
      href={applyUrl}
      onClick={() => send('apply_click')}
    >
      Apply on the official site
    </a>
  ) : null;
}
