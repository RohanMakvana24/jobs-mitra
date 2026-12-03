import { apiHealth } from '@/services/api';

export default async function Home() {
  const health = await apiHealth();
  return (
    <main className="mx-auto flex min-h-screen max-w-3xl flex-col justify-center gap-6 px-6 py-16">
      <p className="text-sm font-semibold uppercase tracking-widest">Phase 01 · Foundation</p>
      <h1 className="text-5xl font-semibold">JobsMitra</h1>
      <p>Project foundation is being configured.</p>
      <section className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6">
        <h2 className="font-semibold">Laravel API connectivity</h2>
        <p role="status">
          {health
            ? `Connected · ${health.data.status}`
            : 'Unavailable · start Laravel or check NEXT_PUBLIC_API_URL'}
        </p>
      </section>
      <p>Temporary developer page. Current development phase: 01 foundation.</p>
    </main>
  );
}
