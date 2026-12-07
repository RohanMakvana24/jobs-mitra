'use client';

import Link from 'next/link';
import { useRouter, useSearchParams } from 'next/navigation';
import { useEffect, useRef, useState, type SubmitEvent } from 'react';
import { EyeIcon, EyeOffIcon, Mail, MailCheck, ShieldCheck } from 'lucide-react';
import { AuthCard, AuthSubmit } from '@/components/ui/auth-card';
import {
  Button,
  Checkbox,
  Field,
  FieldGroup,
  FieldLabel,
  Input,
  InputGroup,
  InputGroupAddon,
  InputGroupInput,
} from '@/components/ui/shadcn-studio-login-page-01';

const labels: Record<string, string> = {
  login: 'Student login',
  register: 'Create an account',
  'admin/login': 'Admin login',
  'forgot-password': 'Forgot password',
  'reset-password': 'Reset password',
  'verify-email': 'Verify your email',
};

const descriptions: Record<string, string> = {
  login: 'Sign in to see your saved jobs and alerts.',
  register: 'Create an account to follow recruitments.',
  'admin/login': 'Sign in to manage JobsMitra content.',
  'forgot-password': 'We will email you a link to reset your password.',
  'reset-password': 'Choose a new password for your account.',
  'verify-email': 'Check your inbox for the verification link.',
};

const submitLabels: Record<string, string> = {
  register: 'Create account',
  'forgot-password': 'Send reset link',
  'reset-password': 'Reset password',
  'verify-email': 'Resend verification email',
};

function PasswordField({
  id,
  name,
  label,
  autoComplete,
}: {
  id: string;
  name: string;
  label: string;
  autoComplete: string;
}) {
  const [visible, setVisible] = useState(false);
  return (
    <Field className="gap-2">
      <FieldLabel htmlFor={id} className="leading-5">
        {label}
      </FieldLabel>
      <InputGroup className="min-h-[3.25rem] rounded-xl border-border bg-background">
        <InputGroupInput
          id={id}
          name={name}
          type={visible ? 'text' : 'password'}
          autoComplete={autoComplete}
          required
          placeholder="••••••••••••••••"
        />
        <InputGroupAddon align="inline-end" className="pr-1.5">
          <Button
            type="button"
            variant="ghost"
            size="icon"
            aria-pressed={visible}
            onClick={() => setVisible((current) => !current)}
            className="text-muted-foreground rounded-l-none hover:bg-transparent"
          >
            {visible ? <EyeOffIcon aria-hidden="true" /> : <EyeIcon aria-hidden="true" />}
            <span className="sr-only">{visible ? 'Hide password' : 'Show password'}</span>
          </Button>
        </InputGroupAddon>
      </InputGroup>
    </Field>
  );
}

const accountLinks = (
  <nav
    aria-label="Account options"
    className="flex flex-wrap justify-center gap-x-4 gap-y-2 text-xs text-text-secondary underline underline-offset-4"
  >
    <Link href="/login">Login</Link>
    <Link href="/register">Register</Link>
    <Link href="/forgot-password">Forgot password</Link>
  </nav>
);

export default function AuthForm({ mode }: { mode: string }) {
  const router = useRouter();
  const query = useSearchParams();
  const [feedback, setFeedback] = useState<{ text: string; error?: boolean }>();
  const [email, setEmail] = useState(query.get('email') ?? '');
  const [passwordStep, setPasswordStep] = useState(false);
  const stepFocus = useRef(false);
  const formRef = useRef<HTMLFormElement>(null);
  const [pending, setPending] = useState(false);
  const register = mode === 'register';
  const reset = mode === 'reset-password';
  const verify = mode === 'verify-email';
  const login = mode === 'login' || mode === 'admin/login';
  const admin = mode === 'admin/login';

  useEffect(() => {
    if (!stepFocus.current) return;
    const field = passwordStep ? '#password' : '#email';
    formRef.current?.querySelector<HTMLInputElement>(field)?.focus();
  }, [passwordStep]);

  async function send(data: Record<string, string | boolean>) {
    if (pending) return;
    setPending(true);
    setFeedback(undefined);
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
        setFeedback({ text: errors.join(' ') || body.message || 'Request failed.', error: true });
        return;
      }
      if (login)
        router.replace(
          admin ? '/admin' : body.data.email_verified ? '/dashboard' : '/verify-email',
        );
      else if (reset) router.replace('/login');
      else setFeedback({ text: body.message || 'Request received. Check your email.' });
    } catch {
      setFeedback({ text: 'Unable to complete your request. Please try again.', error: true });
    } finally {
      setPending(false);
    }
  }

  async function submit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    if (login && !passwordStep) {
      stepFocus.current = true;
      setEmail(email.trim());
      setPasswordStep(true);
      return;
    }
    const fields = new FormData(event.currentTarget);
    if (login) {
      await send({
        email,
        password: String(fields.get('password') ?? ''),
        remember: !admin && fields.has('remember'),
      });
      return;
    }
    const data: Record<string, string | boolean> = Object.fromEntries(
      [...fields.entries()].map(([key, value]) => [key, String(value)]),
    );
    if (reset) data.token = query.get('token') ?? '';
    await send(data);
  }

  const status = feedback && (
    <p
      role={feedback.error ? 'alert' : 'status'}
      className={`auth-reveal mt-4 rounded-xl border px-3 py-2.5 text-sm break-words ${feedback.error ? 'border-error/20 bg-error-surface text-error' : 'border-border bg-background text-text-primary'}`}
    >
      {feedback.text}
    </p>
  );

  if (login) {
    return (
      <AuthCard
        title={labels[mode]}
        description={descriptions[mode]}
        context={admin ? 'Admin workspace' : 'Student account'}
        footer={
          <nav
            aria-label="Account options"
            className="flex flex-wrap justify-center gap-x-4 gap-y-2 text-xs text-text-secondary underline underline-offset-4"
          >
            <Link href={admin ? '/login' : '/admin/login'}>
              {admin ? 'Student login' : 'Admin login'}
            </Link>
            {!admin && <Link href="/register">Create account</Link>}
          </nav>
        }
      >
        <form ref={formRef} onSubmit={submit} aria-labelledby="auth-heading" aria-busy={pending}>
          <div className="auth-reveal space-y-3" hidden={passwordStep}>
            <Field className="gap-1.5">
              <FieldLabel htmlFor="email">Email address</FieldLabel>
              <div className="relative">
                <Mail
                  size={16}
                  className="pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 text-text-muted"
                  aria-hidden="true"
                />
                <Input
                  id="email"
                  name="email"
                  type="email"
                  autoComplete="username"
                  autoCapitalize="none"
                  spellCheck={false}
                  required
                  placeholder="you@example.com"
                  value={email}
                  onChange={(event) => setEmail(event.target.value)}
                  className="h-[3.25rem] rounded-xl border-border bg-background ps-10"
                />
              </div>
            </Field>
            <AuthSubmit label="Continue" />
          </div>
          {passwordStep && (
            <div className="auth-reveal space-y-3">
              <div className="flex items-center gap-2 rounded-xl border border-border bg-background px-3 py-2.5 text-sm">
                <Mail size={15} className="shrink-0 text-text-muted" aria-hidden="true" />
                <span className="min-w-0 flex-1 break-all">{email}</span>
                <button
                  type="button"
                  disabled={pending}
                  className="shrink-0 rounded px-1 text-xs font-semibold underline underline-offset-4"
                  onClick={() => {
                    setFeedback(undefined);
                    setPasswordStep(false);
                  }}
                >
                  Change email
                </button>
              </div>
              <PasswordField
                id="password"
                name="password"
                label="Password"
                autoComplete="current-password"
              />
              {!admin && (
                <div className="flex flex-wrap items-center justify-between gap-x-2 gap-y-2 text-xs">
                  <label className="flex min-h-8 items-center gap-2 text-text-secondary">
                    <input name="remember" type="checkbox" className="size-4 accent-primary" />
                    Remember me
                  </label>
                  <Link
                    href="/forgot-password"
                    className="rounded font-semibold underline underline-offset-4"
                  >
                    Forgot password?
                  </Link>
                </div>
              )}
              <AuthSubmit label="Sign in" pendingLabel="Signing in…" pending={pending} />
            </div>
          )}
          {status}
        </form>
      </AuthCard>
    );
  }

  return (
    <AuthCard
      title={labels[mode]}
      description={descriptions[mode]}
      context={verify ? 'Email verification' : 'Student account'}
      footer={
        verify ? (
          <nav
            aria-label="Account options"
            className="flex flex-wrap justify-center gap-x-4 gap-y-2 text-xs text-text-secondary underline underline-offset-4"
          >
            <Link href="/login">Back to login</Link>
            <Link href="/dashboard">Continue to dashboard</Link>
          </nav>
        ) : (
          accountLinks
        )
      }
    >
      <form onSubmit={submit} aria-labelledby="auth-heading" aria-busy={pending}>
        {verify && (
          <div className="auth-reveal mb-4 flex items-center gap-3 rounded-xl border border-border bg-background p-3">
            <span className="grid size-10 shrink-0 place-items-center rounded-lg bg-surface text-primary">
              {feedback && !feedback.error ? (
                <MailCheck size={20} aria-hidden="true" />
              ) : (
                <ShieldCheck size={20} aria-hidden="true" />
              )}
            </span>
            <p className="text-xs leading-relaxed text-text-secondary">
              Open the link from JobsMitra, then continue to your dashboard.
            </p>
          </div>
        )}
        <FieldGroup className="gap-4">
          {register && (
            <Field className="gap-2">
              <FieldLabel htmlFor="name" className="leading-5">
                Full name
              </FieldLabel>
              <Input
                id="name"
                name="name"
                autoComplete="name"
                required
                placeholder="Enter your full name"
              />
            </Field>
          )}
          {!verify && (
            <Field className="gap-2">
              <FieldLabel htmlFor="email" className="leading-5">
                Email address
              </FieldLabel>
              <Input
                id="email"
                name="email"
                type="email"
                defaultValue={query.get('email') ?? ''}
                autoComplete="email"
                required
                placeholder="Enter your email address"
              />
            </Field>
          )}
          {(register || reset) && (
            <>
              <PasswordField
                id="password"
                name="password"
                label="Password"
                autoComplete="new-password"
              />
              <PasswordField
                id="password_confirmation"
                name="password_confirmation"
                label="Confirm password"
                autoComplete="new-password"
              />
            </>
          )}
          {register && (
            <Field orientation="horizontal" className="flex items-center gap-2">
              <Checkbox id="accept_terms" name="accept_terms" required />
              <FieldLabel htmlFor="accept_terms" className="text-muted-foreground">
                I accept the terms and privacy policy
              </FieldLabel>
            </Field>
          )}
          <Field>
            <AuthSubmit
              label={submitLabels[mode]}
              pendingLabel={verify ? 'Sending verification email…' : 'Submitting…'}
              pending={pending}
            />
          </Field>
        </FieldGroup>
      </form>
      {status}
    </AuthCard>
  );
}
