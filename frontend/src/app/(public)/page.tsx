import type { Metadata } from 'next';
import Link from 'next/link';
import {
  Archive,
  ArrowRight,
  ArrowUpRight,
  BookOpen,
  BriefcaseBusiness,
  Newspaper,
} from 'lucide-react';
import { Suspense } from 'react';
import { Alert, Card } from '@/components/ui';
import {
  formattedDate,
  jobPath,
  publicUrl,
  readPublic,
  type PageResult,
  type RecentUpdate,
  type Recruitment,
} from '@/services/public-recruitment';
import { contentWidth, RecruitmentRows, SearchBox, textLink } from './public-ui';

const description =
  'Find verified government job notices, follow official recruitment updates, and browse past exam resources on JobsMitra.';

export const metadata: Metadata = {
  description,
  alternates: { canonical: publicUrl('/') },
  openGraph: { title: 'JobsMitra', description, type: 'website', url: publicUrl('/') },
};

const sections = [
  { Icon: BriefcaseBusiness, label: 'Applications open', href: '/jobs?scope=open' },
  { Icon: Archive, label: 'Recruitment archive', href: '/jobs/archive' },
  { Icon: BookOpen, label: 'Exam resources', href: '/exam-resources' },
  { Icon: Newspaper, label: 'Blog', href: '/blogs' },
];

async function LatestRecruitments() {
  const result = await readPublic<PageResult<Recruitment>>('recruitments/latest').catch(() => null);
  if (!result) return <Alert tone="error">Latest recruitments are temporarily unavailable.</Alert>;
  if (!result.data.length) {
    return (
      <Card className="text-sm text-text-secondary">
        New verified notices will appear here when published.
      </Card>
    );
  }
  return <RecruitmentRows jobs={result.data.slice(0, 5)} />;
}

async function RecentUpdates() {
  const result = await readPublic<PageResult<RecentUpdate>>('job-activity/updates').catch(
    () => null,
  );
  if (!result) return <Alert tone="error">Official updates are temporarily unavailable.</Alert>;
  if (!result.data.length) {
    return (
      <Card className="text-sm text-text-secondary">
        No official updates have been published yet.
      </Card>
    );
  }
  return (
    <ul className="jm-card divide-y divide-border">
      {result.data.slice(0, 5).map((update) => (
        <li key={update.id}>
          <Link
            className="group flex items-start justify-between gap-3 rounded-(--radius-control) p-4 hover:bg-surface-secondary"
            href={jobPath(update.slug) + '#official-updates'}
          >
            <div className="min-w-0 space-y-1">
              <p className="text-sm text-text-secondary wrap-anywhere">
                {update.recruitment_title}
              </p>
              <p className="font-semibold wrap-anywhere group-hover:underline group-hover:underline-offset-4">
                {update.title}
              </p>
              <p className="text-sm text-text-secondary">{formattedDate(update.published_at)}</p>
            </div>
            <ArrowUpRight size={16} aria-hidden="true" className="shrink-0 text-text-secondary" />
          </Link>
        </li>
      ))}
    </ul>
  );
}

export default function Home() {
  return (
    <main>
      <div className="border-b border-border bg-surface">
        <div className={`${contentWidth} py-6 sm:py-10`}>
          <section className="grid gap-7 rounded-(--radius-panel) bg-primary px-5 py-8 text-primary-foreground sm:px-9 sm:py-12 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)] lg:items-center lg:gap-14">
            <div className="space-y-4">
              <h1 className="max-w-[17ch] text-4xl font-semibold leading-[1.1] tracking-tight sm:text-5xl">
                Find government jobs and exam updates
              </h1>
              <p className="max-w-lg text-surface-secondary">
                Search verified recruitment notices and follow exam dates, call letters, and results
                on the original job page.
              </p>
            </div>
            <div className="space-y-3 rounded-(--radius-panel) bg-surface p-4 text-text-primary sm:p-5">
              <SearchBox />
              <Link className={'inline-flex items-center gap-1.5 text-sm ' + textLink} href="/jobs">
                Browse all recruitments <ArrowRight size={15} aria-hidden="true" />
              </Link>
            </div>
          </section>
          <nav aria-label="Browse JobsMitra" className="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
            {sections.map(({ Icon, label, href }) => (
              <Link
                key={href}
                href={href}
                className="flex min-h-12 items-center gap-2 rounded-(--radius-control) border border-border px-3 py-2 text-sm font-semibold hover:bg-surface-secondary hover:underline hover:underline-offset-4"
              >
                <Icon size={17} aria-hidden="true" className="shrink-0 text-text-secondary" />{' '}
                {label}
              </Link>
            ))}
          </nav>
        </div>
      </div>
      <div
        className={`${contentWidth} grid items-start gap-8 py-8 sm:py-10 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]`}
      >
        <section aria-labelledby="latest-title" className="space-y-4">
          <div className="flex flex-wrap items-baseline justify-between gap-2">
            <h2 id="latest-title" className="text-2xl font-semibold tracking-tight">
              Latest recruitments
            </h2>
            <Link className={'text-sm ' + textLink} href="/jobs">
              View all jobs
            </Link>
          </div>
          <Suspense fallback={<p role="status">Loading latest recruitments…</p>}>
            <LatestRecruitments />
          </Suspense>
        </section>
        <section aria-labelledby="home-updates-title" className="space-y-4">
          <div className="flex flex-wrap items-baseline justify-between gap-2">
            <h2 id="home-updates-title" className="text-2xl font-semibold tracking-tight">
              Official updates
            </h2>
            <Link className={'text-sm ' + textLink} href="/job-activity">
              Job activity
            </Link>
          </div>
          <Suspense fallback={<p role="status">Loading official updates…</p>}>
            <RecentUpdates />
          </Suspense>
        </section>
      </div>
    </main>
  );
}
