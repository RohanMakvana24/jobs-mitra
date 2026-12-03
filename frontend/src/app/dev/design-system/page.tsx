import { notFound } from 'next/navigation';
import {
  Alert,
  Badge,
  Button,
  Card,
  EmptyState,
  Field,
  Input,
  Skeleton,
  type Tone,
} from '@/components/ui';
import { Dialog } from '@/components/dialog';
import { DataTable } from '@/components/data-table';
import {
  DocumentCard,
  ImportantDates,
  RecruitmentCard,
  RecruitmentTimeline,
} from '@/components/recruitment';

const tones: Tone[] = ['success', 'warning', 'error', 'information', 'neutral', 'upcoming'];
const tokens = [
  'primary',
  'primary-hover',
  'background',
  'surface',
  'surface-secondary',
  'border',
  'logo',
  'text-primary',
  'text-secondary',
  'text-muted',
];

export default function DesignSystemPage() {
  if (process.env.NODE_ENV !== 'development') notFound();

  return (
    <main className="mx-auto max-w-6xl space-y-8 px-4 py-12 sm:px-8">
      <header className="space-y-2 border-b border-(--color-border) pb-6">
        <p className="text-sm font-semibold text-(--color-muted-foreground)">JobsMitra</p>
        <h1 className="text-4xl font-semibold tracking-tight sm:text-5xl">Design system</h1>
        <p className="text-(--color-muted-foreground)">
          Development playground with fictional examples.
        </p>
      </header>
      <Card className="space-y-4">
        <h2 className="text-xl font-semibold">Foundations</h2>
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-5">
          {tokens.map((token) => (
            <div key={token} className="space-y-1">
              <div
                className="h-12 rounded-lg border border-(--color-border)"
                style={{ backgroundColor: 'var(--color-' + token + ')' }}
              />
              <p className="text-sm">{token}</p>
            </div>
          ))}
        </div>
        <div className="flex flex-wrap gap-2">
          {tones.map((tone) => (
            <Badge key={tone} tone={tone}>
              {tone}
            </Badge>
          ))}
        </div>
        <p lang="gu" className="text-xl">
          ગુજરાતી ભરતી માહિતી
        </p>
      </Card>
      <div className="grid gap-4 lg:grid-cols-2">
        <Card className="space-y-4">
          <h2 className="text-xl font-semibold">Controls</h2>
          <div className="flex flex-wrap gap-2">
            <Button>Primary</Button>
            <Button variant="secondary">Secondary</Button>
            <Button variant="outline">Outline</Button>
            <Button variant="ghost">Ghost</Button>
            <Button variant="destructive">Delete</Button>
            <Button variant="text">Details</Button>
            <Button pending>Saving</Button>
            <Button disabled>Disabled</Button>
          </div>
          <Field
            id="demo-email"
            label="Email"
            hint="Fictional example"
            error="Enter a valid email."
          >
            <Input
              id="demo-email"
              type="email"
              aria-invalid
              aria-describedby="demo-email-hint demo-email-error"
              defaultValue="example"
            />
          </Field>
          <Field id="demo-date" label="Date">
            <Input id="demo-date" type="date" />
          </Field>
          <label className="block">
            <input type="checkbox" /> Include archived rows
          </label>
        </Card>
        <Card className="space-y-4">
          <h2 className="text-xl font-semibold">Feedback and overlays</h2>
          <div className="flex flex-wrap gap-2">
            <Dialog trigger="Open dialog" title="Review changes">
              <p>Check the draft before proceeding.</p>
            </Dialog>
            <Dialog trigger="Open drawer" title="Filters" drawer>
              <Field id="drawer-search" label="Search">
                <Input id="drawer-search" type="search" />
              </Field>
            </Dialog>
          </div>
          <Alert tone="success">Changes saved.</Alert>
          <Alert tone="error">The request could not be completed.</Alert>
          <Skeleton />
          <details>
            <summary className="cursor-pointer">Expandable details</summary>
            <p>Use Enter or Space to toggle this section.</p>
          </details>
        </Card>
      </div>
      <Card className="space-y-4">
        <h2 className="text-xl font-semibold">Data table</h2>
        <DataTable
          caption="Example records"
          columns={[
            { key: 'name', label: 'Reference' },
            { key: 'year', label: 'Year' },
          ]}
          rows={Array.from({ length: 8 }, (_, index) => ({
            id: String(index),
            values: { name: 'Fictional record ' + (index + 1), year: 2020 + index },
          }))}
        />
      </Card>
      <div className="grid gap-4 lg:grid-cols-2">
        <Card className="space-y-4">
          <h2 className="text-xl font-semibold">Recruitment patterns</h2>
          <RecruitmentCard
            title="Fictional Library Assistant"
            organization="Example organization"
            href="#example-timeline"
            status="Upcoming"
            tone="upcoming"
          />
          <DocumentCard
            title="Example notice"
            href="#example-timeline"
            detail="Fictional document reference"
          />
        </Card>
        <Card id="example-timeline" className="space-y-4">
          <h2 className="text-xl font-semibold">Dates and timeline</h2>
          <ImportantDates dates={[{ id: 'deadline', title: 'Application deadline' }]} />
          <RecruitmentTimeline
            events={[
              {
                id: 'notice',
                title: 'Example notice added',
                date: '2026-06-01',
                label: '1 June 2026',
              },
            ]}
          />
        </Card>
      </div>
      <EmptyState
        title="No documents available"
        description="Documents will appear here when verified."
      />
    </main>
  );
}
