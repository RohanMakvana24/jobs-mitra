'use client';

import { Field, Input } from '@/components/ui';
import type { Adapter, CrawlConfig, Endpoint, Parser } from './source-data';
import { endpointTypes, scheduleIntervals } from './source-data';
import { labelFor, RegistryStatus, TextEntry } from './ui';

const opts = (values: string[]) => values.map((value) => [value, labelFor(value)] as const);
const fieldNames: Record<string, string> = {
  'listing.item_selector': 'Item CSS selector',
  'listing.title_selector': 'Title CSS selector',
  'listing.link_selector': 'Link CSS selector',
  'listing.link_attribute': 'Link attribute',
  'listing.date_selector': 'Date CSS selector',
  'mapping.adapter_key': 'Registered adapter identifier',
  'mapping.items': 'Items field path',
  'mapping.title': 'Title field path',
  'mapping.url': 'URL field path',
  'mapping.date': 'Date field path',
};
const encodeList = (text: string) => text.split(/[\s,]+/).filter(Boolean);

export function ScalarField({
  id,
  name,
  value,
  change,
  min,
  max,
}: {
  id: string;
  name: string;
  value?: number | null;
  change: (value?: number) => void;
  min: number;
  max: number;
}) {
  return (
    <TextEntry
      name={id}
      label={name}
      value={value == null ? '' : String(value)}
      onChange={(value) => change(value === '' ? undefined : Number(value))}
      type="number"
      min={min}
      max={max}
    />
  );
}

export function ListField({
  id,
  label,
  values,
  change,
  hint,
}: {
  id: string;
  label: string;
  values?: string[];
  change: (value: string[]) => void;
  hint?: string;
}) {
  return (
    <Field id={id} label={label} hint={hint}>
      <Input
        id={id}
        type="text"
        className="text-sm"
        defaultValue={values?.join(', ')}
        onChange={(event) => change(encodeList(event.target.value))}
        aria-describedby={hint ? id + '-hint' : undefined}
      />
    </Field>
  );
}

export function ParserFields({
  id,
  adapter,
  value,
  change,
}: {
  id: string;
  adapter?: Adapter;
  value?: Parser;
  change: (value: Parser) => void;
}) {
  if (!adapter)
    return (
      <p className="text-sm text-text-secondary">
        Choose an adapter to view its configuration fields.
      </p>
    );
  const parser = value ?? {};
  const patch = (data: Partial<Parser>) =>
    change({ ...parser, adapter: adapter.id, schema_version: adapter.schema_version, ...data });
  const pagination = parser.pagination ?? {};
  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center gap-2 text-sm text-text-secondary">
        <RegistryStatus value={adapter.status} /> Schema version {adapter.schema_version} ·{' '}
        {adapter.content_formats.join(', ')}
      </div>
      <div className="grid items-start gap-4 sm:grid-cols-2">
        {[...adapter.required_fields, ...adapter.optional_fields].map((field) => {
          const [section, key] = field.split('.') as ['listing' | 'mapping', string];
          const current = parser[section] as Record<string, string> | undefined;
          return (
            <TextEntry
              key={field}
              name={id + '-' + field}
              label={fieldNames[field] ?? labelFor(key)}
              value={current?.[key] ?? ''}
              onChange={(text) => {
                const next = { ...current };
                if (text) next[key] = text;
                else delete next[key];
                patch({ [section]: next });
              }}
            />
          );
        })}
        <TextEntry
          name={id + '-pagination'}
          label="Pagination"
          value={pagination.type ?? 'none'}
          options={opts(adapter.pagination_types)}
          onChange={(type) => patch({ pagination: { type: type || 'none' } })}
        />
        {pagination.type === 'next_link' && (
          <TextEntry
            name={id + '-next'}
            label="Next-link CSS selector"
            value={pagination.next_selector ?? ''}
            onChange={(next_selector) => patch({ pagination: { ...pagination, next_selector } })}
          />
        )}
        {pagination.type === 'page_parameter' && (
          <TextEntry
            name={id + '-parameter'}
            label="Page query parameter"
            value={pagination.parameter ?? ''}
            onChange={(parameter) => patch({ pagination: { ...pagination, parameter } })}
          />
        )}
        {pagination.type && pagination.type !== 'none' && (
          <ScalarField
            id={id + '-page-limit'}
            name="Pagination page limit"
            min={1}
            max={100}
            value={pagination.max_pages}
            change={(max_pages) => patch({ pagination: { ...pagination, max_pages } })}
          />
        )}
      </div>
    </div>
  );
}

export function EndpointFields({
  id,
  endpoint,
  change,
  adapters,
}: {
  id: string;
  endpoint: Endpoint;
  change: (value: Endpoint) => void;
  adapters: Adapter[];
}) {
  const adapter = adapters.find((item) => item.id === endpoint.adapter);
  return (
    <div className="space-y-5">
      <div className="grid items-start gap-4 sm:grid-cols-2">
        <TextEntry
          name={id + '-name'}
          label="Endpoint name"
          value={endpoint.name}
          onChange={(name) => change({ ...endpoint, name })}
          required
        />
        <TextEntry
          name={id + '-url'}
          label="Endpoint URL"
          type="url"
          value={endpoint.url}
          onChange={(url) => change({ ...endpoint, url })}
          required
        />
        <TextEntry
          name={id + '-type'}
          label="Endpoint type"
          value={endpoint.endpoint_type}
          onChange={(endpoint_type) => change({ ...endpoint, endpoint_type })}
          options={opts(endpointTypes)}
          required
        />
        <TextEntry
          name={id + '-adapter'}
          label="Endpoint adapter"
          options={adapters.map((item) => [item.id, item.name])}
          value={endpoint.adapter ?? ''}
          onChange={(adapter) =>
            change({
              ...endpoint,
              adapter: adapter || undefined,
              parser: undefined,
              content_format: undefined,
            })
          }
        />
        <TextEntry
          name={id + '-format'}
          label="Expected content format"
          value={endpoint.content_format ?? ''}
          onChange={(content_format) =>
            change({ ...endpoint, content_format: content_format || undefined })
          }
          options={opts(adapter?.content_formats ?? ['html', 'json', 'xml', 'rss', 'pdf'])}
        />
        <ScalarField
          id={id + '-priority'}
          name="Endpoint priority"
          min={0}
          max={1000}
          value={endpoint.priority}
          change={(priority) => change({ ...endpoint, priority })}
        />
        <ScalarField
          id={id + '-interval'}
          name="Endpoint interval override (minutes)"
          min={15}
          max={10080}
          value={endpoint.interval_minutes}
          change={(interval_minutes) => change({ ...endpoint, interval_minutes })}
        />
        <label className="flex min-h-11 items-center gap-2 text-sm font-semibold">
          <input
            type="checkbox"
            checked={endpoint.is_enabled}
            onChange={(event) => change({ ...endpoint, is_enabled: event.target.checked })}
          />
          Mark endpoint enabled in configuration
        </label>
        <ListField
          id={id + '-documents'}
          label="Allowed document types"
          values={endpoint.allowed_document_types ?? undefined}
          change={(allowed_document_types) => change({ ...endpoint, allowed_document_types })}
        />
        <TextEntry
          name={id + '-description'}
          label="Endpoint notes"
          value={endpoint.metadata?.description ?? ''}
          onChange={(description) =>
            change({ ...endpoint, metadata: description ? { description } : null })
          }
          multiline
        />
        <label className="flex min-h-11 items-center gap-2 text-sm font-semibold">
          <input
            type="checkbox"
            checked={endpoint.historical_archive?.enabled ?? false}
            onChange={(event) =>
              change({
                ...endpoint,
                historical_archive: {
                  ...endpoint.historical_archive,
                  enabled: event.target.checked,
                },
              })
            }
          />
          Configure historical archive
        </label>
        {endpoint.historical_archive?.enabled && (
          <>
            <ScalarField
              id={id + '-archive-from'}
              name="Archive start year"
              min={1900}
              max={2100}
              value={endpoint.historical_archive.start_year}
              change={(start_year) =>
                change({
                  ...endpoint,
                  historical_archive: { ...endpoint.historical_archive, enabled: true, start_year },
                })
              }
            />
            <ScalarField
              id={id + '-archive-to'}
              name="Archive end year"
              min={1900}
              max={2100}
              value={endpoint.historical_archive.end_year}
              change={(end_year) =>
                change({
                  ...endpoint,
                  historical_archive: { ...endpoint.historical_archive, enabled: true, end_year },
                })
              }
            />
          </>
        )}
      </div>
      {adapter && (
        <ParserFields
          id={id + '-parser'}
          adapter={adapter}
          value={endpoint.parser}
          change={(parser) => change({ ...endpoint, parser })}
        />
      )}
    </div>
  );
}

type ConfigBound = { key: keyof CrawlConfig; label: string; min: number; max: number };
const scheduleFields: ConfigBound[] = [
  { key: 'request_delay_ms', label: 'Request delay (milliseconds)', min: 250, max: 120000 },
  { key: 'jitter_seconds', label: 'Jitter (seconds)', min: 0, max: 900 },
  { key: 'max_pages_per_run', label: 'Maximum pages per run', min: 1, max: 30 },
  { key: 'max_documents_per_run', label: 'Maximum documents per run', min: 0, max: 50 },
  { key: 'max_retries', label: 'Maximum retries', min: 0, max: 5 },
  { key: 'max_concurrency', label: 'Maximum concurrent requests', min: 1, max: 3 },
  { key: 'request_timeout_seconds', label: 'Request timeout (seconds)', min: 1, max: 30 },
  { key: 'max_response_bytes', label: 'Maximum response size (bytes)', min: 1024, max: 5242880 },
  { key: 'max_document_bytes', label: 'Maximum document size (bytes)', min: 1024, max: 20971520 },
];
const intervalNames = [
  'Every 15 minutes',
  'Every 30 minutes',
  'Hourly',
  'Every 3 hours',
  'Every 6 hours',
  'Every 12 hours',
  'Daily',
  'Weekly',
];
export function ScheduleFields({
  config,
  change,
}: {
  config: CrawlConfig;
  change: (value: CrawlConfig) => void;
}) {
  const interval = config.interval_minutes || 0;
  const mode =
    config.schedule_mode === 'manual' || interval === 0
      ? 'manual'
      : scheduleIntervals.includes(interval)
        ? String(interval)
        : 'custom';
  return (
    <div className="grid items-start gap-4 sm:grid-cols-2">
      <TextEntry
        name="schedule-mode"
        label="Schedule"
        value={mode}
        options={[
          ['manual', 'Manual only'],
          ...scheduleIntervals.map((item, index) => [String(item), intervalNames[index]] as const),
          ['custom', 'Custom interval'],
        ]}
        onChange={(value) =>
          change({
            ...config,
            schedule_mode: value === 'manual' || !value ? 'manual' : 'interval',
            interval_minutes:
              value === 'manual' || !value
                ? interval || 1440
                : value === 'custom'
                  ? 45
                  : Number(value),
          })
        }
      />
      {mode === 'custom' && (
        <ScalarField
          id="schedule-custom"
          name="Custom interval (minutes)"
          value={interval}
          min={15}
          max={10080}
          change={(interval_minutes) => change({ ...config, interval_minutes })}
        />
      )}
      <TextEntry
        name="schedule-method"
        label="Request method"
        value={config.request_method ?? 'GET'}
        options={[
          ['GET', 'GET'],
          ['HEAD', 'HEAD'],
        ]}
        onChange={(request_method) =>
          change({ ...config, request_method: request_method || 'GET' })
        }
      />
      {scheduleFields.map(({ key, label, min, max }) => (
        <ScalarField
          key={key}
          id={'schedule-' + key}
          name={label}
          value={config[key] as number | undefined}
          min={min}
          max={max}
          change={(value) => change({ ...config, [key]: value })}
        />
      ))}
      <TextEntry
        name="schedule-pause"
        label="Paused until (IST)"
        type="datetime-local"
        value={toIstInput(config.paused_until)}
        onChange={(value) =>
          change({
            ...config,
            paused_until: value
              ? new Date(value + ':00+05:30').toISOString().replace('.000Z', 'Z')
              : null,
          })
        }
      />
      <TextEntry
        name="schedule-window-start"
        label="Maintenance begins (IST)"
        type="time"
        value={config.maintenance_window?.start ?? ''}
        onChange={(start) =>
          change({
            ...config,
            maintenance_window: start
              ? { start, end: config.maintenance_window?.end ?? '00:00' }
              : null,
          })
        }
      />
      <TextEntry
        name="schedule-window-end"
        label="Maintenance ends (IST)"
        type="time"
        value={config.maintenance_window?.end ?? ''}
        onChange={(end) =>
          change({
            ...config,
            maintenance_window: end
              ? { start: config.maintenance_window?.start ?? '00:00', end }
              : null,
          })
        }
      />
      <ListField
        id="schedule-domains"
        label="Allowed domains"
        hint="Enter comma-separated hostnames, without schemes or paths."
        values={config.allowed_domains}
        change={(allowed_domains) => change({ ...config, allowed_domains })}
      />
      <ListField
        id="schedule-documents"
        label="Allowed document types"
        hint="Enter comma-separated extensions such as pdf."
        values={config.allowed_document_types}
        change={(allowed_document_types) => change({ ...config, allowed_document_types })}
      />
    </div>
  );
}

function toIstInput(value?: string | null) {
  if (!value) return '';
  const parsed = new Date(value.includes('T') ? value : value.replace(' ', 'T') + 'Z');
  return Number.isNaN(parsed.getTime())
    ? ''
    : new Date(parsed.getTime() + 330 * 60_000).toISOString().slice(0, 16);
}
