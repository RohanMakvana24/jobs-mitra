import type { ComponentProps, ReactNode } from 'react';

export type Tone = 'success' | 'warning' | 'error' | 'information' | 'neutral' | 'upcoming';
type ButtonVariant = 'primary' | 'secondary' | 'outline' | 'ghost' | 'destructive' | 'text';

export function Button({
  variant = 'primary',
  pending = false,
  children,
  className = '',
  disabled,
  type = 'button',
  ...props
}: ComponentProps<'button'> & { variant?: ButtonVariant; pending?: boolean }) {
  return (
    <button
      {...props}
      type={type}
      disabled={disabled || pending}
      aria-busy={pending}
      className={`jm-button jm-${variant} ${className}`}
    >
      {pending && <Spinner />}
      {children}
    </button>
  );
}

export function Field({
  id,
  label,
  hint,
  error,
  children,
}: {
  id: string;
  label: string;
  hint?: string;
  error?: string;
  children: ReactNode;
}) {
  return (
    <div className="space-y-1">
      <label className="block text-sm font-semibold" htmlFor={id}>
        {label}
      </label>
      {children}
      {hint && (
        <p id={id + '-hint'} className="text-sm text-(--color-muted-foreground)">
          {hint}
        </p>
      )}
      {error && (
        <p id={id + '-error'} className="text-sm text-(--color-error)">
          {error}
        </p>
      )}
    </div>
  );
}

export function Input({ className = '', ...props }: ComponentProps<'input'>) {
  return <input {...props} className={`jm-control w-full ${className}`} />;
}

export function Card({ children, className = '', ...props }: ComponentProps<'section'>) {
  return (
    <section {...props} className={`jm-card p-5 sm:p-6 ${className}`}>
      {children}
    </section>
  );
}

export function Badge({ tone = 'neutral', children }: { tone?: Tone; children: ReactNode }) {
  return <span className={`jm-badge jm-${tone}`}>{children}</span>;
}

export function Alert({ tone = 'information', children }: { tone?: Tone; children: ReactNode }) {
  return (
    <div role={tone === 'error' ? 'alert' : 'status'} className={`jm-${tone} rounded-xl p-4`}>
      {children}
    </div>
  );
}

export function Spinner() {
  return (
    <span
      aria-hidden="true"
      className="inline-block size-4 rounded-full border-2 border-current border-e-transparent motion-safe:animate-spin"
    />
  );
}

export function Skeleton() {
  return (
    <div aria-hidden="true" className="jm-skeleton space-y-3 motion-safe:animate-pulse">
      <div className="h-5 w-1/2 rounded bg-(--color-muted)" />
      <div className="h-4 w-4/5 rounded bg-(--color-muted)" />
    </div>
  );
}

export function EmptyState({
  title,
  description,
  action,
}: {
  title: string;
  description: string;
  action?: ReactNode;
}) {
  return (
    <Card className="space-y-3 text-center">
      <h3 className="font-semibold">{title}</h3>
      <p className="text-sm text-(--color-muted-foreground)">{description}</p>
      {action}
    </Card>
  );
}
