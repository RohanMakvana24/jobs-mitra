import { JobsMitraMark } from '@/components/jobsmitra-mark';
import type { Metadata } from 'next';
import Link from 'next/link';
import { contentWidth } from './public-ui';

export const metadata: Metadata = {
  title: { default: 'JobsMitra', template: '%s | JobsMitra' },
  description: 'Find government recruitment, official updates and exam resources on JobsMitra.',
};

const links = [
  ['Jobs', '/jobs'],
  ['Archive', '/jobs/archive'],
  ['Job activity', '/job-activity'],
  ['Exam resources', '/exam-resources'],
  ['Blog', '/blogs'],
];

export default function PublicLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return (
    <div id="public-site" tabIndex={-1} className="flex min-h-dvh flex-col">
      <a
        href="#public-content"
        className="sr-only z-10 rounded-(--radius-control) bg-surface px-4 py-2 font-semibold focus:not-sr-only focus:absolute focus:m-3"
      >
        Skip to content
      </a>
      <header className="border-b border-border bg-surface">
        <div
          className={`${contentWidth} flex flex-wrap items-center justify-between gap-x-8 py-2 sm:py-3`}
        >
          <Link
            href="/"
            aria-label="JobsMitra home"
            className="inline-flex min-h-11 items-center gap-2 text-xl font-bold tracking-tight text-logo"
          >
            <JobsMitraMark className="size-9 shrink-0" />
            JobsMitra
          </Link>
          <nav
            aria-label="Main navigation"
            className="order-3 flex w-full flex-wrap items-center gap-x-4 text-sm font-semibold sm:order-0 sm:w-auto sm:gap-x-5"
          >
            {links.map(([label, href]) => (
              <Link
                key={href}
                href={href}
                className="inline-flex min-h-11 items-center hover:underline hover:underline-offset-4"
              >
                {label}
              </Link>
            ))}
          </nav>
          <Link href="/login" className="jm-button jm-outline text-sm">
            Sign in
          </Link>
        </div>
      </header>
      <div id="public-content" tabIndex={-1} className="flex-1">
        {children}
      </div>
      <footer className="border-t border-border bg-surface">
        <div className={`${contentWidth} flex flex-wrap items-center justify-between gap-4 py-6`}>
          <Link className="font-bold tracking-tight" href="/">
            JobsMitra
          </Link>
          <p className="text-sm text-text-secondary">Government recruitment and exam updates</p>
        </div>
      </footer>
    </div>
  );
}
