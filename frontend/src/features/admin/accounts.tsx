'use client';

import Link from 'next/link';
import { useRef, useState, type ReactNode } from 'react';
import { UserPlus } from 'lucide-react';
import { Alert, Badge, Card, Field, Input } from '@/components/ui';
import {
  BackLink,
  Confirm,
  Details,
  displayDate,
  LoadState,
  PageIntro,
  RecordsTable,
  StatusBadge,
} from './management-ui';
import { humanLabel, type Account, type Role, useTableParams } from './records';
import { adminRequest, useAdminData } from './requests';

const statuses: [string, string][] = [
  ['active', 'Active'],
  ['suspended', 'Suspended'],
  ['disabled', 'Disabled'],
];
const verification: [string, string][] = [
  ['1', 'Verified'],
  ['0', 'Unverified'],
];
type Group = 'students' | 'administrators';

function Verification({ verified }: { verified: boolean }) {
  return (
    <Badge tone={verified ? 'success' : 'neutral'}>{verified ? 'Verified' : 'Unverified'}</Badge>
  );
}

function RoleChoices({
  values,
  selected,
  update,
}: {
  values: Role[];
  selected: number[];
  update: (ids: number[]) => void;
}) {
  return (
    <fieldset className="space-y-2 rounded-lg border border-border px-3 py-2">
      <legend className="px-1 text-sm font-semibold">Assigned roles</legend>
      {values.map((role) => (
        <label key={role.id} className="flex min-h-9 items-center gap-3 text-sm">
          <input
            type="checkbox"
            checked={selected.includes(role.id)}
            onChange={(event) =>
              update(
                event.target.checked
                  ? [...selected, role.id]
                  : selected.filter((id) => id !== role.id),
              )
            }
            className="size-4 accent-primary"
          />
          {role.name}
        </label>
      ))}
    </fieldset>
  );
}

function InviteAdministrator({
  roles,
  done,
}: {
  roles: Role[];
  done: (notified: boolean) => void;
}) {
  const formRef = useRef<HTMLFormElement>(null);
  const [selected, setSelected] = useState<number[]>([]);
  return (
    <Confirm
      label="Invite administrator"
      description="Send password setup and email verification to the new administrator."
      action={async () => {
        const form = formRef.current;
        if (!form || !form.reportValidity() || selected.length === 0)
          throw new Error('Enter an email address and select at least one role.');
        const response = await adminRequest<{ setup_sent: boolean; verification_sent: boolean }>(
          'admin/administrators',
          'POST',
          {
            ...Object.fromEntries(new FormData(form)),
            role_ids: selected,
          },
        );
        form.reset();
        setSelected([]);
        done(response.data.setup_sent && response.data.verification_sent);
      }}
    >
      <form ref={formRef} className="space-y-3" onSubmit={(event) => event.preventDefault()}>
        <Field id="admin-invite-name" label="Full name">
          <Input id="admin-invite-name" name="name" autoComplete="off" required maxLength={120} />
        </Field>
        <Field id="admin-invite-email" label="Email">
          <Input
            id="admin-invite-email"
            type="email"
            name="email"
            autoComplete="off"
            required
            maxLength={254}
          />
        </Field>
        <RoleChoices values={roles} selected={selected} update={setSelected} />
      </form>
    </Confirm>
  );
}

export function Accounts({ group }: { group: Group }) {
  const administrators = group === 'administrators';
  const { params, query, update } = useTableParams([
    'q',
    'status',
    'verified',
    'role',
    'sort',
    'direction',
    'page',
  ]);
  const accounts = useAdminData<Account[]>(`admin/${group}?${query}`);
  return (
    <div className="space-y-5">
      <AccountListingTitle group={group} refresh={accounts.reload} />
      {accounts.result ? (
        <RecordsTable
          title={administrators ? 'Administrators' : 'Students'}
          rows={accounts.result.data}
          pagination={accounts.result.meta}
          params={params}
          update={update}
          searchLabel={administrators ? 'Search administrators' : 'Search students'}
          filters={[
            { key: 'status', label: 'All statuses', options: statuses },
            { key: 'verified', label: 'Email verification', options: verification },
            ...(administrators ? [{ key: 'role', label: 'Role slug' }] : []),
          ]}
          columns={[
            {
              key: 'name',
              title: 'Name',
              sortable: true,
              render: (account) => (
                <Link
                  href={`/admin/users/${group}/${account.id}`}
                  className="min-w-36 font-semibold whitespace-nowrap underline-offset-4 hover:underline"
                >
                  {account.name}
                </Link>
              ),
            },
            {
              key: 'email',
              title: 'Email',
              sortable: true,
              render: (account) => <span className="whitespace-nowrap">{account.email}</span>,
            },
            {
              key: 'status',
              title: 'Status',
              render: (account) => <StatusBadge status={account.account_status} />,
            },
            {
              key: 'verified',
              title: 'Email verification',
              render: (account) => <Verification verified={account.email_verified} />,
            },
            {
              key: 'created_at',
              title: 'Registered',
              sortable: true,
              render: (account) => (
                <span className="whitespace-nowrap">{displayDate(account.created_at)}</span>
              ),
            },
            {
              key: 'last_login_at',
              title: 'Last sign-in',
              sortable: true,
              render: (account) => (
                <span className="whitespace-nowrap">{displayDate(account.last_login_at)}</span>
              ),
            },
            administrators
              ? {
                  key: 'roles',
                  title: 'Roles',
                  render: (account) => account.roles.map((role) => role.name).join(', ') || '—',
                }
              : {
                  key: 'completion',
                  title: 'Profile completion',
                  render: (account) =>
                    account.completion_percent == null ? '—' : `${account.completion_percent}%`,
                },
          ]}
        />
      ) : (
        <LoadState error={accounts.error} reload={accounts.reload} />
      )}
    </div>
  );
}

function AccountListingTitle({ group, refresh }: { group: Group; refresh: () => void }) {
  const administrators = group === 'administrators';
  const [notice, setNotice] = useState('');
  const done = (notified: boolean) => {
    setNotice(
      notified
        ? 'Administrator invited.'
        : 'The account was created. Password setup or verification email delivery failed.',
    );
    refresh();
  };
  return (
    <>
      <PageIntro
        title={administrators ? 'Administrators' : 'Students'}
        detail={
          administrators
            ? 'Manage administrative access and account status.'
            : 'Review student profiles and manage their account access.'
        }
        action={administrators && <InviteAction done={done} />}
      />
      {notice && (
        <Alert tone="success">
          <span className="inline-flex items-center gap-2">
            <UserPlus className="size-4" aria-hidden="true" />
            {notice}
          </span>
        </Alert>
      )}
    </>
  );
}

function InviteAction({ done }: { done: (notified: boolean) => void }) {
  const roles = useAdminData<Role[]>('admin/administrators/assignable-roles');
  return roles.result?.data.some((role) =>
    role.permissions?.some((permission) => permission.slug === 'admin.access'),
  ) ? (
    <InviteAdministrator roles={roles.result.data} done={done} />
  ) : null;
}

function DataFields({ value }: { value?: Record<string, unknown> | null }) {
  const entries = Object.entries(value ?? {}).filter(
    ([, field]) => field !== null && typeof field !== 'object',
  );
  return entries.length ? (
    <Details
      values={entries.map(([key, field]) => [
        humanLabel(key),
        typeof field === 'boolean' ? (field ? 'Yes' : 'No') : String(field),
      ])}
    />
  ) : (
    <p className="text-sm text-text-secondary">No details available.</p>
  );
}

function Panel({ title, children }: { title: string; children: ReactNode }) {
  return (
    <Card className="min-w-0 space-y-4">
      <h2 className="text-base font-semibold">{title}</h2>
      {children}
    </Card>
  );
}

export function AccountDetails({
  group,
  id,
  currentUserId,
}: {
  group: Group;
  id: string;
  currentUserId?: number;
}) {
  const record = useAdminData<Account>(`admin/${group}/${id}`);
  const [notice, setNotice] = useState('');
  const account = record.result?.data;
  const admin = group === 'administrators';
  const backLink = (
    <BackLink href={`/admin/users/${group}`}>{admin ? 'Administrators' : 'Students'}</BackLink>
  );
  if (!account)
    return (
      <div className="space-y-4">
        {backLink}
        <LoadState error={record.error} reload={record.reload} />
      </div>
    );

  async function changeStatus(status: string) {
    await adminRequest(`admin/${group}/${id}/status`, 'PATCH', { status });
    setNotice('Account status updated.');
    record.reload();
  }

  return (
    <div className="space-y-5">
      {backLink}
      <PageIntro title={account.name} detail={account.email} />
      {notice && <Alert tone="success">{notice}</Alert>}
      <Panel title="Account overview">
        <Details
          values={[
            ['Account status', <StatusBadge key="status" status={account.account_status} />],
            [
              'Email verification',
              <Verification key="verified" verified={account.email_verified} />,
            ],
            ['Registered', displayDate(account.created_at)],
            ['Last sign-in', displayDate(account.last_login_at)],
            ['Assigned roles', account.roles.map((role) => role.name).join(', ') || '—'],
            ...(!admin
              ? [
                  [
                    'Profile completion',
                    account.completion_percent == null ? '—' : `${account.completion_percent}%`,
                  ] as [string, string],
                ]
              : []),
          ]}
        />
      </Panel>
      {account.id !== currentUserId && (
        <Panel title="Access controls">
          <div className="flex flex-wrap gap-2">
            {account.account_status === 'active' ? (
              <Confirm
                label="Suspend account"
                description={`Suspend access for ${account.name} and end their active sessions?`}
                destructive
                action={() => changeStatus('suspended')}
              />
            ) : (
              <Confirm
                label="Reactivate account"
                description={`Restore account access for ${account.name}?`}
                action={() => changeStatus('active')}
              />
            )}
            {account.account_status !== 'disabled' && (
              <Confirm
                label="Disable account"
                description={`Disable access for ${account.name} and end their active sessions?`}
                destructive
                action={() => changeStatus('disabled')}
              />
            )}
            {admin && !account.email_verified && account.account_status === 'active' && (
              <Confirm
                label="Resend invitation"
                description="Send this administrator a new password setup link and email verification."
                action={async () => {
                  const { data } = await adminRequest<{
                    setup_sent: boolean;
                    verification_sent: boolean;
                  }>(`admin/administrators/${account.id}/invitation`, 'POST');
                  setNotice(
                    data.setup_sent && data.verification_sent
                      ? 'Invitation resent.'
                      : 'Password setup or verification email delivery failed.',
                  );
                }}
              />
            )}
          </div>
          {admin && (
            <AssignRoles
              account={account}
              onSaved={() => {
                setNotice('Roles updated.');
                record.reload();
              }}
            />
          )}
        </Panel>
      )}
      {!admin && (
        <div className="grid gap-4 lg:grid-cols-2">
          <Panel title="Student profile">
            <DataFields value={account.profile} />
          </Panel>
          <Panel title="Education records">
            {account.education?.length ? (
              account.education.map((education, index) => (
                <DataFields key={index} value={education} />
              ))
            ) : (
              <p className="text-sm text-text-secondary">No education records.</p>
            )}
          </Panel>
          <Panel title="Preferences">
            {Array.isArray(account.preferences) ? (
              account.preferences.length ? (
                account.preferences.map((preference, index) => (
                  <DataFields key={index} value={preference} />
                ))
              ) : (
                <DataFields />
              )
            ) : (
              <DataFields value={account.preferences} />
            )}
          </Panel>
          <Panel title="Student engagement">
            <DataFields value={account.counts} />
          </Panel>
        </div>
      )}
      <Panel title="Recent activity">
        {account.activity?.length ? (
          <ul className="divide-y divide-border">
            {account.activity.map((event, index) => (
              <li
                className="flex flex-wrap justify-between gap-2 py-2 text-sm"
                key={event.id ?? index}
              >
                <span>{humanLabel(event.action)}</span>
                <span className="text-text-secondary">{displayDate(event.created_at)}</span>
              </li>
            ))}
          </ul>
        ) : (
          <p className="text-sm text-text-secondary">No activity recorded.</p>
        )}
      </Panel>
    </div>
  );
}

function AssignRoles({ account, onSaved }: { account: Account; onSaved: () => void }) {
  const roles = useAdminData<Role[]>('admin/administrators/assignable-roles');
  const [selected, setSelected] = useState(account.roles.map((role) => role.id));
  const choices = roles.result?.data;
  if (!choices?.length || !account.roles.every(({ id }) => choices.some((role) => role.id === id)))
    return null;

  const hasAdminAccess = choices.some(
    (role) =>
      selected.includes(role.id) &&
      role.permissions?.some((permission) => permission.slug === 'admin.access'),
  );
  const changed =
    account.roles.length !== selected.length ||
    account.roles.some(({ id }) => !selected.includes(id));

  return (
    <div className="mt-4 max-w-md space-y-3">
      <RoleChoices values={choices} selected={selected} update={setSelected} />
      {changed && (
        <Confirm
          label="Change roles"
          description="Privilege changes may end the administrator's active sessions."
          action={async () => {
            if (!hasAdminAccess)
              throw new Error('Select a role that grants administrative access.');
            await adminRequest(`admin/administrators/${account.id}/roles`, 'PUT', {
              role_ids: selected,
            });
            onSaved();
          }}
        />
      )}
    </div>
  );
}
