import Link from 'next/link';
import {
  Activity as ActivityIcon,
  ArrowDownRight,
  ArrowRight,
  ArrowUpRight,
  BriefcaseBusiness,
  CalendarClock,
  CheckCircle2,
  CircleAlert,
  Clock3,
  Database,
  Radar,
  Users,
  Workflow,
  type LucideIcon,
} from 'lucide-react';
import { Badge, Card, type Tone } from '@/components/ui';
import { DashboardToolbar } from './dashboard-toolbar';
import {
  type Activity,
  type DashboardData,
  type HealthService,
  type Metric,
  type PipelineStage,
  type Source,
  type SourceTotals,
  formatCount,
  formatDate,
  formatTimestamp,
  humanize,
} from './dashboard-data';

const metricsIcons: Record<string, LucideIcon> = {
  'Total Recruitments': BriefcaseBusiness,
  'Active Applications': CheckCircle2,
  'Upcoming Recruitments': CalendarClock,
  'Total Students': Users,
  'Pending Verification': Clock3,
  'Active Sources': Radar,
  'Successful Crawl Runs': Workflow,
  'Failed Processing Tasks': CircleAlert,
};

function statusTone(status: string): Tone {
  const key = status.toLowerCase().replaceAll('-', '_').replaceAll(' ', '_');
  if (['healthy', 'operational', 'success', 'active', 'approved'].includes(key)) return 'success';
  if (['warning', 'degraded', 'pending'].includes(key)) return 'warning';
  if (['unavailable', 'failed', 'error'].includes(key)) return 'error';
  return 'neutral';
}

function PanelHeader({
  title,
  subtitle,
  icon: Icon,
}: {
  title: string;
  subtitle?: string;
  icon?: LucideIcon;
}) {
  return (
    <div className="flex items-start justify-between gap-3 pb-5">
      <div>
        <h2 className="text-lg leading-tight font-semibold tracking-tight">{title}</h2>
        {subtitle && <p className="mt-1 text-sm text-text-secondary">{subtitle}</p>}
      </div>
      {Icon && <Icon size={19} className="mt-0.5 shrink-0 text-text-muted" aria-hidden="true" />}
    </div>
  );
}

function QuietEmpty({ children }: { children: string }) {
  return (
    <p className="rounded-lg border border-dashed border-border bg-background px-4 py-6 text-center text-sm text-text-secondary">
      {children}
    </p>
  );
}

function Metrics({ metrics }: { metrics: Metric[] }) {
  return (
    <section
      aria-label="Key metrics"
      className="admin-metrics grid gap-3 min-[380px]:grid-cols-2 lg:gap-4 xl:grid-cols-4"
    >
      {metrics.map((metric) => {
        const Icon = metricsIcons[metric.label] ?? Database;
        const lead = metric.label === 'Total Recruitments';
        const change =
          metric.value !== null && metric.previous != null && metric.previous > 0
            ? ((metric.value - metric.previous) / metric.previous) * 100
            : null;
        const ChangeIcon = change != null && change < 0 ? ArrowDownRight : ArrowUpRight;

        return (
          <div
            key={metric.label}
            className={`relative isolate flex min-h-35 min-w-0 flex-col overflow-hidden rounded-[var(--radius-panel)] border p-4 shadow-(--shadow-panel) sm:p-5 ${
              lead
                ? 'border-transparent bg-[#121212] text-[#f6f6f4]'
                : 'border-border bg-card text-text-primary'
            }`}
          >
            {lead && (
              <span
                className="pointer-events-none absolute -end-11 -bottom-18 -z-10 size-48 rounded-full border border-white/12 shadow-[0_0_0_19px_rgb(255_255_255/.04),0_0_0_38px_rgb(255_255_255/.03)]"
                aria-hidden="true"
              />
            )}
            <div className="flex min-h-8 items-start justify-between gap-2">
              <h2
                className={`pt-0.5 text-sm leading-snug font-medium ${lead ? 'text-neutral-300' : 'text-text-secondary'}`}
              >
                {metric.label}
              </h2>
              <span
                className={`flex size-8 shrink-0 items-center justify-center rounded-lg ${
                  lead
                    ? 'bg-white/12 text-neutral-100'
                    : 'border border-border bg-surface-secondary text-primary'
                }`}
              >
                <Icon size={15} aria-hidden="true" />
              </span>
            </div>
            <p className="mt-2 text-4xl leading-none font-semibold tracking-[-0.055em] tabular-nums">
              {formatCount(metric.value)}
            </p>
            <p
              className={`mt-auto flex flex-wrap items-center gap-1.5 pt-3 text-xs ${lead ? 'text-neutral-300' : 'text-text-muted'}`}
            >
              {change !== null && change !== 0 && (
                <span
                  className={`inline-flex items-center gap-0.5 rounded-full px-2 py-0.5 font-semibold ${lead ? 'bg-white/12 text-neutral-100' : 'bg-surface-secondary text-text-secondary'}`}
                >
                  <ChangeIcon size={13} aria-hidden="true" />
                  {new Intl.NumberFormat('en-IN', {
                    maximumFractionDigits: 1,
                    signDisplay: 'exceptZero',
                  }).format(change)}
                  %
                </span>
              )}
              {metric.value == null
                ? 'Unavailable'
                : change === null
                  ? metric.scope === 'current'
                    ? 'Current total · no comparison'
                    : 'No prior comparison'
                  : change === 0
                    ? 'No change vs. prior period'
                    : 'vs. prior period'}
            </p>
          </div>
        );
      })}
    </section>
  );
}

function MonthlyChart({ rows }: { rows: DashboardData['monthly'] }) {
  const max = Math.max(0, ...rows.map((row) => row.count));
  if (!rows.length || max === 0)
    return <QuietEmpty>No recruitments were recorded in this reporting period.</QuietEmpty>;

  return (
    <figure aria-label="Monthly recruitment counts, measured in recruitments" className="min-w-0">
      <div className="max-w-full overflow-x-auto px-1 pb-2">
        <div className="flex min-w-max gap-3 sm:gap-4">
          {rows.map((row) => {
            const label = new Intl.DateTimeFormat('en-IN', {
              month: 'short',
              year: 'numeric',
              timeZone: 'Asia/Kolkata',
            }).format(new Date(row.month.slice(0, 7) + '-01'));
            return (
              <div
                key={row.month}
                tabIndex={0}
                aria-label={`${label}, ${row.count} recruitments`}
                className="group relative flex min-w-13 flex-1 basis-0 flex-col items-center rounded-lg"
              >
                <span
                  aria-hidden="true"
                  className="invisible absolute top-1 z-10 rounded-md bg-primary px-2 py-1 text-xs font-medium whitespace-nowrap text-surface shadow-(--shadow-panel) group-hover:visible group-focus-visible:visible"
                >
                  {formatCount(row.count)} {row.count === 1 ? 'recruitment' : 'recruitments'}
                </span>
                <div className="flex h-39 w-full flex-col items-center justify-end rounded-t-xl border-b border-border bg-[repeating-linear-gradient(to_top,transparent_0,transparent_calc(25%-1px),var(--color-border)_calc(25%-1px),var(--color-border)_25%)] px-2.5">
                  <div
                    className="w-full max-w-14 rounded-t-md bg-primary motion-safe:transition-opacity group-hover:opacity-80 group-focus-visible:opacity-80"
                    style={{ height: `${(row.count / max) * 100}%` }}
                  />
                </div>
                <span className="mt-2 text-center text-[11px] font-semibold text-text-secondary">
                  {label}
                </span>
                <span className="mt-0.5 text-center text-xs text-text-muted tabular-nums">
                  {formatCount(row.count)}
                </span>
              </div>
            );
          })}
        </div>
      </div>
      <figcaption className="mt-2 flex items-center gap-1.5 text-xs text-text-muted">
        <span className="size-2.5 rounded-xs bg-primary" aria-hidden="true" />
        Recruitments by month
      </figcaption>
    </figure>
  );
}

function CountBreakdown({
  values,
  empty,
}: {
  values: { name: string; count: number }[];
  empty: string;
}) {
  const max = Math.max(1, ...values.map((item) => item.count));
  if (!values.length) return <QuietEmpty>{empty}</QuietEmpty>;

  return (
    <ul className="grid gap-4">
      {values.map((item) => (
        <li key={item.name}>
          <div className="mb-1.5 flex items-start justify-between gap-2 text-sm">
            <span className="break-words text-text-secondary capitalize">{item.name}</span>
            <span className="font-semibold tabular-nums">{formatCount(item.count)}</span>
          </div>
          <div
            aria-hidden="true"
            className="h-1.5 overflow-hidden rounded-full bg-surface-secondary"
          >
            <div
              className="h-full rounded-full bg-primary"
              style={{ width: `${(item.count / max) * 100}%` }}
            />
          </div>
        </li>
      ))}
    </ul>
  );
}

export function ActivityFeed({
  records,
  overview = false,
  audit = false,
}: {
  records: Activity[];
  overview?: boolean;
  audit?: boolean;
}) {
  const items = overview ? records.slice(0, 5) : records;
  return (
    <Card className="min-w-0">
      <PanelHeader title={overview ? 'Recent activity' : 'Activity feed'} icon={ActivityIcon} />
      {items.length ? (
        <ul className="divide-y divide-border">
          {items.map((item) => {
            const failed = item.action.includes('fail');
            const label = humanize(item.action);
            return (
              <li key={item.id} className="flex items-center gap-3 py-3 first:pt-0">
                <span
                  className={`flex size-8 shrink-0 items-center justify-center rounded-lg ${failed ? 'bg-error-surface text-error' : 'bg-surface-secondary text-text-secondary'}`}
                >
                  {failed ? (
                    <CircleAlert size={15} aria-hidden="true" />
                  ) : (
                    <ActivityIcon size={15} aria-hidden="true" />
                  )}
                </span>
                <div className="min-w-0 flex-1">
                  {audit ? (
                    <Link
                      href={`/admin/system/audit-logs?id=${item.id}`}
                      className="block break-words text-sm font-medium capitalize hover:underline"
                    >
                      {label}
                    </Link>
                  ) : (
                    <p className="break-words text-sm font-medium capitalize">{label}</p>
                  )}
                  <p className="break-words text-xs text-text-muted">
                    {item.actor || 'System'} <span aria-hidden="true">·</span>{' '}
                    {formatTimestamp(item.created_at)} IST
                  </p>
                </div>
                {!overview && (
                  <span className="hidden text-xs text-text-muted capitalize sm:inline">
                    {humanize(item.entity_type)} {item.entity_id ? `#${item.entity_id}` : ''}
                  </span>
                )}
              </li>
            );
          })}
        </ul>
      ) : (
        <QuietEmpty>New administrative events will appear here when recorded.</QuietEmpty>
      )}
      {overview && (
        <Link
          href="/admin/activity"
          className="mt-3 inline-flex min-h-10 items-center gap-2 text-sm font-semibold hover:underline"
        >
          View activity center <ArrowRight size={15} aria-hidden="true" />
        </Link>
      )}
    </Card>
  );
}

export function AutomationPanel({ stages }: { stages: PipelineStage[] }) {
  if (!stages.length) return <QuietEmpty>No pipeline stages have been configured.</QuietEmpty>;

  return (
    <Card className="min-w-0">
      <PanelHeader
        title="Automation pipeline"
        subtitle="Processing stages and the latest recorded activity"
        icon={Workflow}
      />
      <div
        className="max-w-full overflow-x-auto"
        tabIndex={0}
        role="region"
        aria-label="Automation stage details"
      >
        <table className="w-full min-w-[670px] border-collapse text-start text-sm">
          <thead className="border-y border-border bg-background text-xs text-text-secondary">
            <tr>
              {[
                'Stage',
                'Status',
                'Pending',
                'Processing',
                'Successful',
                'Failed',
                'Last activity',
              ].map((label) => (
                <th key={label} scope="col" className="px-3 py-2.5 text-start font-semibold">
                  {label}
                </th>
              ))}
            </tr>
          </thead>
          <tbody className="divide-y divide-border">
            {stages.map((stage) => (
              <tr key={stage.stage} className="hover:bg-background">
                <th scope="row" className="px-3 py-2.5 text-start font-medium">
                  {stage.stage}
                </th>
                <td className="px-3 py-2.5 capitalize">
                  <Badge tone={statusTone(stage.status)}>{humanize(stage.status)}</Badge>
                </td>
                {[stage.pending, stage.processing, stage.successful, stage.failed].map(
                  (count, index) => (
                    <td key={index} className="px-3 py-2.5 text-text-secondary tabular-nums">
                      {formatCount(count)}
                    </td>
                  ),
                )}
                <td className="px-3 py-2.5 text-text-secondary">
                  {formatTimestamp(stage.last_activity_at)}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Card>
  );
}

export function SourcesPanel({ sources, totals }: { sources: Source[]; totals: SourceTotals }) {
  return (
    <Card className="min-w-0">
      <PanelHeader
        title="Source monitoring"
        subtitle="Configuration and recorded sync health"
        icon={Radar}
      />
      {sources.length ? (
        <>
          <dl className="mb-4 grid grid-cols-2 gap-2 sm:grid-cols-3 2xl:grid-cols-5">
            {[
              ['Official', totals.official],
              ['Unofficial', totals.unofficial],
              ['Enabled', totals.enabled],
              ['Disabled', totals.disabled],
              ['Awaiting review', totals.awaiting_review],
            ].map(([label, count]) => (
              <div key={label} className="rounded-lg bg-background px-3 py-2">
                <dt className="text-xs text-text-secondary">{label}</dt>
                <dd className="mt-0.5 text-lg font-semibold tabular-nums">{count}</dd>
              </div>
            ))}
          </dl>
          <ul className="divide-y divide-border">
            {sources.slice(0, 6).map((source) => (
              <li key={source.id} className="py-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <p className="break-all text-sm font-semibold">{source.name}</p>
                  <span className="capitalize">
                    <Badge tone={statusTone(source.health)}>{humanize(source.health)}</Badge>
                  </span>
                </div>
                <p className="mt-1 text-xs text-text-muted">
                  {humanize(source.kind)} · review {humanize(source.review)} ·{' '}
                  {formatCount(source.consecutive_failures)} consecutive failures
                </p>
                <p className="mt-1 text-xs text-text-muted">
                  Last sync {formatTimestamp(source.last_success_at)} · Next sync{' '}
                  {formatTimestamp(source.next_sync_at)}
                </p>
              </li>
            ))}
          </ul>
        </>
      ) : (
        <QuietEmpty>No source records are available.</QuietEmpty>
      )}
    </Card>
  );
}

export function SystemHealth({ services }: { services: HealthService[] }) {
  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-3xl font-semibold tracking-tight">System Health</h1>
        <p className="mt-2 text-sm text-text-secondary">
          Availability of connected JobsMitra services.
        </p>
      </div>
      <Card>
        <PanelHeader
          title="Service checks"
          subtitle="Measurements reflect the most recent check. Times are shown in IST."
          icon={ActivityIcon}
        />
        {services.length ? (
          <ul className="divide-y divide-border">
            {services.map((service) => (
              <li
                key={service.name}
                className="grid min-w-0 gap-2 py-4 first:pt-0 sm:grid-cols-[minmax(8rem,1fr)_minmax(8rem,1fr)_minmax(10rem,1fr)] sm:items-center"
              >
                <div>
                  <p className="font-semibold">{service.name}</p>
                  {service.version && (
                    <p className="text-xs text-text-muted">Version {service.version}</p>
                  )}
                </div>
                <div className="capitalize">
                  <Badge tone={statusTone(service.status)}>{humanize(service.status)}</Badge>
                </div>
                <div className="text-xs text-text-secondary">
                  <p>Checked {formatTimestamp(service.checked_at)}</p>
                  <p>
                    {service.response_ms == null
                      ? 'Latency unavailable'
                      : `${service.response_ms} ms`}
                  </p>
                </div>
                {service.error_summary && (
                  <p className="text-sm text-text-secondary sm:col-span-3">
                    {service.error_summary}
                  </p>
                )}
              </li>
            ))}
          </ul>
        ) : (
          <QuietEmpty>No service checks are available.</QuietEmpty>
        )}
      </Card>
    </div>
  );
}

export function Overview({
  data,
  name,
  range,
  permissions,
}: {
  data: DashboardData;
  name: string;
  range: string;
  permissions: string[];
}) {
  return (
    <div className="space-y-7">
      <div className="flex min-w-0 flex-col justify-between gap-5 border-b border-border pb-5 lg:flex-row lg:items-end">
        <div>
          <p className="mb-2 flex items-center gap-2 text-xs font-medium text-text-muted">
            <CalendarClock size={15} aria-hidden="true" /> {formatDate(new Date())} · IST
          </p>
          <h1 className="text-4xl leading-none font-semibold tracking-[-0.06em] sm:text-5xl">
            Overview
          </h1>
          <p className="mt-2 text-sm text-text-secondary">
            Welcome, <span className="font-semibold text-primary">{name}</span>.
          </p>
        </div>
        <DashboardToolbar
          key={[range, data.from, data.to].join(':')}
          range={range}
          from={data.from}
          to={data.to}
          checkedAt={data.checked_at}
        />
      </div>

      <Metrics metrics={data.metrics} />

      <section aria-labelledby="recruitment-report-title" className="space-y-3">
        <div className="flex flex-wrap items-baseline justify-between gap-1">
          <h2 id="recruitment-report-title" className="text-xl font-semibold tracking-tight">
            Recruitment analytics
          </h2>
          <p className="text-xs text-text-muted">
            {formatDate(data.from)} – {formatDate(data.to)}
          </p>
        </div>
        <div className="grid min-w-0 gap-4 xl:grid-cols-[minmax(0,1.45fr)_minmax(0,1fr)]">
          <Card className="admin-volume min-w-0">
            <PanelHeader
              title="Recruitment volume"
              subtitle="Monthly distribution over the selected period"
              icon={CalendarClock}
            />
            <MonthlyChart rows={data.monthly} />
            <div className="mt-5 flex flex-wrap items-baseline gap-x-3 gap-y-1 border-t border-border pt-4">
              <p className="text-2xl font-semibold tabular-nums">
                {formatCount(data.vacancies.known_total)}
              </p>
              <div className="text-sm">
                <p className="font-medium">Advertised vacancies with known counts</p>
                <p className="text-xs text-text-muted">
                  {formatCount(data.vacancies.unknown_recruitments)} recruitments have an unknown
                  vacancy count
                </p>
              </div>
            </div>
          </Card>
          <Card className="min-w-0">
            <PanelHeader
              title="Status breakdown"
              subtitle="Recruitments grouped by their latest status"
              icon={BriefcaseBusiness}
            />
            <CountBreakdown
              values={data.statuses.map(({ status, count }) => ({ name: humanize(status), count }))}
              empty="No recruitment status records for this period."
            />
          </Card>
          <Card className="min-w-0">
            <PanelHeader title="Departments" />
            <CountBreakdown
              values={data.departments}
              empty="No departments are linked to recruitments in this period."
            />
          </Card>
          <Card className="min-w-0">
            <PanelHeader title="Recruitment years" />
            <CountBreakdown
              values={data.years.map(({ year, count }) => ({ name: String(year), count }))}
              empty="No recruitment years to report in this period."
            />
          </Card>
        </div>
      </section>

      <div className="grid min-w-0 gap-4 xl:grid-cols-[minmax(0,1.45fr)_minmax(0,1fr)]">
        <SourcesPanel sources={data.sources} totals={data.source_totals} />
        <ActivityFeed
          records={data.activity}
          overview
          audit={permissions.includes('admin.audit')}
        />
      </div>
      <AutomationPanel stages={data.pipeline} />
    </div>
  );
}
