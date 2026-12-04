'use client';

import { useState, type FormEvent } from 'react';
import { Alert, Button, Card, Field, Input } from '@/components/ui';
import { TableViewport } from '@/components/data-table';
import { LoadState } from '../management-ui';
import { adminRequest, useAdminData } from '../requests';

type Discovery = {
  id: number;
  title: string;
  kind: string;
  department: string | null;
  advertisement_number: string | null;
  deadline: string | null;
  fees: string | null;
};

export function SourceDiscoveries({ id, canImport }: { id: number; canImport: boolean }) {
  const endpoint = `admin/sources/${id}/discoveries`;
  const [page, setPage] = useState(1);
  const data = useAdminData<Discovery[]>(endpoint + '?page=' + page);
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
        {!data.result ? (
          <LoadState {...data} />
        ) : data.result.data.length === 0 ? (
          <p className="text-sm text-text-secondary">No items have been stored for this source.</p>
        ) : (
          <TableViewport caption="Discovered items">
            <thead>
              <tr>
                {['Advertisement no.', 'Title', 'Department', 'Deadline', 'Fees', 'Origin'].map(
                  (label) => (
                    <th key={label} scope="col" className="px-3 py-2 text-start">
                      {label}
                    </th>
                  ),
                )}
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
                  ].map((value, index) => (
                    <td key={index} className="px-3 py-2">
                      {value || '—'}
                    </td>
                  ))}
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
