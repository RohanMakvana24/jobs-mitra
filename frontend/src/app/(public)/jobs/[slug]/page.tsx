import type { Metadata } from 'next';
import Link from 'next/link';
import { ChevronRight, ExternalLink } from 'lucide-react';
import { Suspense } from 'react';
import { Alert, Card } from '@/components/ui';
import { JobEngagement } from '@/features/jobs-activity';
import {
  formattedDate,
  jobPath,
  officialUrl,
  publicUrl,
  readPublic,
  readRecruitment,
  type PageResult,
  type RecruitmentUpdate,
} from '@/services/public-recruitment';
import { contentWidth, JsonLd, RecruitmentStatus, textLink } from '../../public-ui';

type Params = Promise<{ slug: string }>;
type UpdatesQuery = Promise<{ updates_page?: string | string[] }>;

export async function generateMetadata({ params }: { params: Params }): Promise<Metadata> {
  const { slug } = await params;
  const job = await readRecruitment(slug);
  const description =
    job.description?.trim().replace(/\s+/g, ' ').slice(0, 160) ||
    `Recruitment notice and official updates for ${job.title}.`;
  const canonical = publicUrl(jobPath(job.slug));
  return {
    title: job.title,
    description,
    alternates: { canonical },
    openGraph: {
      title: job.title,
      description,
      type: 'website',
      url: canonical,
      siteName: 'JobsMitra',
    },
  };
}

async function Updates({ slug, searchParams }: { slug: string; searchParams: UpdatesQuery }) {
  const query = (await searchParams).updates_page;
  const pageNumber = typeof query === 'string' && /^[1-9]\d{0,7}$/.test(query) ? query : '1';
  const result = await readPublic<PageResult<RecruitmentUpdate>>(
    'recruitments/' + encodeURIComponent(slug) + '/updates?page=' + pageNumber,
  ).catch(() => null);
  if (!result) return <Alert tone="error">Official updates are temporarily unavailable.</Alert>;
  const { data, meta } = result;
  const pageHref = (number: number) =>
    jobPath(slug) + (number > 1 ? '?updates_page=' + number : '') + '#official-updates';

  return (
    <>
      {data.length === 0 && (
        <p className="text-text-secondary">
          {meta.total === 0
            ? 'No official updates have been published yet.'
            : 'There are no updates on this page.'}
        </p>
      )}
      {data.length > 0 && (
        <ol className="divide-y divide-border">
          {data.map((update, index) => {
            const date = update.official_publication_date ?? update.published_at;
            return (
              <li
                key={update.published_at + ':' + index}
                className="space-y-1 py-4 first:pt-0 last:pb-0"
              >
                <time dateTime={date.replace(' ', 'T')} className="text-sm text-text-secondary">
                  {formattedDate(date)}
                </time>
                <h3 className="font-semibold wrap-anywhere">{update.title}</h3>
                {update.summary && (
                  <p className="whitespace-pre-wrap wrap-anywhere">{update.summary}</p>
                )}
              </li>
            );
          })}
        </ol>
      )}
      {meta.last_page > 1 && (
        <nav aria-label="Official update pages" className="flex flex-wrap items-center gap-4">
          {meta.current_page > meta.last_page ? (
            <Link className={textLink} href={pageHref(1)}>
              First page
            </Link>
          ) : (
            <>
              <p className="text-sm text-text-secondary">
                Page {meta.current_page} of {meta.last_page}
              </p>
              {meta.current_page > 1 && (
                <Link className={textLink} href={pageHref(meta.current_page - 1)} rel="prev">
                  Previous
                </Link>
              )}
              {meta.current_page < meta.last_page && (
                <Link className={textLink} href={pageHref(meta.current_page + 1)} rel="next">
                  Next
                </Link>
              )}
            </>
          )}
        </nav>
      )}
    </>
  );
}

async function JobRecord({ params, searchParams }: { params: Params; searchParams: UpdatesQuery }) {
  const { slug } = await params;
  const job = await readRecruitment(slug);
  const breadcrumbs = [
    { name: 'Home', path: '/' },
    { name: 'Jobs', path: '/jobs' },
    { name: job.title, path: jobPath(job.slug) },
  ];
  const notification = officialUrl(job.official_notification_url);
  const places = [
    ...new Set(
      (job.locations ?? [])
        .map(({ district, state }) => [district, state].filter(Boolean).join(', '))
        .filter(Boolean),
    ),
  ];
  const deadline = formattedDate(job.application_deadline);
  const opens = formattedDate(job.application_start_date);
  const updated = formattedDate(job.updated_at);
  const facts = [
    ['Advertisement number', job.advertisement_number],
    ['Vacancies', job.total_advertised_vacancies?.toLocaleString('en-IN')],
    ['Location', places.join(' · ')],
    ['Applications start', opens],
    ['Application deadline', deadline],
  ].filter(([, value]) => value);

  return (
    <main className={`${contentWidth} space-y-5 py-8 sm:py-12`}>
      <JsonLd
        data={{
          '@context': 'https://schema.org',
          '@type': 'BreadcrumbList',
          itemListElement: breadcrumbs.map(({ name, path }, index) => ({
            '@type': 'ListItem',
            position: index + 1,
            name,
            item: publicUrl(path).href,
          })),
        }}
      />
      {job.job_posting && <JsonLd data={job.job_posting} />}
      <nav aria-label="Breadcrumb">
        <ol className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-text-secondary">
          {breadcrumbs.slice(0, -1).map(({ name, path }) => (
            <li key={path} className="flex items-center gap-2">
              <Link className={textLink} href={path}>
                {name}
              </Link>
              <ChevronRight size={14} aria-hidden="true" />
            </li>
          ))}
          <li aria-current="page" className="wrap-anywhere">
            {job.title}
          </li>
        </ol>
      </nav>
      <Card className="space-y-5" aria-labelledby="recruitment-title">
        <header className="space-y-3">
          <div className="flex flex-wrap items-center gap-3">
            <RecruitmentStatus job={job} />
            {job.organization_name && (
              <p className="font-semibold text-text-secondary wrap-anywhere">
                {job.organization_name}
              </p>
            )}
          </div>
          <h1
            id="recruitment-title"
            className="max-w-4xl text-3xl font-semibold tracking-tight wrap-anywhere sm:text-4xl"
          >
            {job.title}
          </h1>
          {job.title_gu && (
            <p lang="gu" className="wrap-anywhere">
              {job.title_gu}
            </p>
          )}
          {updated && <p className="text-sm text-text-secondary">Last updated {updated}</p>}
        </header>
        {facts.length > 0 && (
          <dl className="grid gap-x-6 gap-y-4 rounded-(--radius-control) bg-surface-secondary p-4 sm:grid-cols-2 lg:grid-cols-3">
            {facts.map(([label, value]) => (
              <div key={label} className="min-w-0">
                <dt className="text-sm text-text-secondary">{label}</dt>
                <dd className="font-semibold wrap-anywhere">{value}</dd>
              </div>
            ))}
          </dl>
        )}
        {job.description && (
          <p className="max-w-prose whitespace-pre-wrap wrap-anywhere">{job.description}</p>
        )}
        <div className="flex flex-wrap items-center gap-x-6 gap-y-2">
          <JobEngagement slug={job.slug} applyUrl={officialUrl(job.official_application_url)} />
          {notification && (
            <a className={`inline-flex items-center gap-1.5 ${textLink}`} href={notification}>
              Official notification <ExternalLink size={15} aria-hidden="true" />
            </a>
          )}
        </div>
      </Card>
      <nav aria-label="Recruitment tools" className="flex flex-wrap items-center gap-2">
        <Link
          className="jm-button jm-outline text-sm"
          href={'/exam-resources?recruitment=' + encodeURIComponent(job.slug)}
        >
          Exam resources
        </Link>
        <Link
          className="jm-button jm-outline text-sm"
          href={'/dashboard/eligibility/' + encodeURIComponent(job.slug)}
        >
          Check eligibility
        </Link>
        <Link
          className="jm-button jm-outline text-sm"
          href={'/dashboard/job/' + encodeURIComponent(job.slug)}
        >
          Save, follow or track
        </Link>
      </nav>
      <Card
        id="official-updates"
        className="scroll-mt-5 space-y-4"
        aria-labelledby="official-updates-title"
      >
        <h2 id="official-updates-title" className="text-xl font-semibold">
          Official updates
        </h2>
        <Suspense fallback={<p role="status">Loading official updates…</p>}>
          <Updates slug={job.slug} searchParams={searchParams} />
        </Suspense>
      </Card>
    </main>
  );
}

export default function Page({
  params,
  searchParams,
}: {
  params: Params;
  searchParams: UpdatesQuery;
}) {
  return (
    <Suspense
      fallback={
        <p role="status" className={`${contentWidth} py-8`}>
          Loading recruitment…
        </p>
      }
    >
      <JobRecord params={params} searchParams={searchParams} />
    </Suspense>
  );
}
