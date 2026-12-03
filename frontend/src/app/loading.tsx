import { Card, Skeleton } from '@/components/ui';

export default function Loading() {
  return (
    <main className="mx-auto max-w-(--layout-content) p-(--layout-gutter)" role="status">
      <Card>
        <span className="sr-only">Loading JobsMitra</span>
        <Skeleton />
      </Card>
    </main>
  );
}
