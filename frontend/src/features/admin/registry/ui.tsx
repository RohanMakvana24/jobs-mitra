'use client';

import Link from 'next/link';
import { ArrowUpRight, Plus } from 'lucide-react';
import { usePathname, useRouter, useSearchParams } from 'next/navigation';
import { useEffect, type ReactNode } from 'react';
import { Badge, Field, Input, type Tone } from '@/components/ui';

export function RegistryLink({
  href,
  children,
  add,
  secondary,
}: {
  href: string;
  children: ReactNode;
  add?: boolean;
  secondary?: boolean;
}) {
  return (
    <Link
      href={href}
      className={`jm-button ${secondary ? 'jm-outline bg-surface' : 'jm-primary'} text-sm`}
    >
      {add && <Plus size={17} aria-hidden="true" />}
      {children}
    </Link>
  );
}

export function useRegistryQuery(defaults: Record<string, string> = {}) {
  const pathname = usePathname();
  const router = useRouter();
  const search = useSearchParams().toString();
  const params = new URLSearchParams(search);
  const api = new URLSearchParams({ ...Object.fromEntries(params), ...defaults });
  return {
    params,
    query: api.toString(),
    update(values: Record<string, string>) {
      const next = new URLSearchParams(search);
      for (const [key, value] of Object.entries(values)) {
        if (value) next.set(key, value);
        else next.delete(key);
      }
      const query = next.toString();
      router.replace(pathname + (query ? '?' + query : ''), { scroll: false });
    },
  };
}

export function labelFor(value: string) {
  return value.replace(/[._-]+/g, ' ').replace(/^./, (char) => char.toUpperCase());
}

export function RegistryStatus({ value }: { value: string | null | undefined }) {
  if (!value) return <span className="text-text-muted">—</span>;
  let tone: Tone = 'neutral';
  if (
    [
      'enabled',
      'approved',
      'active',
      'valid',
      'verified',
      'ready',
      'healthy',
      'configuration_valid',
    ].includes(value)
  )
    tone = 'success';
  if (
    [
      'paused',
      'pending_review',
      'approved_with_restrictions',
      'permission_review_required',
      'unreviewed',
      'review_expired',
      'warning',
      'ambiguous',
    ].includes(value)
  )
    tone = 'warning';
  if (['blocked', 'invalid', 'not_permitted', 'failed', 'suspended', 'conflict'].includes(value))
    tone = 'error';
  return <Badge tone={tone}>{labelFor(value)}</Badge>;
}

export function ExternalAddress({ address }: { address?: string | null }) {
  let allowed = false;
  try {
    const url = new URL(address ?? '');
    allowed = ['http:', 'https:'].includes(url.protocol) && !url.username && !url.password;
  } catch {
    // Draft or missing addresses may not be navigable.
  }
  if (!allowed) return <span className="break-all">{address || '—'}</span>;
  return (
    <a
      href={address ?? ''}
      target="_blank"
      rel="noopener noreferrer"
      className="inline-flex items-center gap-1 break-all underline decoration-border underline-offset-3 hover:decoration-current"
    >
      {address}
      <ArrowUpRight aria-hidden="true" size={14} className="shrink-0" />
      <span className="sr-only"> (opens a new tab)</span>
    </a>
  );
}

export function StatusMetrics({
  items,
  title,
}: {
  items: { label: string; value: number }[];
  title: string;
}) {
  return (
    <section aria-label={title}>
      <dl className="grid gap-px overflow-hidden rounded-(--radius-panel) border border-border bg-border shadow-(--shadow-panel) min-[370px]:grid-cols-2 lg:grid-cols-4 2xl:grid-cols-5">
        {items.map(({ label, value }) => (
          <div key={label} className="min-w-0 bg-surface px-4 py-4 sm:px-5">
            <dt className="mb-2 text-sm leading-snug font-medium text-text-secondary">{label}</dt>
            <dd className="text-2xl leading-none font-semibold tracking-tight tabular-nums">
              {value.toLocaleString('en-IN')}
            </dd>
          </div>
        ))}
      </dl>
    </section>
  );
}

export function TextEntry({
  name,
  label,
  value,
  onChange,
  type = 'text',
  required,
  hint,
  min,
  max,
  multiline,
  readOnly,
  options,
}: {
  name: string;
  label: string;
  value: string;
  onChange: (value: string) => void;
  type?: string;
  required?: boolean;
  hint?: string;
  min?: number;
  max?: number;
  multiline?: boolean;
  readOnly?: boolean;
  options?: readonly (readonly [string, string])[];
}) {
  const described = hint ? name + '-hint' : undefined;
  return (
    <Field id={name} label={label + (required ? ' *' : '')} hint={hint}>
      {options ? (
        <select
          id={name}
          name={name}
          className="jm-control w-full max-w-full text-sm"
          required={required}
          disabled={readOnly}
          value={value}
          aria-describedby={described}
          onChange={(event) => onChange(event.target.value)}
        >
          <option value="">{required ? 'Choose an option' : 'None'}</option>
          {options.map(([key, name]) => (
            <option key={key} value={key}>
              {name}
            </option>
          ))}
        </select>
      ) : multiline ? (
        <textarea
          id={name}
          name={name}
          value={value}
          className="jm-control block min-h-22 w-full text-sm"
          required={required}
          aria-describedby={described}
          readOnly={readOnly}
          onChange={(event) => onChange(event.target.value)}
        />
      ) : (
        <Input
          id={name}
          name={name}
          type={type}
          value={value}
          className="text-sm"
          required={required}
          aria-describedby={described}
          readOnly={readOnly}
          min={min}
          max={max}
          onChange={(event) => onChange(event.target.value)}
        />
      )}
    </Field>
  );
}

export function useUnsavedRegistryChanges(dirty: boolean) {
  useEffect(() => {
    if (!dirty) return;
    const warn = (event: BeforeUnloadEvent) => {
      event.preventDefault();
    };
    const preventRouteLeave = (event: MouseEvent) => {
      if (
        event.defaultPrevented ||
        event.metaKey ||
        event.ctrlKey ||
        event.shiftKey ||
        event.altKey ||
        event.button !== 0
      )
        return;
      const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
      if (
        !(link instanceof HTMLAnchorElement) ||
        link.target === '_blank' ||
        link.href === window.location.href
      )
        return;
      if (!window.confirm('Leave this page and discard the unsaved changes?')) {
        event.preventDefault();
        event.stopPropagation();
      }
    };
    window.addEventListener('beforeunload', warn);
    document.addEventListener('click', preventRouteLeave, true);
    return () => {
      window.removeEventListener('beforeunload', warn);
      document.removeEventListener('click', preventRouteLeave, true);
    };
  }, [dirty]);
}
