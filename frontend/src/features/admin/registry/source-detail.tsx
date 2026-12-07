'use client';
import { SourceDiscoveries } from './source-discoveries';

import Link from 'next/link';
import { useState } from 'react';
import { useSearchParams } from 'next/navigation';
import { Alert, Button, Card, EmptyState } from '@/components/ui';
import { BackLink, Confirm, Details, LoadState, PageIntro, displayDate } from '../management-ui';
import { adminRequest, useAdminData } from '../requests';
import { SourceActions, SourceRevisions } from './source-actions';
import {
  type Adapter,
  type Endpoint,
  type Source,
  type SourceReview,
  sourceApi,
  sourceBase,
} from './source-data';
import { EndpointFields, ScalarField } from './source-fields';
import { SourceList, SourceTabs } from './source-list';
import { SourceWizard } from './source-wizard';
import {
  ExternalAddress,
  labelFor,
  RegistryLink,
  RegistryStatus,
  StatusMetrics,
  TextEntry,
  useRegistryQuery,
} from './ui';

const tabs = [
  ['', 'Overview'],
  ['endpoints', 'Endpoints'],
  ['parser', 'Parser Configuration'],
  ['schedule', 'Schedule'],
  ['permissions', 'Permissions'],
  ['revisions', 'Configuration History'],
  ['crawl-history', 'Crawl History'],
  ['discoveries', 'Discovered Items'],
  ['errors', 'Errors'],
  ['statistics', 'Statistics'],
];
const initialEndpoint: Endpoint = {
  name: '',
  url: '',
  endpoint_type: 'latest_recruitment',
  is_enabled: false,
};

function EndpointEditor({
  source,
  row,
  adapters,
  onSaved,
}: {
  source: Source;
  row?: Endpoint;
  adapters: Adapter[];
  onSaved: () => void;
}) {
  const [endpoint, setEndpoint] = useState<Endpoint>(() =>
    row
      ? {
          name: row.name,
          url: row.url,
          endpoint_type: row.endpoint_type,
          adapter: row.adapter,
          content_format: row.content_format,
          is_enabled: Boolean(row.is_enabled),
          priority: row.priority,
          interval_minutes: row.interval_minutes,
          parser: row.parser,
          allowed_document_types: row.allowed_document_types,
          historical_archive: row.historical_archive,
          metadata: row.metadata,
        }
      : initialEndpoint,
  );
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  return (
    <form
      className="space-y-4 py-3"
      onSubmit={async (event) => {
        event.preventDefault();
        setBusy(true);
        setError('');
        try {
          await adminRequest(
            `${sourceApi}/${source.id}/endpoints` + (row?.id ? '/' + row.id : ''),
            row?.id ? 'PUT' : 'POST',
            endpoint,
          );
          onSaved();
        } catch (problem) {
          setError(problem instanceof Error ? problem.message : 'The endpoint could not be saved.');
        } finally {
          setBusy(false);
        }
      }}
    >
      <EndpointFields
        id={'endpoint-' + (row?.id ?? 'new')}
        endpoint={endpoint}
        change={setEndpoint}
        adapters={adapters}
      />
      {error && <Alert tone="error">{error}</Alert>}
      <Button type="submit" pending={busy}>
        {row ? 'Save endpoint changes' : 'Add endpoint'}
      </Button>
    </form>
  );
}

function Endpoints({
  source,
  permissions,
  reload,
}: {
  source: Source;
  permissions: string[];
  reload: () => void;
}) {
  const adapters = useAdminData<Adapter[]>('admin/source-adapters');
  const configure = permissions.includes('sources.configure');
  const endpoints = source.endpoints ?? [];
  return (
    <Card className="space-y-4">
      <div>
        <h2 className="text-lg font-semibold">Endpoints</h2>
        <p className="mt-1 text-sm text-text-secondary">
          Changes create a new configuration revision and require a new permission review.
        </p>
      </div>
      {!endpoints.length && <p className="text-sm text-text-muted">No endpoints are configured.</p>}
      <ul className="divide-y divide-border">
        {endpoints.map((row) => (
          <li key={row.id} className="py-3">
            <div className="flex flex-wrap items-start justify-between gap-2">
              <div className="min-w-0">
                <h3 className="font-semibold">{row.name || labelFor(row.endpoint_type)}</h3>
                <p className="mt-1 text-sm text-text-muted">
                  <ExternalAddress address={row.url} />
                </p>
              </div>
              <RegistryStatus value={row.is_enabled ? 'enabled' : 'disabled'} />
            </div>
            <div className="mt-3">
              <Details
                values={[
                  ['Endpoint type', labelFor(row.endpoint_type)],
                  ['Format', row.content_format],
                  ['Adapter', row.adapter],
                  ['Priority', row.priority],
                  [
                    'Interval override',
                    row.interval_minutes ? `${row.interval_minutes} minutes` : 'Inherit source',
                  ],
                  [
                    'Archive configuration',
                    row.historical_archive?.enabled ? 'Configured' : 'Disabled',
                  ],
                ]}
              />
            </div>
            {configure && adapters.result && (
              <details className="mt-3 rounded-lg border border-border px-3">
                <summary className="cursor-pointer py-2 text-sm font-semibold">
                  Edit endpoint
                </summary>
                <EndpointEditor
                  key={`${row.id}-${source.config_version}`}
                  source={source}
                  row={row}
                  adapters={adapters.result.data}
                  onSaved={reload}
                />
              </details>
            )}
          </li>
        ))}
      </ul>
      {configure &&
        (adapters.result ? (
          <details className="rounded-lg border border-border px-3">
            <summary className="cursor-pointer py-3 text-sm font-semibold">New endpoint</summary>
            <EndpointEditor
              key={source.config_version}
              source={source}
              adapters={adapters.result.data}
              onSaved={reload}
            />
          </details>
        ) : (
          <LoadState {...adapters} />
        ))}
    </Card>
  );
}

const reviewOptions = [
  'unreviewed',
  'reviewed',
  'allowed',
  'restricted',
  'disallowed',
  'unavailable',
  'not_applicable',
].map((value) => [value, labelFor(value)] as const);
const permissionOptions = [
  'pending_review',
  'approved',
  'approved_with_restrictions',
  'not_permitted',
  'suspended',
].map((value) => [value, labelFor(value)] as const);

function ReviewForm({ source, reload }: { source: Source; reload: () => void }) {
  const [values, setValues] = useState<SourceReview>(() => {
    const current = source.latest_review;
    return {
      status: current?.status ?? 'pending_review',
      ownership_verified: Boolean(current?.ownership_verified),
      ownership_evidence: current?.ownership_evidence,
      robots_status: current?.robots_status ?? 'unreviewed',
      terms_status: current?.terms_status ?? 'unreviewed',
      robots_evidence: current?.robots_evidence,
      terms_evidence: current?.terms_evidence,
      document_restrictions: current?.document_restrictions,
      notes: current?.notes,
      diagnostic_access: Boolean(current?.diagnostic_access),
      next_review_date: current?.next_review_date,
      allowed_endpoint_ids: current?.allowed_endpoint_ids ?? [],
      minimum_interval_minutes: current?.minimum_interval_minutes,
    };
  });
  const patch = (data: Partial<SourceReview>) => setValues((current) => ({ ...current, ...data }));
  const approved = ['approved', 'approved_with_restrictions'].includes(values.status);
  return (
    <div className="space-y-4">
      <div className="grid items-start gap-4 sm:grid-cols-2">
        <TextEntry
          name="review-status"
          label="Approval status"
          value={values.status}
          options={permissionOptions}
          onChange={(status) => patch({ status })}
          required
        />
        <label className="flex min-h-11 items-center gap-2 text-sm font-semibold">
          <input
            type="checkbox"
            checked={values.ownership_verified}
            onChange={(event) => patch({ ownership_verified: event.target.checked })}
          />
          Ownership independently verified
        </label>
        <div className="sm:col-span-2">
          <TextEntry
            name="review-ownership"
            label="Ownership evidence"
            value={values.ownership_evidence ?? ''}
            onChange={(ownership_evidence) => patch({ ownership_evidence })}
            multiline
          />
        </div>
        <TextEntry
          name="review-robots"
          label="Robots review"
          value={values.robots_status}
          options={reviewOptions}
          onChange={(robots_status) => patch({ robots_status })}
          required
        />
        <TextEntry
          name="review-terms"
          label="Terms review"
          value={values.terms_status}
          options={reviewOptions}
          onChange={(terms_status) => patch({ terms_status })}
          required
        />
        <TextEntry
          name="review-robots-evidence"
          label="Robots evidence"
          value={values.robots_evidence ?? ''}
          onChange={(robots_evidence) => patch({ robots_evidence })}
          multiline
        />
        <TextEntry
          name="review-terms-evidence"
          label="Terms evidence"
          value={values.terms_evidence ?? ''}
          onChange={(terms_evidence) => patch({ terms_evidence })}
          multiline
        />
        <TextEntry
          name="review-document-restrictions"
          label="Document access restrictions"
          value={values.document_restrictions ?? ''}
          onChange={(document_restrictions) => patch({ document_restrictions })}
          multiline
        />
        <TextEntry
          name="review-notes"
          label="Reviewer notes"
          value={values.notes ?? ''}
          onChange={(notes) => patch({ notes })}
          multiline
        />
        <ScalarField
          id="review-minimum-interval"
          name="Minimum crawl interval (minutes)"
          min={15}
          max={10080}
          value={values.minimum_interval_minutes}
          change={(minimum_interval_minutes) => patch({ minimum_interval_minutes })}
        />
        <TextEntry
          name="review-next-date"
          label="Next review date (IST)"
          value={values.next_review_date ?? ''}
          onChange={(value) => patch({ next_review_date: value || null })}
          type="date"
        />
      </div>
      {!!source.endpoints?.length && (
        <fieldset className="space-y-2">
          <legend className="text-sm font-semibold">Allowed endpoint scope</legend>
          {source.endpoints.map(
            (item) =>
              item.id && (
                <label key={item.id} className="flex min-h-10 items-center gap-2 text-sm">
                  <input
                    type="checkbox"
                    checked={values.allowed_endpoint_ids?.includes(item.id) ?? false}
                    onChange={(event) => {
                      const current = values.allowed_endpoint_ids ?? [];
                      patch({
                        allowed_endpoint_ids: event.target.checked
                          ? [...current, item.id!]
                          : current.filter((id) => id !== item.id),
                      });
                    }}
                  />
                  {item.name || item.url}
                </label>
              ),
          )}
        </fieldset>
      )}
      {approved && (
        <label className="flex min-h-11 items-center gap-2 text-sm font-semibold">
          <input
            type="checkbox"
            checked={values.diagnostic_access ?? false}
            onChange={(event) => patch({ diagnostic_access: event.target.checked })}
          />
          Allow a limited connectivity diagnostic
        </label>
      )}
      <Confirm
        label="Record permission review"
        description="Save the decision and evidence against this configuration version. The source will remain disabled."
        action={async () => {
          await adminRequest(`${sourceApi}/${source.id}/permission-review`, 'POST', {
            ...values,
            config_version: source.config_version,
            diagnostic_access: approved && Boolean(values.diagnostic_access),
          });
          reload();
        }}
      />
    </div>
  );
}

function Reviews({ source, reload }: { source: Source; reload: () => void }) {
  const history = useAdminData<(SourceReview & { id: number; config_version: number })[]>(
    `${sourceApi}/${source.id}/permissions`,
  );
  return (
    <div className="space-y-4">
      <Card className="space-y-4">
        <div>
          <h2 className="text-lg font-semibold">Permission review</h2>
          <p className="mt-1 text-sm text-text-secondary">
            Assess ownership, access restrictions, and review evidence before approving a source.
          </p>
        </div>
        <ReviewForm
          source={source}
          reload={() => {
            history.reload();
            reload();
          }}
        />
      </Card>
      <Card className="space-y-3">
        <h2 className="text-lg font-semibold">Recorded reviews</h2>
        {history.result ? (
          history.result.data.length ? (
            <ul className="divide-y divide-border">
              {history.result.data.map((item) => (
                <li key={item.id} className="py-3">
                  <details>
                    <summary className="cursor-pointer text-sm font-semibold">
                      {labelFor(item.status)} · {displayDate(item.created_at)}
                    </summary>
                    <div className="mt-3">
                      <Details
                        values={[
                          ['Configuration version', item.config_version],
                          ['Reviewer', item.reviewer_id ? `#${item.reviewer_id}` : null],
                          ['Ownership evidence', item.ownership_evidence],
                          ['Robots evidence', item.robots_evidence],
                          ['Terms evidence', item.terms_evidence],
                          ['Document restrictions', item.document_restrictions],
                          ['Notes', item.notes],
                          ['Next review', item.next_review_date],
                        ]}
                      />
                    </div>
                  </details>
                </li>
              ))}
            </ul>
          ) : (
            <p className="text-sm text-text-muted">No reviews have been recorded.</p>
          )
        ) : (
          <LoadState {...history} />
        )}
      </Card>
    </div>
  );
}

type Run = {
  id: number;
  mode: string;
  status: string;
  started_at?: string;
  completed_at?: string;
  items_discovered?: number;
};
type SourceError = { id: number; error_code: string; occurred_at: string };
type Stats = { runs: number; tasks: number; errors: number; discovered: number };

function OperationalHistory({ id, section }: { id: number; section: 'crawl-history' | 'errors' }) {
  const { params, query, update } = useRegistryQuery();
  const data = useAdminData<(Run | SourceError)[]>(`${sourceApi}/${id}/${section}?${query}`);
  if (!data.result) return <LoadState {...data} />;
  const page = data.result.meta;
  return (
    <Card className="space-y-4">
      <h2 className="text-lg font-semibold">
        {section === 'errors' ? 'Recorded errors' : 'Crawl history'}
      </h2>
      {data.result.data.length ? (
        <ul className="divide-y divide-border">
          {data.result.data.map((row) => (
            <li key={row.id} className="py-3">
              {'error_code' in row ? (
                <Details
                  values={[
                    ['Error code', row.error_code],
                    ['Occurred', displayDate(row.occurred_at)],
                  ]}
                />
              ) : (
                <Details
                  values={[
                    ['Run', `#${row.id}`],
                    ['Status', <RegistryStatus key="status" value={row.status} />],
                    ['Mode', labelFor(row.mode)],
                    ['Started', displayDate(row.started_at)],
                    ['Completed', displayDate(row.completed_at)],
                    ['Items discovered', row.items_discovered],
                  ]}
                />
              )}
            </li>
          ))}
        </ul>
      ) : (
        <p className="text-sm text-text-secondary">
          {section === 'errors'
            ? 'No crawler errors have been recorded.'
            : 'No crawl runs have started for this source.'}
        </p>
      )}
      {page && page.last_page > 1 && (
        <div className="flex flex-wrap items-center gap-2">
          <Button
            variant="outline"
            disabled={page.current_page <= 1}
            onClick={() => update({ page: String(page.current_page - 1) })}
          >
            Previous
          </Button>
          <p className="text-sm">
            Page {params.get('page') || page.current_page} of {page.last_page}
          </p>
          <Button
            variant="outline"
            disabled={page.current_page >= page.last_page}
            onClick={() => update({ page: String(page.current_page + 1) })}
          >
            Next
          </Button>
        </div>
      )}
    </Card>
  );
}

function Statistics({ id }: { id: number }) {
  const data = useAdminData<Stats>(`${sourceApi}/${id}/statistics`);
  if (!data.result) return <LoadState {...data} />;
  const stats = data.result.data;
  return (
    <div className="space-y-4">
      <StatusMetrics
        title="Source statistics"
        items={[
          { label: 'Crawl runs', value: stats.runs },
          { label: 'Tasks', value: stats.tasks },
          { label: 'Errors', value: stats.errors },
          { label: 'Discovered items', value: stats.discovered },
        ]}
      />
      {!stats.runs && (
        <EmptyState
          title="Crawling has not started"
          description="Recorded crawl statistics will appear when the crawler is activated in a later phase."
        />
      )}
    </div>
  );
}

function SourceDetails({
  id,
  section,
  permissions,
}: {
  id: string;
  section: string;
  permissions: string[];
}) {
  const state = useAdminData<Source>(sourceApi + '/' + id);
  if (!state.result) return <LoadState {...state} />;
  const source = state.result.data;
  const base = sourceBase + '/' + source.id;
  const can = (permission: string) => permissions.includes('sources.' + permission);
  const links = tabs.filter(
    ([key]) =>
      (key !== 'revisions' || can('view-history')) &&
      (key !== 'permissions' || can('review-permissions')),
  );
  if (section === 'edit')
    return can('update') ? (
      <SourceWizard source={source} permissions={permissions} />
    ) : (
      <Alert tone="warning">You do not have permission to edit this source.</Alert>
    );
  if (
    (section === 'permissions' && !can('review-permissions')) ||
    (section === 'revisions' && !can('view-history'))
  )
    return <Alert tone="warning">You do not have permission to view this section.</Alert>;
  const config = source.config;
  return (
    <div className="space-y-5">
      <BackLink href={sourceBase}>Source Registry</BackLink>
      <PageIntro
        title={source.name}
        detail={source.description || `${labelFor(source.source_type)} source`}
        action={
          can('update') && (
            <RegistryLink href={base + '/edit'} secondary>
              Edit source
            </RegistryLink>
          )
        }
      />
      <SourceTabs
        path={section ? base + '/' + section : base}
        label="Source details"
        tabs={links.map(([path, label]) => [path ? base + '/' + path : base, label])}
      />
      {!section && (
        <>
          <Card className="space-y-4">
            <h2 className="text-lg font-semibold">Source configuration</h2>
            <Details
              values={[
                ['Website', <ExternalAddress key="address" address={source.base_url} />],
                [
                  'Organization',
                  source.organization_id ? (
                    permissions.includes('master-data.view') ? (
                      <Link
                        key="organization"
                        href={`/admin/master-data/organizations/${source.organization_id}`}
                        className="underline underline-offset-3"
                      >
                        Organization #{source.organization_id}
                      </Link>
                    ) : (
                      `#${source.organization_id}`
                    )
                  ) : (
                    'Unassigned'
                  ),
                ],
                [
                  'Configuration',
                  <RegistryStatus key="configuration" value={source.configuration_status} />,
                ],
                [
                  'Permission',
                  <RegistryStatus key="permission" value={source.permission_status} />,
                ],
                [
                  'Operational status',
                  <RegistryStatus key="operations" value={source.operational_status} />,
                ],
                [
                  'Workflow state',
                  <RegistryStatus key="workflow" value={source.workflow_status} />,
                ],
                ['Enabled', source.is_enabled ? 'Yes' : 'No'],
                ['Trust classification', source.trust_level && labelFor(source.trust_level)],
                ['Configuration version', source.config_version],
                [
                  'Last connectivity check',
                  displayDate(
                    source.sync_state?.last_connectivity_at ?? source.last_connectivity_checked_at,
                  ),
                ],
                [
                  'Connectivity status',
                  <RegistryStatus
                    key="connection"
                    value={source.sync_state?.last_connectivity_status}
                  />,
                ],
                ['Last successful sync', displayDate(source.sync_state?.last_success_at)],
                ['Last failed sync', displayDate(source.sync_state?.last_failure_at)],
                ['Consecutive failures', source.sync_state?.consecutive_failures],
              ]}
            />
          </Card>
          <SourceActions source={source} permissions={permissions} reload={state.reload} />
        </>
      )}
      {section === 'endpoints' && (
        <Endpoints source={source} permissions={permissions} reload={state.reload} />
      )}
      {section === 'parser' && (
        <Card className="space-y-4">
          <h2 className="text-lg font-semibold">Parser configuration</h2>
          {config?.adapter ? (
            <>
              <Details
                values={[
                  ['Adapter', labelFor(config.adapter)],
                  ['Schema version', config.parser?.schema_version],
                ]}
              />
              {config.parser && (
                <pre className="max-h-72 overflow-auto rounded-lg bg-background p-3 text-xs">
                  {JSON.stringify(config.parser, null, 2)}
                </pre>
              )}
              {can('configure') && can('update') && (
                <RegistryLink href={base + '/edit'} secondary>
                  Edit parser configuration
                </RegistryLink>
              )}
            </>
          ) : (
            <p className="text-sm text-text-secondary">No source parser is configured.</p>
          )}
        </Card>
      )}
      {section === 'schedule' && (
        <Card className="space-y-4">
          <h2 className="text-lg font-semibold">Planned schedule</h2>
          {config ? (
            <>
              <Details
                values={[
                  [
                    'Interval',
                    config.schedule_mode === 'manual'
                      ? 'Manual only'
                      : config.interval_minutes
                        ? `${config.interval_minutes} minutes`
                        : 'Manual only',
                  ],
                  ['Planned next run (IST)', displayDate(source.planned_next_run_at)],
                  ['Request delay (ms)', config.request_delay_ms],
                  ['Jitter (seconds)', config.jitter_seconds],
                  ['Paused until (IST)', displayDate(config.paused_until)],
                  [
                    'Maintenance window (IST)',
                    config.maintenance_window
                      ? `${config.maintenance_window.start}–${config.maintenance_window.end}`
                      : null,
                  ],
                ]}
              />
              <p className="text-sm text-text-secondary">
                Schedule previews represent planned times. The scheduler is disabled.
              </p>
              {can('configure') && can('update') && (
                <RegistryLink href={base + '/edit'} secondary>
                  Edit schedule
                </RegistryLink>
              )}
            </>
          ) : (
            <p className="text-sm text-text-secondary">No schedule is configured.</p>
          )}
        </Card>
      )}
      {section === 'permissions' && <Reviews source={source} reload={state.reload} />}
      {section === 'revisions' && (
        <SourceRevisions id={source.id} permissions={permissions} reload={state.reload} />
      )}
      {(section === 'crawl-history' || section === 'errors') && (
        <OperationalHistory id={source.id} section={section} />
      )}
      {section === 'discoveries' && (
        <SourceDiscoveries
          id={source.id}
          canImport={source.slug === 'ojas' && can('configure')}
          canExtract={
            ['freejobalert', 'maru-gujarat'].includes(source.slug) &&
            ['recruitments.update', 'admin.settings'].some((permission) =>
              permissions.includes(permission),
            )
          }
          endpoints={source.endpoints ?? []}
        />
      )}
      {section === 'statistics' && <Statistics id={source.id} />}
    </div>
  );
}

export function SourcesPage({
  segments,
  permissions,
}: {
  segments: string[];
  permissions: string[];
}) {
  const [, , id, section = ''] = segments;
  const params = useSearchParams();
  if (id === 'new')
    return permissions.includes('sources.create') ? (
      <SourceWizard
        permissions={permissions}
        initialType={params.get('type') === 'unofficial' ? 'unofficial' : 'official'}
      />
    ) : (
      <Alert tone="warning">You do not have permission to create sources.</Alert>
    );
  if (id === 'official' || id === 'unofficial' || !id)
    return (
      <SourceList
        kind={id === 'official' || id === 'unofficial' ? id : undefined}
        permissions={permissions}
      />
    );
  return <SourceDetails key={id + section} id={id} section={section} permissions={permissions} />;
}
