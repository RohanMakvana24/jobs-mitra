import { Suspense } from 'react';
import { redirect } from 'next/navigation';
import { account } from '../../(auth)/account';
import { StudentProfile } from '@/features/student/profile';

async function Profile() {
  if (!(await account())) redirect('/login');
  return (
    <main className="mx-auto max-w-4xl space-y-5 p-5 sm:p-10">
      <h1 className="text-3xl font-semibold">Student profile</h1>
      <StudentProfile />
    </main>
  );
}

export default function Page() {
  return (
    <Suspense fallback={<p>Loading profile…</p>}>
      <Profile />
    </Suspense>
  );
}
