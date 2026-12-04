'use client';

import Link from 'next/link';
import { useRouter, useSearchParams } from 'next/navigation';
import { useState, type ReactNode, type SubmitEvent } from 'react';
import { EyeIcon, EyeOffIcon } from 'lucide-react';
import Login, {
  AuthShell,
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
    <Field className='gap-2'>
      <FieldLabel htmlFor={id} className='leading-5'>
        {label}
      </FieldLabel>
      <InputGroup>
        <InputGroupInput
          id={id}
          name={name}
          type={visible ? 'text' : 'password'}
          autoComplete={autoComplete}
          required
          placeholder='••••••••••••••••'
        />
        <InputGroupAddon align='inline-end' className='pr-1.5'>
          <Button
            type='button'
            variant='ghost'
            size='icon'
            aria-pressed={visible}
            onClick={() => setVisible((current) => !current)}
            className='text-muted-foreground rounded-l-none hover:bg-transparent'
          >
            {visible ? <EyeOffIcon aria-hidden='true' /> : <EyeIcon aria-hidden='true' />}
            <span className='sr-only'>{visible ? 'Hide password' : 'Show password'}</span>
          </Button>
        </InputGroupAddon>
      </InputGroup>
    </Field>
  );
}

const accountLinks = (
  <nav
    aria-label='Account options'
    className='mt-6 flex flex-wrap gap-x-4 gap-y-2 text-sm text-muted-foreground underline underline-offset-4'
  >
    <Link href='/login'>Login</Link>
    <Link href='/register'>Register</Link>
    <Link href='/forgot-password'>Forgot password</Link>
  </nav>
);

export default function AuthForm({ mode }: { mode: string }) {
  const router = useRouter();
  const query = useSearchParams();
  const [message, setMessage] = useState('');
  const [pending, setPending] = useState(false);
  const register = mode === 'register';
  const reset = mode === 'reset-password';
  const verify = mode === 'verify-email';
  const login = mode === 'login' || mode === 'admin/login';
  const admin = mode === 'admin/login';

  async function send(data: Record<string, string | boolean>) {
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
          admin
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

  async function submit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const fields = new FormData(event.currentTarget);
    const data: Record<string, string | boolean> = Object.fromEntries(
      [...fields.entries()].map(([key, value]) => [key, String(value)]),
    );
    if (reset) data.token = query.get('token') ?? '';
    await send(data);
  }

  const status: ReactNode = message ? (
    <p role='status' className='mt-4 rounded-lg bg-muted p-3 text-sm text-foreground'>
      {message}
    </p>
  ) : undefined;

  if (login) {
    return (
      <Login
        brandName='JobsMitra'
        title={labels[mode]}
        description={descriptions[mode]}
        submitLabel='Sign in'
        quickLogins={[
          {
            label: admin ? 'Student login' : 'Admin login',
            onClick: () => router.push(admin ? '/login' : '/admin/login'),
          },
        ]}
        forgotPasswordHref={admin ? undefined : '/forgot-password'}
        signUpHref={admin ? undefined : '/register'}
        onSubmit={(values) =>
          void send({
            email: values.email,
            password: values.password,
            remember: values.rememberMe,
          })
        }
        pending={pending}
        status={status}
        footer={admin ? undefined : accountLinks}
      />
    );
  }

  return (
    <AuthShell
      brandName='JobsMitra'
      title={labels[mode]}
      description={descriptions[mode]}
      footer={accountLinks}
    >
      <form onSubmit={submit}>
        <FieldGroup className='gap-4'>
          {register && (
            <Field className='gap-2'>
              <FieldLabel htmlFor='name' className='leading-5'>
                Full name
              </FieldLabel>
              <Input
                id='name'
                name='name'
                autoComplete='name'
                required
                placeholder='Enter your full name'
              />
            </Field>
          )}
          {!verify && (
            <Field className='gap-2'>
              <FieldLabel htmlFor='email' className='leading-5'>
                Email address
              </FieldLabel>
              <Input
                id='email'
                name='email'
                type='email'
                defaultValue={query.get('email') ?? ''}
                autoComplete='email'
                required
                placeholder='Enter your email address'
              />
            </Field>
          )}
          {(register || reset) && (
            <>
              <PasswordField
                id='password'
                name='password'
                label='Password'
                autoComplete='new-password'
              />
              <PasswordField
                id='password_confirmation'
                name='password_confirmation'
                label='Confirm password'
                autoComplete='new-password'
              />
            </>
          )}
          {register && (
            <Field orientation='horizontal' className='flex items-center gap-2'>
              <Checkbox id='accept_terms' name='accept_terms' required />
              <FieldLabel htmlFor='accept_terms' className='text-muted-foreground'>
                I accept the terms and privacy policy
              </FieldLabel>
            </Field>
          )}
          <Field>
            <Button type='submit' className='w-full' disabled={pending} aria-busy={pending}>
              {verify ? 'Resend verification email' : submitLabels[mode]}
            </Button>
          </Field>
        </FieldGroup>
      </form>
      {status}
    </AuthShell>
  );
}
