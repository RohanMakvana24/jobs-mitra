'use client';

import { CalendarDays, RefreshCw } from 'lucide-react';
import { useRouter } from 'next/navigation';
import { useState, useTransition, type SubmitEvent } from 'react';
import { Button, Input } from '@/components/ui';
import { formatTimestamp } from './dashboard-data';

const presets = [
  ['today', 'Today'],
  ['last-7-days', 'Last 7 Days'],
  ['last-30-days', 'Last 30 Days'],
  ['this-month', 'This Month'],
  ['last-month', 'Last Month'],
  ['this-year', 'This Year'],
  ['custom', 'Custom Date Range'],
] as const;

export function DashboardToolbar({
  range,
  from,
  to,
  checkedAt,
}: {
  range: string;
  from: string;
  to: string;
  checkedAt: string;
}) {
  const router = useRouter();
  const [selected, setSelected] = useState(range);
  const [error, setError] = useState('');
  const [pending, start] = useTransition();

  function submit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    setError('');
    const data = new FormData(event.currentTarget);
    const params = new URLSearchParams();
    if (selected === 'custom') {
      const startDate = String(data.get('from'));
      const endDate = String(data.get('to'));
      const days = (Date.parse(endDate) - Date.parse(startDate)) / 86_400_000;
      if (!Number.isFinite(days) || days < 0 || days >= 366) {
        setError('Choose up to 366 days, with the start date on or before the end date.');
        return;
      }
      params.set('from', startDate);
      params.set('to', endDate);
    } else {
      params.set('range', selected);
    }
    start(() => router.push('/admin?' + params));
  }

  return (
    <div className="flex min-w-0 flex-col gap-2 lg:items-end">
      <form onSubmit={submit} className="flex flex-wrap items-end gap-2">
        <label className="relative min-w-0">
          <span className="sr-only">Reporting period</span>
          <CalendarDays
            size={16}
            aria-hidden="true"
            className="pointer-events-none absolute top-3.5 start-3 text-text-muted"
          />
          <select
            value={selected}
            onChange={(event) => {
              setSelected(event.target.value);
              setError('');
            }}
            className="jm-control max-w-full appearance-auto ps-9! text-sm font-semibold"
          >
            {presets.map(([value, title]) => (
              <option key={value} value={value}>
                {title}
              </option>
            ))}
          </select>
        </label>
        {selected === 'custom' && (
          <>
            <label className="min-w-0 text-xs font-semibold">
              From
              <Input
                className="block text-sm"
                type="date"
                name="from"
                defaultValue={from}
                required
              />
            </label>
            <label className="min-w-0 text-xs font-semibold">
              To
              <Input className="block text-sm" type="date" name="to" defaultValue={to} required />
            </label>
          </>
        )}
        <Button
          type="submit"
          variant="outline"
          pending={pending}
          className="bg-surface px-3 text-sm"
        >
          Apply
        </Button>
        <Button
          variant="outline"
          className="bg-surface px-3 text-sm"
          onClick={() => start(() => router.refresh())}
          aria-label="Refresh dashboard"
          disabled={pending}
        >
          <RefreshCw size={16} aria-hidden="true" />
          <span className="hidden sm:inline">Refresh</span>
        </Button>
      </form>
      {error && (
        <p role="alert" className="text-xs text-error">
          {error}
        </p>
      )}
      <p className="text-xs text-text-muted">Last refreshed {formatTimestamp(checkedAt)} IST</p>
    </div>
  );
}
