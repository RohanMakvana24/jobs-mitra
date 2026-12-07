'use client';

import Link from 'next/link';
import { usePathname, useRouter } from 'next/navigation';
import { useEffect, useRef, useState, useSyncExternalStore, type ReactNode } from 'react';
import {
  Activity,
  ArrowDownRight,
  Bell,
  ChevronDown,
  ChevronRight,
  ChevronsUpDown,
  Command,
  LogOut,
  Menu,
  Moon,
  PanelLeftClose,
  PanelLeftOpen,
  Search,
  Shield,
  Sun,
  UserRound,
  X,
} from 'lucide-react';
import { JobsMitraMark } from '@/components/jobsmitra-mark';
import { canView, groups, matchPage } from './navigation';
import type { Administrator } from './server';
import { CommandPalette } from './command-palette';
import { HeaderHealth } from './header-health';

function subscribeToSidebar(callback: () => void) {
  window.addEventListener('jobsmitra:sidebar', callback);
  window.addEventListener('storage', callback);
  return () => {
    window.removeEventListener('jobsmitra:sidebar', callback);
    window.removeEventListener('storage', callback);
  };
}

function sidebarCollapsed() {
  try {
    return localStorage.getItem('jobsmitra:sidebar') === 'collapsed';
  } catch {
    return false;
  }
}

function subscribeToTheme(callback: () => void) {
  window.addEventListener('jobsmitra:admin-theme', callback);
  window.addEventListener('storage', callback);
  return () => {
    window.removeEventListener('jobsmitra:admin-theme', callback);
    window.removeEventListener('storage', callback);
  };
}

function darkTheme() {
  try {
    return localStorage.getItem('jobsmitra:admin-theme') === 'dark';
  } catch {
    return false;
  }
}

function Brand({ collapsed = false }: { collapsed?: boolean }) {
  return (
    <Link href="/admin" aria-label="JobsMitra overview" className="flex min-w-0 items-center gap-3">
      <JobsMitraMark className="size-10 shrink-0" />
      {!collapsed && (
        <span className="text-lg leading-none font-bold tracking-tight text-logo">
          JobsMitra
          <span className="mt-1 block text-[11px] font-medium tracking-normal text-text-muted">
            Administration
          </span>
        </span>
      )}
    </Link>
  );
}

function Navigation({
  path,
  permissions,
  superAdmin,
  collapsed = false,
  onNavigate,
}: {
  path: string;
  permissions: string[];
  superAdmin: boolean;
  collapsed?: boolean;
  onNavigate?: () => void;
}) {
  const matched = matchPage(path);
  const activeGroup = matched?.group.label;
  const [toggle, setToggle] = useState<{ path: string; group: string | null } | null>(null);
  const expandedGroup = toggle?.path === path ? toggle.group : activeGroup;

  return (
    <nav
      className="min-h-0 flex-1 space-y-1 overflow-y-auto px-3 py-4 [scrollbar-width:thin]"
      aria-label="Admin navigation"
    >
      {groups.map((group, index) => {
        const allowed = group.pages.filter((page) => canView(page, permissions, superAdmin));
        if (!allowed.length) return null;

        const Icon = group.icon;
        const active = activeGroup === group.label;
        const open = expandedGroup === group.label;
        const panel = 'admin-nav-' + index;
        const anchor = '--' + panel;
        const links = (
          <ul
            className={
              collapsed ? 'space-y-0.5' : 'ms-5 mt-1 space-y-0.5 border-s border-border ps-2'
            }
          >
            {allowed.map((page) => {
              const selected = matched?.page.path === page.path;
              return (
                <li key={page.path}>
                  <Link
                    href={page.path}
                    onClick={(event) => {
                      onNavigate?.();
                      event.currentTarget.closest<HTMLElement>('[popover]')?.hidePopover();
                    }}
                    prefetch={false}
                    aria-current={selected ? 'page' : undefined}
                    className={`flex min-h-9 items-center rounded-md px-3 text-[13px] leading-tight ${selected ? 'admin-nav-current bg-surface-secondary font-bold text-primary' : 'text-text-secondary hover:bg-surface-secondary/75'}`}
                  >
                    {page.label}
                  </Link>
                </li>
              );
            })}
          </ul>
        );

        return (
          <div key={group.label}>
            <button
              type="button"
              title={collapsed ? group.label : undefined}
              aria-label={group.label}
              aria-expanded={collapsed ? undefined : open}
              popoverTarget={collapsed ? panel : undefined}
              style={collapsed ? { anchorName: anchor } : undefined}
              onClick={
                collapsed ? undefined : () => setToggle({ path, group: open ? null : group.label })
              }
              className={`flex min-h-11 w-full items-center rounded-[var(--radius-control)] text-start text-[13px] leading-tight font-semibold transition-colors motion-reduce:transition-none ${collapsed ? 'justify-center' : 'gap-3 px-3'} ${active ? 'admin-nav-group bg-surface-secondary text-primary' : 'text-text-secondary hover:bg-surface-secondary/75'}`}
            >
              <Icon size={17} className="shrink-0" aria-hidden="true" />
              {!collapsed && (
                <>
                  <span className="flex-1">{group.label}</span>
                  <ChevronDown size={14} className={open ? 'rotate-180' : ''} aria-hidden="true" />
                </>
              )}
            </button>
            {collapsed ? (
              <div
                id={panel}
                popover="auto"
                style={{ positionAnchor: anchor }}
                className="jm-card fixed inset-auto start-[76px] top-20 m-0 max-h-[calc(100dvh-2rem)] w-56 overflow-auto p-1.5 shadow-(--shadow-overlay) supports-[top:anchor(top)]:[top:clamp(12px,anchor(top),max(12px,calc(100dvh-29rem)))]"
              >
                <p className="px-3 pt-2 pb-1 text-xs font-semibold text-text-muted">
                  {group.label}
                </p>
                {links}
              </div>
            ) : open ? (
              links
            ) : null}
          </div>
        );
      })}
    </nav>
  );
}

export function AdminShell({
  user,
  permissions,
  children,
}: {
  user: Administrator;
  permissions: string[];
  children: ReactNode;
}) {
  const path = usePathname();
  const router = useRouter();
  const mobileMenu = useRef<HTMLDialogElement>(null);
  const menuTrigger = useRef<HTMLButtonElement>(null);
  const commandTrigger = useRef<HTMLButtonElement>(null);
  const palette = useRef<HTMLDialogElement>(null);
  const account = useRef<HTMLDetailsElement>(null);
  const collapsed = useSyncExternalStore(subscribeToSidebar, sidebarCollapsed, () => false);
  const prefersDark = useSyncExternalStore(subscribeToTheme, darkTheme, () => false);
  const [themeOverride, setThemeOverride] = useState<boolean>();
  const dark = themeOverride ?? prefersDark;

  function toggleTheme() {
    const next = !dark;
    try {
      localStorage.setItem('jobsmitra:admin-theme', next ? 'dark' : 'light');
      window.dispatchEvent(new Event('jobsmitra:admin-theme'));
    } catch {
      setThemeOverride(next);
    }
  }

  const [signingOut, setSigningOut] = useState(false);
  const [signOutError, setSignOutError] = useState(false);
  const current = matchPage(path);
  const currentName = current?.page.label ?? 'Administration';
  const initials = user.name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => Array.from(part)[0])
    .join('')
    .toUpperCase();

  useEffect(() => {
    function onKey(event: KeyboardEvent) {
      if (event.key === 'Escape' && account.current?.open) {
        account.current.open = false;
        account.current.querySelector('summary')?.focus();
      }
      const target = event.target;
      const typing =
        target instanceof HTMLElement &&
        Boolean(target.closest('input, textarea, select, [contenteditable="true"]'));
      if (
        (event.ctrlKey || event.metaKey) &&
        event.key.toLowerCase() === 'k' &&
        !typing &&
        !mobileMenu.current?.open
      ) {
        event.preventDefault();
        palette.current?.showModal();
      }
    }
    function onOutsideClick(event: PointerEvent) {
      if (
        account.current?.open &&
        event.target instanceof Node &&
        !account.current.contains(event.target)
      ) {
        account.current.open = false;
      }
    }
    document.addEventListener('keydown', onKey);
    document.addEventListener('pointerdown', onOutsideClick);
    return () => {
      document.removeEventListener('keydown', onKey);
      document.removeEventListener('pointerdown', onOutsideClick);
    };
  }, []);

  function toggleSidebar() {
    try {
      localStorage.setItem('jobsmitra:sidebar', collapsed ? 'expanded' : 'collapsed');
      window.dispatchEvent(new Event('jobsmitra:sidebar'));
    } catch {
      // The workspace remains navigable when browser storage is unavailable.
    }
  }

  async function logout() {
    setSigningOut(true);
    setSignOutError(false);
    try {
      const csrf = await fetch('/sanctum/csrf-cookie');
      const token = document.cookie.split('; ').find((item) => item.startsWith('XSRF-TOKEN='));
      if (!csrf.ok || !token) throw new Error('Sign-out initialization failed');
      const response = await fetch('/api/v1/auth/logout', {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'X-XSRF-TOKEN': decodeURIComponent(token.slice('XSRF-TOKEN='.length)),
        },
      });
      if (!response.ok) throw new Error('Sign-out failed');
      account.current?.removeAttribute('open');
      router.replace('/admin/login');
      router.refresh();
    } catch {
      setSignOutError(true);
    } finally {
      setSigningOut(false);
    }
  }

  const buttonClass =
    'flex size-11 shrink-0 items-center justify-center rounded-[var(--radius-control)] text-text-secondary hover:bg-surface-secondary hover:text-primary';

  return (
    <div
      className="admin-workspace min-h-dvh bg-background text-text-primary"
      data-theme={dark ? 'dark' : 'light'}
    >
      <a
        href="#admin-main"
        className="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-primary focus:p-3 focus:text-surface"
      >
        Skip to main content
      </a>
      <aside
        className={`admin-rail fixed inset-y-3 start-3 z-20 hidden flex-col rounded-[1.3rem] border border-border bg-surface motion-safe:transition-[width] md:flex ${collapsed ? 'w-[72px]' : 'w-[228px]'}`}
      >
        <div
          className={`flex h-17 shrink-0 items-center border-b border-border ${collapsed ? 'justify-center' : 'px-5'}`}
        >
          <Brand collapsed={collapsed} />
        </div>
        <Navigation
          path={path}
          permissions={permissions}
          superAdmin={Boolean(user.super_admin)}
          collapsed={collapsed}
        />
        {!collapsed && (
          <Link
            href="/admin/system/health"
            className="m-3 flex min-h-11 items-center gap-3 rounded-lg border border-border bg-background px-3 text-xs font-semibold text-text-secondary hover:bg-surface-secondary"
          >
            <Activity size={15} aria-hidden="true" />
            System health
            <ArrowDownRight className="ms-auto" size={14} aria-hidden="true" />
          </Link>
        )}
      </aside>

      <dialog
        ref={mobileMenu}
        aria-label="Admin navigation"
        onClose={() => menuTrigger.current?.focus()}
        className="admin-rail fixed inset-y-0 start-0 end-auto m-0 h-dvh max-h-dvh w-[min(280px,100%)] max-w-full border-e border-border bg-surface open:flex open:flex-col md:hidden"
      >
        <div className="flex h-17 shrink-0 items-center justify-between border-b border-border px-4">
          <Brand />
          <button
            type="button"
            aria-label="Close navigation"
            className={buttonClass}
            onClick={() => mobileMenu.current?.close()}
          >
            <X size={19} />
          </button>
        </div>
        <Navigation
          path={path}
          permissions={permissions}
          superAdmin={Boolean(user.super_admin)}
          onNavigate={() => mobileMenu.current?.close()}
        />
      </dialog>

      <div
        className={`min-w-0 motion-safe:transition-[margin-inline-start] ${collapsed ? 'md:ms-[84px]' : 'md:ms-[240px]'}`}
      >
        <header className="admin-topbar sticky top-0 z-10 flex h-16 min-w-0 items-center gap-1.5 border-b border-border px-2 sm:gap-3 sm:px-5 md:mx-4 md:rounded-b-2xl md:border-x">
          <button
            ref={menuTrigger}
            type="button"
            className={`${buttonClass} md:hidden`}
            onClick={() => mobileMenu.current?.showModal()}
            aria-label="Open navigation"
          >
            <Menu size={20} />
          </button>
          <button
            type="button"
            className={`${buttonClass} hidden md:flex`}
            onClick={toggleSidebar}
            aria-label={collapsed ? 'Expand sidebar' : 'Collapse sidebar'}
            aria-expanded={!collapsed}
            title={collapsed ? 'Expand sidebar' : 'Collapse sidebar'}
          >
            {collapsed ? <PanelLeftOpen size={19} /> : <PanelLeftClose size={19} />}
          </button>
          <nav className="flex min-w-0 flex-1 items-center gap-2 text-sm" aria-label="Breadcrumb">
            <Link
              href="/admin"
              className="hidden shrink-0 text-text-muted hover:underline lg:inline"
            >
              Admin
            </Link>
            <ChevronRight
              size={13}
              className="hidden shrink-0 text-text-muted lg:block"
              aria-hidden="true"
            />
            <span className="hidden truncate text-text-secondary xl:inline">
              {current?.group.label}
            </span>
            <ChevronRight
              size={13}
              className="hidden shrink-0 text-text-muted xl:block"
              aria-hidden="true"
            />
            <span aria-current="page" className="truncate font-semibold">
              {currentName}
            </span>
          </nav>
          <div className="ms-auto flex shrink-0 items-center gap-0.5 sm:gap-2">
            <button
              ref={commandTrigger}
              type="button"
              onClick={() => palette.current?.showModal()}
              aria-keyshortcuts="Control+K Meta+K"
              aria-label="Search admin workspace"
              className={`${buttonClass} xl:w-auto xl:gap-3 xl:border xl:border-border xl:bg-background xl:px-3`}
            >
              <Search size={17} className="shrink-0" aria-hidden="true" />
              <span className="hidden text-sm xl:inline">Search workspace</span>
              <kbd className="hidden items-center gap-0.5 rounded border border-border bg-surface px-1.5 py-0.5 font-sans text-xs xl:flex">
                <Command size={11} />K
              </kbd>
            </button>
            <button
              type="button"
              className={buttonClass}
              aria-label={dark ? 'Switch to light theme' : 'Switch to dark theme'}
              title={dark ? 'Switch to light theme' : 'Switch to dark theme'}
              onClick={toggleTheme}
            >
              {dark ? <Sun size={18} aria-hidden="true" /> : <Moon size={18} aria-hidden="true" />}
            </button>
            <HeaderHealth className={buttonClass} />
            <Link
              href="/admin/activity"
              aria-label="Administrative activity"
              title="Administrative activity"
              className={`${buttonClass} hidden sm:flex`}
            >
              <Bell size={18} />
            </Link>
            <details ref={account} className="relative">
              <summary
                aria-label="Account menu"
                className="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-lg px-1.5 hover:bg-surface-secondary [&::-webkit-details-marker]:hidden"
              >
                <span
                  className="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary text-[11px] font-semibold text-surface"
                  aria-hidden="true"
                >
                  {initials}
                </span>
                <span className="hidden max-w-28 truncate text-sm font-semibold xl:block">
                  {user.name}
                </span>
                <ChevronsUpDown
                  size={14}
                  className="hidden text-text-muted sm:block"
                  aria-hidden="true"
                />
              </summary>
              <div className="absolute end-0 top-[calc(100%+8px)] z-20 w-56 rounded-xl border border-border bg-surface p-1.5 shadow-(--shadow-overlay)">
                <div className="border-b border-border px-3 py-2">
                  <p className="truncate text-sm font-semibold">{user.name}</p>
                  <p className="truncate text-xs text-text-muted">{user.email}</p>
                </div>
                {[
                  ['/admin/account', 'My Account', UserRound],
                  ['/admin/security', 'Security Settings', Shield],
                  ['/admin/security#active-sessions', 'Active Sessions', Activity],
                ].map(([href, label, Icon]) => {
                  const ItemIcon = Icon as typeof Activity;
                  return (
                    <Link
                      key={String(href)}
                      href={String(href)}
                      onClick={() => account.current?.removeAttribute('open')}
                      className="flex min-h-10 items-center gap-2 rounded-md px-3 text-sm hover:bg-surface-secondary"
                    >
                      <ItemIcon size={15} aria-hidden="true" />
                      {String(label)}
                    </Link>
                  );
                })}
                <button
                  type="button"
                  onClick={logout}
                  disabled={signingOut}
                  className="flex min-h-10 w-full items-center gap-2 rounded-md px-3 text-sm text-destructive hover:bg-error-surface"
                >
                  <LogOut size={15} aria-hidden="true" />
                  {signingOut ? 'Signing out…' : 'Logout'}
                </button>
                {signOutError && (
                  <p role="alert" className="px-3 pb-2 text-xs text-destructive">
                    Unable to sign out. Try again.
                  </p>
                )}
              </div>
            </details>
          </div>
        </header>
        <main
          id="admin-main"
          tabIndex={-1}
          className="mx-auto min-w-0 max-w-[1600px] px-3 py-6 sm:px-6 sm:py-8 xl:px-8"
        >
          {children}
        </main>
      </div>
      <CommandPalette
        dialog={palette}
        trigger={commandTrigger}
        permissions={permissions}
        superAdmin={Boolean(user.super_admin)}
      />
    </div>
  );
}
