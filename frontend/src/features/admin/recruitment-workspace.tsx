'use client';

import { useState, type FormEvent } from 'react';
import { Alert, Badge, Button, Card, Field, Input } from '@/components/ui';
import { LoadState, PageIntro } from './management-ui';
import { adminRequest, useAdminData } from './requests';

type Recruitment = {
  public_id: string;
  title: string;
  slug: string;
  advertisement_number: string;
  recruitment_year: number;
  publication_status: string;
  verification_status: string;
  archived_at?: string;
};

const endpoint = 'admin/recruitments';
const actions = {
  'submit-review': 'Submit for review',
  verify: 'Verify evidence',
  approve: 'Approve',
  publish: 'Publish',
  unpublish: 'Unpublish',
  archive: 'Archive',
};

export function RecruitmentWorkspace({
  view,
  permissions,
}: {
  view: string;
  permissions: string[];
}) {
  const [search, setSearch] = useState('');
  const [selected, setSelected] = useState('');
  const [create, setCreate] = useState(false);
  const [page, setPage] = useState(1);
  const records = useAdminData<Recruitment[]>(
    endpoint +
      '?' +
      new URLSearchParams({ ...(view === 'all' ? {} : { view }), q: search, page: String(page) }),
  );

  if (selected)
    return (
      <RecruitmentDetail
        id={selected}
        permissions={permissions}
        back={() => {
          setSelected('');
          records.reload();
        }}
      />
    );

  return (
    <div className="space-y-5">
      <PageIntro
        title="Recruitment management"
        detail="Review recruitment records and manage their publication."
        action={
          permissions.includes('recruitments.create') && (
            <Button onClick={() => setCreate(!create)}>
              {create ? 'Close form' : 'New recruitment'}
            </Button>
          )
        }
      />
      {create && (
        <RecruitmentDraft
          onCreate={(id) => {
            setCreate(false);
            setSelected(id);
          }}
        />
      )}
      <Card className="space-y-4">
        <form
          className="flex flex-wrap items-end gap-2"
          onSubmit={(event) => {
            event.preventDefault();
            setSearch(String(new FormData(event.currentTarget).get('search') || ''));
            setPage(1);
          }}
        >
          <Field id="recruitment-search" label="Search recruitment titles">
            <Input id="recruitment-search" name="search" maxLength={100} defaultValue={search} />
          </Field>
          <Button type="submit" variant="outline">
            Search
          </Button>
        </form>
        {!records.result ? (
          <LoadState {...records} />
        ) : records.result.data.length === 0 ? (
          <p className="text-sm text-text-muted">No matching recruitments.</p>
        ) : (
          <ul className="divide-y divide-border">
            {records.result.data.map((record) => (
              <li
                key={record.public_id}
                className="flex flex-wrap items-center justify-between gap-2 py-3"
              >
                <div>
                  <button
                    className="font-semibold hover:underline"
                    onClick={() => setSelected(record.public_id)}
                  >
                    {record.title}
                  </button>
                  <p className="text-sm text-text-muted">
                    {record.advertisement_number || 'Reference unavailable'} ·{' '}
                    {record.recruitment_year}
                  </p>
                </div>
                <Badge tone="neutral">
                  {record.archived_at ? 'Archived' : record.publication_status.replaceAll('_', ' ')}
                </Badge>
              </li>
            ))}
          </ul>
        )}
        {records.result?.meta && (
          <div className="flex items-center gap-3">
            <Button variant="outline" disabled={page <= 1} onClick={() => setPage(page - 1)}>
              Previous
            </Button>
            <span className="text-sm">
              Page {page} of {records.result.meta.last_page}
            </span>
            <Button
              variant="outline"
              disabled={page >= records.result.meta.last_page}
              onClick={() => setPage(page + 1)}
            >
              Next
            </Button>
          </div>
        )}
      </Card>
    </div>
  );
}

function RecruitmentDraft({ onCreate }: { onCreate: (id: string) => void }) {
  const organizations = useAdminData<{ id: number; name_en: string }[]>(
    'admin/master-data/organizations?active=1',
  );
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const values = Object.fromEntries(new FormData(event.currentTarget));
    setBusy(true);
    setError('');
    try {
      const response = await adminRequest<Recruitment>(endpoint, 'POST', values);
      onCreate(response.data.public_id);
    } catch (error) {
      setError(error instanceof Error ? error.message : 'Unable to save the draft.');
    } finally {
      setBusy(false);
    }
  }

  return (
    <Card>
      <form className="grid gap-4 sm:grid-cols-2" onSubmit={save}>
        {(
          [
            ['title', 'Title'],
            ['title_gu', 'Gujarati title'],
            ['advertisement_number', 'Advertisement reference'],
            ['recruitment_year', 'Recruitment year'],
          ] as const
        ).map(([name, label]) => (
          <Field id={name} key={name} label={label}>
            <Input id={name} name={name} required={name !== 'title_gu'} />
          </Field>
        ))}
        <Field id="official-date" label="Official publication date (optional)">
          <Input id="official-date" name="official_publication_date" type="date" />
        </Field>
        <Field id="application-start" label="Application opens (optional)">
          <Input id="application-start" name="application_start_date" type="date" />
        </Field>
        <Field id="application-deadline" label="Application deadline (optional)">
          <Input id="application-deadline" name="application_deadline" type="date" />
        </Field>
        <Field id="official-apply" label="Official application URL (optional)">
          <Input id="official-apply" name="official_application_url" type="url" maxLength={2048} />
        </Field>
        <Field id="recruitment-organization" label="Organization">
          <select
            className="jm-control"
            id="recruitment-organization"
            name="organization_id"
            defaultValue=""
            required
          >
            <option value="" disabled>
              Select an organization
            </option>
            {organizations.result?.data.map((record) => (
              <option key={record.id} value={record.id}>
                {record.name_en}
              </option>
            ))}
          </select>
        </Field>
        {organizations.error && <Alert tone="error">{organizations.error}</Alert>}
        {error && <Alert tone="error">{error}</Alert>}
        <div className="sm:col-span-2">
          <Button type="submit" pending={busy}>
            Save draft
          </Button>
        </div>
      </form>
    </Card>
  );
}

function RecruitmentDetail({
  id,
  permissions,
  back,
}: {
  id: string;
  permissions: string[];
  back: () => void;
}) {
  const data = useAdminData<Recruitment>(endpoint + '/' + id);
  const [evidence, setEvidence] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const record = data.result?.data;
  const status = record?.publication_status;
  const available = Object.keys(actions).filter(
    (action) =>
      permissions.includes('recruitments.' + action) &&
      (action === 'archive'
        ? !record?.archived_at
        : action === 'submit-review'
          ? status === 'draft'
          : action === 'verify'
            ? status === 'in_review' && record?.verification_status !== 'verified'
            : action === 'approve'
              ? status === 'in_review' && record?.verification_status === 'verified'
              : action === 'publish'
                ? status === 'approved'
                : status === 'published'),
  );

  async function change(action: string) {
    if (
      ['publish', 'unpublish', 'archive'].includes(action) &&
      !window.confirm(actions[action as keyof typeof actions] + '?')
    )
      return;
    setBusy(true);
    setError('');
    try {
      await adminRequest(
        endpoint + '/' + id + '/' + action,
        'POST',
        action === 'verify' ? { evidence_url: evidence } : {},
      );
      data.reload();
    } catch (error) {
      setError(error instanceof Error ? error.message : 'Unable to change recruitment status.');
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="space-y-5">
      <Button variant="outline" onClick={back}>
        Back to recruitments
      </Button>
      {!record ? (
        <LoadState {...data} />
      ) : (
        <>
          <PageIntro title={record.title} detail={record.advertisement_number} />
          <Card className="space-y-4">
            <div className="flex flex-wrap gap-2">
              <Badge tone="neutral">{record.publication_status}</Badge>
              <Badge tone="neutral">{record.verification_status}</Badge>
              {record.archived_at && <Badge tone="neutral">Archived</Badge>}
            </div>
            {available.includes('verify') && (
              <Field id="recruitment-evidence" label="Official evidence URL">
                <Input
                  id="recruitment-evidence"
                  type="url"
                  value={evidence}
                  onChange={(event) => setEvidence(event.target.value)}
                />
              </Field>
            )}
            {error && <Alert tone="error">{error}</Alert>}
            <div className="flex flex-wrap gap-2">
              {available.map((action) => (
                <Button
                  key={action}
                  variant="outline"
                  disabled={busy || (action === 'verify' && !evidence)}
                  onClick={() => change(action)}
                >
                  {actions[action as keyof typeof actions]}
                </Button>
              ))}
            </div>
          </Card>
          <RecruitmentSections id={id} record={record} permissions={permissions} />
        </>
      )}
    </div>
  );
}

const sections = {
  posts: {
    label: 'Posts',
    fields: [
      ['advertised_vacancies', 'Advertised vacancies', 'number'],
      ['minimum_age', 'Minimum age', 'number'],
      ['maximum_age', 'Maximum age', 'number'],
      ['age_cutoff_date', 'Age cutoff date', 'date'],
      ['experience_months', 'Minimum experience (months)', 'number'],
      ['minimum_marks', 'Minimum qualification marks (%)', 'number'],
      ['additional_requirements', 'Other official requirements', 'text'],
    ],
  },
  dates: {
    label: 'Important dates',
    fields: [
      ['event_type', 'Date type', 'text'],
      ['start_date', 'Start date', 'date'],
      ['end_date', 'End date', 'date'],
    ],
  },
  updates: {
    label: 'Updates',
    fields: [
      ['update_type', 'Update type', 'text'],
      ['summary', 'Summary', 'text'],
    ],
  },
};

type Child = { id: number; title: string; publication_status?: string };

function RecruitmentSections({
  id,
  record,
  permissions,
}: {
  id: string;
  record: Recruitment;
  permissions: string[];
}) {
  const [section, setSection] = useState<keyof typeof sections>('posts');
  const list = useAdminData<Child[]>(endpoint + '/' + id + '/' + section);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const qualifications = useAdminData<{ id: number; name_en: string }[]>(
    'admin/master-data/qualifications?active=1',
  );
  const categories = useAdminData<{ id: number; name_en: string }[]>(
    'admin/master-data/job-categories?active=1',
  );
  const districts = useAdminData<{ id: number; name_en: string }[]>(
    'admin/master-data/districts?active=1',
  );
  const config = sections[section];
  const canAdd =
    permissions.includes('recruitments.' + section + '.manage') &&
    (section === 'updates' || record.verification_status !== 'verified');
  const canPublish =
    record.publication_status === 'published' &&
    permissions.includes('recruitments.verify') &&
    permissions.includes('recruitments.publish');

  async function send(event: FormEvent<HTMLFormElement>, suffix: string) {
    event.preventDefault();
    const form = event.currentTarget;
    setBusy(true);
    setError('');
    try {
      await adminRequest(
        endpoint + '/' + id + '/' + section + suffix,
        'POST',
        Object.fromEntries(new FormData(form)),
      );
      form.reset();
      list.reload();
    } catch (error) {
      setError(error instanceof Error ? error.message : 'Unable to save this record.');
    } finally {
      setBusy(false);
    }
  }

  return (
    <Card className="space-y-4">
      <div className="flex flex-wrap gap-2" aria-label="Recruitment sections">
        {(Object.keys(sections) as (keyof typeof sections)[]).map((name) => (
          <Button
            key={name}
            variant={name === section ? 'primary' : 'outline'}
            aria-pressed={name === section}
            onClick={() => {
              setSection(name);
              setError('');
            }}
          >
            {sections[name].label}
          </Button>
        ))}
      </div>
      {error && <Alert tone="error">{error}</Alert>}
      {!list.result ? (
        <LoadState {...list} />
      ) : list.result.data.length === 0 ? (
        <p className="text-sm text-text-muted">No records yet.</p>
      ) : (
        <ul className="divide-y divide-border">
          {list.result.data.map((row) => (
            <li key={row.id} className="space-y-2 py-2">
              <span className="font-medium">{row.title}</span>
              {row.publication_status && (
                <span className="ms-2 text-sm text-text-muted">{row.publication_status}</span>
              )}
              {section === 'updates' && canPublish && row.publication_status === 'draft' && (
                <form
                  className="flex flex-wrap items-end gap-2"
                  onSubmit={(event) => {
                    if (window.confirm('Publish this update on the recruitment page?'))
                      void send(event, '/' + row.id + '/publish');
                    else event.preventDefault();
                  }}
                >
                  <Field id={'update-evidence-' + row.id} label="Official update evidence">
                    <Input
                      id={'update-evidence-' + row.id}
                      name="evidence_url"
                      type="url"
                      required
                    />
                  </Field>
                  <Button type="submit" pending={busy}>
                    Publish update
                  </Button>
                </form>
              )}
            </li>
          ))}
        </ul>
      )}
      {canAdd && (
        <form
          key={section}
          className="grid gap-3 border-t border-border pt-4 sm:grid-cols-2"
          onSubmit={(event) => send(event, '')}
        >
          <Field id="child-title" label="Title">
            <Input id="child-title" name="title" required />
          </Field>
          {section === 'posts' && (
            <Field id="post-qualification" label="Required qualification (optional)">
              <select id="post-qualification" name="qualification_id" className="jm-control w-full">
                <option value="">Unspecified</option>
                {qualifications.result?.data.map((item) => (
                  <option key={item.id} value={item.id}>
                    {item.name_en}
                  </option>
                ))}
              </select>
            </Field>
          )}
          {section === 'posts' &&
            (
              [
                ['job_category_id', 'Job category (optional)', categories.result?.data],
                ['district_id', 'Job district (optional)', districts.result?.data],
              ] as const
            ).map(([name, label, options]) => (
              <Field id={name} label={label} key={name}>
                <select id={name} name={name} className="jm-control w-full">
                  <option value="">Unspecified</option>
                  {options?.map((item) => (
                    <option key={item.id} value={item.id}>
                      {item.name_en}
                    </option>
                  ))}
                </select>
              </Field>
            ))}
          {config.fields.map(([name, label, type]) => (
            <Field id={name} key={name} label={label}>
              <Input id={name} name={name} type={type} required={name.endsWith('_type')} />
            </Field>
          ))}
          <div className="sm:col-span-2">
            <Button type="submit" pending={busy}>
              Add {section === 'dates' ? 'date' : section === 'posts' ? 'post' : 'update'}
            </Button>
          </div>
        </form>
      )}
    </Card>
  );
}
