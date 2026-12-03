import 'server-only';
import { cookies } from 'next/headers';

export async function account(): Promise<{
  name: string;
  email_verified: boolean;
  admin_access: boolean;
} | null> {
  const cookie = (await cookies()).toString();
  if (!cookie) return null;
  const backend = process.env.BACKEND_ORIGIN ?? 'http://127.0.0.1:8000';
  const response = await fetch(backend + '/api/v1/auth/me', {
    cache: 'no-store',
    headers: { Accept: 'application/json', Cookie: cookie },
  });
  if ([401, 403].includes(response.status)) return null;
  if (!response.ok) throw new Error('Account lookup failed');
  return (await response.json()).data;
}
