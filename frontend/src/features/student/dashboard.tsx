'use client';

import Link from 'next/link';
import { useState, type FormEvent } from 'react';
import { Alert, Badge, Button, Card, Field, Input } from '@/components/ui';
import { LoadState } from '@/features/admin/management-ui';
import { adminRequest, useAdminData } from '@/features/admin/requests';

const sections = {
  deadlines: 'Deadlines',
  exams: 'Upcoming exams',
  'jobs/saved': 'Saved jobs',
  'jobs/watchlist': 'Watchlist',
  recommendations: 'Matches',
  applications: 'Applications',
  notifications: 'Notifications',
  preferences: 'Alert settings',
} as const;
type Section = keyof typeof sections;
type Entry = {
  id?: number;
  public_id?: string;
  title: string;
  slug: string | null;
  body?: string;
  status?: string;
  read_at?: string;
  application_deadline?: string;
  exam_date?: string;
  notifications_enabled?: boolean;
};
type Channels = { in_app: boolean; email: boolean };
const types = {
  updates: 'Followed job updates',
  deadline: 'Upcoming deadlines',
  matches: 'New preference matches',
} as const;
type Preferences = Record<keyof typeof types, Channels>;

export function StudentDashboard({ name }: { name: string }) {
  const [section, setSection] = useState<Section>('deadlines');
  const [page, setPage] = useState(1);
  return (
    <main className="mx-auto max-w-5xl space-y-5 p-5 sm:p-10">
      <div className="flex flex-wrap justify-between gap-4">
        <div>
          <h1 className="text-3xl font-semibold">Student dashboard</h1>
          <p className="text-text-secondary">Welcome, {name}</p>
        </div>
        <Link className="underline" href="/dashboard/profile">
          Edit profile
        </Link>
      </div>
      <nav aria-label="Dashboard sections" className="flex flex-wrap gap-2">
        {(Object.keys(sections) as Section[]).map((key) => (
          <Button
            key={key}
            aria-pressed={section === key}
            variant={section === key ? 'primary' : 'outline'}
            onClick={() => {
              setSection(key);
              setPage(1);
            }}
          >
            {sections[key]}
          </Button>
        ))}
      </nav>
      {section === 'preferences' ? (
        <AlertPreferences />
      ) : (
        <DashboardList key={section} section={section} page={page} onPage={setPage} />
      )}
    </main>
  );
}

function DashboardList({
  section,
  page,
  onPage,
}: {
  section: Exclude<Section, 'preferences'>;
  page: number;
  onPage: (page: number) => void;
}) {
  const list = useAdminData<Entry[]>('student/' + section + '?page=' + page);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState<string>();
  async function change(path: string, body: unknown) {
    setBusy(path);
    setError('');
    try {
      await adminRequest(path, 'PATCH', body);
      list.reload();
    } catch (problem) {
      setError(problem instanceof Error ? problem.message : 'Unable to update this job.');
    } finally {
      setBusy(undefined);
    }
  }
  return (
    <section className="space-y-3">
      <h2 className="text-xl font-semibold">{sections[section]}</h2>
      {error && <Alert tone="error">{error}</Alert>}
      {!list.result ? (
        <LoadState {...list} />
      ) : !list.result.data.length ? (
        <Card>
          <p className="text-text-secondary">Nothing here yet.</p>
          <Link className="underline" href="/job-activity">
            Browse jobs
          </Link>
        </Card>
      ) : (
        list.result.data.map((row) => (
          <Card key={row.id ?? row.public_id} className="space-y-2">
            <h3 className="font-semibold">
              {row.slug ? (
                <Link className="underline" href={'/jobs/' + row.slug}>
                  {row.title}
                </Link>
              ) : (
                row.title
              )}
            </h3>
            {row.body && <p className="text-text-secondary">{row.body}</p>}
            {row.status && <Badge tone="neutral">{row.status.replaceAll('_', ' ')}</Badge>}
            {row.exam_date && (
              <p className="text-sm">
                Exam on{' '}
                {new Intl.DateTimeFormat('en-IN', {
                  dateStyle: 'medium',
                  timeZone: 'Asia/Kolkata',
                }).format(new Date(row.exam_date))}
              </p>
            )}
            {row.application_deadline && (
              <p className="text-sm">
                Apply by{' '}
                {new Intl.DateTimeFormat('en-IN', {
                  dateStyle: 'medium',
                  timeZone: 'Asia/Kolkata',
                }).format(new Date(row.application_deadline))}
              </p>
            )}
            <div className="flex flex-wrap gap-2">
              {section === 'notifications' && !row.read_at && (
                <Button
                  variant="outline"
                  disabled={busy !== undefined}
                  onClick={() => void change('student/notifications/' + row.id + '/read', {})}
                >
                  Mark read
                </Button>
              )}
              {row.slug && section === 'jobs/saved' && (
                <Button
                  variant="outline"
                  disabled={busy !== undefined}
                  onClick={() => void change('student/job/' + row.slug, { saved: false })}
                >
                  Remove saved job
                </Button>
              )}
              {row.slug && section === 'jobs/watchlist' && (
                <>
                  <Button
                    variant="outline"
                    disabled={busy !== undefined}
                    onClick={() =>
                      void change('student/job/' + row.slug, { alerts: !row.notifications_enabled })
                    }
                  >
                    {row.notifications_enabled ? 'Mute alerts' : 'Enable alerts'}
                  </Button>
                  <Button
                    variant="outline"
                    disabled={busy !== undefined}
                    onClick={() => void change('student/job/' + row.slug, { following: false })}
                  >
                    Unfollow
                  </Button>
                </>
              )}
              {row.slug && section === 'applications' && (
                <Link className="underline" href={'/dashboard/job/' + row.slug}>
                  Update application
                </Link>
              )}
            </div>
          </Card>
        ))
      )}
      {(list.result?.meta?.last_page ?? 1) > 1 && (
        <div className="flex gap-2">
          <Button variant="outline" onClick={() => onPage(page - 1)} disabled={page <= 1}>
            Previous
          </Button>
          <Button
            variant="outline"
            onClick={() => onPage(page + 1)}
            disabled={page >= (list.result?.meta?.last_page ?? 1)}
          >
            Next
          </Button>
        </div>
      )}
    </section>
  );
}

function AlertPreferences() {
  const preferences = useAdminData<Preferences>('student/preferences');
  const [feedback, setFeedback] = useState<{ error: boolean; text: string }>();
  const [busy, setBusy] = useState(false);
  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setBusy(true);
    setFeedback(undefined);
    const form = new FormData(event.currentTarget);
    try {
      await adminRequest('student/preferences', 'PATCH', {
        alerts: Object.fromEntries(
          Object.keys(types).map((key) => [
            key,
            {
              in_app: form.has(key + '-in-app'),
              email: form.has(key + '-email'),
            },
          ]),
        ),
      });
      setFeedback({ error: false, text: 'Alert settings saved.' });
    } catch (problem) {
      setFeedback({
        error: true,
        text: problem instanceof Error ? problem.message : 'Unable to save preferences.',
      });
    } finally {
      setBusy(false);
    }
  }
  return (
    <Card className="space-y-3">
      <h2 className="text-xl font-semibold">Alert settings</h2>
      {!preferences.result ? (
        <LoadState {...preferences} />
      ) : (
        <form className="space-y-3" onSubmit={save}>
          {(Object.keys(types) as (keyof typeof types)[]).map((key) => (
            <fieldset key={key} className="flex flex-wrap gap-4 border-t border-border pt-2">
              <legend className="font-medium">{types[key]}</legend>
              <label className="flex items-center gap-2">
                <input
                  type="checkbox"
                  name={key + '-in-app'}
                  defaultChecked={preferences.result?.data[key].in_app}
                />{' '}
                In app
              </label>
              <label className="flex items-center gap-2">
                <input
                  type="checkbox"
                  name={key + '-email'}
                  defaultChecked={preferences.result?.data[key].email}
                />{' '}
                Email
              </label>
            </fieldset>
          ))}
          <Button type="submit" disabled={busy}>
            Save alert settings
          </Button>
        </form>
      )}
      {feedback && <Alert tone={feedback.error ? 'error' : 'success'}>{feedback.text}</Alert>}
    </Card>
  );
}

type JobState = {
  saved: boolean;
  following: boolean;
  alerts: boolean;
  application?: { status: string; applied_on: string | null; private_notes: string | null } | null;
};

export function StudentJob({ slug }: { slug: string }) {
  const job = useAdminData<JobState>('student/job/' + encodeURIComponent(slug));
  const [busy, setBusy] = useState(false);
  const [feedback, setFeedback] = useState<{ error: boolean; text: string }>();
  async function save(path: string, method: string, body: unknown) {
    setBusy(true);
    setFeedback(undefined);
    try {
      await adminRequest(path, method, body);
      job.reload();
      setFeedback({ error: false, text: 'Changes saved.' });
    } catch (problem) {
      setFeedback({
        error: true,
        text: problem instanceof Error ? problem.message : 'Unable to save changes.',
      });
    } finally {
      setBusy(false);
    }
  }
  if (!job.result) return <LoadState {...job} />;
  const state = job.result.data;
  const path = 'student/job/' + encodeURIComponent(slug);
  return (
    <div className="space-y-4">
      {feedback && <Alert tone={feedback.error ? 'error' : 'success'}>{feedback.text}</Alert>}
      <Card className="flex flex-wrap gap-3">
        <Button disabled={busy} onClick={() => void save(path, 'PATCH', { saved: !state.saved })}>
          {state.saved ? 'Remove saved job' : 'Save job'}
        </Button>
        <Button
          variant="outline"
          disabled={busy}
          onClick={() => void save(path, 'PATCH', { following: !state.following })}
        >
          {state.following ? 'Unfollow job' : 'Follow updates'}
        </Button>
        {state.following && (
          <Button
            variant="outline"
            disabled={busy}
            onClick={() => void save(path, 'PATCH', { alerts: !state.alerts })}
          >
            {state.alerts ? 'Mute alerts' : 'Enable alerts'}
          </Button>
        )}
      </Card>
      <Card className="space-y-3">
        <h2 className="text-xl font-semibold">Application tracker</h2>
        <form
          className="grid gap-3"
          onSubmit={(event) => {
            event.preventDefault();
            void save(
              'student/applications/' + encodeURIComponent(slug),
              'PUT',
              Object.fromEntries(new FormData(event.currentTarget)),
            );
          }}
        >
          <Field id="application-status" label="Status">
            <select
              className="jm-control w-full"
              name="status"
              id="application-status"
              defaultValue={state.application?.status ?? 'interested'}
            >
              {[
                'interested',
                'applied',
                'shortlisted',
                'exam_completed',
                'selected',
                'not_selected',
                'withdrawn',
              ].map((value) => (
                <option key={value} value={value}>
                  {value.replaceAll('_', ' ')}
                </option>
              ))}
            </select>
          </Field>
          <Field id="applied-on" label="Applied on">
            <Input
              type="date"
              id="applied-on"
              name="applied_on"
              defaultValue={state.application?.applied_on ?? ''}
            />
          </Field>
          <Field id="private-notes" label="Private notes">
            <textarea
              className="jm-control w-full"
              id="private-notes"
              name="private_notes"
              rows={3}
              maxLength={2000}
              defaultValue={state.application?.private_notes ?? ''}
            />
          </Field>
          <Button type="submit" disabled={busy}>
            Save application status
          </Button>
        </form>
      </Card>
    </div>
  );
}
