import { Suspense } from 'react';
import { redirect } from 'next/navigation';
import { account } from '../(auth)/account';
import { StudentDashboard } from '@/features/student/dashboard';

async function DashboardContent() {
  const user = await account();
  if (!user) redirect('/login');
  if (!user.email_verified) redirect('/verify-email');
  if (user.admin_access) redirect('/admin');
  return <StudentDashboard name={user.name} />;
}

export default function Dashboard() {
  return (
    <Suspense fallback={<p>Loading dashboard…</p>}>
      <DashboardContent />
    </Suspense>
  );
}
