'use client';

import { useState } from 'react';
import { Alert, Button, Card, Field, Input } from '@/components/ui';
import { TableViewport } from '@/components/data-table';
import { Confirm } from '../management-ui';
import { labelFor } from './ui';

type ImportSummary = { create: number; update: number; skip: number; error: number };
type Preview = {
  rows: { row: number; identity: string; action: string; errors: string[] }[];
  summary: ImportSummary;
  confirmation_token: string;
};
const modes = ['create-only', 'update-existing', 'create-or-update', 'skip-duplicates'];

async function upload<T>(path: string, form: FormData): Promise<T> {
  const csrf = await fetch('/sanctum/csrf-cookie');
  const cookie = document.cookie.split('; ').find((item) => item.startsWith('XSRF-TOKEN='));
  if (!csrf.ok || !cookie) throw new Error('Could not initialize your session. Reload and retry.');
  const response = await fetch('/api/v1/' + path, {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'X-XSRF-TOKEN': decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)),
    },
    body: form,
  });
  const body = await response.json().catch(() => null);
  if (response.status === 401 || response.status === 419)
    window.location.assign(new URL('/admin/login', window.location.origin));
  if (!response.ok)
    throw new Error(
      Object.values(body?.errors ?? {})
        .flat()
        .join(' ') ||
        body?.message ||
        'The CSV request could not be completed.',
    );
  return body.data;
}

export function MasterCsv({
  endpoint,
  canImport,
  canExport,
  onImported,
}: {
  endpoint: string;
  canImport: boolean;
  canExport: boolean;
  onImported: () => void;
}) {
  const [file, setFile] = useState<File>();
  const [mode, setMode] = useState(modes[0]);
  const [preview, setPreview] = useState<Preview>();
  const [result, setResult] = useState<ImportSummary>();
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  function payload() {
    const data = new FormData();
    if (file) data.set('file', file);
    data.set('mode', mode);
    return data;
  }
  return (
    <Card className="min-w-0 p-0!">
      <details className="group">
        <summary className="cursor-pointer rounded-(--radius-panel) px-5 py-4 font-semibold hover:bg-background">
          CSV import and export
        </summary>
        <div className="space-y-4 border-t border-border p-5">
          <div className="flex flex-wrap gap-2">
            {canImport && (
              <a
                className="jm-button jm-outline text-sm"
                href={`/api/v1/${endpoint}/sample.csv`}
                download
              >
                Download sample CSV
              </a>
            )}
            {canExport && (
              <a
                className="jm-button jm-outline text-sm"
                href={`/api/v1/${endpoint}/export.csv`}
                download
              >
                Export records
              </a>
            )}
          </div>
          {canImport && (
            <>
              <form
                className="grid gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-end"
                onSubmit={async (event) => {
                  event.preventDefault();
                  if (!file) return;
                  setBusy(true);
                  setError('');
                  setPreview(undefined);
                  setResult(undefined);
                  try {
                    setPreview(await upload<Preview>(endpoint + '/import/preview', payload()));
                  } catch (problem) {
                    setError(
                      problem instanceof Error
                        ? problem.message
                        : 'The preview could not be generated.',
                    );
                  } finally {
                    setBusy(false);
                  }
                }}
              >
                <Field id="master-csv-file" label="CSV file">
                  <Input
                    id="master-csv-file"
                    type="file"
                    accept=".csv,text/csv"
                    required
                    onChange={(event) => {
                      setFile(event.target.files?.[0]);
                      setPreview(undefined);
                    }}
                    className="max-w-full text-sm"
                  />
                </Field>
                <Field id="master-csv-mode" label="Import mode">
                  <select
                    id="master-csv-mode"
                    className="jm-control w-full text-sm"
                    value={mode}
                    onChange={(event) => {
                      setMode(event.target.value);
                      setPreview(undefined);
                    }}
                  >
                    {modes.map((item) => (
                      <option key={item} value={item}>
                        {labelFor(item)}
                      </option>
                    ))}
                  </select>
                </Field>
                <Button type="submit" variant="secondary" pending={busy}>
                  Preview CSV
                </Button>
              </form>
              {error && <Alert tone="error">{error}</Alert>}
              {result && (
                <Alert tone="success">
                  Import complete. {result.create} created, {result.update} updated, {result.skip}{' '}
                  skipped.
                </Alert>
              )}
              {preview && (
                <div className="space-y-3">
                  <p role="status" className="text-sm text-text-secondary">
                    {preview.summary.create} to create, {preview.summary.update} to update,{' '}
                    {preview.summary.skip} to skip, {preview.summary.error} with errors.
                  </p>
                  <TableViewport caption="CSV preview">
                    <thead className="bg-surface-secondary">
                      <tr>
                        {['Row', 'Record', 'Action', 'Errors'].map((item) => (
                          <th key={item} scope="col" className="px-3 py-2 text-start">
                            {item}
                          </th>
                        ))}
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-border">
                      {preview.rows.map((row) => (
                        <tr key={row.row}>
                          <td className="px-3 py-2">{row.row}</td>
                          <td className="px-3 py-2">{row.identity}</td>
                          <td className="px-3 py-2">{labelFor(row.action)}</td>
                          <td className="min-w-32 px-3 py-2">{row.errors.join(' ') || '—'}</td>
                        </tr>
                      ))}
                    </tbody>
                  </TableViewport>
                  {!preview.summary.error &&
                    (preview.summary.create > 0 || preview.summary.update > 0) && (
                      <Confirm
                        label="Import validated records"
                        description="Apply only the changes shown in this preview."
                        action={async () => {
                          const data = payload();
                          data.set('confirm', '1');
                          data.set('confirmation_token', preview.confirmation_token);
                          const response = await upload<{ summary: ImportSummary }>(
                            endpoint + '/import',
                            data,
                          );
                          setResult(response.summary);
                          setPreview(undefined);
                          onImported();
                        }}
                      />
                    )}
                </div>
              )}
            </>
          )}
        </div>
      </details>
    </Card>
  );
}
