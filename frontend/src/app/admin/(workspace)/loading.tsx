import { Card, Skeleton } from '@/components/ui';

export default function AdminLoading() {
  return (
    <div
      role="status"
      aria-label="Loading administrative workspace"
      className="mx-auto grid max-w-6xl gap-4 p-6 sm:grid-cols-2"
    >
      {Array.from({ length: 4 }, (_, index) => (
        <Card key={index}>
          <Skeleton />
        </Card>
      ))}
    </div>
  );
}
