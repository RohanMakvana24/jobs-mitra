'use client';

import Link from 'next/link';
import { useState } from 'react';
import { Alert, Badge, Card, Field, Input } from '@/components/ui';
import {
  BackLink,
  Confirm,
  Details,
  LoadState,
  PageIntro,
  RecordsTable,
  StatusBadge,
} from './management-ui';
import { humanLabel, type Permission, type Role, useTableParams } from './records';
import { adminRequest, useAdminData } from './requests';

const rolesPath = '/admin/users/roles';

function RoleEditor({ role, onSaved }: { role?: Role; onSaved: () => void }) {
  const [name, setName] = useState(role?.name ?? '');
  const [slug, setSlug] = useState(role?.slug ?? '');
  return (
    <Confirm
      label={role ? 'Edit role' : 'Create role'}
      description={
        role
          ? 'Changes apply to everyone assigned to this role.'
          : 'Create a role, then configure its allowed actions.'
      }
      action={async () => {
        if (name.trim().length < 2 || !/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/.test(slug)) {
          throw new Error('Enter a role name and a slug starting with a lowercase letter.');
        }
        await adminRequest(role ? `admin/roles/${role.id}` : 'admin/roles', role ? 'PUT' : 'POST', {
          name,
          slug,
        });
        if (!role) {
          setName('');
          setSlug('');
        }
        onSaved();
      }}
    >
      <div className="space-y-3">
        <Field id="role-name" label="Role name">
          <Input
            id="role-name"
            value={name}
            onChange={(event) => setName(event.target.value)}
            maxLength={120}
          />
        </Field>
        <Field id="role-slug" label="Role slug">
          <Input
            id="role-slug"
            value={slug}
            onChange={(event) => setSlug(event.target.value)}
            maxLength={80}
          />
        </Field>
      </div>
    </Confirm>
  );
}

export function Roles() {
  const { params, query, update } = useTableParams(['q', 'page']);
  const roles = useAdminData<Role[]>(`admin/roles?${query}`);
  const [notice, setNotice] = useState('');
  const result = roles.result;
  const search = params.get('q')?.toLocaleLowerCase().trim();
  const rows =
    result?.meta || !search
      ? result?.data
      : result?.data.filter((role) =>
          `${role.name} ${role.slug}`.toLocaleLowerCase().includes(search),
        );
  return (
    <div className="space-y-5">
      <PageIntro
        title="Roles"
        detail="Review role membership and control administrative access."
        action={
          result && (
            <RoleEditor
              onSaved={() => {
                setNotice('Role created.');
                roles.reload();
              }}
            />
          )
        }
      />
      {notice && <Alert tone="success">{notice}</Alert>}
      {rows ? (
        <RecordsTable
          title="Roles"
          searchLabel="Search roles"
          params={params}
          update={update}
          rows={rows}
          pagination={result?.meta}
          columns={[
            {
              key: 'name',
              title: 'Role',
              render: (role) => (
                <Link href={`${rolesPath}/${role.id}`} className="font-semibold hover:underline">
                  {role.name}
                </Link>
              ),
            },
            { key: 'slug', title: 'Slug', render: (role) => role.slug },
            {
              key: 'permissions',
              title: 'Permissions',
              render: (role) => role.permissions?.length ?? 0,
            },
            { key: 'users', title: 'Assigned users', render: (role) => role.users_count ?? '—' },
            {
              key: 'type',
              title: 'Type',
              render: (role) => <Badge>{role.protected ? 'Built-in' : 'Custom'}</Badge>,
            },
          ]}
        />
      ) : (
        <LoadState error={roles.error} reload={roles.reload} />
      )}
    </div>
  );
}

function PermissionMatrix({
  role,
  ownPermissions,
  onSaved,
}: {
  role: Role;
  ownPermissions: string[];
  onSaved: () => void;
}) {
  const permissions = useAdminData<Permission[]>('admin/permissions');
  const [selected, setSelected] = useState(role.permissions?.map(({ id }) => id) ?? []);
  const saved = role.permissions?.map(({ id }) => id) ?? [];
  const changed = selected.length !== saved.length || selected.some((id) => !saved.includes(id));
  if (!permissions.result)
    return <LoadState error={permissions.error} reload={permissions.reload} />;

  const groups = Object.groupBy(
    permissions.result.data,
    (permission) => permission.group || 'Platform',
  );
  return (
    <Card className="space-y-4">
      <div>
        <h2 className="font-semibold">Permission matrix</h2>
        <p className="text-sm text-text-secondary">
          {role.protected
            ? 'JobsMitra maintains the permissions of this built-in role.'
            : 'Choose the actions people with this role can perform.'}
        </p>
      </div>
      <div className="grid gap-3 md:grid-cols-2">
        {Object.entries(groups).map(([group, entries]) => (
          <fieldset
            key={group}
            className="min-w-0 space-y-1.5 rounded-lg border border-border p-3"
            disabled={role.protected}
          >
            <legend className="px-1 text-sm font-semibold">{humanLabel(group)}</legend>
            {entries?.map((permission) => (
              <label key={permission.id} className="flex min-h-9 items-start gap-2 text-sm">
                <input
                  type="checkbox"
                  checked={selected.includes(permission.id)}
                  onChange={(event) =>
                    setSelected((value) =>
                      event.target.checked
                        ? [...value, permission.id]
                        : value.filter((id) => id !== permission.id),
                    )
                  }
                  disabled={!ownPermissions.includes(permission.slug)}
                  className="mt-1 size-4 shrink-0 accent-primary"
                />
                <span className="min-w-0 break-words">{permission.name || permission.slug}</span>
              </label>
            ))}
          </fieldset>
        ))}
      </div>
      {changed && (
        <Confirm
          label="Save permissions"
          description="Permission changes affect every account assigned to this role and may end active sessions."
          action={async () => {
            await adminRequest(`admin/roles/${role.id}/permissions`, 'PUT', {
              permission_ids: selected,
            });
            onSaved();
          }}
        />
      )}
    </Card>
  );
}

export function RoleDetails({ id, permissions }: { id: string; permissions: string[] }) {
  const record = useAdminData<Role>(`admin/roles/${id}`);
  const [notice, setNotice] = useState('');
  const role = record.result?.data;
  function saved() {
    setNotice('Role updated.');
    record.reload();
  }

  return (
    <div className="space-y-5">
      <BackLink href={rolesPath}>Roles</BackLink>
      {role ? (
        <>
          <PageIntro
            title={role.name}
            action={!role.protected && <RoleEditor role={role} onSaved={saved} />}
          />
          {notice && <Alert tone="success">{notice}</Alert>}
          <Card>
            <Details
              values={[
                ['Slug', role.slug],
                ['Type', role.protected ? 'Built-in role' : 'Custom role'],
                ['Assigned users', role.users_count ?? '—'],
              ]}
            />
          </Card>
          <PermissionMatrix role={role} ownPermissions={permissions} onSaved={saved} />
          <Card className="space-y-3">
            <h2 className="font-semibold">Assigned users</h2>
            {role.users?.length ? (
              <ul className="divide-y divide-border">
                {role.users.map((user) => (
                  <li
                    key={user.id}
                    className="flex flex-wrap items-center justify-between gap-2 py-2 text-sm"
                  >
                    <span>{user.name}</span>
                    <StatusBadge status={user.account_status} />
                  </li>
                ))}
              </ul>
            ) : (
              <p className="text-sm text-text-secondary">No users are assigned to this role.</p>
            )}
            {role.users && (role.users_count ?? 0) > role.users.length && (
              <p className="text-sm text-text-secondary">
                Showing the first {role.users.length} of {role.users_count} users.
              </p>
            )}
          </Card>
        </>
      ) : (
        <LoadState error={record.error} reload={record.reload} />
      )}
    </div>
  );
}

export function Permissions() {
  const listing = useAdminData<Permission[]>('admin/permissions');
  const { params, update } = useTableParams(['q', 'group']);
  const search = params.get('q')?.toLocaleLowerCase().trim();
  const selectedGroup = params.get('group');
  const all = listing.result?.data;
  const groupOptions = [...new Set(all?.map((permission) => permission.group || 'Platform'))].map(
    (group): [string, string] => [group, humanLabel(group)],
  );
  const rows = all?.filter(
    (permission) =>
      (!selectedGroup || (permission.group || 'Platform') === selectedGroup) &&
      (!search || `${permission.name} ${permission.slug}`.toLocaleLowerCase().includes(search)),
  );

  return (
    <div className="space-y-5">
      <PageIntro
        title="Permissions"
        detail="See the capabilities that JobsMitra roles can grant."
      />
      {rows ? (
        <RecordsTable
          title="Permissions"
          searchLabel="Search permissions"
          params={params}
          update={update}
          rows={rows}
          filters={[{ key: 'group', label: 'All groups', options: groupOptions }]}
          columns={[
            {
              key: 'name',
              title: 'Permission',
              render: (permission) => <span className="font-semibold">{permission.name}</span>,
            },
            { key: 'slug', title: 'Capability', render: (permission) => permission.slug },
            {
              key: 'group',
              title: 'Group',
              render: (permission) => humanLabel(permission.group || 'Platform'),
            },
          ]}
        />
      ) : (
        <LoadState error={listing.error} reload={listing.reload} />
      )}
    </div>
  );
}
