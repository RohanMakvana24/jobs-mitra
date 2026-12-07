import { Suspense } from 'react';
import { redirect } from 'next/navigation';
import Link from 'next/link';
import { account } from '../../../(auth)/account';
import { StudentJob } from '@/features/student/dashboard';

type Params = Promise<{ slug: string }>;

async function Content({ params }: { params: Params }) {
  const user = await account();
  if (!user) redirect('/login');
  if (!user.email_verified) redirect('/verify-email');
  const { slug } = await params;
  return (
    <main className="mx-auto max-w-3xl space-y-5 p-5 sm:p-10">
      <h1 className="text-3xl font-semibold">Manage recruitment</h1>
      <div className="flex gap-4">
        <Link className="underline" href={'/jobs/' + encodeURIComponent(slug)}>
          Recruitment notice
        </Link>
        <Link className="underline" href="/dashboard">
          Dashboard
        </Link>
      </div>
      <StudentJob slug={slug} />
    </main>
  );
}

export default function Page({ params }: { params: Params }) {
  return (
    <Suspense fallback={<p>Loading recruitment…</p>}>
      <Content params={params} />
    </Suspense>
  );
}
