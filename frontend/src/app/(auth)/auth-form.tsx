'use client';

import Link from 'next/link';
import { Button, Card, Input } from '@/components/ui';
import { useRouter, useSearchParams } from 'next/navigation';
import { useState, type SubmitEvent } from 'react';

const labels: Record<string, string> = {
  login: 'Student login',
  register: 'Create an account',
  'admin/login': 'Admin login',
  'forgot-password': 'Forgot password',
  'reset-password': 'Reset password',
  'verify-email': 'Verify your email',
};

export default function AuthForm({ mode }: { mode: string }) {
  const router = useRouter();
  const query = useSearchParams();
  const [message, setMessage] = useState('');
  const [pending, setPending] = useState(false);
  const register = mode === 'register';
  const reset = mode === 'reset-password';
  const verify = mode === 'verify-email';
  const login = mode === 'login' || mode === 'admin/login';

  async function submit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const fields = new FormData(event.currentTarget);
    const data: Record<string, string | boolean> = Object.fromEntries(
      [...fields.entries()].map(([key, value]) => [key, String(value)]),
    );
    if (mode === 'login') data.remember = fields.has('remember');
    if (reset) data.token = query.get('token') ?? '';
    setPending(true);
    setMessage('');
    try {
      const csrf = await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' });
      if (!csrf.ok) throw new Error();
      const cookie = document.cookie.split('; ').find((item) => item.startsWith('XSRF-TOKEN='));
      if (!cookie) throw new Error();
      const response = await fetch('/api/v1/auth/' + (verify ? 'email/resend' : mode), {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          'X-XSRF-TOKEN': decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)),
        },
        body: JSON.stringify(data),
      });
      const body = await response.json();
      if (!response.ok) {
        const errors = Object.values(body.errors ?? {})
          .flat()
          .filter((item) => typeof item === 'string');
        setMessage(errors.join(' ') || body.message || 'Request failed.');
        return;
      }
      if (login)
        router.replace(
          mode === 'admin/login'
            ? '/admin'
            : body.data.email_verified
              ? '/dashboard'
              : '/verify-email',
        );
      else if (reset) router.replace('/login');
      else setMessage(body.message || 'Request received. Check your email.');
    } catch {
      setMessage('Unable to complete your request. Please try again.');
    } finally {
      setPending(false);
    }
  }

  return (
    <main className="mx-auto grid min-h-dvh max-w-lg content-center p-4 sm:p-8">
      <Card className="space-y-5">
        <Link
          href="/"
          className="inline-block text-lg font-bold tracking-tight text-(--color-logo)"
        >
          JobsMitra
        </Link>
        <h1 className="text-3xl font-semibold tracking-tight">{labels[mode]}</h1>
        <form
          onSubmit={submit}
          className="space-y-4 [&_label]:text-sm [&_label]:font-medium [&_.jm-control]:mt-1"
        >
          {register && (
            <label className="block">
              Full name
              <Input name="name" autoComplete="name" required />
            </label>
          )}
          {!verify && (
            <label className="block">
              Email
              <Input
                name="email"
                type="email"
                defaultValue={query.get('email') ?? ''}
                autoComplete="email"
                required
              />
            </label>
          )}
          {(register || reset || login) && (
            <label className="block">
              Password
              <Input
                name="password"
                type="password"
                autoComplete={login ? 'current-password' : 'new-password'}
                required
              />
            </label>
          )}
          {(register || reset) && (
            <label className="block">
              Confirm password
              <Input
                name="password_confirmation"
                type="password"
                autoComplete="new-password"
                required
              />
            </label>
          )}
          {register && (
            <label className="block">
              <input name="accept_terms" type="checkbox" required /> I accept the terms and privacy
              policy
            </label>
          )}
          {mode === 'login' && (
            <label className="block">
              <input name="remember" type="checkbox" /> Remember me
            </label>
          )}
          <Button type="submit" className="w-full" pending={pending}>
            {verify ? 'Resend verification email' : labels[mode]}
          </Button>
        </form>
        <p role="status">{message}</p>
        <nav
          aria-label="Account options"
          className="flex flex-wrap gap-x-4 gap-y-2 text-sm underline underline-offset-4"
        >
          <Link href="/login">Login</Link>
          <Link href="/register">Register</Link>
          <Link href="/forgot-password">Forgot password</Link>
        </nav>
      </Card>
    </main>
  );
}
