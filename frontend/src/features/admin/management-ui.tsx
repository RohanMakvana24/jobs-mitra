'use client';

import Link from 'next/link';
import { ArrowDown, ArrowUp, ChevronLeft, ChevronRight, Search } from 'lucide-react';
import { useEffect, useId, useRef, useState, type ReactNode, type SubmitEvent } from 'react';
import { TableViewport } from '@/components/data-table';
import { Alert, Badge, Button, Card, EmptyState, Input, Skeleton } from '@/components/ui';
import type { Pagination } from './requests';

const dateTime = new Intl.DateTimeFormat('en-IN', {
  dateStyle: 'medium',
  timeStyle: 'short',
  timeZone: 'Asia/Kolkata',
});

export function displayDate(value?: string | number | null) {
  if (value === undefined || value === null) return '—';
  const date = new Date(typeof value === 'number' ? value * 1000 : value);
  return Number.isNaN(date.getTime()) ? '—' : dateTime.format(date);
}

export function StatusBadge({ status }: { status: string }) {
  return (
    <Badge tone={status === 'active' ? 'success' : status === 'suspended' ? 'warning' : 'neutral'}>
      <span className="capitalize">{status.replaceAll('_', ' ')}</span>
    </Badge>
  );
}

export function PageIntro({
  title,
  detail,
  action,
}: {
  title: string;
  detail?: string;
  action?: ReactNode;
}) {
  return (
    <header className="flex flex-wrap items-end justify-between gap-3">
      <div className="min-w-0">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">{title}</h1>
        {detail && <p className="mt-1 text-sm text-text-secondary">{detail}</p>}
      </div>
      {action}
    </header>
  );
}

export function LoadState({ error, reload }: { error?: string; reload: () => void }) {
  return error ? (
    <div className="space-y-3">
      <Alert tone="error">{error}</Alert>
      <Button variant="outline" onClick={reload}>
        Try again
      </Button>
    </div>
  ) : (
    <Card aria-busy="true" aria-label="Loading records">
      <Skeleton />
    </Card>
  );
}

export type Column<T> = {
  key: string;
  title: string;
  render: (row: T) => ReactNode;
  sortable?: boolean;
};
type Filter = { key: string; label: string; options?: [string, string][]; type?: string };

export function RecordsTable<T extends { id: string | number }>({
  title,
  columns,
  rows,
  pagination,
  filters = [],
  params,
  update,
  searchLabel = 'Search records',
}: {
  title: string;
  columns: Column<T>[];
  rows: T[];
  pagination?: Pagination;
  filters?: Filter[];
  params: URLSearchParams;
  update: (values: Record<string, string>) => void;
  searchLabel?: string;
}) {
  const [hidden, setHidden] = useState<string[]>([]);
  const visible = columns.filter((column) => !hidden.includes(column.key));
  const queryKeys = ['q', ...filters.map((filter) => filter.key)];
  const sorted = params.get('sort') ?? 'created_at';
  const descending = params.get('direction') !== 'asc';
  const resultCount = pagination?.total ?? rows.length;

  function search(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const values = Object.fromEntries(new FormData(event.currentTarget)) as Record<string, string>;
    update({ ...values, page: '' });
  }

  return (
    <section
      className="rounded-(--radius-panel) border border-border bg-surface"
      aria-label={title}
    >
      <div className="flex flex-wrap items-start gap-3 border-b border-border p-4">
        <form
          key={queryKeys.map((key) => params.get(key)).join('|')}
          className="flex w-full min-w-0 flex-wrap items-end gap-2 sm:flex-1"
          onSubmit={search}
        >
          <label className="relative min-w-44 flex-1 sm:max-w-72">
            <span className="sr-only">{searchLabel}</span>
            <Search
              className="pointer-events-none absolute start-3 top-3.5 size-4 text-text-secondary"
              aria-hidden="true"
            />
            <Input
              type="search"
              name="q"
              defaultValue={params.get('q') ?? ''}
              placeholder={searchLabel}
              className="ps-9! text-sm"
              maxLength={120}
            />
          </label>
          {filters.map((filter) => (
            <label key={filter.key} className="text-sm">
              <span
                className={
                  filter.type === 'date'
                    ? 'mb-0.5 block text-xs font-medium text-text-secondary'
                    : 'sr-only'
                }
              >
                {filter.label}
              </span>
              {filter.options ? (
                <select
                  name={filter.key}
                  className="jm-control max-w-full text-sm"
                  defaultValue={params.get(filter.key) ?? ''}
                >
                  <option value="">{filter.label}</option>
                  {filter.options.map(([value, label]) => (
                    <option key={value} value={value}>
                      {label}
                    </option>
                  ))}
                </select>
              ) : (
                <Input
                  type={filter.type ?? 'text'}
                  name={filter.key}
                  placeholder={filter.label}
                  defaultValue={params.get(filter.key) ?? ''}
                />
              )}
            </label>
          ))}
          <Button type="submit" variant="secondary" className="text-sm">
            Apply
          </Button>
          {queryKeys.some((key) => params.has(key)) && (
            <Button
              variant="ghost"
              className="text-sm"
              onClick={() =>
                update(Object.fromEntries([...queryKeys, 'page'].map((key) => [key, ''])))
              }
            >
              Clear
            </Button>
          )}
        </form>
        <details className="relative ms-auto">
          <summary className="jm-control flex cursor-pointer items-center text-sm font-medium">
            Columns
          </summary>
          <div className="absolute end-0 z-10 mt-2 min-w-44 space-y-2 rounded-lg border border-border bg-surface p-3 shadow-(--shadow-overlay)">
            {columns.map((column) => (
              <label key={column.key} className="flex items-center gap-2 text-sm">
                <input
                  type="checkbox"
                  checked={!hidden.includes(column.key)}
                  disabled={visible.length === 1 && !hidden.includes(column.key)}
                  onChange={() =>
                    setHidden((value) =>
                      value.includes(column.key)
                        ? value.filter((key) => key !== column.key)
                        : [...value, column.key],
                    )
                  }
                />
                {column.title}
              </label>
            ))}
          </div>
        </details>
      </div>
      {rows.length ? (
        <TableViewport caption={title}>
          <thead className="bg-surface-secondary text-text-secondary">
            <tr>
              {visible.map((column) => (
                <th
                  key={column.key}
                  scope="col"
                  className="px-4 py-2 text-start whitespace-nowrap font-semibold"
                  aria-sort={
                    column.sortable && sorted === column.key
                      ? descending
                        ? 'descending'
                        : 'ascending'
                      : undefined
                  }
                >
                  {column.sortable ? (
                    <button
                      className="flex min-h-9 items-center gap-1.5 rounded"
                      onClick={() =>
                        update({
                          sort: column.key,
                          direction: sorted === column.key && !descending ? 'desc' : 'asc',
                          page: '',
                        })
                      }
                    >
                      {column.title}
                      {sorted === column.key &&
                        (descending ? (
                          <ArrowDown aria-hidden="true" className="size-3.5" />
                        ) : (
                          <ArrowUp aria-hidden="true" className="size-3.5" />
                        ))}
                    </button>
                  ) : (
                    column.title
                  )}
                </th>
              ))}
            </tr>
          </thead>
          <tbody className="divide-y divide-border">
            {rows.map((row) => (
              <tr key={row.id} className="hover:bg-background">
                {visible.map((column) => (
                  <td key={column.key} className="min-w-24 px-4 py-3 align-middle">
                    {column.render(row)}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </TableViewport>
      ) : (
        <div className="p-4">
          <EmptyState
            title="No matching records"
            description="Clear filters to see all available records."
          />
        </div>
      )}
      <div className="flex flex-wrap items-center justify-between gap-2 border-t border-border p-3 text-sm text-text-secondary">
        <span role="status">
          {resultCount.toLocaleString('en-IN')} {resultCount === 1 ? 'result' : 'results'}
        </span>
        {pagination && (
          <div className="flex items-center gap-2">
            <Button
              variant="ghost"
              aria-label="Previous page"
              disabled={pagination.current_page <= 1}
              onClick={() => update({ page: String(pagination.current_page - 1) })}
            >
              <ChevronLeft aria-hidden="true" className="size-4" />
            </Button>
            <span>
              Page {pagination.current_page} of {pagination.last_page}
            </span>
            <Button
              variant="ghost"
              aria-label="Next page"
              disabled={pagination.current_page >= pagination.last_page}
              onClick={() => update({ page: String(pagination.current_page + 1) })}
            >
              <ChevronRight aria-hidden="true" className="size-4" />
            </Button>
          </div>
        )}
      </div>
    </section>
  );
}

export function Details({ values }: { values: [string, ReactNode][] }) {
  return (
    <dl className="grid gap-x-5 gap-y-4 sm:grid-cols-2">
      {values.map(([label, value]) => (
        <div key={label} className="min-w-0">
          <dt className="text-sm text-text-secondary">{label}</dt>
          <dd className="mt-1 text-sm font-medium break-words">{value ?? '—'}</dd>
        </div>
      ))}
    </dl>
  );
}

export function BackLink({ href, children }: { href: string; children: ReactNode }) {
  return (
    <Link
      href={href}
      className="inline-flex items-center gap-1 rounded text-sm font-semibold text-text-secondary hover:underline"
    >
      <ChevronLeft className="size-4" aria-hidden="true" />
      {children}
    </Link>
  );
}

export function Confirm({
  label,
  description,
  action,
  destructive,
  children,
  drawer,
  onOpen,
  onClose,
  openOnMount = false,
}: {
  label: string;
  description: string;
  action?: () => Promise<void>;
  destructive?: boolean;
  children?: ReactNode;
  drawer?: boolean;
  onOpen?: () => void;
  onClose?: () => void;
  openOnMount?: boolean;
}) {
  const id = useId();
  const dialog = useRef<HTMLDialogElement>(null);
  const trigger = useRef<HTMLButtonElement>(null);
  const [error, setError] = useState('');
  const [pending, setPending] = useState(false);

  useEffect(() => {
    const element = dialog.current;
    if (openOnMount && !element?.open) element?.showModal();
  }, [openOnMount]);

  return (
    <>
      {!openOnMount && (
        <Button
          ref={trigger}
          variant="outline"
          onClick={() => {
            setError('');
            onOpen?.();
            dialog.current?.showModal();
          }}
        >
          {label}
        </Button>
      )}
      <dialog
        ref={dialog}
        aria-labelledby={id}
        aria-describedby={id + '-details'}
        onClose={() => {
          onClose?.();
          trigger.current?.focus();
        }}
        onCancel={(event) => {
          if (pending) event.preventDefault();
        }}
        className={
          drawer
            ? 'jm-card fixed inset-y-0 start-auto end-0 h-dvh max-h-dvh w-full max-w-120 overflow-y-auto rounded-none p-5'
            : 'jm-card fixed m-auto max-h-[calc(100dvh-2rem)] w-[min(32rem,calc(100%-2rem))] overflow-y-auto p-5'
        }
      >
        <h2 id={id} className="text-xl font-semibold">
          {label}
        </h2>
        <p id={id + '-details'} className="mt-1 mb-4 text-sm text-text-secondary">
          {description}
        </p>
        {children}
        {error && <Alert tone="error">{error}</Alert>}
        <div className="mt-4 flex flex-wrap justify-end gap-2">
          <Button variant="ghost" disabled={pending} onClick={() => dialog.current?.close()}>
            {action ? 'Cancel' : 'Close'}
          </Button>
          {action && (
            <Button
              variant={destructive ? 'destructive' : 'primary'}
              pending={pending}
              onClick={async () => {
                setPending(true);
                setError('');
                try {
                  await action();
                  dialog.current?.close();
                } catch (error) {
                  setError(error instanceof Error ? error.message : 'The action failed.');
                } finally {
                  setPending(false);
                }
              }}
            >
              Confirm
            </Button>
          )}
        </div>
      </dialog>
    </>
  );
}
