export type Metric = {
  label: string;
  value: number | null;
  previous: number | null;
  scope: 'period' | 'current';
};
export type Activity = {
  id: number;
  action: string;
  actor: string | null;
  entity_type: string | null;
  entity_id: number | null;
  created_at: string;
};
export type Source = {
  id: number;
  name: string;
  kind: string;
  enabled: boolean;
  review: string;
  last_success_at: string | null;
  consecutive_failures: number | null;
  next_sync_at: string | null;
  health: string;
};
export type PipelineStage = {
  stage: string;
  pending: number | null;
  processing: number | null;
  successful: number | null;
  failed: number | null;
  last_activity_at: string | null;
  status: string;
};
export type SourceTotals = {
  official: number;
  unofficial: number;
  enabled: number;
  disabled: number;
  awaiting_review: number;
};
export type DashboardData = {
  metrics: Metric[];
  monthly: { month: string; count: number }[];
  statuses: { status: string; count: number }[];
  departments: { name: string; count: number }[];
  years: { year: number; count: number }[];
  vacancies: { known_total: number | null; unknown_recruitments: number };
  sources: Source[];
  source_totals: SourceTotals;
  pipeline: PipelineStage[];
  activity: Activity[];
  from: string;
  to: string;
  checked_at: string;
};
export type HealthService = {
  name: string;
  status: string;
  checked_at: string | null;
  response_ms: number | null;
  version?: string | null;
  error_summary?: string | null;
};

const numberFormat = new Intl.NumberFormat('en-IN');
const indiaTime = new Intl.DateTimeFormat('en-IN', {
  dateStyle: 'medium',
  timeStyle: 'short',
  timeZone: 'Asia/Kolkata',
});
const indiaDate = new Intl.DateTimeFormat('en-IN', { dateStyle: 'long', timeZone: 'Asia/Kolkata' });

export function formatCount(value: number | null | undefined) {
  return value == null ? '—' : numberFormat.format(value);
}

export function formatTimestamp(value: string | null | undefined) {
  if (!value) return '—';
  const date = new Date(value.includes('T') ? value : value.replace(' ', 'T') + 'Z');
  return Number.isNaN(date.valueOf()) ? '—' : indiaTime.format(date);
}

export function formatDate(value: string | Date) {
  const date = new Date(value);
  return Number.isNaN(date.valueOf()) ? '—' : indiaDate.format(date);
}

export function humanize(value: string | null | undefined) {
  return value ? value.replace(/[._-]+/g, ' ') : '—';
}
