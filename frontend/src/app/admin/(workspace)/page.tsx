import type { Metadata } from 'next';
import { Suspense } from 'react';
import { Overview } from '@/components/admin/overview';
import type { DashboardData } from '@/components/admin/dashboard-data';
import { adminGet, requireAdministrator } from '@/components/admin/server';
import AdminLoading from './loading';

export const metadata: Metadata = {
  title: 'Overview · JobsMitra Admin',
  robots: { index: false, follow: false },
};
type Query = Promise<{ [key: string]: string | string[] | undefined }>;

async function Dashboard({ searchParams }: { searchParams: Query }) {
  const [{ user, permissions }, query] = await Promise.all([requireAdministrator(), searchParams]);
  const params = new URLSearchParams();
  for (const key of ['range', 'from', 'to'] as const) {
    const value = query[key];
    if (typeof value === 'string') params.set(key, value);
  }
  const range =
    params.has('from') && params.has('to') ? 'custom' : (params.get('range') ?? 'last-30-days');
  const data = await adminGet<DashboardData>('admin/dashboard?' + params);

  return <Overview data={data} name={user.name} range={range} permissions={permissions} />;
}

export default function Admin({ searchParams }: { searchParams: Query }) {
  return (
    <Suspense fallback={<AdminLoading />}>
      <Dashboard searchParams={searchParams} />
    </Suspense>
  );
}
