import { Suspense } from 'react';
import { redirect } from 'next/navigation';
import Link from 'next/link';
import { account } from '../../../(auth)/account';
import { EligibilityResults } from '@/features/student/profile';

type Params = Promise<{ slug: string }>;

async function Results({ params }: { params: Params }) {
  if (!(await account())) redirect('/login');
  const { slug } = await params;
  return (
    <main className="mx-auto max-w-4xl space-y-5 p-5 sm:p-10">
      <h1 className="text-3xl font-semibold">Eligibility check</h1>
      <div className="flex gap-4">
        <Link className="underline" href={'/jobs/' + encodeURIComponent(slug)}>
          Recruitment notice
        </Link>
        <Link className="underline" href="/dashboard/profile">
          Update profile
        </Link>
      </div>
      <EligibilityResults slug={slug} />
    </main>
  );
}

export default function Page({ params }: { params: Params }) {
  return (
    <Suspense fallback={<p>Loading eligibility…</p>}>
      <Results params={params} />
    </Suspense>
  );
}
