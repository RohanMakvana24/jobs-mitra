'use client';

import Link from 'next/link';
import { ArrowUpRight, Search, Users, X } from 'lucide-react';
import { useEffect, useRef, useState, type KeyboardEvent, type RefObject } from 'react';
import { canView, groups } from './navigation';

type UserResult = { id: number; name: string; email?: string; path: string };

export function CommandPalette({
  dialog,
  trigger,
  permissions,
  superAdmin,
}: {
  dialog: RefObject<HTMLDialogElement | null>;
  trigger: RefObject<HTMLButtonElement | null>;
  permissions: string[];
  superAdmin: boolean;
}) {
  const [query, setQuery] = useState('');
  const input = useRef<HTMLInputElement>(null);
  const [search, setSearch] = useState<{
    query: string;
    users: UserResult[];
    error?: boolean;
  } | null>(null);
  const term = query.trim();
  const lower = term.toLowerCase();
  const searchStudents = permissions.includes('admin.students');
  const searchAdministrators = permissions.includes('admin.administrators');
  const destinations = groups.flatMap((group) =>
    group.pages.flatMap((page) =>
      canView(page, permissions, superAdmin) &&
      !page.phase &&
      (page.label + ' ' + group.label).toLowerCase().includes(lower)
        ? [{ ...page, group: group.label, icon: group.icon }]
        : [],
    ),
  );
  const userSearchAvailable = searchStudents || searchAdministrators;
  const userResults = search?.query === term ? search : null;

  useEffect(() => {
    if (term.length < 2 || !userSearchAvailable) return;
    const request = new AbortController();
    const handle = setTimeout(async () => {
      try {
        const response = await fetch(`/api/v1/admin/search?q=${encodeURIComponent(term)}`, {
          headers: { Accept: 'application/json' },
          signal: request.signal,
        });
        if (!response.ok) throw new Error('User search failed');
        const body: {
          data: { id: number; name: string; email?: string; type: 'students' | 'administrators' }[];
        } = await response.json();
        setSearch({
          query: term,
          users: body.data.map((user) => ({
            ...user,
            path: `/admin/users/${user.type}/${user.id}`,
          })),
        });
      } catch {
        if (!request.signal.aborted) setSearch({ query: term, users: [], error: true });
      }
    }, 250);
    return () => {
      request.abort();
      clearTimeout(handle);
    };
  }, [term, userSearchAvailable]);

  function moveFocus(event: KeyboardEvent<HTMLDialogElement>) {
    if (!['ArrowDown', 'ArrowUp'].includes(event.key)) return;
    const links = [...event.currentTarget.querySelectorAll<HTMLAnchorElement>('a[href]')];
    if (!links.length) return;
    const index = links.findIndex((link) => link === event.target);
    if (event.target !== input.current && index === -1) return;
    event.preventDefault();
    if (event.key === 'ArrowDown') {
      links[(index + 1) % links.length]?.focus();
    } else if (index === 0) {
      input.current?.focus();
    } else {
      links[index === -1 ? links.length - 1 : index - 1]?.focus();
    }
  }

  return (
    <dialog
      ref={dialog}
      onKeyDown={moveFocus}
      aria-labelledby="admin-search-title"
      className="jm-card fixed inset-x-0 top-[min(14vh,7rem)] mx-auto max-h-[min(75dvh,620px)] w-[calc(100%-1.5rem)] max-w-[36rem] overflow-hidden shadow-(--shadow-overlay)"
      onClose={() => {
        setQuery('');
        setSearch(null);
        trigger.current?.focus();
      }}
    >
      <div className="flex max-h-[min(75dvh,620px)] flex-col">
        <h2 id="admin-search-title" className="sr-only">
          Search admin workspace
        </h2>
        <div className="flex shrink-0 items-center gap-3 border-b border-border px-4 has-[input:focus-visible]:shadow-[inset_0_-2px_var(--color-ring)]">
          <Search size={20} className="shrink-0 text-text-muted" aria-hidden="true" />
          <input
            ref={input}
            aria-label="Search pages and permitted users"
            autoFocus
            value={query}
            maxLength={100}
            onChange={(event) => setQuery(event.target.value)}
            className="min-h-14 min-w-0 flex-1 bg-surface text-base focus-visible:outline-none!"
            placeholder="Search pages or users…"
          />
          <button
            type="button"
            onClick={() => dialog.current?.close()}
            aria-label="Close search"
            className="flex size-10 shrink-0 items-center justify-center rounded-md text-text-muted hover:bg-surface-secondary"
          >
            <X size={19} />
          </button>
        </div>
        <div className="min-h-0 overflow-y-auto p-3">
          {!!destinations.length && (
            <section className="space-y-1">
              <h3 className="px-3 pt-1 pb-1 text-xs font-semibold text-text-muted">Pages</h3>
              <ul>
                {destinations.map(({ path, label, group, icon: Icon }) => (
                  <li key={path}>
                    <Link
                      prefetch={false}
                      href={path}
                      onClick={() => dialog.current?.close()}
                      className="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm hover:bg-surface-secondary"
                    >
                      <Icon size={17} className="shrink-0 text-text-secondary" aria-hidden="true" />
                      <span className="flex-1 font-medium">{label}</span>
                      <span className="hidden text-xs text-text-muted sm:inline">{group}</span>
                      <ArrowUpRight size={14} className="text-text-muted" aria-hidden="true" />
                    </Link>
                  </li>
                ))}
              </ul>
            </section>
          )}
          {!!userResults?.users.length && (
            <section className="space-y-1">
              <h3 className="px-3 pt-2 text-xs font-semibold text-text-muted">Users</h3>
              <ul>
                {userResults.users.map((user) => (
                  <li key={user.path}>
                    <Link
                      href={user.path}
                      prefetch={false}
                      onClick={() => dialog.current?.close()}
                      className="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm hover:bg-surface-secondary"
                    >
                      <Users
                        size={17}
                        className="shrink-0 text-text-secondary"
                        aria-hidden="true"
                      />
                      <span className="min-w-0 flex-1">
                        <span className="block truncate font-medium">{user.name}</span>
                        {user.email && (
                          <span className="block truncate text-xs text-text-muted">
                            {user.email}
                          </span>
                        )}
                      </span>
                      <ArrowUpRight size={14} className="text-text-muted" aria-hidden="true" />
                    </Link>
                  </li>
                ))}
              </ul>
            </section>
          )}
          <div role="status" className="text-sm text-text-secondary">
            {userResults?.error && (
              <p className="p-3">User search could not load. Try another search.</p>
            )}
            {userSearchAvailable && term.length >= 2 && !userResults && (
              <p className="p-3">Searching users…</p>
            )}
            {!destinations.length &&
              (!userSearchAvailable ||
                term.length < 2 ||
                (userResults && !userResults.error && !userResults.users.length)) && (
                <p className="p-3">No matching pages or users.</p>
              )}
          </div>
        </div>
      </div>
    </dialog>
  );
}
