'use client';

import Link from 'next/link';
import { Activity } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { HealthService } from './dashboard-data';

type Result = 'Core services healthy' | 'Degraded';
const storageKey = 'jobsmitra:core-health';

function readRecentHealth(): Result | null {
  try {
    const raw = sessionStorage.getItem(storageKey);
    if (!raw) return null;
    const { status, checkedAt } = JSON.parse(raw);
    const age = Date.now() - checkedAt;
    if (age >= 0 && age < 60_000 && (status === 'Core services healthy' || status === 'Degraded')) {
      return status;
    }
  } catch {
    // Health can still be checked when browser storage is unavailable.
  }
  return null;
}

export function HeaderHealth({ className }: { className: string }) {
  const [status, setStatus] = useState<'Not checked' | Result | 'Check unavailable'>('Not checked');

  useEffect(() => {
    const request = new AbortController();
    const timeout = setTimeout(() => request.abort(), 5000);
    let mounted = true;

    async function check() {
      try {
        await Promise.resolve();
        if (!mounted) return;
        const recent = readRecentHealth();
        if (recent) {
          setStatus(recent);
          return;
        }
        const response = await fetch('/api/v1/admin/system/health', {
          headers: { Accept: 'application/json' },
          signal: request.signal,
        });
        if (!response.ok) throw new Error('Health check unavailable');

        const { data }: { data: HealthService[] } = await response.json();
        const core = ['Laravel API', 'MySQL', 'Redis'];
        const healthy = core.every((name) =>
          data.some((service) => service.name === name && service.status === 'Healthy'),
        );
        const result = healthy ? 'Core services healthy' : 'Degraded';
        if (mounted) {
          setStatus(result);
          try {
            sessionStorage.setItem(
              storageKey,
              JSON.stringify({ status: result, checkedAt: Date.now() }),
            );
          } catch {
            // The in-memory result still describes the latest check.
          }
        }
      } catch {
        if (mounted) setStatus('Check unavailable');
      } finally {
        clearTimeout(timeout);
      }
    }
    void check();
    return () => {
      mounted = false;
      clearTimeout(timeout);
      request.abort();
    };
  }, []);

  return (
    <Link
      href="/admin/system/health"
      aria-label={`System health. ${status}`}
      title={`System health · ${status}`}
      className={`${className} relative`}
    >
      <Activity size={18} aria-hidden="true" />
      {status !== 'Not checked' && (
        <span
          aria-hidden="true"
          className={`absolute end-2.5 top-2.5 size-1.5 rounded-full ring-2 ring-surface ${status === 'Core services healthy' ? 'bg-success' : status === 'Degraded' ? 'bg-warning' : 'bg-text-muted'}`}
        />
      )}
    </Link>
  );
}
