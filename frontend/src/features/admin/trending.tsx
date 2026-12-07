'use client';

import { useState, type FormEvent } from 'react';
import Link from 'next/link';
import { Alert, Button, Card, Field, Input } from '@/components/ui';
import { LoadState, PageIntro } from './management-ui';
import { adminRequest, useAdminData } from './requests';

type Settings = { window_days: number; weights: Record<string, number> };
type Ranking = { public_id: string; slug: string; title: string; score: number | string };
const labels: Record<string, string> = {
  view: 'Views',
  apply_click: 'Application clicks',
  watchlist: 'Watchlist additions',
  verified_update: 'Verified updates',
  freshness: 'Recently published',
};

export function TrendingWorkspace({ canConfigure }: { canConfigure: boolean }) {
  const ranking = useAdminData<Ranking[]>('job-activity/trending');
  const [message, setMessage] = useState('');
  return (
    <div className="space-y-5">
      <PageIntro title="Trending jobs" detail="Rank verified recruitments using recent activity." />
      {canConfigure && (
        <TrendingSettings
          onSaved={() => {
            setMessage('Ranking settings saved.');
            ranking.reload();
          }}
        />
      )}
      {message && <Alert tone="success">{message}</Alert>}
      <Card className="space-y-3">
        <h2 className="font-semibold">Current ranking</h2>
        {!ranking.result ? (
          <LoadState {...ranking} />
        ) : !ranking.result.data.length ? (
          <p>No verified recruitments are available.</p>
        ) : (
          <ol className="space-y-2">
            {ranking.result.data.map((row) => (
              <li key={row.public_id} className="flex gap-4 justify-between">
                <Link className="underline" href={'/jobs/' + row.slug}>
                  {row.title}
                </Link>
                <span>{Number(row.score).toFixed(2)}</span>
              </li>
            ))}
          </ol>
        )}
      </Card>
    </div>
  );
}

function TrendingSettings({ onSaved }: { onSaved: () => void }) {
  const settings = useAdminData<Settings>('admin/trending/settings');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    setBusy(true);
    setError('');
    try {
      await adminRequest('admin/trending/settings', 'PATCH', {
        window_days: Number(form.get('window_days')),
        weights: Object.fromEntries(Object.keys(labels).map((key) => [key, Number(form.get(key))])),
      });
      onSaved();
    } catch (problem) {
      setError(problem instanceof Error ? problem.message : 'Settings could not be saved.');
    } finally {
      setBusy(false);
    }
  }

  return (
    <Card className="space-y-3">
      <h2 className="font-semibold">Ranking settings</h2>
      {error && <Alert tone="error">{error}</Alert>}
      {!settings.result ? (
        <LoadState {...settings} />
      ) : (
        <form className="grid gap-3 sm:grid-cols-2" onSubmit={save}>
          <Field id="window-days" label="Activity window (days)">
            <Input
              id="window-days"
              name="window_days"
              type="number"
              min={1}
              max={30}
              required
              defaultValue={settings.result.data.window_days}
            />
          </Field>
          {Object.entries(labels).map(([key, label]) => (
            <Field id={'weight-' + key} label={label} key={key}>
              <Input
                id={'weight-' + key}
                name={key}
                type="number"
                min={0}
                max={100}
                step="any"
                required
                defaultValue={settings.result?.data.weights[key]}
              />
            </Field>
          ))}
          <Button type="submit" disabled={busy}>
            Save weights
          </Button>
        </form>
      )}
    </Card>
  );
}
