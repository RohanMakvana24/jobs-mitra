'use client';

import { Alert, Button } from '@/components/ui';

export default function AdminError({ reset }: { reset: () => void }) {
  return (
    <div className="mx-auto max-w-xl space-y-4 p-6">
      <Alert tone="error">
        The administrative workspace could not load. Try again in a moment.
      </Alert>
      <Button onClick={reset}>Try again</Button>
    </div>
  );
}
