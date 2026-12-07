import type { ReactNode } from 'react';
import Link from 'next/link';
import { ArrowRight, LoaderCircle, LockKeyhole } from 'lucide-react';
import { JobsMitraMark } from '@/components/jobsmitra-mark';

export function AuthCard({
  title,
  description,
  context,
  children,
  footer,
}: {
  title: string;
  description: string;
  context: string;
  children: ReactNode;
  footer?: ReactNode;
}) {
  return (
    <main className="auth-entry admin-workspace grid min-h-dvh place-items-center px-4 py-8 text-text-primary">
      <section
        aria-labelledby="auth-heading"
        className="auth-reveal w-full max-w-[25rem] overflow-hidden rounded-[1.65rem] border border-border bg-surface shadow-[0_24px_64px_-36px_rgb(0_0_0/.32)]"
      >
        <div className="px-5 pt-6 sm:px-7">
          <div className="mb-5 flex items-center justify-between gap-3">
            <Link
              href="/"
              aria-label="JobsMitra home"
              className="flex min-w-0 items-center gap-2 rounded-lg text-sm font-semibold tracking-tight"
            >
              <JobsMitraMark className="size-9 shrink-0" />
              JobsMitra
            </Link>
            <span className="flex items-center gap-1.5 text-xs font-medium text-text-muted">
              <LockKeyhole size={12} aria-hidden="true" />
              {context}
            </span>
          </div>
          <h1 id="auth-heading" className="text-2xl leading-tight font-semibold tracking-tight">
            {title}
          </h1>
          <p className="mt-2 text-sm leading-relaxed text-text-secondary">{description}</p>
        </div>
        <div className="px-5 pt-5 pb-6 sm:px-7">{children}</div>
        {footer && (
          <div className="border-t border-border bg-background/60 px-5 py-3.5 sm:px-7">
            {footer}
          </div>
        )}
      </section>
    </main>
  );
}

export function AuthSubmit({
  label,
  pendingLabel,
  pending = false,
}: {
  label: string;
  pendingLabel?: string;
  pending?: boolean;
}) {
  return (
    <button
      type="submit"
      disabled={pending}
      aria-busy={pending}
      className="jm-button jm-primary relative min-h-12 w-full rounded-xl px-11 text-sm"
    >
      {pending ? (
        <>
          <LoaderCircle size={16} className="motion-safe:animate-spin" aria-hidden="true" />
          {pendingLabel ?? label}
        </>
      ) : (
        <>
          {label}
          <ArrowRight size={16} className="absolute end-4" aria-hidden="true" />
        </>
      )}
    </button>
  );
}
