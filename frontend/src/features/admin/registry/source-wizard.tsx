'use client';

import { useRouter } from 'next/navigation';
import { Check, ChevronLeft, ChevronRight, ClipboardCheck } from 'lucide-react';
import { useEffect, useRef, useState, type SubmitEvent } from 'react';
import { Alert, Button, Card } from '@/components/ui';
import { BackLink, Details, LoadState, PageIntro } from '../management-ui';
import { adminRequest, useAdminData } from '../requests';
import { RegistryLookup } from './lookup';
import {
  type Adapter,
  type CrawlConfig,
  type Endpoint,
  type Source,
  type Validation,
  sourceApi,
  sourceBase,
} from './source-data';
import {
  EndpointFields,
  ListField,
  ParserFields,
  ScalarField,
  ScheduleFields,
} from './source-fields';
import { ExternalAddress, labelFor, TextEntry, useUnsavedRegistryChanges } from './ui';

const steps = ['Information', 'Endpoint', 'Parser', 'Schedule', 'Permission review', 'Validation'];
const initialEndpoint: Endpoint = {
  name: '',
  url: '',
  endpoint_type: 'latest_recruitment',
  content_format: 'html',
  is_enabled: false,
};
type Draft = Pick<
  Source,
  | 'name'
  | 'slug'
  | 'base_url'
  | 'source_type'
  | 'organization_id'
  | 'description'
  | 'language'
  | 'languages'
  | 'priority'
  | 'trust_level'
>;
const initialDraft: Draft = {
  name: '',
  slug: '',
  base_url: '',
  source_type: 'official',
  language: 'en',
  priority: 100,
};
const initialConfig: CrawlConfig = {
  adapter: 'html_listing',
  request_method: 'GET',
  interval_minutes: 1440,
  request_delay_ms: 1000,
  max_concurrency: 1,
  max_pages_per_run: 5,
  max_retries: 2,
};

export function SourceWizard({
  source,
  permissions,
  initialType = 'official',
}: {
  source?: Source;
  permissions: string[];
  initialType?: Source['source_type'];
}) {
  const router = useRouter();
  const [step, setStep] = useState(0);
  const [draft, setDraft] = useState<Draft>(() => {
    if (!source) return { ...initialDraft, source_type: initialType };
    const {
      name,
      slug,
      base_url,
      source_type,
      organization_id,
      description,
      language,
      languages,
      priority,
      trust_level,
    } = source;
    return {
      name,
      slug,
      base_url,
      source_type,
      organization_id,
      description,
      language,
      languages,
      priority,
      trust_level: trust_level === 'verified_discovery' ? undefined : trust_level,
    };
  });
  const [config, setConfig] = useState<CrawlConfig>(() => {
    if (!source?.config) return initialConfig;
    const { paused_until, ...rest } = source.config;
    return {
      ...rest,
      paused_until:
        paused_until && !paused_until.includes('T')
          ? paused_until.replace(' ', 'T') + 'Z'
          : paused_until,
    };
  });
  const [endpoint, setEndpoint] = useState<Endpoint>(initialEndpoint);
  const [dirty, setDirty] = useState(false);
  const [busy, setBusy] = useState<'validate' | 'save' | null>(null);
  const [error, setError] = useState('');
  const [validation, setValidation] = useState<Validation>();
  const [reason, setReason] = useState('');
  const header = useRef<HTMLHeadingElement>(null);
  const definitions = useAdminData<Adapter[]>('admin/source-adapters');
  const adapters = definitions.result?.data ?? [];
  const adapter = adapters.find((entry) => entry.id === config.adapter);
  const configure = permissions.includes('sources.configure');
  const activeSteps = source
    ? [0, ...(configure ? [2, 3] : []), 4, 5]
    : [0, ...(configure ? [1, 2, 3] : []), 4, 5];
  const next = activeSteps[activeSteps.indexOf(step) + 1];
  const previous = activeSteps[activeSteps.indexOf(step) - 1];
  useUnsavedRegistryChanges(dirty);
  useEffect(() => {
    if (step > 0) header.current?.focus();
  }, [step]);

  const changed = () => {
    setDirty(true);
    setValidation(undefined);
  };
  const changeDraft = (data: Partial<Draft>) => {
    setDraft((current) => ({ ...current, ...data }));
    changed();
  };
  const changeConfig = (data: CrawlConfig) => {
    setConfig(data);
    changed();
  };
  const changeEndpoint = (data: Endpoint) => {
    setEndpoint(data);
    changed();
  };
  const payload = {
    ...draft,
    ...(configure ? { config } : {}),
    ...(!source && configure && endpoint.url ? { endpoints: [endpoint] } : {}),
    ...(source && reason ? { reason } : {}),
  };

  async function submit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    setError('');
    if (step === 0 && !/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(draft.slug)) {
      setError('Use lowercase letters, numbers and hyphens for the slug.');
      return;
    }
    if (next !== undefined) {
      if (step === 0 && configure && !config.allowed_domains?.length) {
        try {
          changeConfig({ ...config, allowed_domains: [new URL(draft.base_url).hostname] });
        } catch {
          setError('Enter a complete website URL.');
          return;
        }
      }
      setStep(next);
      return;
    }
    setBusy('save');
    try {
      const response = await adminRequest<Source>(
        sourceApi + (source ? '/' + source.id : ''),
        source ? 'PUT' : 'POST',
        payload,
      );
      setDirty(false);
      router.push(sourceBase + '/' + response.data.id);
    } catch (problem) {
      setError(problem instanceof Error ? problem.message : 'The source could not be saved.');
    } finally {
      setBusy(null);
    }
  }

  async function validate() {
    setBusy('validate');
    setError('');
    setValidation(undefined);
    try {
      const response = await adminRequest<Validation>(
        sourceApi + (source ? '/' + source.id + '/validate-draft' : '/validate'),
        'POST',
        payload,
      );
      setValidation(response.data);
    } catch (problem) {
      setError(problem instanceof Error ? problem.message : 'Validation could not run.');
    } finally {
      setBusy(null);
    }
  }

  return (
    <div className="space-y-5">
      <BackLink href={source ? sourceBase + '/' + source.id : sourceBase}>Source registry</BackLink>
      <PageIntro
        title={source ? 'Edit source' : 'New source'}
        detail={
          source ? source.name : 'Build a source configuration and save it as a draft for review.'
        }
      />
      <div className="grid min-w-0 max-w-6xl gap-4 xl:grid-cols-[13rem_minmax(0,1fr)]">
        <Card className="min-w-0 self-start p-3!">
          <ol
            aria-label="Source configuration steps"
            className="flex flex-wrap gap-1 xl:block xl:space-y-1"
          >
            {activeSteps.map((index, position) => (
              <li
                key={index}
                aria-current={index === step ? 'step' : undefined}
                className={`flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-sm xl:min-h-10 ${index === step ? 'bg-surface-secondary font-semibold text-primary' : 'text-text-secondary'}`}
              >
                <span
                  className={`flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold ${index === step ? 'bg-primary text-surface' : 'bg-background'}`}
                >
                  {index < step ? <Check size={14} aria-label="Completed" /> : position + 1}
                </span>
                <span>{steps[index]}</span>
              </li>
            ))}
          </ol>
        </Card>
        <Card className="min-w-0">
          <h2 ref={header} tabIndex={-1} className="mb-5 text-xl font-semibold tracking-tight">
            {steps[step]}
          </h2>
          <form onSubmit={submit} className="space-y-5">
            {step === 0 && (
              <div className="grid items-start gap-4 sm:grid-cols-2">
                <TextEntry
                  name="source-name"
                  label="Source name"
                  value={draft.name}
                  onChange={(name) => changeDraft({ name })}
                  required
                />
                <TextEntry
                  name="source-slug"
                  label="Unique slug"
                  value={draft.slug}
                  onChange={(slug) => changeDraft({ slug })}
                  required
                />
                <TextEntry
                  name="source-url"
                  label="Website URL"
                  type="url"
                  value={draft.base_url}
                  onChange={(base_url) => changeDraft({ base_url })}
                  required
                />
                <TextEntry
                  name="source-type"
                  label="Source type"
                  value={draft.source_type}
                  options={[
                    ['official', 'Official'],
                    ['unofficial', 'Unofficial'],
                  ]}
                  onChange={(value) =>
                    changeDraft({ source_type: value === 'unofficial' ? 'unofficial' : 'official' })
                  }
                  required
                />
                {permissions.includes('master-data.view') && (
                  <RegistryLookup
                    name="source-organization"
                    label="Associated organization"
                    related="organizations"
                    selected={draft.organization_id ? [draft.organization_id] : []}
                    onChange={(ids) => changeDraft({ organization_id: ids[0] ?? null })}
                  />
                )}
                <TextEntry
                  name="source-language"
                  label="Primary language"
                  value={draft.language ?? ''}
                  options={[
                    ['en', 'English'],
                    ['gu', 'Gujarati'],
                    ['hi', 'Hindi'],
                  ]}
                  onChange={(language) => changeDraft({ language })}
                />
                <ListField
                  id="source-languages"
                  label="Additional language codes"
                  values={draft.languages}
                  change={(languages) => changeDraft({ languages })}
                />
                <ScalarField
                  id="source-priority"
                  name="Source priority"
                  min={0}
                  max={1000}
                  value={draft.priority}
                  change={(priority) => changeDraft({ priority })}
                />
                <TextEntry
                  name="source-trust"
                  label="Trust classification"
                  value={draft.trust_level ?? ''}
                  options={[
                    ['official_primary', 'Official primary authority'],
                    ['official_supporting', 'Official supporting authority'],
                    ['unverified_discovery', 'Unverified discovery source'],
                  ]}
                  onChange={(trust_level) => changeDraft({ trust_level: trust_level || undefined })}
                />
                <div className="sm:col-span-2">
                  <TextEntry
                    name="source-description"
                    label="Description"
                    value={draft.description ?? ''}
                    onChange={(description) => changeDraft({ description })}
                    multiline
                  />
                </div>
              </div>
            )}
            {step === 1 && (
              <EndpointFields
                id="wizard-endpoint"
                endpoint={endpoint}
                change={changeEndpoint}
                adapters={adapters}
              />
            )}
            {step === 2 &&
              (definitions.result ? (
                <div className="space-y-5">
                  <TextEntry
                    name="source-adapter"
                    label="Source adapter"
                    required
                    options={adapters.map((item) => [item.id, item.name])}
                    value={config.adapter}
                    onChange={(value) =>
                      changeConfig({ ...config, adapter: value, parser: undefined })
                    }
                  />
                  <ParserFields
                    id="source-parser"
                    adapter={adapter}
                    value={config.parser}
                    change={(parser) => changeConfig({ ...config, parser })}
                  />
                </div>
              ) : (
                <LoadState {...definitions} />
              ))}
            {step === 3 && <ScheduleFields config={config} change={changeConfig} />}
            {step === 4 && (
              <div className="space-y-4">
                <Alert tone="information">
                  A reviewer must record ownership evidence, robots and terms review, and access
                  restrictions against the saved configuration version.
                </Alert>
                <Details
                  values={[
                    ['Ownership', labelFor(source?.verification_status ?? 'pending_review')],
                    [
                      'Robots review',
                      labelFor(source?.latest_review?.robots_status ?? 'pending_review'),
                    ],
                    [
                      'Terms review',
                      labelFor(source?.latest_review?.terms_status ?? 'pending_review'),
                    ],
                    ['Access permission', labelFor(source?.permission_status ?? 'pending_review')],
                  ]}
                />
              </div>
            )}
            {step === 5 && (
              <div className="space-y-4">
                <Details
                  values={[
                    ['Source', draft.name],
                    ['Website', <ExternalAddress key="base" address={draft.base_url} />],
                    ['Type', labelFor(draft.source_type)],
                    ['Adapter', adapter?.name ?? 'Not configured'],
                    [
                      'Endpoint',
                      endpoint.name ||
                        (source?.endpoints?.length
                          ? `${source.endpoints.length} configured`
                          : 'Not configured'),
                    ],
                    [
                      'Planned interval',
                      config.schedule_mode !== 'manual' && config.interval_minutes
                        ? `Every ${config.interval_minutes} minutes`
                        : 'Manual only',
                    ],
                  ]}
                />
                {source && (
                  <TextEntry
                    name="source-change-reason"
                    label="Change reason"
                    value={reason}
                    onChange={(value) => {
                      setReason(value);
                      setDirty(true);
                    }}
                    multiline
                  />
                )}
                <p className="text-sm text-text-secondary">
                  Crawling remains disabled. Connectivity diagnostics become available on the saved
                  source after diagnostic access is approved.
                </p>
                {permissions.includes('sources.validate') && (
                  <Button
                    variant="outline"
                    pending={busy === 'validate'}
                    disabled={busy === 'save'}
                    onClick={validate}
                  >
                    <ClipboardCheck size={16} aria-hidden="true" />
                    Validate configuration
                  </Button>
                )}
                {validation && (
                  <Alert
                    tone={
                      validation.valid
                        ? validation.warnings.length
                          ? 'warning'
                          : 'success'
                        : 'error'
                    }
                  >
                    <p>
                      {validation.valid
                        ? 'Configuration is valid.'
                        : 'Configuration needs attention.'}
                    </p>
                    {[...validation.errors, ...validation.warnings].map((item, index) => (
                      <p key={index} className="mt-1 text-sm">
                        {item}
                      </p>
                    ))}
                  </Alert>
                )}
              </div>
            )}
            {error && <Alert tone="error">{error}</Alert>}
            <div className="flex flex-wrap justify-between gap-2 border-t border-border pt-4">
              {previous !== undefined ? (
                <Button
                  variant="outline"
                  disabled={Boolean(busy)}
                  onClick={() => {
                    setError('');
                    setStep(previous);
                  }}
                >
                  <ChevronLeft size={16} aria-hidden="true" />
                  Previous
                </Button>
              ) : (
                <span />
              )}
              <Button
                type="submit"
                pending={busy === 'save'}
                disabled={busy === 'validate' || (step === 2 && !definitions.result)}
              >
                {next === undefined ? (
                  source ? (
                    'Save changes'
                  ) : (
                    'Save as draft'
                  )
                ) : (
                  <>
                    Continue
                    <ChevronRight size={16} aria-hidden="true" />
                  </>
                )}
              </Button>
            </div>
          </form>
        </Card>
      </div>
    </div>
  );
}
