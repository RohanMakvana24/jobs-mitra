import Link from 'next/link';
import { Badge, Card, type Tone } from './ui';

export function RecruitmentCard({
  title,
  organization,
  href,
  status,
  tone,
}: {
  title: string;
  organization: string;
  href: string;
  status: string;
  tone?: Tone;
}) {
  return (
    <Card className="space-y-2">
      <p className="text-sm text-(--color-muted-foreground)">{organization}</p>
      <h3 className="text-lg font-semibold">
        <Link className="hover:underline" href={href}>
          {title}
        </Link>
      </h3>
      <Badge tone={tone}>{status}</Badge>
    </Card>
  );
}

export function RecruitmentTimeline({
  events,
}: {
  events: { id: string; title: string; date: string; label: string }[];
}) {
  return (
    <ol className="space-y-4 border-s border-(--color-border) ps-5">
      {events.map((event) => (
        <li key={event.id}>
          <time className="text-sm text-(--color-muted-foreground)" dateTime={event.date}>
            {event.label}
          </time>
          <p className="font-semibold">{event.title}</p>
        </li>
      ))}
    </ol>
  );
}

export function ImportantDates({
  dates,
}: {
  dates: { id: string; title: string; date?: string; label?: string }[];
}) {
  return (
    <dl className="divide-y divide-(--color-border)">
      {dates.map((item) => (
        <div key={item.id} className="flex flex-wrap justify-between gap-2 py-3">
          <dt>{item.title}</dt>
          <dd>
            {item.date ? (
              <time dateTime={item.date}>{item.label ?? item.date}</time>
            ) : (
              'Awaiting announcement'
            )}
          </dd>
        </div>
      ))}
    </dl>
  );
}

export function DocumentCard({
  title,
  href,
  detail,
}: {
  title: string;
  href: string;
  detail?: string;
}) {
  return (
    <Card>
      <p className="font-semibold">
        <a className="underline underline-offset-4" href={href}>
          {title}
        </a>
      </p>
      {detail && <p className="text-sm text-(--color-muted-foreground)">{detail}</p>}
    </Card>
  );
}
