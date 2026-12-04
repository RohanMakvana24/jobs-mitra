'use client';

import Link from 'next/link';
import { useState } from 'react';
import { Globe2 } from 'lucide-react';
import { Card } from '@/components/ui';
import { Details, LoadState, PageIntro, RecordsTable, displayDate } from '../management-ui';
import { useAdminData } from '../requests';
import { RegistryLookup } from './lookup';
import {
  type Adapter,
  type Source,
  type SourceMetrics,
  sourceApi,
  sourceBase,
} from './source-data';
import { labelFor, RegistryLink, RegistryStatus, StatusMetrics, useRegistryQuery } from './ui';

const metricNames: [keyof SourceMetrics, string][] = [
  ['total', 'Configured sources'],
  ['official', 'Official sources'],
  ['unofficial', 'Unofficial sources'],
  ['endpoints', 'Configured endpoints'],
  ['awaiting_review', 'Awaiting permission review'],
  ['enabled', 'Enabled sources'],
  ['disabled', 'Disabled sources'],
  ['invalid', 'Invalid configurations'],
  ['awaiting_adapter', 'Awaiting implementation'],
  ['connectivity_failures', 'Connectivity failures'],
];
const opts = (values: string[]): [string, string][] =>
  values.map((value) => [value, labelFor(value)]);

export function SourceTabs({
  path,
  tabs,
  label,
}: {
  path: string;
  tabs: [string, string][];
  label: string;
}) {
  return (
    <nav
      aria-label={label}
      className="max-w-full overflow-x-auto rounded-xl border border-border bg-surface px-2"
    >
      <ul className="flex min-w-max gap-1">
        {tabs.map(([href, name]) => (
          <li key={href}>
            <Link
              href={href}
              prefetch={false}
              aria-current={path === href ? 'page' : undefined}
              className={`flex min-h-11 items-center border-b-2 px-3 text-sm font-semibold ${path === href ? 'border-primary text-primary' : 'border-transparent text-text-secondary hover:bg-background'}`}
            >
              {name}
            </Link>
          </li>
        ))}
      </ul>
    </nav>
  );
}

export function SourceList({
  kind,
  permissions,
}: {
  kind?: 'official' | 'unofficial';
  permissions: string[];
}) {
  const [adaptersOpen, setAdaptersOpen] = useState(false);
  const { params, query, update } = useRegistryQuery(kind ? { source_type: kind } : {});
  const metrics = useAdminData<SourceMetrics>(sourceApi + '/overview');
  const sources = useAdminData<Source[]>(sourceApi + '?' + query);
  const adapters = useAdminData<Adapter[]>('admin/source-adapters');
  const organization = Number(params.get('organization_id')) || 0;
  return (
    <div className="space-y-5">
      <PageIntro
        title={kind ? labelFor(kind) + ' Sources' : 'Source Registry'}
        detail={
          kind === 'unofficial'
            ? 'Manage discovery sources and review access restrictions.'
            : 'Configure source endpoints, parser adapters, and access reviews.'
        }
        action={
          permissions.includes('sources.create') && (
            <RegistryLink href={sourceBase + '/new' + (kind ? '?type=' + kind : '')} add>
              New source
            </RegistryLink>
          )
        }
      />
      <SourceTabs
        path={sourceBase + (kind ? '/' + kind : '')}
        label="Source registries"
        tabs={[
          [sourceBase, 'All sources'],
          [sourceBase + '/official', 'Official'],
          [sourceBase + '/unofficial', 'Unofficial'],
        ]}
      />
      {!kind &&
        (metrics.result ? (
          <StatusMetrics
            title="Source configuration totals"
            items={metricNames.map(([key, label]) => ({ label, value: metrics.result!.data[key] }))}
          />
        ) : (
          <LoadState {...metrics} />
        ))}
      {permissions.includes('master-data.view') && (
        <Card className="py-3!">
          <RegistryLookup
            name="source-filter-organization"
            label="Filter by organization"
            related="organizations"
            selected={organization ? [organization] : []}
            onChange={(ids) => update({ organization_id: ids[0] ? String(ids[0]) : '', page: '' })}
          />
        </Card>
      )}
      {sources.result ? (
        <RecordsTable
          title="Sources"
          params={params}
          update={update}
          rows={sources.result.data}
          pagination={sources.result.meta}
          searchLabel="Search sources"
          filters={[
            ...(!kind
              ? [
                  {
                    key: 'source_type',
                    label: 'All source types',
                    options: opts(['official', 'unofficial']),
                  },
                ]
              : []),
            {
              key: 'language',
              label: 'All languages',
              options: [
                ['en', 'English'],
                ['gu', 'Gujarati'],
                ['hi', 'Hindi'],
              ],
            },
            {
              key: 'permission_status',
              label: 'Any review status',
              options: opts([
                'pending_review',
                'approved',
                'approved_with_restrictions',
                'not_permitted',
                'suspended',
                'review_expired',
              ]),
            },
            {
              key: 'configuration_status',
              label: 'Any configuration status',
              options: opts(['draft', 'valid', 'invalid']),
            },
            {
              key: 'operational_status',
              label: 'Any operational status',
              options: opts(['not_started', 'paused', 'disabled', 'blocked', 'enabled']),
            },
            {
              key: 'adapter',
              label: 'All adapters',
              options: (adapters.result?.data ?? []).map((item) => [item.id, item.name]),
            },
            {
              key: 'is_enabled',
              label: 'Enabled or disabled',
              options: [
                ['1', 'Enabled'],
                ['0', 'Disabled'],
              ],
            },
          ]}
          columns={[
            {
              key: 'name',
              title: 'Source',
              sortable: true,
              render: (item) => (
                <div className="min-w-32">
                  <Link href={sourceBase + '/' + item.id} className="font-semibold hover:underline">
                    {item.name}
                  </Link>
                  <p
                    className="mt-0.5 max-w-56 truncate text-xs text-text-muted"
                    title={item.base_url}
                  >
                    {item.base_url}
                  </p>
                </div>
              ),
            },
            {
              key: 'source_type',
              title: 'Type',
              render: (item) => <span className="capitalize">{item.source_type}</span>,
            },
            {
              key: 'permission_status',
              title: 'Permissions',
              render: (item) => <RegistryStatus value={item.permission_status} />,
            },
            {
              key: 'configuration_status',
              title: 'Configuration',
              render: (item) => <RegistryStatus value={item.configuration_status} />,
            },
            {
              key: 'operational_status',
              title: 'Operations',
              render: (item) => <RegistryStatus value={item.operational_status} />,
            },
            {
              key: 'priority',
              title: 'Priority',
              sortable: true,
              render: (item) => item.priority ?? '—',
            },
            {
              key: 'updated_at',
              title: 'Updated',
              sortable: true,
              render: (item) => displayDate(item.updated_at),
            },
          ]}
        />
      ) : (
        <LoadState {...sources} />
      )}
      <Card className="p-0!">
        <details onToggle={(event) => setAdaptersOpen(event.currentTarget.open)}>
          <summary className="flex cursor-pointer items-center gap-2 rounded-(--radius-panel) px-5 py-4 font-semibold hover:bg-background">
            <Globe2 size={17} aria-hidden="true" />
            Adapter registry
          </summary>
          {adaptersOpen && (
            <div className="divide-y divide-border border-t border-border px-5">
              {adapters.result ? (
                adapters.result.data.map((item) => (
                  <div key={item.id} className="py-4">
                    <div className="mb-2 flex flex-wrap items-center justify-between gap-2">
                      <h2 className="font-semibold">{item.name}</h2>
                      <RegistryStatus value={item.status} />
                    </div>
                    <Details
                      values={[
                        ['Formats', item.content_formats.join(', ')],
                        ['Schema version', item.schema_version],
                        ['Pagination', item.pagination_types.map(labelFor).join(', ')],
                        ['Browser required', item.requires_browser ? 'Yes' : 'No'],
                        ['Required fields', item.required_fields.join(', ') || 'None'],
                        ['Optional fields', item.optional_fields.join(', ') || 'None'],
                      ]}
                    />
                  </div>
                ))
              ) : (
                <LoadState {...adapters} />
              )}
            </div>
          )}
        </details>
      </Card>
    </div>
  );
}
