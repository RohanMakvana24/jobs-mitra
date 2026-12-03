import { notFound } from 'next/navigation';
import { Suspense } from 'react';
import AuthForm from '../auth-form';

const pages = ['login', 'register', 'forgot-password', 'reset-password', 'verify-email'];

export default async function Page({ params }: { params: Promise<{ authPage: string }> }) {
  const { authPage } = await params;
  if (!pages.includes(authPage)) notFound();
  return (
    <Suspense fallback={<p>Loading…</p>}>
      <AuthForm mode={authPage} />
    </Suspense>
  );
}
