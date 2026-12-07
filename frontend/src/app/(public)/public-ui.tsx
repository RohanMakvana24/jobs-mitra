import { ArrowUpRight, BriefcaseBusiness, CalendarDays, Search } from 'lucide-react';
import Link from 'next/link';
import { Badge, Button, Input } from '@/components/ui';
import type { Tone } from '@/components/ui';
import { formattedDate, jobPath, type Recruitment } from '@/services/public-recruitment';

export const contentWidth = 'mx-auto w-full max-w-(--layout-content) px-(--layout-gutter)';
export const textLink = 'font-semibold underline underline-offset-4 hover:text-information';

export function SearchBox({ value = '', action = '/jobs' }: { value?: string; action?: string }) {
  return (
    <form
      action={action}
      role="search"
      aria-label="Recruitment search"
      className="flex flex-wrap gap-2"
    >
      <label htmlFor="job-search" className="sr-only">
        Job title, recruiter or advertisement number
      </label>
      <Input
        id="job-search"
        type="search"
        name="q"
        maxLength={100}
        defaultValue={value}
        className="min-w-0 flex-1 text-text-primary placeholder:text-text-muted"
        placeholder="Job title or recruiter"
      />
      <Button type="submit">
        <Search size={17} aria-hidden="true" /> Search jobs
      </Button>
    </form>
  );
}

const statuses: Record<string, [string, Tone]> = {
  upcoming: ['Upcoming', 'upcoming'],
  applications_open: ['Applications open', 'success'],
  closing_soon: ['Closing soon', 'warning'],
  closed: ['Applications closed', 'neutral'],
  applications_closed: ['Applications closed', 'neutral'],
  exam_scheduled: ['Exam scheduled', 'information'],
  call_letter_released: ['Call letter released', 'information'],
  examination_completed: ['Examination completed', 'neutral'],
  answer_key_released: ['Answer key released', 'information'],
  result_declared: ['Result declared', 'information'],
  merit_list_published: ['Merit list published', 'information'],
  completed: ['Completed', 'neutral'],
  cancelled: ['Cancelled', 'error'],
  postponed: ['Postponed', 'warning'],
};

export function RecruitmentStatus({ job }: { job: Recruitment }) {
  const status = job.archived_at
    ? (['Archived', 'neutral'] as const)
    : statuses[job.lifecycle_status ?? ''];
  return status && <Badge tone={status[1]}>{status[0]}</Badge>;
}

export function RecruitmentRows({ jobs }: { jobs: Recruitment[] }) {
  return (
    <ul className="jm-card divide-y divide-border">
      {jobs.map((job) => {
        const deadline = formattedDate(job.application_deadline);
        const showDeadline =
          ['applications_open', 'closing_soon'].includes(job.lifecycle_status ?? '') &&
          !job.archived_at;
        const date = showDeadline ? deadline : formattedDate(job.first_published_at);
        return (
          <li key={job.public_id}>
            <Link
              href={jobPath(job.slug)}
              className="group flex items-start gap-3 rounded-(--radius-control) p-4 hover:bg-surface-secondary sm:gap-4 sm:p-5"
            >
              <span
                aria-hidden="true"
                className="hidden rounded-(--radius-control) bg-surface-secondary p-2.5 sm:block"
              >
                <BriefcaseBusiness size={19} />
              </span>
              <div className="min-w-0 flex-1 space-y-1.5">
                {job.organization_name && (
                  <p className="text-sm text-text-secondary wrap-anywhere">
                    {job.organization_name}
                  </p>
                )}
                <p className="font-semibold wrap-anywhere group-hover:underline group-hover:underline-offset-4">
                  {job.title}
                </p>
                <div className="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                  <RecruitmentStatus job={job} />
                  {date && (
                    <span className="inline-flex items-center gap-1.5 text-sm text-text-secondary">
                      <CalendarDays size={14} aria-hidden="true" />
                      {showDeadline ? 'Apply by' : 'Published'} {date}
                    </span>
                  )}
                </div>
              </div>
              <ArrowUpRight size={17} aria-hidden="true" className="shrink-0 text-text-secondary" />
            </Link>
          </li>
        );
      })}
    </ul>
  );
}

export function JsonLd({ data }: { data: Record<string, unknown> }) {
  return (
    <script
      type="application/ld+json"
      dangerouslySetInnerHTML={{ __html: JSON.stringify(data).replace(/</g, '\\u003c') }}
    />
  );
}
