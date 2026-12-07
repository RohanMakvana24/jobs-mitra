'use client';

import { useState, useDeferredValue, type FormEvent } from 'react';
import { Alert, Badge, Button, Card, EmptyState, Field, Input } from '@/components/ui';
import type { Proposal } from './extraction';
import { BackLink, Details, LoadState, PageIntro } from './management-ui';
import { ExternalAddress, labelFor, RegistryLink } from './registry/ui';
import { adminRequest, useAdminData } from './requests';

const endpoint = 'admin/verification';
const verificationPath = '/admin/automation/verification';
const duplicatesPath = '/admin/automation/duplicates';

const kinds = [
  ['recruitment', 'Recruitment notice'],
  ['exam_date', 'Exam date'],
  ['call_letter', 'Call letter'],
  ['syllabus', 'Syllabus'],
  ['answer_key', 'Answer key'],
  ['result', 'Result'],
  ['other', 'Other notice'],
];

type Review = {
  status: string;
  kind?: string | null;
  title?: string | null;
  vacancies?: number | null;
  application_deadline?: string | null;
  apply_url?: string | null;
  recruitment_id: number | null;
  official_url: string | null;
  reason: string;
  update_id: number | null;
  advertisement_number: string | null;
  organization_id: number | null;
  recruitment_year: number | null;
};

type Verification = {
  id: number;
  title: string;
  source_url: string | null;
  proposal: Proposal;
  review: Review | null;
};

type Identity = {
  advertisement_number: string;
  organization_id: string;
  recruitment_year: string;
};

type Match = {
  id: number;
  public_id: string;
  title: string;
  advertisement_number: string | null;
  organization_id: number | null;
  recruitment_year: number | null;
  match: 'identity' | 'linked_source';
};

type Action = 'hold' | 'reject' | 'link';

function ReviewStatus({ review }: { review: Review | null }) {
  if (!review) return <Badge tone="information">Awaiting review</Badge>;
  const labels: Record<string, string> = {
    pending: 'On hold',
    rejected: 'Rejected',
    linked: review.update_id ? 'Draft update attached' : 'Evidence linked',
  };
  return <Badge tone="neutral">{labels[review.status] ?? labelFor(review.status)}</Badge>;
}

export function VerificationWorkspace({
  id,
  duplicates,
  canCreate,
  canDraftUpdate,
}: {
  id?: string;
  duplicates: boolean;
  canCreate: boolean;
  canDraftUpdate: boolean;
}) {
  const [page, setPage] = useState(1);
  const data = useAdminData<Verification[]>(endpoint + (id ? '?id=' + id : '?page=' + page));
  const pagination = data.result?.meta;
  const path = duplicates ? duplicatesPath : verificationPath;
  const workspaceTitle = duplicates ? 'Duplicate Detection' : 'Data Verification';
  const proposal = id ? data.result?.data.find((row) => String(row.id) === id) : undefined;

  return (
    <div className="space-y-5">
      {id ? <BackLink href={path}>{workspaceTitle}</BackLink> : null}
      <PageIntro
        title={proposal?.title || workspaceTitle}
        detail={
          id
            ? undefined
            : duplicates
              ? 'Find existing recruitments using an official advertisement number, organization and year.'
              : 'Review extracted notices against official evidence and record a decision.'
        }
        action={
          <RegistryLink
            secondary
            href={(duplicates ? verificationPath : duplicatesPath) + (id ? '/' + id : '')}
          >
            {duplicates ? 'Data Verification' : 'Duplicate Detection'}
          </RegistryLink>
        }
      />
      {!data.result ? (
        <LoadState {...data} />
      ) : id ? (
        proposal ? (
          <ProposalReview
            key={proposal.review?.status ?? 'pending'}
            row={proposal}
            duplicates={duplicates}
            canCreate={canCreate}
            canDraftUpdate={canDraftUpdate}
            reload={data.reload}
          />
        ) : (
          <EmptyState title="Proposal unavailable" description="Open a proposal from the queue." />
        )
      ) : data.result.data.length ? (
        <Card className="space-y-4">
          <ul className="divide-y divide-border">
            {data.result.data.map((row) => (
              <li
                key={row.id}
                className="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
              >
                <div className="min-w-0">
                  <h2 className="font-semibold wrap-break-word">
                    {row.title || 'Untitled proposal'}
                  </h2>
                  <p className="mt-1 text-sm text-text-secondary">
                    {row.proposal.advertisement_number || 'Advertisement number unavailable'}
                  </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                  <ReviewStatus review={row.review} />
                  <RegistryLink secondary href={path + '/' + row.id}>
                    {duplicates ? 'Check matches' : 'Open review'}
                    <span className="sr-only"> for {row.title || 'proposal ' + row.id}</span>
                  </RegistryLink>
                </div>
              </li>
            ))}
          </ul>
          {pagination && pagination.last_page > 1 && (
            <nav
              aria-label="Verification pages"
              className="flex flex-wrap items-center gap-3 border-t border-border pt-4 text-sm text-text-secondary"
            >
              <Button variant="outline" disabled={page <= 1} onClick={() => setPage(page - 1)}>
                Previous
              </Button>
              <span>
                Page {page} of {pagination.last_page}
              </span>
              <Button
                variant="outline"
                disabled={page >= pagination.last_page}
                onClick={() => setPage(page + 1)}
              >
                Next
              </Button>
            </nav>
          )}
        </Card>
      ) : (
        <EmptyState
          title="No extracted proposals"
          description="Completed extraction proposals will appear here."
        />
      )}
    </div>
  );
}

function ProposalReview({
  row,
  duplicates,
  canCreate,
  canDraftUpdate,
  reload,
}: {
  row: Verification;
  duplicates: boolean;
  canCreate: boolean;
  canDraftUpdate: boolean;
  reload: () => void;
}) {
  const { proposal, review } = row;
  const [action, setAction] = useState<Action>('link');
  const [kind, setKind] = useState('');
  const [officialUrl, setOfficialUrl] = useState('');
  const [identity, setIdentity] = useState<Identity>({
    advertisement_number: review?.advertisement_number ?? '',
    organization_id: review?.organization_id?.toString() ?? '',
    recruitment_year: review?.recruitment_year?.toString() ?? '',
  });
  const [lookup, setLookup] = useState<string | null>(duplicates ? '' : null);
  const [selected, setSelected] = useState<number | null>(null);
  const [pending, setPending] = useState(false);
  const [error, setError] = useState('');
  const link = action === 'link';
  const editable = !review || review.status === 'pending';
  const canLink = (kind === 'recruitment' || canDraftUpdate) && Boolean(kind);
  const completeIdentity = Boolean(
    identity.advertisement_number.trim() &&
    /^\d+$/.test(identity.organization_id) &&
    Number(identity.organization_id) > 0 &&
    /^\d{4}$/.test(identity.recruitment_year) &&
    Number(identity.recruitment_year) >= 1900 &&
    Number(identity.recruitment_year) <= 2100,
  );

  function changeIdentity(key: keyof Identity, value: string) {
    setIdentity({ ...identity, [key]: value });
    setLookup(duplicates ? '' : null);
    setSelected(null);
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (pending || (link && (!completeIdentity || !selected || !canLink))) return;
    const values = new FormData(event.currentTarget);
    const vacancies = values.get('vacancies');
    const deadline = values.get('application_deadline');
    const applyUrl = String(values.get('apply_url') ?? '').trim();
    setPending(true);
    setError('');
    try {
      await adminRequest(endpoint + '/' + row.id + '/decision', 'POST', {
        action,
        reason: String(values.get('reason') ?? '').trim(),
        ...(link && {
          advertisement_number: identity.advertisement_number.trim(),
          organization_id: Number(identity.organization_id),
          recruitment_year: Number(identity.recruitment_year),
          recruitment_id: selected,
          kind,
          title: String(values.get('title') ?? '').trim(),
          official_url: officialUrl.trim(),
          ...(kind === 'recruitment' && {
            ...(vacancies && { vacancies: Number(vacancies) }),
            ...(deadline && { application_deadline: deadline }),
            ...(applyUrl && { apply_url: applyUrl }),
          }),
        }),
      });
      reload();
    } catch (failure) {
      setError(failure instanceof Error ? failure.message : 'Could not save the review.');
    } finally {
      setPending(false);
    }
  }

  const matchControls = (
    <div className="space-y-4">
      <div>
        <h2 className="font-semibold">Recruitment identity</h2>
        <p className="mt-1 text-sm text-text-secondary">
          Enter the identity shown in the official notice.
        </p>
      </div>
      <div className="grid gap-4 sm:grid-cols-2">
        <Field id="advertisement-number" label="Official advertisement number">
          <Input
            id="advertisement-number"
            required
            maxLength={255}
            value={identity.advertisement_number}
            onChange={(event) => changeIdentity('advertisement_number', event.target.value)}
          />
        </Field>
        <Field id="recruitment-year" label="Recruitment year">
          <Input
            id="recruitment-year"
            required
            inputMode="numeric"
            pattern="[0-9]{4}"
            maxLength={4}
            value={identity.recruitment_year}
            onChange={(event) => changeIdentity('recruitment_year', event.target.value)}
          />
        </Field>
        <OrganizationChoice
          selected={identity.organization_id}
          onChange={(value) => changeIdentity('organization_id', value)}
        />
      </div>
      <Button
        variant="outline"
        disabled={!completeIdentity}
        onClick={() => {
          setSelected(null);
          setLookup(
            new URLSearchParams({
              ...identity,
              advertisement_number: identity.advertisement_number.trim(),
            }).toString(),
          );
        }}
      >
        Find matches
      </Button>
      {lookup !== null && (
        <MatchResults
          key={lookup}
          id={row.id}
          query={lookup}
          selected={selected}
          select={duplicates ? undefined : setSelected}
          canCreate={canCreate}
        />
      )}
    </div>
  );

  return (
    <>
      <Card className="space-y-4">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <h2 className="text-lg font-semibold">Extracted proposal</h2>
          <ReviewStatus review={review} />
        </div>
        <Details
          values={[
            ['Discovery source', <ExternalAddress key="source" address={row.source_url} />],
            ['Proposed title', proposal.title],
            ['Proposed notice type', proposal.kind ? labelFor(proposal.kind) : null],
            ['Proposed organization', proposal.organization],
            ['Proposed advertisement number', proposal.advertisement_number],
            ['Proposed vacancies', proposal.vacancies],
            ['Proposed application deadline', proposal.application_deadline],
            [
              'Proposed application URL',
              <ExternalAddress key="apply" address={proposal.apply_url} />,
            ],
          ]}
        />
      </Card>
      {review && (
        <Card className="space-y-4">
          <h2 className="text-lg font-semibold">Recorded decision</h2>
          <Details
            values={[
              ['Reason', review.reason],
              [
                'Official evidence',
                <ExternalAddress key="evidence" address={review.official_url} />,
              ],
              ['Confirmed notice type', review.kind && labelFor(review.kind)],
              ['Confirmed notice title', review.title],
              ['Confirmed advertisement number', review.advertisement_number],
              ['Recruitment year', review.recruitment_year],
              ...(review.kind === 'recruitment'
                ? ([
                    ['Confirmed vacancies', review.vacancies],
                    ['Confirmed application deadline', review.application_deadline],
                    [
                      'Official application URL',
                      <ExternalAddress key="verified-apply" address={review.apply_url} />,
                    ],
                  ] satisfies Parameters<typeof Details>[0]['values'])
                : []),
              ['Recruitment ID', review.recruitment_id],
              ['Draft update ID', review.update_id],
            ]}
          />
        </Card>
      )}
      {duplicates ? (
        <Card>{matchControls}</Card>
      ) : (
        editable && (
          <Card className="space-y-4">
            <h2 className="text-lg font-semibold">Review decision</h2>
            <form onSubmit={submit}>
              <fieldset disabled={pending} className="min-w-0 space-y-4">
                <Field id="verification-action" label="Decision">
                  <select
                    id="verification-action"
                    className="jm-control w-full text-sm"
                    value={action}
                    onChange={(event) => setAction(event.target.value as Action)}
                  >
                    <option value="link">Link to existing recruitment</option>
                    <option value="hold">Put on hold</option>
                    <option value="reject">Reject proposal</option>
                  </select>
                </Field>
                {link && (
                  <>
                    <Field id="official-evidence" label="Official evidence URL">
                      <Input
                        id="official-evidence"
                        type="url"
                        required
                        maxLength={2048}
                        placeholder="https://department.gov.in/notice"
                        value={officialUrl}
                        onChange={(event) => setOfficialUrl(event.target.value)}
                      />
                    </Field>
                    {officialUrl && (
                      <p className="text-sm text-text-secondary">
                        <ExternalAddress address={officialUrl} />
                      </p>
                    )}
                    <div className="grid gap-4 sm:grid-cols-2">
                      <Field id="verified-kind" label="Confirmed notice type">
                        <select
                          required
                          id="verified-kind"
                          className="jm-control w-full text-sm"
                          value={kind}
                          onChange={(event) => setKind(event.target.value)}
                        >
                          <option value="">Choose a notice type</option>
                          {kinds.map(([value, label]) => (
                            <option
                              key={value}
                              value={value}
                              disabled={value !== 'recruitment' && !canDraftUpdate}
                            >
                              {label}
                            </option>
                          ))}
                        </select>
                      </Field>
                      <Field id="verified-title" label="Confirmed notice title">
                        <Input id="verified-title" name="title" required maxLength={255} />
                      </Field>
                    </div>
                    {kind === 'recruitment' && (
                      <div className="grid gap-4 sm:grid-cols-2">
                        <Field id="confirmed-vacancies" label="Confirmed vacancies (optional)">
                          <Input
                            id="confirmed-vacancies"
                            name="vacancies"
                            type="number"
                            min={0}
                            max={1000000}
                            step={1}
                          />
                        </Field>
                        <Field
                          id="confirmed-deadline"
                          label="Confirmed application deadline (optional)"
                        >
                          <Input id="confirmed-deadline" name="application_deadline" type="date" />
                        </Field>
                        <Field id="confirmed-apply-url" label="Official application URL (optional)">
                          <Input
                            id="confirmed-apply-url"
                            name="apply_url"
                            type="url"
                            maxLength={2048}
                          />
                        </Field>
                      </div>
                    )}
                    {kind && kind !== 'recruitment' && (
                      <p className="text-sm text-text-secondary">
                        This attaches a draft update to the selected recruitment.
                      </p>
                    )}
                    {matchControls}
                  </>
                )}
                <Field id="verification-reason" label="Decision reason">
                  <textarea
                    id="verification-reason"
                    name="reason"
                    className="jm-control block min-h-22 w-full text-sm"
                    required
                    maxLength={2000}
                  />
                </Field>
                {error && <Alert tone="error">{error}</Alert>}
                <Button type="submit" pending={pending} disabled={link && (!selected || !canLink)}>
                  Save decision
                </Button>
              </fieldset>
            </form>
          </Card>
        )
      )}
    </>
  );
}

function OrganizationChoice({
  selected,
  onChange,
}: {
  selected: string;
  onChange: (value: string) => void;
}) {
  const [search, setSearch] = useState('');
  const [selectedName, setSelectedName] = useState('');
  const term = useDeferredValue(search);
  const choices = useAdminData<{ id: number; name: string }[]>(
    endpoint + '/organizations?' + new URLSearchParams({ q: term.trim() }),
  );
  const organizations = choices.result?.data ?? [];
  const selectedInResults = organizations.some(
    (organization) => String(organization.id) === selected,
  );
  return (
    <>
      <Field id="search-organization" label="Search organizations">
        <Input
          id="search-organization"
          type="search"
          maxLength={100}
          value={search}
          onChange={(event) => setSearch(event.target.value)}
        />
      </Field>
      <Field id="organization-id" label="Organization">
        <select
          id="organization-id"
          className="jm-control w-full text-sm"
          required
          value={selected}
          onChange={(event) => {
            const value = event.target.value;
            setSelectedName(
              organizations.find((organization) => String(organization.id) === value)?.name ?? '',
            );
            onChange(value);
          }}
        >
          <option value="">
            {choices.result && !organizations.length
              ? 'No matching organizations'
              : 'Choose an organization'}
          </option>
          {selected && !selectedInResults && (
            <option value={selected}>{selectedName || 'Organization ' + selected}</option>
          )}
          {organizations.map((organization) => (
            <option key={organization.id} value={organization.id}>
              {organization.name}
            </option>
          ))}
        </select>
        {choices.error && (
          <div className="mt-2 space-y-2">
            <Alert tone="error">{choices.error}</Alert>
            <Button variant="outline" onClick={choices.reload}>
              Retry organization search
            </Button>
          </div>
        )}
        {!choices.result && !choices.error && (
          <p role="status" className="text-sm text-text-secondary">
            Loading organizations…
          </p>
        )}
      </Field>
    </>
  );
}

function MatchResults({
  id,
  query,
  selected,
  select,
  canCreate,
}: {
  id: number;
  query: string;
  selected: number | null;
  select?: (id: number) => void;
  canCreate: boolean;
}) {
  const matches = useAdminData<Match[]>(endpoint + '/' + id + '/matches?' + query);
  if (!matches.result) return <LoadState {...matches} />;
  if (!matches.result.data.length) {
    return (
      <EmptyState
        title="No matching recruitments"
        description={
          query
            ? 'Check the official identity before creating a recruitment.'
            : 'No recruitment has been linked to this source URL. Enter the official identity to check for duplicates.'
        }
        action={
          query &&
          canCreate && (
            <RegistryLink secondary href="/admin/recruitments/all">
              Open recruitment management
            </RegistryLink>
          )
        }
      />
    );
  }
  const identityMatches = matches.result.data.filter((match) => match.match === 'identity');
  const canSelect = identityMatches.length === 1 && matches.result.data.length === 1;
  return (
    <fieldset className="min-w-0">
      <legend className="text-sm font-semibold">
        {select && canSelect ? 'Select the matching recruitment' : 'Suggested matches'}
      </legend>
      {select && !canSelect && (
        <p className="mt-1 text-sm text-text-secondary">
          The official identity must match exactly one recruitment and agree with any existing
          source link.
        </p>
      )}
      <ul className="mt-2 divide-y divide-border rounded-lg border border-border">
        {matches.result.data.map((match) => (
          <li key={match.id} className="p-3">
            <label className="flex flex-wrap items-start gap-3">
              {select && canSelect && (
                <input
                  type="radio"
                  name="verification-match"
                  className="mt-1"
                  checked={selected === match.id}
                  onChange={() => select(match.id)}
                />
              )}
              <span className="min-w-0 flex-1">
                <span className="block font-medium wrap-break-word">{match.title}</span>
                <span className="block text-sm text-text-secondary wrap-break-word">
                  {[match.public_id, match.advertisement_number, match.recruitment_year]
                    .filter(Boolean)
                    .join(' · ')}
                </span>
              </span>
              <Badge tone={match.match === 'identity' ? 'information' : 'neutral'}>
                {match.match === 'identity' ? 'Identity match' : 'Linked source'}
              </Badge>
            </label>
          </li>
        ))}
      </ul>
    </fieldset>
  );
}
