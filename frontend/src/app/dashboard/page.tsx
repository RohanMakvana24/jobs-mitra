import { Suspense } from 'react';
import AccountPanel from '../(auth)/account-panel';

export default function Dashboard() {
  return (
    <Suspense fallback={<p>Loading…</p>}>
      <AccountPanel />
    </Suspense>
  );
}
