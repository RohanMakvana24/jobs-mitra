import 'server-only';

import { cache } from 'react';
import { cookies } from 'next/headers';
import { redirect } from 'next/navigation';

export type Administrator = {
  id: number;
  name: string;
  email: string;
  admin_access: boolean;
  super_admin?: boolean;
  email_verified: boolean;
};

export async function adminGet<T>(path: string): Promise<T> {
  const backend = process.env.BACKEND_ORIGIN ?? 'http://127.0.0.1:8000';
  const response = await fetch(backend + '/api/v1/' + path, {
    cache: 'no-store',
    signal: AbortSignal.timeout(5000),
    headers: { Accept: 'application/json', Cookie: (await cookies()).toString() },
  });
  if (response.status === 401) redirect('/admin/login');
  if (!response.ok) throw new Error(`Administrative request failed (${response.status})`);
  return (await response.json()).data as T;
}

export const requireAdministrator = cache(async () => {
  if (!(await cookies()).size) redirect('/admin/login');
  let user: Administrator;

  try {
    user = await adminGet<Administrator>('auth/me');
  } catch (error) {
    if (error instanceof Error && error.message.endsWith('(403)')) redirect('/admin/login');
    throw error;
  }
  if (!user?.admin_access || !user.email_verified) redirect('/admin/login');

  return { user, permissions: await adminGet<string[]>('auth/permissions') };
});
