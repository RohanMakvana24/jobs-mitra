'use client';

import { useState, type FormEvent } from 'react';
import { Alert, Button, Card, Field, Input } from '@/components/ui';
import { TableViewport } from '@/components/data-table';
import { LoadState } from '../management-ui';
import { adminRequest, useAdminData } from '../requests';
import type { Endpoint } from './source-data';
import { RegistryLink } from './ui';

type Discovery = {
  id: number;
  title: string;
  kind: string;
  department: string | null;
  advertisement_number: string | null;
  deadline: string | null;
  fees: string | null;
  categories: string[];
};

export function SourceDiscoveries({
  id,
  canImport,
  canExtract,
  endpoints,
}: {
  id: number;
  canImport: boolean;
  canExtract: boolean;
  endpoints: Endpoint[];
}) {
  const endpoint = `admin/sources/${id}/discoveries`;
  const [page, setPage] = useState(1);
  const [category, setCategory] = useState('');
  const filters = new URLSearchParams({ page: String(page) });
  if (category) filters.set('endpoint', category);
  const data = useAdminData<Discovery[]>(endpoint + '?' + filters.toString());
  const [markup, setMarkup] = useState('');
  const [notice, setNotice] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    setBusy(true);
    setNotice('');
    setError('');
    try {
      const file = form.get('capture');
      if (file instanceof File && file.size > 500000)
        throw new Error('Select an HTML file of 500 KB or less.');
      const html = file instanceof File && file.size ? await file.text() : markup;
      const { data: result } = await adminRequest<{ changed: number; rows: number }>(
        endpoint,
        'POST',
        {
          department: form.get('department'),
          html,
        },
      );
      setNotice(`${result.changed} new or updated of ${result.rows} rows read.`);
      setPage(1);
      data.reload();
    } catch (problem) {
      setError(problem instanceof Error ? problem.message : 'Import failed.');
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="space-y-4">
      {canImport && (
        <Card className="space-y-3">
          <h2 className="text-lg font-semibold">Import OJAS advertisements</h2>
          <p className="text-sm text-text-secondary">
            Select a department on the OJAS listing, copy its advertisement table and paste it
            below. You can also upload saved HTML containing the selected department table.
          </p>
          <form className="max-w-xl space-y-3" onSubmit={save}>
            <Field id="capture-department" label="Selected OJAS department">
              <Input id="capture-department" name="department" maxLength={160} required />
            </Field>
            <Field id="capture-table" label="Advertisement table">
              <textarea
                id="capture-table"
                className="jm-control w-full"
                rows={3}
                maxLength={500000}
                value={markup}
                onChange={(event) => setMarkup(event.target.value)}
                onPaste={(event) => {
                  const html = event.clipboardData.getData('text/html');
                  if (html) {
                    event.preventDefault();
                    setMarkup(html.slice(0, 500000));
                  }
                }}
              />
            </Field>
            <Field id="capture-file" label="Saved HTML file">
              <Input id="capture-file" name="capture" type="file" accept=".html,.htm,text/html" />
            </Field>
            {error && <Alert tone="error">{error}</Alert>}
            {notice && <Alert tone="success">{notice}</Alert>}
            <Button type="submit" pending={busy}>
              Import advertisements
            </Button>
          </form>
        </Card>
      )}
      <Card className="space-y-3">
        <h2 className="text-lg font-semibold">Discovered items</h2>
        {endpoints.length > 1 && (
          <Field id="discovery-category" label="Category">
            <select
              id="discovery-category"
              className="jm-control max-w-xs"
              value={category}
              onChange={(event) => {
                setCategory(event.target.value);
                setPage(1);
              }}
            >
              <option value="">All categories</option>
              {endpoints.map((feed) => (
                <option key={feed.id} value={feed.id}>
                  {feed.name}
                </option>
              ))}
            </select>
          </Field>
        )}
        {!data.result ? (
          <LoadState {...data} />
        ) : data.result.data.length === 0 ? (
          <p className="text-sm text-text-secondary">
            {category ? 'No items in this category.' : 'No items have been stored for this source.'}
          </p>
        ) : (
          <TableViewport caption="Discovered items">
            <thead>
              <tr>
                {[
                  'Advertisement no.',
                  'Title',
                  'Department',
                  'Deadline',
                  'Fees',
                  'Origin',
                  ...(endpoints.length > 1 ? ['Categories'] : []),
                  ...(canExtract ? ['Extraction'] : []),
                ].map((label) => (
                  <th key={label} scope="col" className="px-3 py-2 text-start">
                    {label}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {data.result.data.map((row) => (
                <tr key={row.id} className="border-t border-border">
                  {[
                    row.advertisement_number,
                    row.title,
                    row.department,
                    row.deadline,
                    row.fees,
                    row.kind === 'manual_capture' ? 'Manual capture' : 'Crawler',
                    ...(endpoints.length > 1 ? [row.categories.join(', ')] : []),
                  ].map((value, index) => (
                    <td key={index} className="px-3 py-2">
                      {value || '—'}
                    </td>
                  ))}
                  {canExtract && (
                    <td className="min-w-40 px-3 py-2">
                      {row.kind === 'page' ? (
                        <QueueExtraction id={row.id} title={row.title} />
                      ) : (
                        '—'
                      )}
                    </td>
                  )}
                </tr>
              ))}
            </tbody>
          </TableViewport>
        )}
        {data.result?.meta && data.result.meta.last_page > 1 && (
          <div className="flex items-center gap-2">
            <Button variant="outline" disabled={page <= 1} onClick={() => setPage(page - 1)}>
              Previous
            </Button>
            <span>Page {page}</span>
            <Button
              variant="outline"
              disabled={page >= data.result.meta.last_page}
              onClick={() => setPage(page + 1)}
            >
              Next
            </Button>
          </div>
        )}
      </Card>
    </div>
  );
}

function QueueExtraction({ id, title }: { id: number; title: string }) {
  const [pending, setPending] = useState(false);
  const [requested, setRequested] = useState(false);
  const [error, setError] = useState('');

  async function queue() {
    setPending(true);
    setError('');
    try {
      await adminRequest('admin/extraction/queue', 'POST', { discovered_item_id: id });
      setRequested(true);
    } catch (error) {
      setError(error instanceof Error ? error.message : 'The request could not be queued.');
    } finally {
      setPending(false);
    }
  }

  return requested ? (
    <RegistryLink href="/admin/automation/extraction" secondary>
      View extraction queue
    </RegistryLink>
  ) : (
    <div className="space-y-2">
      <Button
        variant="outline"
        pending={pending}
        onClick={queue}
        aria-label={'Queue extraction for ' + title}
      >
        Queue extraction
      </Button>
      {error && (
        <p role="alert" className="text-sm text-error">
          {error}
        </p>
      )}
    </div>
  );
}
