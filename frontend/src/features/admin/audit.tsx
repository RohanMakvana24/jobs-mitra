'use client';

import { useState } from 'react';
import { Confirm, Details, displayDate, LoadState, PageIntro, RecordsTable } from './management-ui';
import { humanLabel, useTableParams } from './records';
import { useAdminData } from './requests';

type AuditRecord = {
  id: number;
  actor_id?: number | null;
  actor?: string | null;
  action: string;
  entity_type?: string | null;
  entity_id?: number | null;
  created_at: string;
  correlation_id?: string | null;
  before_values?: Record<string, unknown> | unknown[] | null;
  after_values?: Record<string, unknown> | unknown[] | null;
};

function AuditDetail({ id }: { id: number }) {
  const record = useAdminData<AuditRecord>(`admin/audit-logs/${id}`);
  const event = record.result?.data;
  if (!event) return <LoadState error={record.error} reload={record.reload} />;

  return (
    <div className="space-y-4">
      <Details
        values={[
          ['Actor', event.actor ?? 'System'],
          ['Action', event.action],
          ['Entity', [event.entity_type, event.entity_id].filter(Boolean).join(' · ') || '—'],
          ['Recorded', displayDate(event.created_at)],
          ['Correlation ID', event.correlation_id],
        ]}
      />
      {(
        [
          ['Before', event.before_values],
          ['After', event.after_values],
        ] as const
      ).map(([label, values]) => (
        <section key={label}>
          <h3 className="mb-1 text-sm font-semibold">{label}</h3>
          {values && Object.keys(values).length ? (
            <pre className="max-w-full overflow-x-auto rounded-lg bg-surface-secondary p-3 text-xs">
              {JSON.stringify(values, null, 2)}
            </pre>
          ) : (
            <p className="text-sm text-text-secondary">No values available.</p>
          )}
        </section>
      ))}
    </div>
  );
}

function AuditAction({ id }: { id: number }) {
  const [show, setShow] = useState(false);
  return (
    <Confirm
      label="View details"
      description={`Audit event ${id}`}
      drawer
      onOpen={() => setShow(true)}
      onClose={() => setShow(false)}
    >
      {show && <AuditDetail id={id} />}
    </Confirm>
  );
}

export function AuditLogs() {
  const { params, query, update } = useTableParams([
    'q',
    'actor_id',
    'action',
    'entity_type',
    'from',
    'to',
    'page',
  ]);
  const listing = useAdminData<AuditRecord[]>(`admin/audit-logs?${query}`);
  const result = listing.result;
  const requestedEvent = params.get('id');
  return (
    <div className="space-y-5">
      <PageIntro title="Audit logs" detail="Review recorded administrative and account activity." />
      {requestedEvent && /^\d+$/.test(requestedEvent) && (
        <Confirm
          key={requestedEvent}
          label="Audit event details"
          description={`Audit event ${requestedEvent}`}
          drawer
          openOnMount
          onClose={() => update({ id: '' })}
        >
          <AuditDetail id={Number(requestedEvent)} />
        </Confirm>
      )}
      {result ? (
        <RecordsTable
          title="Audit logs"
          rows={result.data}
          pagination={result.meta}
          params={params}
          update={update}
          searchLabel="Search audit logs"
          filters={[
            { key: 'actor_id', label: 'Actor ID', type: 'number' },
            { key: 'action', label: 'Action' },
            { key: 'entity_type', label: 'Entity type' },
            { key: 'from', label: 'From date', type: 'date' },
            { key: 'to', label: 'To date', type: 'date' },
          ]}
          columns={[
            {
              key: 'action',
              title: 'Action',
              render: (event) => <span className="font-medium">{humanLabel(event.action)}</span>,
            },
            { key: 'actor', title: 'Actor', render: (event) => event.actor ?? 'System' },
            {
              key: 'entity',
              title: 'Entity',
              render: (event) =>
                [event.entity_type, event.entity_id].filter(Boolean).join(' · ') || '—',
            },
            {
              key: 'timestamp',
              title: 'Recorded',
              render: (event) => displayDate(event.created_at),
            },
            { key: 'details', title: 'Details', render: (event) => <AuditAction id={event.id} /> },
          ]}
        />
      ) : (
        <LoadState error={listing.error} reload={listing.reload} />
      )}
    </div>
  );
}
