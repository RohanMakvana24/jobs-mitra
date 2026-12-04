export const sourceBase = '/admin/automation/sources';
export const sourceApi = 'admin/sources';
export type Parser = {
  schema_version?: number;
  adapter?: string;
  listing?: {
    item_selector?: string;
    title_selector?: string;
    link_selector?: string;
    link_attribute?: string;
    date_selector?: string;
  };
  mapping?: Record<string, string>;
  pagination?: { type?: string; next_selector?: string; parameter?: string; max_pages?: number };
  documents?: { enabled?: boolean; allowed_extensions?: string[] };
};
export type Endpoint = {
  id?: number;
  name: string;
  url: string;
  endpoint_type: string;
  adapter?: string;
  content_format?: string;
  is_enabled: boolean;
  priority?: number;
  interval_minutes?: number;
  parser?: Parser;
  allowed_document_types?: string[];
  historical_archive?: { enabled: boolean; start_year?: number; end_year?: number } | null;
  metadata?: { description?: string } | null;
};
export type CrawlConfig = {
  adapter: string;
  request_method?: string;
  schedule_mode?: 'interval' | 'manual';
  interval_minutes?: number | null;
  request_timeout_seconds?: number;
  max_retries?: number;
  max_concurrency?: number;
  max_pages_per_run?: number;
  max_documents_per_run?: number;
  request_delay_ms?: number;
  allowed_domains?: string[];
  allowed_document_types?: string[];
  max_response_bytes?: number;
  max_document_bytes?: number;
  jitter_seconds?: number;
  paused_until?: string | null;
  maintenance_window?: { start: string; end: string } | null;
  parser?: Parser;
};
export type SourceReview = {
  status: string;
  ownership_verified: boolean;
  ownership_evidence?: string | null;
  robots_status: string;
  terms_status: string;
  notes?: string | null;
  diagnostic_access?: boolean;
  minimum_interval_minutes?: number;
  allowed_endpoint_ids?: number[];
  next_review_date?: string | null;
  robots_evidence?: string;
  terms_evidence?: string;
  created_at?: string;
  reviewer_id?: number;
  document_restrictions?: string | null;
};
export type Source = {
  id: number;
  name: string;
  slug: string;
  base_url: string;
  source_type: 'official' | 'unofficial';
  description?: string;
  language?: string;
  languages?: string[];
  organization_id?: number | null;
  priority?: number;
  trust_level?: string;
  is_enabled: boolean;
  verification_status?: string;
  permission_status: string;
  workflow_status: string;
  operational_status: string;
  configuration_status: string;
  config_version?: number;
  updated_at?: string;
  config?: CrawlConfig | null;
  endpoints?: Endpoint[];
  latest_review?: SourceReview | null;
  sync_state?: {
    last_success_at?: string;
    last_failure_at?: string;
    consecutive_failures?: number;
    last_connectivity_at?: string;
    last_connectivity_status?: string;
  };
  planned_next_run_at?: string | null;
  last_connectivity_checked_at?: string | null;
};
export type Adapter = {
  id: string;
  name: string;
  content_formats: string[];
  required_fields: string[];
  optional_fields: string[];
  schema_version: number;
  status: string;
  pagination_types: string[];
  requires_browser: boolean;
  resource_requirements?: string | Record<string, string | number>;
};
export type Validation = { valid: boolean; errors: string[]; warnings: string[] };
export type Revision = {
  id: number;
  version: number;
  changed_fields: string[];
  before_config?: Record<string, unknown>;
  after_config: Record<string, unknown>;
  reason?: string;
  actor_id?: number;
  created_at: string;
  validation_status?: string;
};
export type SourceMetrics = Record<
  | 'total'
  | 'official'
  | 'unofficial'
  | 'endpoints'
  | 'awaiting_review'
  | 'enabled'
  | 'disabled'
  | 'invalid'
  | 'awaiting_adapter'
  | 'connectivity_failures',
  number
>;

export const endpointTypes = [
  'latest_recruitment',
  'recruitment_advertisement',
  'upcoming_recruitment',
  'important_updates',
  'examination_calendar',
  'exam_schedule',
  'call_letter',
  'syllabus',
  'question_paper',
  'answer_key',
  'result',
  'merit_list',
  'cut_off_marks',
  'corrigendum',
  'historical_archive',
  'rss_feed',
  'sitemap',
  'public_json_api',
];
export const scheduleIntervals = [15, 30, 60, 180, 360, 720, 1440, 10080];
