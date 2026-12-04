import { Suspense, type ReactNode } from 'react';
import { AdminShell } from '@/components/admin/shell';
import { requireAdministrator } from '@/components/admin/server';
import AdminLoading from './loading';

async function ProtectedWorkspace({ children }: { children: ReactNode }) {
  const { user, permissions } = await requireAdministrator();
  return (
    <AdminShell user={user} permissions={permissions}>
      {children}
    </AdminShell>
  );
}

export default function Layout({ children }: { children: ReactNode }) {
  return (
    <Suspense fallback={<AdminLoading />}>
      <ProtectedWorkspace>{children}</ProtectedWorkspace>
    </Suspense>
  );
}
