'use client';

import { useEffect, useId, useState } from 'react';
import { Button, Field, Input } from '@/components/ui';
import { useAdminData } from '../requests';
import { masterApi } from './master-config';

type Choice = { id: number; name_en?: string; name?: string; alias?: string };
const choiceLabel = (choice: Choice) =>
  choice.name_en ?? choice.name ?? choice.alias ?? String(choice.id);

export function RegistryLookup({
  name,
  label,
  related,
  selected,
  onChange,
  exclude,
  required = false,
  multiple = false,
}: {
  name: string;
  label: string;
  related: string;
  selected: number[];
  onChange: (selected: number[]) => void;
  exclude?: number;
  required?: boolean;
  multiple?: boolean;
}) {
  const filterId = useId();
  const [search, setSearch] = useState('');
  const [term, setTerm] = useState('');
  const [open, setOpen] = useState(false);
  useEffect(() => {
    const timer = setTimeout(() => setTerm(search), 250);
    return () => clearTimeout(timer);
  }, [search]);
  const list = useAdminData<Choice[]>(
    related === 'sources'
      ? `admin/sources?per_page=25&q=${encodeURIComponent(term)}`
      : `${masterApi}/${related}?per_page=25&q=${encodeURIComponent(term)}`,
  );

  return (
    <fieldset id={name} className="min-w-0">
      <legend className="text-sm font-semibold">
        {label}
        {required ? ' *' : ''}
      </legend>
      <div className="mt-1 flex flex-wrap items-center gap-2">
        {selected.map((id) => (
          <SelectedChoice
            key={id}
            id={id}
            related={related}
            remove={() => onChange(selected.filter((choice) => choice !== id))}
          />
        ))}
        <Button
          variant="outline"
          aria-expanded={open}
          className="text-sm"
          onClick={() => setOpen((value) => !value)}
        >
          {open
            ? 'Close selector'
            : selected.length && !multiple
              ? 'Change selection'
              : 'Choose record'}
        </Button>
      </div>
      {open && (
        <div className="mt-2 rounded-lg border border-border bg-background p-3">
          <Field id={filterId} label={`Search ${label.toLowerCase()}`}>
            <Input
              id={filterId}
              type="search"
              value={search}
              onChange={(event) => setSearch(event.target.value)}
              className="text-sm"
            />
          </Field>
          {list.error && (
            <p role="alert" className="mt-2 text-sm text-error">
              {list.error}
            </p>
          )}
          {!list.result && !list.error && (
            <p role="status" className="mt-2 text-sm text-text-muted">
              Loading choices…
            </p>
          )}
          {list.result && (
            <div>
              <ul className="mt-2 max-h-48 overflow-auto">
                {list.result.data
                  .filter((item) => item.id !== exclude && !selected.includes(item.id))
                  .map((item) => (
                    <li key={item.id}>
                      <button
                        type="button"
                        onClick={() => {
                          onChange(multiple ? [...selected, item.id] : [item.id]);
                          if (!multiple) setOpen(false);
                        }}
                        className="min-h-10 w-full rounded-md px-2 py-1 text-start text-sm hover:bg-surface-secondary"
                      >
                        {choiceLabel(item)}
                      </button>
                    </li>
                  ))}
              </ul>
              {!list.result.data.filter(
                (item) => item.id !== exclude && !selected.includes(item.id),
              ).length && <p className="mt-2 text-sm text-text-muted">No matching choices.</p>}
              {(list.result.meta?.total ?? 0) > 25 && (
                <p className="mt-2 text-xs text-text-secondary">
                  Narrow your search to see more records.
                </p>
              )}
            </div>
          )}
        </div>
      )}
    </fieldset>
  );
}

function SelectedChoice({
  id,
  related,
  remove,
}: {
  id: number;
  related: string;
  remove: () => void;
}) {
  const selected = useAdminData<Choice>(
    related === 'sources' ? `admin/sources/${id}` : `${masterApi}/${related}/${id}`,
  );
  return (
    <div className="inline-flex min-h-9 max-w-full items-center gap-2 rounded-lg bg-surface-secondary ps-2 text-sm">
      <span className="min-w-0 wrap-break-word">
        {selected.result ? choiceLabel(selected.result.data) : `Record #${id}`}
      </span>
      <button
        type="button"
        className="inline-flex min-h-9 min-w-9 items-center justify-center rounded-lg hover:bg-background"
        aria-label="Remove selection"
        onClick={remove}
      >
        ×
      </button>
    </div>
  );
}
