'use client';

import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { ArrowUpRight, Database } from 'lucide-react';
import { useState, type SubmitEvent } from 'react';
import { ActivityFeed } from '@/components/admin/overview';
import type { Activity } from '@/components/admin/dashboard-data';
import { Alert, Button, Card } from '@/components/ui';
import {
  BackLink,
  Confirm,
  Details,
  displayDate,
  LoadState,
  PageIntro,
  RecordsTable,
} from '../management-ui';
import { adminRequest, useAdminData } from '../requests';
import { masterApi, masterBase, modules } from './master-config';
import { MasterCsv } from './master-csv';
import { RegistryLookup } from './lookup';
import {
  ExternalAddress,
  labelFor,
  RegistryLink,
  RegistryStatus,
  StatusMetrics,
  TextEntry,
  useRegistryQuery,
  useUnsavedRegistryChanges,
} from './ui';

type Scalar = string | number | boolean | null;
type RegistryRecord = { id: number } & Record<
  string,
  Scalar | number[] | Activity[] | Dependency[]
>;
type Dependency = { table: string; column: string; count: number };
type FieldKind =
  'text' | 'textarea' | 'relation' | 'relations' | 'url' | 'slug' | 'number' | 'select' | 'boolean';
type Schema = {
  type: string;
  label: string;
  name_column: string;
  fields: Record<string, [FieldKind, boolean, number | string | string[] | null]>;
};
type Overview = {
  counts: { type: string; label: string; total: number; active: number; inactive: number }[];
  active: number;
  inactive: number;
  activity: Activity[];
};
const activeOptions: [string, string][] = [
  ['1', 'Active'],
  ['0', 'Inactive'],
];

function MasterOverview({ permissions }: { permissions: string[] }) {
  const state = useAdminData<Overview>(masterApi);
  const data = state.result?.data;
  return (
    <div className="space-y-6">
      <PageIntro title="Master Data" detail="Manage the reference records used across JobsMitra." />
      {!data ? (
        <LoadState {...state} />
      ) : (
        <>
          <StatusMetrics
            title="Master data totals"
            items={[
              { label: 'Active records', value: data.active },
              { label: 'Inactive records', value: data.inactive },
              ...data.counts.map((item) => ({ label: item.label, value: item.total })),
            ]}
          />
          <div className="grid min-w-0 gap-4 xl:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]">
            <Card>
              <h2 className="mb-3 text-lg font-semibold tracking-tight">Reference catalogs</h2>
              <ul className="divide-y divide-border">
                {data.counts.map((item) => (
                  <li key={item.type}>
                    <Link
                      href={masterBase + '/' + item.type}
                      className="flex min-h-12 items-center gap-3 rounded-md px-2 py-2 hover:bg-background"
                    >
                      <Database size={17} className="shrink-0 text-text-muted" aria-hidden="true" />
                      <span className="min-w-0 flex-1 text-sm font-semibold">{item.label}</span>
                      <span className="text-xs text-text-muted">{item.active} active</span>
                      <ArrowUpRight
                        size={16}
                        className="shrink-0 text-text-muted"
                        aria-hidden="true"
                      />
                    </Link>
                  </li>
                ))}
              </ul>
            </Card>
            <ActivityFeed records={data.activity} audit={permissions.includes('admin.audit')} />
          </div>
        </>
      )}
    </div>
  );
}

function MasterList({ type, permissions }: { type: string; permissions: string[] }) {
  const catalog = modules[type];
  const { params, query, update } = useRegistryQuery();
  const endpoint = masterApi + '/' + type;
  const state = useAdminData<RegistryRecord[]>(endpoint + '?' + query);
  const base = masterBase + '/' + type;
  const alias = type === 'qualification-aliases';
  return (
    <div className="space-y-5">
      <BackLink href={masterBase}>Master Data</BackLink>
      <PageIntro
        title={catalog.label}
        detail={catalog.detail}
        action={
          permissions.includes('master-data.create') && (
            <RegistryLink href={base + '/new'} add>
              New {catalog.singular}
            </RegistryLink>
          )
        }
      />
      {state.result ? (
        <RecordsTable
          title={catalog.label}
          params={params}
          update={update}
          rows={state.result.data}
          pagination={state.result.meta}
          searchLabel={`Search ${catalog.label.toLowerCase()}`}
          filters={[{ key: 'active', label: 'All statuses', options: activeOptions }]}
          columns={[
            {
              key: alias ? 'alias' : 'name_en',
              title: alias ? 'Alias' : 'Name',
              sortable: true,
              render: (row) => (
                <Link href={base + '/' + row.id} className="font-semibold hover:underline">
                  {String(row.alias ?? row.name_en)}
                </Link>
              ),
            },
            {
              key: alias ? 'normalized_alias' : 'name_gu',
              title: alias ? 'Normalized alias' : 'Gujarati name',
              render: (row) => (
                <span lang={alias ? undefined : 'gu'}>
                  {String((alias ? row.normalized_alias : row.name_gu) || '—')}
                </span>
              ),
            },
            {
              key: 'is_active',
              title: 'Status',
              render: (row) => <RegistryStatus value={row.is_active ? 'active' : 'inactive'} />,
            },
            {
              key: 'updated_at',
              title: 'Updated',
              sortable: true,
              render: (row) => displayDate(row.updated_at as string),
            },
          ]}
        />
      ) : (
        <LoadState {...state} />
      )}
      {catalog.csv &&
        ['master-data.import', 'master-data.export'].some((permission) =>
          permissions.includes(permission),
        ) && (
          <MasterCsv
            endpoint={endpoint}
            canImport={permissions.includes('master-data.import')}
            canExport={permissions.includes('master-data.export')}
            onImported={state.reload}
          />
        )}
    </div>
  );
}

function MasterRecordDetail({
  type,
  row,
  schema,
  permissions,
  reload,
}: {
  type: string;
  row: RegistryRecord;
  schema: Schema;
  permissions: string[];
  reload: () => void;
}) {
  const catalog = modules[type];
  const endpoint = `${masterApi}/${type}/${row.id}`;
  const base = masterBase + '/' + type;
  const values = Object.entries(schema.fields).map(([key, [kind, , spec]]) => {
    const value = row[key] as Scalar | number[];
    if (kind === 'url')
      return [
        fieldLabel(type, key),
        <ExternalAddress key={key} address={value as string} />,
      ] as const;
    if (kind === 'relation' && value != null) {
      const target = spec === 'sources' ? '/admin/automation/sources' : `${masterBase}/${spec}`;
      return [
        fieldLabel(type, key),
        <Link className="underline underline-offset-3" key={key} href={target + '/' + value}>
          Record #{value}
        </Link>,
      ] as const;
    }
    return [
      fieldLabel(type, key),
      key === 'is_active' ? (
        <RegistryStatus key={key} value={value ? 'active' : 'inactive'} />
      ) : Array.isArray(value) ? (
        value.join(', ')
      ) : value == null ? null : (
        String(value)
      ),
    ] as const;
  });
  const dependencies = row.dependencies as Dependency[];
  return (
    <div className="space-y-5">
      <BackLink href={base}>{catalog.label}</BackLink>
      <PageIntro
        title={String(row[schema.name_column])}
        detail={row.name_gu ? String(row.name_gu) : undefined}
        action={
          permissions.includes('master-data.update') && (
            <RegistryLink href={base + '/' + row.id + '/edit'} secondary>
              Edit {catalog.singular}
            </RegistryLink>
          )
        }
      />
      <div className="grid min-w-0 gap-4 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
        <Card>
          <h2 className="mb-4 text-lg font-semibold">Record details</h2>
          <Details
            values={[
              ...values.map(([label, value]): [string, React.ReactNode] => [label, value]),
              ...(row.normalized_alias
                ? [['Normalized alias', String(row.normalized_alias)] as [string, string]]
                : []),
            ]}
          />
        </Card>
        <Card>
          <h2 className="text-lg font-semibold">Linked records</h2>
          <p className="mt-1 mb-4 text-sm text-text-secondary">
            Deactivation preserves all existing references.
          </p>
          {dependencies?.length ? (
            <dl className="divide-y divide-border">
              {dependencies.map((item) => (
                <div
                  key={item.table + item.column}
                  className="flex justify-between gap-2 py-2 text-sm"
                >
                  <dt>{labelFor(item.table)}</dt>
                  <dd className="font-semibold">{item.count}</dd>
                </div>
              ))}
            </dl>
          ) : (
            <p className="text-sm text-text-muted">No dependencies were found.</p>
          )}
          {permissions.includes('master-data.archive') && (
            <div className="mt-4 border-t border-border pt-4">
              <Confirm
                label={row.is_active ? 'Deactivate record' : 'Activate record'}
                description={
                  row.is_active
                    ? 'The record will be inactive and its historical links will be preserved.'
                    : 'Make this record available for future use.'
                }
                destructive={Boolean(row.is_active)}
                action={async () => {
                  await adminRequest(endpoint + '/status', 'PATCH', { is_active: !row.is_active });
                  reload();
                }}
              />
            </div>
          )}
        </Card>
      </div>
      <ActivityFeed
        records={(row.activity ?? []) as Activity[]}
        audit={permissions.includes('admin.audit')}
      />
    </div>
  );
}

function fieldLabel(type: string, key: string) {
  return (
    modules[type].fields.find((field) => field.key === key)?.label ??
    {
      stream: 'Education stream',
      source_id: 'Evidence source',
      verification_status: 'Verification status',
      is_active: 'Active record',
    }[key] ??
    labelFor(key)
  );
}

function MasterForm({ type, schema, row }: { type: string; schema: Schema; row?: RegistryRecord }) {
  const catalog = modules[type];
  const base = masterBase + '/' + type;
  const router = useRouter();
  const fields = Object.entries(schema.fields);
  const [values, setValues] = useState<Record<string, Scalar | number[]>>(() =>
    Object.fromEntries(
      fields.map(([key]) => [
        key,
        (row?.[key] as Scalar | number[] | undefined) ??
          (key === 'sort_order' ? 0 : key === 'is_active' ? true : null),
      ]),
    ),
  );
  const [dirty, setDirty] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  useUnsavedRegistryChanges(dirty);
  function change(key: string, value: Scalar | number[]) {
    setValues((current) => ({ ...current, [key]: value }));
    setDirty(true);
  }
  async function submit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    setError('');
    for (const [key, [, required]] of fields) {
      if (
        required &&
        (values[key] == null ||
          values[key] === '' ||
          (Array.isArray(values[key]) && !values[key].length))
      ) {
        setError(`${fieldLabel(type, key)} is required.`);
        return;
      }
    }
    setBusy(true);
    try {
      const payload = { ...values };
      if (row) delete payload.is_active;
      const response = await adminRequest<RegistryRecord>(
        `${masterApi}/${type}` + (row ? '/' + row.id : ''),
        row ? 'PUT' : 'POST',
        payload,
      );
      setDirty(false);
      router.push(base + '/' + response.data.id);
    } catch (problem) {
      setError(problem instanceof Error ? problem.message : 'The record could not be saved.');
    } finally {
      setBusy(false);
    }
  }
  return (
    <div className="space-y-5">
      <BackLink href={row ? base + '/' + row.id : base}>{catalog.label}</BackLink>
      <PageIntro title={`${row ? 'Edit' : 'New'} ${catalog.singular}`} detail={catalog.detail} />
      <Card className="max-w-4xl">
        <form onSubmit={submit} className="space-y-5">
          <div className="grid items-start gap-5 sm:grid-cols-2">
            {fields
              .filter(([key]) => !row || key !== 'is_active')
              .map(([key, [kind, required, spec]]) => {
                const title = fieldLabel(type, key);
                const named = catalog.fields.find((field) => field.key === key);
                if (kind === 'relation' || kind === 'relations')
                  return (
                    <RegistryLookup
                      key={key}
                      name={key}
                      label={title}
                      related={String(spec)}
                      selected={
                        Array.isArray(values[key])
                          ? (values[key] as number[])
                          : values[key]
                            ? [Number(values[key])]
                            : []
                      }
                      onChange={(ids) => change(key, kind === 'relations' ? ids : (ids[0] ?? null))}
                      exclude={spec === type ? row?.id : undefined}
                      required={required}
                      multiple={kind === 'relations'}
                    />
                  );
                if (kind === 'boolean')
                  return (
                    <label
                      key={key}
                      className="flex min-h-11 items-center gap-2 text-sm font-semibold"
                    >
                      <input
                        type="checkbox"
                        checked={Boolean(values[key])}
                        onChange={(event) => change(key, event.target.checked)}
                      />
                      {title}
                    </label>
                  );
                return (
                  <div key={key} className={kind === 'textarea' ? 'sm:col-span-2' : undefined}>
                    <TextEntry
                      name={key}
                      label={title}
                      hint={named?.hint}
                      type={kind === 'number' || kind === 'url' ? kind : 'text'}
                      value={String(values[key] ?? '')}
                      required={required}
                      multiline={kind === 'textarea'}
                      min={kind === 'number' ? 0 : undefined}
                      max={kind === 'number' && typeof spec === 'number' ? spec : undefined}
                      options={
                        Array.isArray(spec)
                          ? spec.map((option) => [option, labelFor(option)] as const)
                          : undefined
                      }
                      onChange={(value) =>
                        change(key, value === '' ? null : kind === 'number' ? Number(value) : value)
                      }
                    />
                  </div>
                );
              })}
          </div>
          {error && <Alert tone="error">{error}</Alert>}
          <div className="flex flex-wrap justify-end gap-2 border-t border-border pt-4">
            <RegistryLink href={row ? base + '/' + row.id : base} secondary>
              Cancel
            </RegistryLink>
            <Button type="submit" pending={busy}>
              Save {catalog.singular}
            </Button>
          </div>
        </form>
      </Card>
    </div>
  );
}

function RecordWithSchema({
  type,
  id,
  edit,
  permissions,
}: {
  type: string;
  id: string;
  edit: boolean;
  permissions: string[];
}) {
  const schema = useAdminData<Schema[]>(masterApi + '/schema');
  const record = useAdminData<RegistryRecord>(`${masterApi}/${type}/${id}`);
  const entry = schema.result?.data.find((item) => item.type === type);
  if (!entry || !record.result)
    return (
      <LoadState
        error={schema.error ?? record.error}
        reload={() => {
          schema.reload();
          record.reload();
        }}
      />
    );
  const row = record.result.data;
  return edit ? (
    <MasterForm type={type} row={row} schema={entry} />
  ) : (
    <MasterRecordDetail
      type={type}
      row={row}
      schema={entry}
      permissions={permissions}
      reload={record.reload}
    />
  );
}

function NewRecord({ type }: { type: string }) {
  const state = useAdminData<Schema[]>(masterApi + '/schema');
  const schema = state.result?.data.find((item) => item.type === type);
  return schema ? <MasterForm type={type} schema={schema} /> : <LoadState {...state} />;
}

export function MasterPage({
  segments,
  permissions,
}: {
  segments: string[];
  permissions: string[];
}) {
  const [, type, id, action] = segments;
  if (!type) return <MasterOverview permissions={permissions} />;
  if (!id) return <MasterList type={type} permissions={permissions} />;
  if (
    (id === 'new' && !permissions.includes('master-data.create')) ||
    (action === 'edit' && !permissions.includes('master-data.update'))
  )
    return (
      <Alert tone="warning">Your account does not have permission to edit this catalog.</Alert>
    );
  if (id === 'new') return <NewRecord type={type} />;
  return (
    <RecordWithSchema
      key={id}
      type={type}
      id={id}
      edit={action === 'edit'}
      permissions={permissions}
    />
  );
}
