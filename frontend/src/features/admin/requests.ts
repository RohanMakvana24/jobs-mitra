'use client';

import { useEffect, useState } from 'react';

export type Pagination = {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
};

type Reply<T> = { data: T; meta?: Pagination };
type Load<T> = { result?: Reply<T>; error?: string };

export async function adminRequest<T>(
  path: string,
  method = 'GET',
  data?: unknown,
  signal?: AbortSignal,
): Promise<Reply<T>> {
  const headers: Record<string, string> = { Accept: 'application/json' };

  if (method !== 'GET') {
    const csrf = await fetch('/sanctum/csrf-cookie');
    const cookie = document.cookie.split('; ').find((item) => item.startsWith('XSRF-TOKEN='));

    if (!csrf.ok || !cookie)
      throw new Error('Could not initialize your session. Reload and retry.');
    headers['X-XSRF-TOKEN'] = decodeURIComponent(cookie.slice('XSRF-TOKEN='.length));
    headers['Content-Type'] = 'application/json';
  }

  const response = await fetch('/api/v1/' + path, {
    method,
    headers,
    signal,
    cache: 'no-store',
    body: data === undefined ? undefined : JSON.stringify(data),
  });
  if (response.status === 401 || response.status === 419) {
    window.location.assign(
      new URL(path.startsWith('student/') ? '/login' : '/admin/login', window.location.origin),
    );
    throw new Error('Sign in again to continue.');
  }

  const body = await response.json().catch(() => null);
  if (!response.ok) {
    if (response.status === 403) throw new Error('You do not have permission for this action.');
    if (response.status === 404) throw new Error('This record could not be found.');
    if (response.status === 429) throw new Error('Too many requests. Try again shortly.');
    const errors = Object.values(body?.errors ?? {}).flat();
    if (response.status === 422 || response.status === 409) {
      throw new Error(errors.join(' ') || body?.message || 'Check the submitted values.');
    }
    throw new Error('The request could not be completed. Try again.');
  }
  return body ?? {};
}

export function useAdminData<T>(path: string) {
  const [attempt, setAttempt] = useState(0);
  const key = path + '#' + attempt;
  const [state, setState] = useState<Load<T> & { key: string }>();

  useEffect(() => {
    const controller = new AbortController();
    adminRequest<T>(path, 'GET', undefined, controller.signal).then(
      (result) => {
        if (!controller.signal.aborted) setState({ key, result });
      },
      (error: unknown) => {
        if (!controller.signal.aborted) {
          setState({ key, error: error instanceof Error ? error.message : 'The request failed.' });
        }
      },
    );
    return () => controller.abort();
  }, [key, path]);

  return { ...(state?.key === key ? state : {}), reload: () => setAttempt((value) => value + 1) };
}
