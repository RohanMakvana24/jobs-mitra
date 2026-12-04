'use client';

import { useState, type ReactNode } from 'react';
import { Button, EmptyState, Input } from './ui';

export type TableColumn = { key: string; label: string };
export type TableRow = { id: string; values: Record<string, string | number> };

export function TableViewport({ caption, children }: { caption: string; children: ReactNode }) {
  return (
    <div className="overflow-x-auto" role="region" aria-label={caption} tabIndex={0}>
      <table className="w-full border-collapse text-start text-sm">
        <caption className="sr-only">{caption}</caption>
        {children}
      </table>
    </div>
  );
}

export function DataTable({
  columns,
  rows,
  caption,
}: {
  columns: TableColumn[];
  rows: TableRow[];
  caption: string;
}) {
  const [filter, setFilter] = useState('');
  const [page, setPage] = useState(0);
  const [sort, setSort] = useState<{ key: string; descending: boolean }>();
  const filtered = rows.filter((row) =>
    Object.values(row.values).some((value) =>
      String(value).toLocaleLowerCase().includes(filter.trim().toLocaleLowerCase()),
    ),
  );
  if (sort)
    filtered.sort((a, b) => {
      const left = a.values[sort.key] ?? '';
      const right = b.values[sort.key] ?? '';
      const order =
        typeof left === 'number' && typeof right === 'number'
          ? left - right
          : String(left).localeCompare(String(right));
      return sort.descending ? -order : order;
    });
  const last = Math.max(0, Math.ceil(filtered.length / 5) - 1);
  const current = Math.min(last, page);
  return (
    <div className="space-y-3">
      <Input
        type="search"
        aria-label={'Filter ' + caption}
        placeholder="Filter rows"
        value={filter}
        onChange={(event) => {
          setFilter(event.target.value);
          setPage(0);
        }}
      />
      {filtered.length ? (
        <TableViewport caption={caption}>
          <thead>
            <tr>
              {columns.map((column) => (
                <th
                  key={column.key}
                  scope="col"
                  className="border-b border-(--color-border) text-start"
                  aria-sort={
                    sort?.key === column.key
                      ? sort.descending
                        ? 'descending'
                        : 'ascending'
                      : undefined
                  }
                >
                  <Button
                    variant="ghost"
                    onClick={() => {
                      setSort({
                        key: column.key,
                        descending: sort?.key === column.key && !sort.descending,
                      });
                      setPage(0);
                    }}
                  >
                    {column.label}
                    {sort?.key === column.key && (
                      <span aria-hidden="true">{sort.descending ? '↓' : '↑'}</span>
                    )}
                  </Button>
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {filtered.slice(current * 5, current * 5 + 5).map((row) => (
              <tr key={row.id}>
                {columns.map((column) => (
                  <td className="border-b border-(--color-border) px-4 py-3" key={column.key}>
                    {row.values[column.key]}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </TableViewport>
      ) : (
        <EmptyState title="No matching rows" description="Try a different search." />
      )}
      <div className="flex flex-wrap items-center gap-3">
        <Button variant="outline" disabled={current === 0} onClick={() => setPage(current - 1)}>
          Previous
        </Button>
        <span role="status">
          Page {current + 1} of {last + 1}
        </span>
        <Button variant="outline" disabled={current === last} onClick={() => setPage(current + 1)}>
          Next
        </Button>
      </div>
    </div>
  );
}
