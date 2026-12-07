import Link from 'next/link';
import { Suspense } from 'react';
import { Card } from '@/components/ui';

const labels: Record<string, string> = {
  calendar: 'Exam schedule',
  'call-letters': 'Call letter',
  syllabus: 'Syllabus',
  papers: 'Question paper',
  'answer-keys': 'Answer key',
  results: 'Result',
  'merit-lists': 'Merit list',
  'cut-offs': 'Cut-off marks',
  'study-materials': 'Study material',
};

type Resource = {
  public_id: string;
  title: string;
  kind: string;
  exam_year: number;
  exam_date: string | null;
  evidence_url: string;
  attachment_url: string | null;
  recruitment_slug: string | null;
  recruitment_title: string | null;
  exam_name: string | null;
  archived_at: string | null;
};
type Query = Promise<{ kind?: string; year?: string; recruitment?: string; page?: string }>;

async function Archive({ searchParams }: { searchParams: Query }) {
  const input = await searchParams;
  const filters = new URLSearchParams();
  if (typeof input.kind === 'string' && Object.hasOwn(labels, input.kind))
    filters.set('kind', input.kind);
  if (typeof input.year === 'string' && /^\d{1,4}$/.test(input.year) && Number(input.year) > 0)
    filters.set('year', input.year);
  if (typeof input.recruitment === 'string' && /^[a-z0-9-]{1,160}$/.test(input.recruitment))
    filters.set('recruitment', input.recruitment);
  if (typeof input.page === 'string' && /^\d{1,8}$/.test(input.page))
    filters.set('page', input.page);
  const origin = process.env.BACKEND_ORIGIN ?? 'http://127.0.0.1:8000';
  const response = await fetch(origin + '/api/v1/exam-resources?' + filters.toString(), {
    cache: 'no-store',
  });
  if (!response.ok) throw new Error('The exam resource archive could not be loaded.');
  const { data, meta }: { data: Resource[]; meta: { current_page: number; last_page: number } } =
    await response.json();
  function pageHref(page: number) {
    const query = new URLSearchParams(filters);
    query.set('page', String(page));
    return '/exam-resources?' + query.toString();
  }

  return (
    <main className="mx-auto max-w-4xl space-y-5 p-5 sm:p-10">
      <h1 className="text-3xl font-semibold">Exam resource archive</h1>
      <form className="flex flex-wrap items-end gap-3">
        {filters.has('recruitment') && (
          <input type="hidden" name="recruitment" value={filters.get('recruitment') ?? ''} />
        )}
        <label className="grid gap-1 text-sm">
          Resource type
          <select name="kind" className="jm-control" defaultValue={filters.get('kind') ?? ''}>
            <option value="">All types</option>
            {Object.entries(labels).map(([kind, label]) => (
              <option key={kind} value={kind}>
                {label}
              </option>
            ))}
          </select>
        </label>
        <label className="grid gap-1 text-sm">
          Exam year
          <input
            name="year"
            type="number"
            min={1}
            max={9999}
            className="jm-control w-28"
            defaultValue={filters.get('year') ?? ''}
          />
        </label>
        <button className="jm-control" type="submit">
          Filter
        </button>
      </form>
      {!data.length && <p>No published resources match these filters.</p>}
      {data.map((row) => (
        <Card key={row.public_id} className="space-y-2">
          <h2 className="font-semibold">{row.title}</h2>
          <p className="text-sm text-text-secondary">
            {[
              labels[row.kind],
              row.exam_year,
              row.exam_name,
              row.exam_date,
              row.archived_at && 'Archived',
            ]
              .filter(Boolean)
              .join(' · ')}
          </p>
          {row.recruitment_slug && (
            <Link className="underline" href={'/jobs/' + row.recruitment_slug}>
              {row.recruitment_title}
            </Link>
          )}
          <p className="flex flex-wrap gap-4">
            <a className="underline" href={row.evidence_url} rel="noreferrer">
              Source notice
            </a>
            {row.attachment_url && (
              <a className="underline" href={row.attachment_url} rel="noreferrer">
                Open attachment
              </a>
            )}
          </p>
        </Card>
      ))}
      <nav aria-label="Archive pages" className="flex gap-4">
        {meta.current_page > 1 && (
          <Link className="underline" href={pageHref(meta.current_page - 1)}>
            Previous
          </Link>
        )}
        {meta.current_page < meta.last_page && (
          <Link className="underline" href={pageHref(meta.current_page + 1)}>
            Next
          </Link>
        )}
      </nav>
    </main>
  );
}

export default function Page({ searchParams }: { searchParams: Query }) {
  return (
    <Suspense fallback={<p>Loading exam resources…</p>}>
      <Archive searchParams={searchParams} />
    </Suspense>
  );
}
