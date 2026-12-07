import Link from 'next/link';
import { redirect } from 'next/navigation';
import { account } from './account';

export default async function AccountPanel({ admin = false }: { admin?: boolean }) {
  const user = await account();
  if (!user || (admin && !user.admin_access)) redirect(admin ? '/admin/login' : '/login');
  if (!user.email_verified) redirect('/verify-email');
  return (
    <main className="mx-auto max-w-2xl p-6">
      <h1 className="text-2xl font-bold">{admin ? 'Admin' : 'Dashboard'}</h1>
      <p>Welcome, {user.name}</p>
      {!admin && !user.admin_access && (
        <Link className="underline" href="/dashboard/profile">
          Student profile
        </Link>
      )}
    </main>
  );
}
