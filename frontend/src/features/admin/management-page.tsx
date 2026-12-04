'use client';

import { Suspense } from 'react';
import { EmptyState } from '@/components/ui';
import { Accounts, AccountDetails } from './accounts';
import { AuditLogs } from './audit';
import { LoadState } from './management-ui';
import { useAdminData } from './requests';
import { Permissions, RoleDetails, Roles } from './roles';
import { AccountSecurity, type AdminIdentity, PersonalAccount } from './security';
import { Settings } from './settings';

type Props = { path: string; user?: AdminIdentity; permissions?: string[] };

function ResolveIdentity({ path }: { path: string }) {
  const user = useAdminData<AdminIdentity>('auth/me');
  const permissions = useAdminData<string[]>('auth/permissions');
  if (!user.result || !permissions.result) {
    return (
      <LoadState
        error={user.error ?? permissions.error}
        reload={() => {
          user.reload();
          permissions.reload();
        }}
      />
    );
  }
  return (
    <ManagementContent path={path} user={user.result.data} permissions={permissions.result.data} />
  );
}

function ManagementContent({
  path,
  user,
  permissions,
}: {
  path: string;
  user: AdminIdentity;
  permissions: string[];
}) {
  const [area, section, id] = path
    .replace(/^\/?admin\//, '')
    .replace(/^\/+|\/+$/g, '')
    .split('/');
  if (area === 'account') return <PersonalAccount user={user} />;
  if (area === 'security') return <AccountSecurity />;
  if (area === 'users' && (section === 'students' || section === 'administrators')) {
    return id && /^\d+$/.test(id) ? (
      <AccountDetails key={path} group={section} id={id} currentUserId={user.id} />
    ) : (
      <Accounts key={path} group={section} />
    );
  }
  if (area === 'users' && section === 'roles') {
    return id && /^\d+$/.test(id) ? (
      <RoleDetails key={path} id={id} permissions={permissions} />
    ) : (
      <Roles />
    );
  }
  if (area === 'users' && section === 'permissions') return <Permissions />;
  if (area === 'system' && section === 'audit-logs') return <AuditLogs />;
  if (
    area === 'settings' &&
    (section === 'general' || section === 'seo' || section === 'features')
  ) {
    return <Settings key={section} section={section} />;
  }

  return (
    <EmptyState title="Page unavailable" description="Open an available module from the sidebar." />
  );
}

export default function ManagementPage({ path, user, permissions }: Props) {
  return (
    <Suspense fallback={<LoadState reload={() => undefined} />}>
      {user && permissions ? (
        <ManagementContent path={path} user={user} permissions={permissions} />
      ) : (
        <ResolveIdentity path={path} />
      )}
    </Suspense>
  );
}
