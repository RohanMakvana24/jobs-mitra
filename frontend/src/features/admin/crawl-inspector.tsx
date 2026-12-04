'use client';

import Link from 'next/link';
import { useState } from 'react';
import { Button, Badge, Card } from '@/components/ui';
import {
  BackLink,
  Details,
  LoadState,
  PageIntro,
  RecordsTable,
  displayDate,
} from './management-ui';
import { useAdminData } from './requests';
import { StatusMetrics, useRegistryQuery } from './registry/ui';

const uiBase = '/admin/automation/crawl-runs';
const apiBase = 'admin/crawler';
const statusFilter: { key: string; label: string; options: [string, string][] } = {
  key: 'status',
  label: 'Status',
  options: [
    ['', 'All statuses'],
    ['pending', 'Pending'],
    ['running', 'Running'],
    ['success', 'Succeeded'],
    ['completed', 'Completed'],
    ['failed', 'Failed'],
    ['retry', 'Retry scheduled'],
    ['dead_letter', 'Dead letter'],
  ],
};

type Run = {
  id: number;
  source_id: number;
  source_name: string;
  status: string;
  mode: string;
  started_at: string | null;
  completed_at: string | null;
  items_discovered: number;
  failed_requests?: number;
};

type Task = {
  id: number;
  crawl_run_id: number;
  source_name: string;
  status: string;
  attempts: number;
  next_retry_at: string | null;
  started_at: string | null;
};

type Failure = {
  id: number;
  crawl_run_id: number;
  source_name: string;
  crawl_task_id: number;
  error_code: string;
  occurred_at: string;
};

type Overview = {
  enabled_sources: number;
  running_runs: number;
  pending_tasks: number;
  failed_tasks: number;
  discoveries_today: number;
  success_percentage: number | null;
};

function utcDate(value: string) {
  return value.includes('T') ? value : value.replace(' ', 'T') + 'Z';
}

function date(value: string | null) {
  return displayDate(value ? utcDate(value) : null);
}

function status(value: string) {
  return (
    <Badge
      tone={
        ['completed', 'success', 'successful'].includes(value)
          ? 'success'
          : ['failed', 'dead_letter'].includes(value)
            ? 'warning'
            : 'neutral'
      }
    >
      {value.replaceAll('_', ' ')}
    </Badge>
  );
}

function RunLink({ id, label }: { id: number; label?: string }) {
  return (
    <Link
      href={uiBase + '/' + id}
      prefetch={false}
      className="font-semibold underline-offset-4 hover:underline"
    >
      {label ?? 'Run ' + id}
    </Link>
  );
}

function RunList() {
  const { params, query, update } = useRegistryQuery();
  const metrics = useAdminData<Overview>(apiBase + '/overview');
  const runs = useAdminData<Run[]>(apiBase + '/runs?' + query);
  return (
    <>
      <PageIntro
        title="Crawl runs"
        detail="Inspect source executions and recorded discovery activity."
        action={
          <Button
            variant="outline"
            onClick={() => {
              metrics.reload();
              runs.reload();
            }}
          >
            Refresh
          </Button>
        }
      />
      {metrics.result ? (
        <StatusMetrics
          title="Crawler activity"
          items={[
            { label: 'Enabled sources', value: metrics.result.data.enabled_sources },
            { label: 'Running crawls', value: metrics.result.data.running_runs },
            { label: 'Pending tasks', value: metrics.result.data.pending_tasks },
            { label: 'Failed tasks', value: metrics.result.data.failed_tasks },
            { label: 'Discoveries today', value: metrics.result.data.discoveries_today },
          ]}
        />
      ) : (
        <LoadState {...metrics} />
      )}
      {metrics.result?.data.success_percentage != null && (
        <p className="text-sm text-text-secondary">
          Success rate among completed and failed runs: {metrics.result.data.success_percentage}%
        </p>
      )}
      {runs.result ? (
        <RecordsTable
          title="Crawl runs"
          searchLabel="Search source names"
          params={params}
          update={update}
          filters={[statusFilter]}
          rows={runs.result.data}
          pagination={runs.result.meta}
          columns={[
            { key: 'id', title: 'Execution', render: (row) => <RunLink id={row.id} /> },
            { key: 'source', title: 'Source', render: (row) => row.source_name },
            { key: 'status', title: 'Status', render: (row) => status(row.status) },
            { key: 'mode', title: 'Mode', render: (row) => row.mode },
            { key: 'started', title: 'Started', render: (row) => date(row.started_at) },
            { key: 'found', title: 'Discoveries', render: (row) => row.items_discovered },
          ]}
        />
      ) : (
        <LoadState {...runs} />
      )}
    </>
  );
}

function TaskList({ run }: { run?: string }) {
  const { params, query, update } = useRegistryQuery(run ? { run } : {});
  const tasks = useAdminData<Task[]>(apiBase + '/tasks?' + query);
  return tasks.result ? (
    <RecordsTable
      title="Crawl tasks"
      searchLabel="Search source names"
      params={params}
      update={update}
      filters={[statusFilter]}
      rows={tasks.result.data}
      pagination={tasks.result.meta}
      columns={[
        { key: 'id', title: 'Task', render: (row) => '#' + row.id },
        { key: 'run', title: 'Execution', render: (row) => <RunLink id={row.crawl_run_id} /> },
        { key: 'source', title: 'Source', render: (row) => row.source_name },
        { key: 'status', title: 'Status', render: (row) => status(row.status) },
        { key: 'attempts', title: 'Attempts', render: (row) => row.attempts },
        { key: 'started', title: 'Started', render: (row) => date(row.started_at) },
        { key: 'retry', title: 'Next retry', render: (row) => date(row.next_retry_at) },
      ]}
    />
  ) : (
    <LoadState {...tasks} />
  );
}

function ErrorList({ run }: { run?: string }) {
  const { params, query, update } = useRegistryQuery(run ? { run } : {});
  const errors = useAdminData<Failure[]>(apiBase + '/errors?' + query);
  return errors.result ? (
    <RecordsTable
      title="Crawl failure events"
      searchLabel="Search source names"
      params={params}
      update={update}
      rows={errors.result.data}
      pagination={errors.result.meta}
      columns={[
        { key: 'run', title: 'Execution', render: (row) => <RunLink id={row.crawl_run_id} /> },
        { key: 'source', title: 'Source', render: (row) => row.source_name },
        { key: 'task', title: 'Task', render: (row) => '#' + row.crawl_task_id },
        { key: 'error', title: 'Error code', render: (row) => row.error_code },
        { key: 'time', title: 'Occurred', render: (row) => date(row.occurred_at) },
      ]}
    />
  ) : (
    <LoadState {...errors} />
  );
}

function RunDetail({ id }: { id: string }) {
  const [section, setSection] = useState<'tasks' | 'errors'>('tasks');
  const run = useAdminData<Run>(apiBase + '/runs/' + id);
  const record = run.result?.data;
  const seconds =
    record?.started_at && record.completed_at
      ? Math.max(
          0,
          Math.round(
            (Date.parse(utcDate(record.completed_at)) - Date.parse(utcDate(record.started_at))) /
              1000,
          ),
        )
      : null;
  return (
    <>
      <BackLink href={uiBase}>Crawl runs</BackLink>
      <PageIntro title={'Crawl run ' + id} detail={record?.source_name} />
      {record ? (
        <>
          <Card>
            <Details
              values={[
                [
                  'Source',
                  <Link
                    key="source"
                    className="underline"
                    href={'/admin/automation/sources/' + record.source_id}
                  >
                    {record.source_name}
                  </Link>,
                ],
                ['Status', status(record.status)],
                ['Mode', record.mode],
                ['Started', date(record.started_at)],
                ['Completed', date(record.completed_at)],
                ['Duration', seconds != null && Number.isFinite(seconds) ? seconds + ' s' : '—'],
                ['Discoveries', record.items_discovered],
                ['Failure events', record.failed_requests],
              ]}
            />
          </Card>
          <div className="flex flex-wrap gap-2" aria-label="Execution records">
            <Button
              variant={section === 'tasks' ? 'primary' : 'outline'}
              aria-pressed={section === 'tasks'}
              onClick={() => setSection('tasks')}
            >
              Tasks and retries
            </Button>
            <Button
              variant={section === 'errors' ? 'primary' : 'outline'}
              aria-pressed={section === 'errors'}
              onClick={() => setSection('errors')}
            >
              Failure events
            </Button>
          </div>
          {section === 'tasks' ? <TaskList run={id} /> : <ErrorList run={id} />}
        </>
      ) : (
        <LoadState {...run} />
      )}
    </>
  );
}

export function CrawlInspector({ section, id }: { section: string; id?: string }) {
  return (
    <div className="space-y-5">
      {section === 'crawl-runs' ? (
        id ? (
          <RunDetail id={id} />
        ) : (
          <RunList />
        )
      ) : section === 'queue' ? (
        <>
          <PageIntro
            title="Processing queue"
            detail="Inspect pending, running and historical crawl tasks."
          />
          <TaskList />
        </>
      ) : (
        <>
          <PageIntro
            title="Failed tasks"
            detail="Inspect recorded crawl failures by source and execution."
          />
          <ErrorList />
        </>
      )}
    </div>
  );
}
