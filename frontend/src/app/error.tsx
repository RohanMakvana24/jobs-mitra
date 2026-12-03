'use client';
import { Button, EmptyState } from '@/components/ui';

export default function Error({ reset }: { reset: () => void }) {
  return (
    <main className="mx-auto max-w-(--layout-form) p-(--layout-gutter)">
      <EmptyState
        title="Something went wrong"
        description="We could not load this page."
        action={<Button onClick={reset}>Try again</Button>}
      />
    </main>
  );
}
