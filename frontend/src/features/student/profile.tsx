'use client';

import Link from 'next/link';
import { useState, type FormEvent } from 'react';
import { Alert, Button, Card, Field, Input } from '@/components/ui';
import { LoadState } from '@/features/admin/management-ui';
import { adminRequest, useAdminData } from '@/features/admin/requests';

type Option = { id: number; name: string; qualification_id?: number };
type Options = Record<string, Option[]>;
type Education = {
  id?: number;
  qualification_id?: number;
  qualification_specialization_id?: number | null;
  passing_year?: number | null;
  completion_status?: string;
  score?: string | null;
  score_type?: string | null;
};
type Profile = {
  date_of_birth?: string;
  reservation_category_id?: number;
  district_id?: number;
  preferred_language?: string;
  experience_months?: number;
  education: Education[];
  district_ids?: number[];
  category_ids?: number[];
  department_ids?: number[];
};
type Match = { id: number; title: string; status: string; checks: Record<string, string> };
type Recommendation = { public_id: string; title: string; slug: string };

export function StudentProfile() {
  const profile = useAdminData<Profile>('student/profile');
  const options = useAdminData<Options>('student/profile/options');
  if (!profile.result) return <LoadState {...profile} />;
  if (!options.result) return <LoadState {...options} />;
  return <ProfileForm profile={profile.result.data} options={options.result.data} />;
}

function ProfileForm({ profile, options }: { profile: Profile; options: Options }) {
  const [rows, setRows] = useState(profile.education.map((data, key) => ({ key, data })));
  const [nextKey, setNextKey] = useState(profile.education.length);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const [page, setPage] = useState(1);
  const recommendations = useAdminData<Recommendation[]>('student/recommendations?page=' + page);

  function setRow(key: number, patch: Partial<Education>) {
    setRows((current) =>
      current.map((row) => (row.key === key ? { ...row, data: { ...row.data, ...patch } } : row)),
    );
    setMessage('');
  }

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setError('');
    setMessage('');
    setBusy(true);
    const values = new FormData(event.currentTarget);
    try {
      const result = await adminRequest<Profile>('student/profile', 'PATCH', {
        date_of_birth: values.get('date_of_birth') || null,
        preferred_language: values.get('preferred_language'),
        reservation_category_id: values.get('reservation_category_id') || null,
        district_id: values.get('district_id') || null,
        experience_months: values.get('experience_months') || null,
        education: rows.map(({ data }) => data),
        district_ids: values.getAll('district_ids'),
        category_ids: values.getAll('category_ids'),
        department_ids: values.getAll('department_ids'),
      });
      setRows(result.data.education.map((data, key) => ({ key, data })));
      setNextKey(result.data.education.length);
      setPage(1);
      recommendations.reload();
      setMessage('Profile saved.');
    } catch (problem) {
      setError(problem instanceof Error ? problem.message : 'The profile could not be saved.');
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="space-y-6">
      <Card>
        <form className="space-y-5" onSubmit={save}>
          <div className="grid gap-3 sm:grid-cols-2">
            <Field id="date_of_birth" label="Date of birth">
              <Input
                id="date_of_birth"
                name="date_of_birth"
                type="date"
                defaultValue={profile.date_of_birth}
              />
            </Field>
            <Choices
              id="reservation_category_id"
              label="Reservation category"
              choices={options.reservation_categories}
              value={profile.reservation_category_id}
            />
            <Choices
              id="district_id"
              label="Home district"
              choices={options.districts}
              value={profile.district_id}
            />
            <Field id="experience_months" label="Experience (months)">
              <Input
                id="experience_months"
                name="experience_months"
                type="number"
                min={0}
                max={1200}
                defaultValue={profile.experience_months}
              />
            </Field>
            <Field id="preferred_language" label="Preferred language">
              <select
                id="preferred_language"
                name="preferred_language"
                className="jm-control w-full"
                defaultValue={profile.preferred_language ?? 'en'}
              >
                <option value="en">English</option>
                <option value="gu">ગુજરાતી</option>
              </select>
            </Field>
          </div>
          <h2 className="text-lg font-semibold">Education history</h2>
          {rows.map(({ key, data }) => (
            <fieldset
              className="grid gap-3 rounded border border-border p-3 sm:grid-cols-2"
              key={key}
            >
              <legend className="px-1 font-semibold">
                Qualification {rows.findIndex((row) => row.key === key) + 1}
              </legend>
              <Field id={'qualification-' + key} label="Qualification">
                <select
                  className="jm-control w-full"
                  id={'qualification-' + key}
                  required
                  value={data.qualification_id ?? ''}
                  onChange={(event) =>
                    setRow(key, {
                      qualification_id: Number(event.target.value) || undefined,
                      qualification_specialization_id: null,
                    })
                  }
                >
                  <option value="">Choose qualification</option>
                  {options.qualifications.map((item) => (
                    <option key={item.id} value={item.id}>
                      {item.name}
                    </option>
                  ))}
                </select>
              </Field>
              <Field id={'specialization-' + key} label="Specialization">
                <select
                  className="jm-control w-full"
                  id={'specialization-' + key}
                  value={data.qualification_specialization_id ?? ''}
                  onChange={(event) =>
                    setRow(key, {
                      qualification_specialization_id: Number(event.target.value) || null,
                    })
                  }
                >
                  <option value="">Unspecified</option>
                  {options.specializations
                    .filter((item) => item.qualification_id === data.qualification_id)
                    .map((item) => (
                      <option key={item.id} value={item.id}>
                        {item.name}
                      </option>
                    ))}
                </select>
              </Field>
              <Field id={'completion-' + key} label="Completion status">
                <select
                  className="jm-control w-full"
                  id={'completion-' + key}
                  value={data.completion_status ?? 'completed'}
                  onChange={(event) => setRow(key, { completion_status: event.target.value })}
                >
                  <option value="completed">Completed</option>
                  <option value="in_progress">In progress</option>
                </select>
              </Field>
              <Field id={'passing-year-' + key} label="Passing year">
                <Input
                  id={'passing-year-' + key}
                  type="number"
                  min={1900}
                  value={data.passing_year ?? ''}
                  onChange={(event) =>
                    setRow(key, { passing_year: Number(event.target.value) || null })
                  }
                />
              </Field>
              <Field id={'score-type-' + key} label="Score type">
                <select
                  className="jm-control w-full"
                  id={'score-type-' + key}
                  value={data.score_type ?? ''}
                  onChange={(event) => setRow(key, { score_type: event.target.value || null })}
                >
                  <option value="">Unspecified</option>
                  <option value="percent">Percentage</option>
                  <option value="cgpa">CGPA out of 10</option>
                </select>
              </Field>
              <Field id={'score-' + key} label="Score">
                <Input
                  id={'score-' + key}
                  type="number"
                  min={0}
                  max={data.score_type === 'cgpa' ? 10 : 100}
                  step="0.01"
                  value={data.score ?? ''}
                  onChange={(event) => setRow(key, { score: event.target.value || null })}
                />
              </Field>
              <Button
                variant="outline"
                type="button"
                onClick={() => setRows((items) => items.filter((item) => item.key !== key))}
              >
                Remove qualification
              </Button>
            </fieldset>
          ))}
          <Button
            variant="outline"
            type="button"
            disabled={rows.length >= 30}
            onClick={() => {
              setRows((items) => [
                ...items,
                { key: nextKey, data: { completion_status: 'completed' } },
              ]);
              setNextKey(nextKey + 1);
            }}
          >
            Add qualification
          </Button>
          <h2 className="text-lg font-semibold">Job preferences</h2>
          <div className="grid gap-3 sm:grid-cols-3">
            <Choices
              id="district_ids"
              label="Preferred districts"
              choices={options.districts}
              values={profile.district_ids ?? []}
            />
            <Choices
              id="category_ids"
              label="Job categories"
              choices={options.job_categories}
              values={profile.category_ids ?? []}
            />
            <Choices
              id="department_ids"
              label="Departments"
              choices={options.departments}
              values={profile.department_ids ?? []}
            />
          </div>
          <Button type="submit" disabled={busy}>
            Save profile
          </Button>
          {message && <Alert tone="success">{message}</Alert>}
          {error && <Alert tone="error">{error}</Alert>}
        </form>
      </Card>
      <Card className="space-y-3">
        <h2 className="text-lg font-semibold">Jobs matching your preferences</h2>
        {!recommendations.result ? (
          <LoadState {...recommendations} />
        ) : recommendations.result.data.length === 0 ? (
          <p>No jobs match your saved preferences right now.</p>
        ) : (
          recommendations.result.data.map((item) => (
            <p key={item.public_id}>
              <Link className="underline" href={'/jobs/' + item.slug}>
                {item.title}
              </Link>
            </p>
          ))
        )}
        {(recommendations.result?.meta?.last_page ?? 1) > 1 && (
          <div className="flex gap-2">
            <Button variant="outline" disabled={page <= 1} onClick={() => setPage(page - 1)}>
              Previous
            </Button>
            <Button
              variant="outline"
              disabled={page >= (recommendations.result?.meta?.last_page ?? 1)}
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

function Choices({
  id,
  label,
  choices,
  value,
  values,
}: {
  id: string;
  label: string;
  choices: Option[];
  value?: number;
  values?: number[];
}) {
  return (
    <Field id={id} label={label}>
      <select
        id={id}
        name={id}
        className="jm-control w-full"
        multiple={values !== undefined}
        defaultValue={values ? values.map(String) : String(value ?? '')}
      >
        {values === undefined && <option value="">Unspecified</option>}
        {choices.map((item) => (
          <option key={item.id} value={item.id}>
            {item.name}
          </option>
        ))}
      </select>
    </Field>
  );
}

const outcomes: Record<string, string> = {
  not_met: 'Recorded criterion not met',
  uncertain: 'More information needed',
  recorded_criteria_met: 'Recorded criteria met',
};
const checks: Record<string, string> = { met: 'Met', not_met: 'Not met', unknown: 'Needs review' };

export function EligibilityResults({ slug }: { slug: string }) {
  const [page, setPage] = useState(1);
  const list = useAdminData<Match[]>(
    'student/eligibility/' + encodeURIComponent(slug) + '?page=' + page,
  );
  return (
    <section className="space-y-4">
      <p>Use this check as a guide. Read the official recruitment notice before applying.</p>
      {!list.result ? (
        <LoadState {...list} />
      ) : list.result.data.length === 0 ? (
        <Alert tone="information">
          No structured post requirements are available. Check the official notice.
        </Alert>
      ) : (
        list.result.data.map((post) => (
          <Card key={post.id} className="space-y-2">
            <h2 className="font-semibold">{post.title}</h2>
            <p>{outcomes[post.status]}</p>
            <dl className="space-y-1">
              {Object.entries(post.checks).map(([key, result]) => (
                <div key={key} className="flex gap-3">
                  <dt className="capitalize">{key.replaceAll('_', ' ')}</dt>
                  <dd>{checks[result]}</dd>
                </div>
              ))}
            </dl>
          </Card>
        ))
      )}
      {(list.result?.meta?.last_page ?? 1) > 1 && (
        <div className="flex gap-2">
          <Button variant="outline" disabled={page <= 1} onClick={() => setPage(page - 1)}>
            Previous
          </Button>
          <Button
            variant="outline"
            disabled={page >= (list.result?.meta?.last_page ?? 1)}
            onClick={() => setPage(page + 1)}
          >
            Next
          </Button>
        </div>
      )}
    </section>
  );
}
