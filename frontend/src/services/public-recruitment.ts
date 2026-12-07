import 'server-only';
import { cache } from 'react';
import { notFound, permanentRedirect } from 'next/navigation';

export type Recruitment = {
  public_id: string;
  slug: string;
  title: string;
  title_gu: string | null;
  organization_name: string | null;
  advertisement_number: string | null;
  lifecycle_status: string | null;
  first_published_at: string | null;
  archived_at: string | null;
  application_deadline: string | null;
  application_start_date: string | null;
  total_advertised_vacancies: number | null;
};

export type RecruitmentDetail = Recruitment & {
  description: string | null;
  official_application_url: string | null;
  official_notification_url: string | null;
  locations: { district: string | null; state: string | null }[];
  updated_at: string | null;
  job_posting: Record<string, unknown> | null;
};

type Taxonomy = { slug: string; name: string };
export type DiscoveryFilters = {
  years: number[];
  departments: Taxonomy[];
  qualifications: Taxonomy[];
  categories: Taxonomy[];
  districts: Taxonomy[];
};
export type PageResult<T> = {
  data: T[];
  meta: { current_page: number; last_page: number; total: number };
};
export type RecruitmentUpdate = {
  title: string;
  summary: string | null;
  official_publication_date: string | null;
  published_at: string;
};
export type RecentUpdate = {
  id: number;
  slug: string;
  title: string;
  recruitment_title: string;
  published_at: string;
};

const backend = process.env.BACKEND_ORIGIN ?? 'http://127.0.0.1:8000';

function fetchPublic(path: string) {
  return fetch(backend + '/api/v1/' + path, {
    cache: 'no-store',
    redirect: 'manual',
    headers: { Accept: 'application/json' },
  });
}

export async function readPublic<T>(path: string): Promise<T> {
  const response = await fetchPublic(path);
  if (!response.ok) throw new Error('The public recruitment service could not be reached.');
  return response.json() as Promise<T>;
}

export const readRecruitment = cache(async (slug: string): Promise<RecruitmentDetail> => {
  const response = await fetchPublic('recruitments/' + encodeURIComponent(slug));
  if (response.status === 301) {
    const path = new URL(response.headers.get('location') ?? '', backend).pathname;
    const target = path.match(/^\/api\/v1\/recruitments\/([a-z0-9-]+)$/)?.[1];
    if (target && target !== slug) permanentRedirect('/jobs/' + target);
  }
  if (response.status === 404) notFound();
  if (!response.ok) throw new Error('The recruitment could not be loaded.');
  const { data }: { data: RecruitmentDetail } = await response.json();
  return data;
});

export function publicUrl(path: string) {
  return new URL(path, process.env.NEXT_PUBLIC_SITE_URL ?? 'http://localhost:3000');
}

export function jobPath(slug: string) {
  return '/jobs/' + encodeURIComponent(slug);
}

const dateFormatter = new Intl.DateTimeFormat('en-IN', {
  dateStyle: 'medium',
  timeZone: 'Asia/Kolkata',
});

export function formattedDate(date: string | null) {
  if (!date) return null;
  // Some legacy update endpoints return a UTC database timestamp without an offset.
  const normalized = date.includes(' ') ? date.replace(' ', 'T') + 'Z' : date;
  const timestamp = new Date(normalized);
  return Number.isNaN(timestamp.getTime()) ? null : dateFormatter.format(timestamp);
}

export function officialUrl(value: string | null) {
  if (!value) return null;
  try {
    const url = new URL(value);
    return url.protocol === 'https:' && !url.username && !url.password ? url.href : null;
  } catch {
    return null;
  }
}
