import { Suspense } from 'react';
import AuthForm from '../../(auth)/auth-form';

export default function AdminLogin() {
  return (
    <Suspense fallback={<p>Loading…</p>}>
      <AuthForm mode="admin/login" />
    </Suspense>
  );
}
