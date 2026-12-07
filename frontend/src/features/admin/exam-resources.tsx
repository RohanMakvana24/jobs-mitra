'use client';

import { useState, type FormEvent } from 'react';
import { Alert, Badge, Button, Card, Field, Input } from '@/components/ui';
import { LoadState, PageIntro } from './management-ui';
import { ExternalAddress } from './registry/ui';
import { adminRequest, useAdminData } from './requests';

type Resource = {
  public_id: string;
  kind: string;
  title: string;
  exam_year: number;
  exam_date: string | null;
  evidence_url: string;
  attachment_url: string | null;
  version: number;
  published_version: number | null;
  archived_at: string | null;
  stage_name: string | null;
  recruitment_title: string | null;
  exam_name: string | null;
};
type Option = { id: number; title: string };
type Options = { recruitments: Option[]; exam_types: Option[]; stages: Option[] };
const endpoint = 'admin/exam-resources';

export function ExamResourceWorkspace({
  kind,
  title,
  permissions,
}: {
  kind: string;
  title: string;
  permissions: string[];
}) {
  const [page, setPage] = useState(1);
  const [year, setYear] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const [parent, setParent] = useState('');
  const [search, setSearch] = useState('');
  const [editing, setEditing] = useState<Resource>();
  const [history, setHistory] = useState('');
  const query = new URLSearchParams({
    kind: kind === 'stages' ? 'calendar' : kind,
    page: String(page),
  });
  if (year) query.set('year', year);
  const resources = useAdminData<Resource[]>(endpoint + '?' + query.toString());
  const options = useAdminData<Options>(
    endpoint +
      '/options?' +
      new URLSearchParams({
        ...(parent ? { recruitment_id: parent } : {}),
        ...(search ? { q: search } : {}),
      }),
  );
  const versions = useAdminData<(Resource & { reason: string })[]>(
    history
      ? endpoint + '/' + history + '/history'
      : endpoint + '?kind=' + (kind === 'stages' ? 'calendar' : kind),
  );
  const canEdit = permissions.includes('recruitments.update');
  const canPublish =
    permissions.includes('recruitments.verify') && permissions.includes('recruitments.publish');

  async function mutate(path: string, body: unknown) {
    setBusy(true);
    setError('');
    try {
      await adminRequest(path, 'POST', body);
      resources.reload();
      options.reload();
      versions.reload();
      return true;
    } catch (problem) {
      setError(problem instanceof Error ? problem.message : 'The request could not be completed.');
      return false;
    } finally {
      setBusy(false);
    }
  }

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const data = Object.fromEntries(new FormData(form));
    if (kind === 'stages') {
      if (await mutate(endpoint + '/stages', { recruitment_id: parent, name: data.name }))
        form.reset();
      return;
    }
    const revision = {
      title: data.title,
      reason: data.reason,
      exam_date: data.exam_date || null,
      evidence_url: data.evidence_url,
      attachment_url: data.attachment_url || null,
    };
    const saved = editing
      ? await mutate(endpoint + '/' + editing.public_id + '/revisions', {
          ...revision,
          version: editing.version,
        })
      : await mutate(endpoint, {
          ...revision,
          kind,
          exam_year: data.exam_year,
          recruitment_id: parent || null,
          recruitment_exam_stage_id: data.stage || null,
          examination_type_id: data.exam_type || null,
        });
    if (saved) {
      form.reset();
      setEditing(undefined);
    }
  }

  return (
    <div className="space-y-5">
      <PageIntro
        title={title}
        detail="Manage exam records and preserve their source and revision history."
      />
      {error && <Alert tone="error">{error}</Alert>}
      {(canEdit || kind === 'stages') && (
        <Card className="space-y-4">
          <h2 className="font-semibold">
            {kind === 'stages'
              ? 'Recruitment stages'
              : editing
                ? 'Revise resource'
                : 'Add resource'}
          </h2>
          <form className="grid max-w-2xl gap-3" onSubmit={save} key={editing?.public_id ?? 'new'}>
            {!editing && (
              <>
                <Field id="exam-search" label="Search recruitments">
                  <Input
                    id="exam-search"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                  />
                </Field>
                <Field id="exam-recruitment" label="Recruitment">
                  <select
                    id="exam-recruitment"
                    className="jm-control w-full"
                    value={parent}
                    onChange={(event) => setParent(event.target.value)}
                    required={kind === 'stages'}
                  >
                    <option value="">
                      {kind === 'stages' ? 'Choose recruitment' : 'Independent exam resource'}
                    </option>
                    {options.result?.data.recruitments.map((row) => (
                      <option key={row.id} value={row.id}>
                        {row.title}
                      </option>
                    ))}
                  </select>
                </Field>
              </>
            )}
            {kind === 'stages' ? (
              <>
                {(options.result?.data.stages ?? []).map((row) => (
                  <p key={row.id}>{row.title}</p>
                ))}
                {canEdit && (
                  <Field id="exam-stage-name" label="New stage name">
                    <Input id="exam-stage-name" name="name" required maxLength={255} />
                  </Field>
                )}
              </>
            ) : (
              <>
                {!editing && (
                  <>
                    {!parent && (
                      <Field id="exam-type" label="Examination">
                        <select
                          id="exam-type"
                          name="exam_type"
                          className="jm-control w-full"
                          required
                        >
                          <option value="">Choose examination</option>
                          {options.result?.data.exam_types.map((row) => (
                            <option key={row.id} value={row.id}>
                              {row.title}
                            </option>
                          ))}
                        </select>
                      </Field>
                    )}
                    {parent && (
                      <Field id="exam-stage" label="Exam stage (optional)">
                        <select
                          id="exam-stage"
                          name="stage"
                          key={parent}
                          className="jm-control w-full"
                        >
                          <option value="">Whole recruitment</option>
                          {options.result?.data.stages.map((row) => (
                            <option key={row.id} value={row.id}>
                              {row.title}
                            </option>
                          ))}
                        </select>
                      </Field>
                    )}
                    <Field id="exam-year" label="Exam year">
                      <Input
                        id="exam-year"
                        name="exam_year"
                        type="number"
                        min={1}
                        max={9999}
                        required
                      />
                    </Field>
                  </>
                )}
                <Field id="exam-title" label="Title">
                  <Input
                    id="exam-title"
                    name="title"
                    defaultValue={editing?.title}
                    required
                    maxLength={255}
                  />
                </Field>
                <Field id="exam-date" label="Exam date">
                  <Input
                    id="exam-date"
                    name="exam_date"
                    type="date"
                    defaultValue={editing?.exam_date ?? ''}
                    required={kind === 'calendar'}
                  />
                </Field>
                <Field id="exam-evidence" label="Source evidence URL">
                  <Input
                    id="exam-evidence"
                    name="evidence_url"
                    type="url"
                    defaultValue={editing?.evidence_url}
                    required
                  />
                </Field>
                <Field id="exam-attachment" label="Attachment URL (optional)">
                  <Input
                    id="exam-attachment"
                    name="attachment_url"
                    type="url"
                    defaultValue={editing?.attachment_url ?? ''}
                  />
                </Field>
                <Field id="exam-reason" label="Reason">
                  <Input id="exam-reason" name="reason" required maxLength={1000} />
                </Field>
              </>
            )}
            <div className="flex flex-wrap gap-2">
              {canEdit && (
                <Button type="submit" disabled={busy}>
                  {kind === 'stages' ? 'Add stage' : 'Save draft'}
                </Button>
              )}
              {editing && (
                <Button type="button" variant="outline" onClick={() => setEditing(undefined)}>
                  Cancel
                </Button>
              )}
            </div>
          </form>
        </Card>
      )}
      {kind !== 'stages' && (
        <>
          <Field id="resource-filter-year" label="Filter by exam year">
            <Input
              id="resource-filter-year"
              type="number"
              value={year}
              min={1}
              max={9999}
              onChange={(event) => {
                setYear(event.target.value);
                setPage(1);
              }}
            />
          </Field>
          {!resources.result ? (
            <LoadState {...resources} />
          ) : resources.result.data.length === 0 ? (
            <p className="text-sm text-text-secondary">No resources found.</p>
          ) : (
            resources.result.data.map((row) => (
              <Card key={row.public_id} className="space-y-3">
                <h2 className="font-semibold">{row.title}</h2>
                <p className="text-sm text-text-secondary">
                  {[
                    row.exam_year,
                    row.recruitment_title ?? row.exam_name,
                    row.stage_name,
                    row.exam_date,
                  ]
                    .filter(Boolean)
                    .join(' · ')}
                </p>
                <Badge tone="neutral">
                  {row.archived_at
                    ? 'Archived'
                    : row.published_version === row.version
                      ? 'Published'
                      : 'Draft revision'}
                </Badge>
                <p>
                  <ExternalAddress address={row.evidence_url} />
                </p>
                <div className="flex flex-wrap gap-2">
                  {canEdit && !row.archived_at && (
                    <Button variant="outline" onClick={() => setEditing(row)}>
                      Revise
                    </Button>
                  )}
                  <Button
                    variant="outline"
                    onClick={() => setHistory(history === row.public_id ? '' : row.public_id)}
                  >
                    History
                  </Button>
                  {canPublish && !row.archived_at && row.published_version !== row.version && (
                    <Button
                      disabled={busy}
                      onClick={() =>
                        void mutate(endpoint + '/' + row.public_id + '/publish', {
                          version: row.version,
                        })
                      }
                    >
                      Publish
                    </Button>
                  )}
                  {permissions.includes('recruitments.archive') &&
                    row.published_version &&
                    !row.archived_at && (
                      <Button
                        variant="outline"
                        disabled={busy}
                        onClick={() => void mutate(endpoint + '/' + row.public_id + '/archive', {})}
                      >
                        Archive
                      </Button>
                    )}
                </div>
                {history === row.public_id &&
                  (!versions.result ? (
                    <LoadState {...versions} />
                  ) : (
                    <ul className="space-y-2">
                      {versions.result.data.map((revision) => (
                        <li key={revision.version}>
                          Version {revision.version} · {revision.title} · {revision.reason}{' '}
                          <ExternalAddress address={revision.evidence_url} />
                        </li>
                      ))}
                    </ul>
                  ))}
              </Card>
            ))
          )}
          {(resources.result?.meta?.last_page ?? 1) > 1 && (
            <div className="flex gap-2">
              <Button variant="outline" disabled={page <= 1} onClick={() => setPage(page - 1)}>
                Previous
              </Button>
              <Button
                variant="outline"
                disabled={page >= (resources.result?.meta?.last_page ?? 1)}
                onClick={() => setPage(page + 1)}
              >
                Next
              </Button>
            </div>
          )}
        </>
      )}
    </div>
  );
}
