'use client';

import { usePathname, useRouter, useSearchParams } from 'next/navigation';

export type Permission = { id: number; name: string; slug: string; group?: string | null };

export type Role = {
  id: number;
  name: string;
  slug: string;
  permissions?: Permission[];
  users_count?: number;
  protected?: boolean;
  users?: { id: number; name: string; account_status: string }[];
};

export type Account = {
  id: number;
  name: string;
  email: string;
  account_status: 'active' | 'suspended' | 'disabled';
  email_verified: boolean;
  created_at: string;
  last_login_at?: string | null;
  completion_percent?: number | null;
  roles: Role[];
  profile?: Record<string, unknown> | null;
  education?: Record<string, unknown>[];
  preferences?: Record<string, unknown> | Record<string, unknown>[];
  counts?: Record<string, number>;
  activity?: { id?: number; action: string; created_at: string }[];
};

export function useTableParams(keys: string[]) {
  const current = useSearchParams();
  const router = useRouter();
  const pathname = usePathname();
  const params = new URLSearchParams(current.toString());
  const query = new URLSearchParams([...params].filter(([key]) => keys.includes(key)));
  function update(values: Record<string, string>) {
    const next = new URLSearchParams(params);
    Object.entries(values).forEach(([key, value]) => {
      if (value.trim()) next.set(key, value.trim());
      else next.delete(key);
    });
    router.replace(pathname + (next.size ? '?' + next : ''), { scroll: false });
  }
  return { params, query, update };
}

export function humanLabel(key: string) {
  return key.replace(/[-_.]+/g, ' ').replace(/^./, (character) => character.toUpperCase());
}
