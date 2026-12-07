'use client';

import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { useState } from 'react';
import { Alert, Button, Card } from '@/components/ui';
import { Confirm, Details, displayDate, LoadState } from '../management-ui';
import { adminRequest, useAdminData } from '../requests';
import {
  type Revision,
  type Source,
  type SourceReview,
  type Validation,
  sourceApi,
  sourceBase,
} from './source-data';
import { labelFor, RegistryStatus, TextEntry } from './ui';

type Diagnostic = {
  status_code: number;
  content_type?: string;
  elapsed_ms: number;
  redirects: number;
  https: boolean;
};
type DiagnosticAllowed = SourceReview & { config_version?: number };

export function SourceActions({
  source,
  permissions,
  reload,
}: {
  source: Source;
  permissions: string[];
  reload: () => void;
}) {
  const router = useRouter();
  const endpoint = sourceApi + '/' + source.id;
  const [validation, setValidation] = useState<Validation>();
  const [diagnostic, setDiagnostic] = useState<Diagnostic>();
  const [busy, setBusy] = useState(false);
  const [crawlBusy, setCrawlBusy] = useState(false);
  const [crawlQueued, setCrawlQueued] = useState<number>();
  const [error, setError] = useState('');
  const [state, setState] = useState('');
  const [duplicate, setDuplicate] = useState(source.slug + '-copy');
  const can = (permission: string) => permissions.includes('sources.' + permission);
  const review = source.latest_review as DiagnosticAllowed | undefined;
  const controls = ['validate', 'test', 'pause', 'disable', 'create', 'activate'].some(can);
  if (!controls) return null;

  async function validate() {
    setBusy(true);
    setError('');
    try {
      setValidation((await adminRequest<Validation>(endpoint + '/validate', 'POST')).data);
    } catch (problem) {
      setError(problem instanceof Error ? problem.message : 'Validation failed.');
    } finally {
      setBusy(false);
    }
  }

  async function runCrawl() {
    setCrawlBusy(true);
    setCrawlQueued(undefined);
    setError('');
    try {
      const { data } = await adminRequest<{ queued: number }>(endpoint + '/crawl', 'POST');
      setCrawlQueued(data.queued);
    } catch (problem) {
      setError(problem instanceof Error ? problem.message : 'Could not queue the crawl.');
    } finally {
      setCrawlBusy(false);
    }
  }

  return (
    <Card className="space-y-4">
      <div>
        <h2 className="text-lg font-semibold">Configuration actions</h2>
      </div>
      <div className="flex flex-wrap gap-2">
        {can('activate') && source.is_enabled && source.operational_status === 'enabled' && (
          <Button pending={crawlBusy} onClick={runCrawl}>
            Run crawl now
          </Button>
        )}
        {can('validate') && (
          <Button variant="outline" pending={busy} onClick={validate}>
            Validate configuration
          </Button>
        )}
        {can('test') &&
          review?.diagnostic_access &&
          ['approved', 'approved_with_restrictions'].includes(review.status) &&
          (!review.config_version ||
            Number(review.config_version) === Number(source.config_version)) && (
            <Confirm
              label="Test connectivity"
              description="Send a limited request to the reviewed source and return response metadata."
              action={async () => {
                setDiagnostic(
                  (await adminRequest<Diagnostic>(endpoint + '/test-connectivity', 'POST')).data,
                );
              }}
            />
          )}
        {can('pause') && source.operational_status !== 'paused' && (
          <Confirm
            label="Pause source"
            description="Record a pause for future execution."
            action={async () => {
              await adminRequest(endpoint + '/pause', 'POST', {
                reason: 'Paused in the admin workspace',
              });
              setState('Source paused.');
              reload();
            }}
          />
        )}
        {can('disable') && source.operational_status !== 'disabled' && (
          <Confirm
            label="Disable source"
            description="Disable this source for future execution. Its configuration history stays available."
            destructive
            action={async () => {
              await adminRequest(endpoint + '/disable', 'POST', {
                reason: 'Disabled in the admin workspace',
              });
              setState('Source disabled.');
              reload();
            }}
          />
        )}
        {can('create') && (
          <Confirm
            label="Duplicate as draft"
            description="Create an independent draft configuration. It will require its own permission review."
            action={async () => {
              const response = await adminRequest<Source>(endpoint + '/duplicate', 'POST', {
                slug: duplicate,
              });
              router.push(sourceBase + '/' + response.data.id);
            }}
          >
            <TextEntry
              name="duplicate-slug"
              label="Draft slug"
              value={duplicate}
              onChange={setDuplicate}
              required
            />
          </Confirm>
        )}
        {can('activate') && source.workflow_status === 'ready' && (
          <Confirm
            label="Approve activation"
            description="Enable approved endpoints for scheduled crawling when the global crawler gate is enabled."
            action={async () => {
              await adminRequest(endpoint + '/activate', 'POST', {
                reason: 'Activation approved in the admin workspace',
                confirm: true,
              });
              setState('Activation approved.');
              reload();
            }}
          />
        )}
      </div>
      {crawlQueued !== undefined && (
        <Alert tone={crawlQueued > 0 ? 'success' : 'warning'}>
          {crawlQueued > 0
            ? `${crawlQueued} crawl runs queued. The worker will pick them up.`
            : 'No eligible endpoints are due. Check Crawl Runs for work already queued.'}{' '}
          <Link href="/admin/automation/crawl-runs" className="underline">
            View Crawl Runs
          </Link>
        </Alert>
      )}
      {error && <Alert tone="error">{error}</Alert>}
      {state && <Alert tone="success">{state}</Alert>}
      {validation && (
        <Alert
          tone={validation.valid ? (validation.warnings.length ? 'warning' : 'success') : 'error'}
        >
          <p className="font-semibold">
            {validation.valid ? 'Configuration is valid.' : 'Configuration needs attention.'}
          </p>
          {[...validation.errors, ...validation.warnings].map((message, index) => (
            <p key={index} className="mt-1 text-sm">
              {message}
            </p>
          ))}
        </Alert>
      )}
      {diagnostic && (
        <div className="space-y-2 border-t border-border pt-4">
          <h3 className="font-semibold">Connectivity result</h3>
          <Details
            values={[
              ['HTTP status', diagnostic.status_code],
              ['Content type', diagnostic.content_type],
              ['Response time', diagnostic.elapsed_ms + ' ms'],
              ['Redirects', diagnostic.redirects],
              ['HTTPS', diagnostic.https ? 'Yes' : 'No'],
            ]}
          />
          <p className="text-sm text-text-secondary">
            A connectivity result does not establish permission to crawl.
          </p>
        </div>
      )}
    </Card>
  );
}

function printValue(value: unknown) {
  return value == null ? '—' : JSON.stringify(value, null, 2);
}
function lookup(config: Record<string, unknown> | undefined, path: string): unknown {
  return path
    .split('.')
    .reduce<unknown>(
      (value, key) =>
        value && typeof value === 'object' ? (value as Record<string, unknown>)[key] : undefined,
      config,
    );
}

export function SourceRevisions({
  id,
  permissions,
  reload,
}: {
  id: number;
  permissions: string[];
  reload: () => void;
}) {
  const endpoint = sourceApi + '/' + id;
  const data = useAdminData<Revision[]>(endpoint + '/revisions');
  const [reason, setReason] = useState('');
  if (!data.result) return <LoadState {...data} />;
  return (
    <Card className="space-y-3">
      <h2 className="text-lg font-semibold">Configuration history</h2>
      {!data.result.data.length && (
        <p className="text-sm text-text-secondary">No revisions have been recorded.</p>
      )}
      <ul className="divide-y divide-border">
        {data.result.data.map((revision) => (
          <li key={revision.id} className="py-3">
            <details>
              <summary className="cursor-pointer rounded py-1 text-sm font-semibold">
                Version {revision.version} · {displayDate(revision.created_at)}
              </summary>
              <div className="space-y-3 py-3">
                <Details
                  values={[
                    ['Change reason', revision.reason],
                    ['Administrator', revision.actor_id ? `#${revision.actor_id}` : 'System'],
                    [
                      'Validation',
                      <RegistryStatus key="status" value={revision.validation_status} />,
                    ],
                    ['Changed fields', revision.changed_fields.map(labelFor).join(', ')],
                  ]}
                />
                <div className="grid min-w-0 gap-3 lg:grid-cols-2">
                  {[
                    ['Previous values', revision.before_config],
                    ['New values', revision.after_config],
                  ].map(([name, values]) => (
                    <div key={String(name)} className="min-w-0 rounded-lg bg-background p-3">
                      <h3 className="mb-2 text-sm font-semibold">{String(name)}</h3>
                      <pre className="max-h-72 overflow-auto text-xs">
                        {printValue(
                          Object.fromEntries(
                            revision.changed_fields.map((field) => [
                              field,
                              lookup(values as Record<string, unknown> | undefined, field) ?? null,
                            ]),
                          ),
                        )}
                      </pre>
                    </div>
                  ))}
                </div>
                {permissions.includes('sources.restore-config') && (
                  <Confirm
                    label={`Restore version ${revision.version}`}
                    description="Save the selected configuration as a new revision. Restoration does not transfer prior approval."
                    onOpen={() => setReason('')}
                    action={async () => {
                      if (!reason.trim())
                        throw new Error('Enter a reason for restoring the revision.');
                      await adminRequest(endpoint + '/restore-revision', 'POST', {
                        revision_id: revision.id,
                        reason,
                      });
                      data.reload();
                      reload();
                    }}
                  >
                    <TextEntry
                      name={`restore-reason-${revision.id}`}
                      label="Change reason"
                      value={reason}
                      onChange={setReason}
                      multiline
                      required
                    />
                  </Confirm>
                )}
              </div>
            </details>
          </li>
        ))}
      </ul>
    </Card>
  );
}
