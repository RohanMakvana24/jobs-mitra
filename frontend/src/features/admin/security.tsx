'use client';

import Link from 'next/link';
import { useId, useState, type SubmitEvent } from 'react';
import { Alert, Badge, Button, Card, Field, Input } from '@/components/ui';
import { Confirm, Details, displayDate, LoadState, PageIntro } from './management-ui';
import { humanLabel } from './records';
import { adminRequest, useAdminData } from './requests';

export type AdminIdentity = { id?: number; name: string; email?: string; email_verified: boolean };
type Session = { id: string; device: string; last_activity: number; current: boolean };
type Sessions = { supported: boolean; sessions: Session[] };

export function PersonalAccount({ user }: { user: AdminIdentity }) {
  return (
    <div className="space-y-5">
      <PageIntro title="My account" detail="Review your JobsMitra administrator profile." />
      <Card className="space-y-4">
        <Details
          values={[
            ['Name', user.name],
            ['Email', user.email],
            [
              'Email verification',
              <Badge key="verification" tone={user.email_verified ? 'success' : 'neutral'}>
                {user.email_verified ? 'Verified' : 'Unverified'}
              </Badge>,
            ],
          ]}
        />
        <Link href="/admin/security" className="jm-button jm-outline inline-flex text-sm">
          Account security
        </Link>
      </Card>
    </div>
  );
}

function PasswordChange() {
  const [pending, setPending] = useState(false);
  const [error, setError] = useState('');
  async function submit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const values = Object.fromEntries(new FormData(event.currentTarget));
    if (values.password !== values.password_confirmation) {
      setError('The new passwords must match.');
      return;
    }
    setPending(true);
    setError('');
    try {
      await adminRequest('auth/password', 'PUT', values);
      window.location.assign(new URL('/admin/login', window.location.origin));
    } catch (error) {
      setError(error instanceof Error ? error.message : 'The password could not be changed.');
    } finally {
      setPending(false);
    }
  }
  return (
    <Card className="space-y-3">
      <div>
        <h2 className="font-semibold">Change password</h2>
        <p className="mt-1 text-sm text-text-secondary">
          Sign in again after saving a new password.
        </p>
      </div>
      <form onSubmit={submit} className="max-w-lg space-y-3">
        <Field id="current-password" label="Current password">
          <Input
            id="current-password"
            name="current_password"
            type="password"
            autoComplete="current-password"
            required
          />
        </Field>
        <Field id="new-password" label="New password">
          <Input
            id="new-password"
            name="password"
            type="password"
            autoComplete="new-password"
            minLength={12}
            maxLength={72}
            required
          />
        </Field>
        <Field id="confirm-password" label="Confirm new password">
          <Input
            id="confirm-password"
            name="password_confirmation"
            type="password"
            autoComplete="new-password"
            minLength={12}
            maxLength={72}
            required
          />
        </Field>
        {error && <Alert tone="error">{error}</Alert>}
        <Button pending={pending} type="submit">
          Change password
        </Button>
      </form>
    </Card>
  );
}

function EndSessions({ all = false, onDone }: { all?: boolean; onDone: () => void }) {
  const id = useId();
  const [password, setPassword] = useState('');
  return (
    <Confirm
      label={all ? 'Sign out everywhere' : 'Sign out other devices'}
      description={
        all
          ? 'End every session for your account, including this one.'
          : 'End your other sessions and keep this device signed in.'
      }
      destructive={all}
      onClose={() => setPassword('')}
      action={async () => {
        if (!password) throw new Error('Enter your current password.');
        await adminRequest(all ? 'auth/logout-all' : 'auth/logout-other-devices', 'POST', {
          current_password: password,
        });
        setPassword('');
        if (all) window.location.assign(new URL('/admin/login', window.location.origin));
        else onDone();
      }}
    >
      <Field id={id} label="Current password">
        <Input
          id={id}
          type="password"
          autoComplete="current-password"
          value={password}
          onChange={(event) => setPassword(event.target.value)}
        />
      </Field>
    </Confirm>
  );
}

export function AccountSecurity() {
  const listing = useAdminData<Sessions>('auth/sessions');
  const [notice, setNotice] = useState('');
  const data = listing.result?.data;
  function sessionUpdate(message: string) {
    setNotice(message);
    listing.reload();
  }

  return (
    <div className="space-y-5">
      <PageIntro
        title="Account security"
        detail="Update your password and manage signed-in devices."
      />
      <PasswordChange />
      <Card className="scroll-mt-20 space-y-4" id="active-sessions">
        <h2 className="font-semibold">Active sessions</h2>
        {notice && <Alert tone="success">{notice}</Alert>}
        {data ? (
          data.supported ? (
            data.sessions.length ? (
              <ul className="divide-y divide-border">
                {data.sessions.map((session) => (
                  <li
                    key={session.id}
                    className="flex flex-wrap items-center justify-between gap-3 py-3 text-sm"
                  >
                    <div className="min-w-0">
                      <p className="font-medium break-words">{session.device}</p>
                      <p className="text-text-secondary">
                        Last active {displayDate(session.last_activity)}
                      </p>
                    </div>
                    {session.current ? (
                      <Badge tone="information">This device</Badge>
                    ) : (
                      <Confirm
                        label="End session"
                        description="Sign out this device?"
                        destructive
                        action={async () => {
                          await adminRequest(`auth/sessions/${session.id}`, 'DELETE');
                          sessionUpdate('Session ended.');
                        }}
                      />
                    )}
                  </li>
                ))}
              </ul>
            ) : (
              <p className="text-sm text-text-secondary">No sessions are listed yet.</p>
            )
          ) : (
            <p className="text-sm text-text-secondary">
              This environment supports signing out devices in bulk.
            </p>
          )
        ) : (
          <LoadState error={listing.error} reload={listing.reload} />
        )}
        <div className="flex flex-wrap gap-2">
          <EndSessions onDone={() => sessionUpdate('Other devices signed out.')} />
          <EndSessions all onDone={() => undefined} />
        </div>
      </Card>
      <SecurityActivity />
    </div>
  );
}

function SecurityActivity() {
  const activity = useAdminData<{ id: number; action: string; created_at: string }[]>(
    'admin/dashboard/activity?scope=account',
  );
  return (
    <Card className="space-y-3">
      <h2 className="font-semibold">Security activity</h2>
      {activity.result ? (
        activity.result.data.length ? (
          <ul className="divide-y divide-border">
            {activity.result.data.map((event) => (
              <li className="flex flex-wrap justify-between gap-2 py-2 text-sm" key={event.id}>
                <span>{humanLabel(event.action.replace(/^auth\./, ''))}</span>
                <span className="text-text-secondary">{displayDate(event.created_at)}</span>
              </li>
            ))}
          </ul>
        ) : (
          <p className="text-sm text-text-secondary">No recorded security activity.</p>
        )
      ) : (
        <LoadState error={activity.error} reload={activity.reload} />
      )}
    </Card>
  );
}
