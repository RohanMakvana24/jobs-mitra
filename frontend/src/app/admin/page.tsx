import { Suspense } from 'react';
import AccountPanel from '../(auth)/account-panel';

export default function Admin() {
  return (
    <Suspense fallback={<p>Loading…</p>}>
      <AccountPanel admin />
    </Suspense>
  );
}
