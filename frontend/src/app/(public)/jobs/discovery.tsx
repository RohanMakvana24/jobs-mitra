import type { Metadata } from 'next';
import Link from 'next/link';
import { ArrowLeft, ArrowRight, Search } from 'lucide-react';
import { Suspense } from 'react';
import { Alert, Button, Card, Field, Input } from '@/components/ui';
import {
  publicUrl,
  readPublic,
  type DiscoveryFilters,
  type PageResult,
  type Recruitment,
} from '@/services/public-recruitment';
import { contentWidth, RecruitmentRows, textLink } from '../public-ui';

export type DiscoveryQuery = Promise<Record<string, string | string[] | undefined>>;

const facets = [
  ['department', 'Department', 'departments'],
  ['qualification', 'Qualification', 'qualifications'],
  ['category', 'Category', 'categories'],
  ['district', 'District', 'districts'],
] as const;

function filtersFromQuery(query: Awaited<DiscoveryQuery>, archive: boolean) {
  const filters = new URLSearchParams();
  const scope = archive ? 'archive' : query.scope === 'open' ? 'open' : 'all';
  const keyword =
    typeof query.q === 'string' ? Array.from(query.q.trim()).slice(0, 100).join('') : '';
  if (keyword) filters.set('q', keyword);
  if (typeof query.year === 'string' && /^[1-9]\d{0,3}$/.test(query.year))
    filters.set('year', query.year);
  for (const [key] of facets) {
    const value = query[key];
    if (typeof value === 'string' && /^[a-z0-9][a-z0-9-]{0,119}$/.test(value))
      filters.set(key, value);
  }
  if (typeof query.page === 'string' && /^[1-9]\d{0,7}$/.test(query.page) && query.page !== '1')
    filters.set('page', query.page);

  return { filters, scope, keyword };
}

function urlWithQuery(path: string, query: URLSearchParams) {
  return query.size ? path + '?' + query.toString() : path;
}

export async function discoveryMetadata(
  searchParams: DiscoveryQuery,
  archive = false,
): Promise<Metadata> {
  const { filters, scope } = filtersFromQuery(await searchParams, archive);
  const path = archive ? '/jobs/archive' : '/jobs';
  const year = filters.get('year');
  const title = archive
    ? year
      ? `Recruitment archive · ${year}`
      : 'Recruitment archive'
    : 'Government jobs';
  const description = archive
    ? 'Browse historical recruitment notices and official updates by year, department, qualification, category, or district.'
    : 'Search verified government job notices and filter by recruitment year, department, qualification, category, or district.';

  const canonicalParams = new URLSearchParams();
  const filtered =
    (year !== null && !archive) ||
    scope === 'open' ||
    filters.has('q') ||
    facets.some(([facet]) => filters.has(facet));
  if (archive && year) canonicalParams.set('year', year);
  if (!filtered && filters.has('page')) canonicalParams.set('page', filters.get('page')!);
  const canonical = publicUrl(urlWithQuery(path, canonicalParams));

  return {
    title,
    description,
    alternates: { canonical },
    robots: filtered ? { index: false, follow: true } : undefined,
    openGraph: { title, description, url: canonical, type: 'website' },
  };
}

function FilterSelect({
  name,
  label,
  value,
  options,
  available = true,
}: {
  name: string;
  label: string;
  value: string;
  options: { slug: string; name: string }[];
  available?: boolean;
}) {
  const missingValue = value && !options.some((option) => option.slug === value);
  return (
    <Field id={'filter-' + name} label={label}>
      <select
        id={'filter-' + name}
        name={name}
        defaultValue={value}
        className="jm-control w-full text-sm"
        disabled={!available && !value}
      >
        <option value="">All {name === 'category' ? 'categories' : name + 's'}</option>
        {missingValue && <option value={value}>{value}</option>}
        {options.map((option) => (
          <option key={option.slug} value={option.slug}>
            {option.name}
          </option>
        ))}
      </select>
    </Field>
  );
}

async function DiscoveryResults({
  searchParams,
  archive,
}: {
  searchParams: DiscoveryQuery;
  archive: boolean;
}) {
  const { filters, scope, keyword } = filtersFromQuery(await searchParams, archive);
  const path = archive ? '/jobs/archive' : '/jobs';
  const pageParams = new URLSearchParams(filters);
  if (scope === 'open') pageParams.set('scope', scope);
  const selection = new URLSearchParams(pageParams);
  selection.delete('page');

  const apiParams = new URLSearchParams(filters);
  apiParams.set('scope', scope);
  const [jobs, options] = await Promise.allSettled([
    readPublic<PageResult<Recruitment>>('recruitments?' + apiParams.toString()),
    readPublic<{ data: DiscoveryFilters }>('recruitment-discovery/filters'),
  ]);

  const optionData = options.status === 'fulfilled' ? options.value.data : undefined;
  const page = jobs.status === 'fulfilled' ? jobs.value : undefined;
  const currentPage = page?.meta.current_page ?? 1;
  const lastPage = page?.meta.last_page ?? 1;
  const getPageUrl = (number: number) => {
    const next = new URLSearchParams(selection);
    if (number > 1) next.set('page', String(number));
    return urlWithQuery(path, next);
  };

  return (
    <>
      <nav
        aria-label="Recruitment views"
        className="mb-6 flex flex-wrap items-center gap-x-5 gap-y-2 border-b border-border"
      >
        <Link
          aria-current={scope === 'all' ? 'page' : undefined}
          href="/jobs"
          className="py-3 text-sm font-semibold hover:underline aria-[current=page]:border-b-2"
        >
          All recruitments
        </Link>
        <Link
          aria-current={scope === 'open' ? 'page' : undefined}
          href="/jobs?scope=open"
          className="py-3 text-sm font-semibold hover:underline aria-[current=page]:border-b-2"
        >
          Applications open
        </Link>
        <Link
          aria-current={archive ? 'page' : undefined}
          href="/jobs/archive"
          className="py-3 text-sm font-semibold hover:underline aria-[current=page]:border-b-2"
        >
          Archive
        </Link>
      </nav>
      {archive && optionData && optionData.years.length > 0 && (
        <nav aria-label="Archive years" className="mb-6 flex flex-wrap gap-2">
          <Link
            href={path}
            aria-current={!filters.has('year') ? 'page' : undefined}
            className="jm-button jm-outline text-sm aria-[current=page]:bg-surface-secondary"
          >
            All years
          </Link>
          {optionData.years.map((year) => (
            <Link
              key={year}
              href={path + '?year=' + year}
              aria-current={filters.get('year') === String(year) ? 'page' : undefined}
              className="jm-button jm-outline text-sm aria-[current=page]:bg-surface-secondary"
            >
              {year}
            </Link>
          ))}
        </nav>
      )}
      <div className="grid items-start gap-6 lg:grid-cols-[17rem_minmax(0,1fr)]">
        <Card aria-labelledby="filters-title">
          <form action={path} role="search" aria-labelledby="filters-title" className="space-y-4">
            <h2 id="filters-title" className="text-lg font-semibold">
              Search and filter
            </h2>
            {scope === 'open' && <input type="hidden" name="scope" value="open" />}
            <Field id="filter-q" label="Keyword">
              <Input
                id="filter-q"
                type="search"
                name="q"
                placeholder="Title or advertisement no."
                className="text-sm"
                maxLength={100}
                defaultValue={keyword}
              />
            </Field>
            {options.status === 'rejected' && (
              <p role="status" className="text-sm text-text-secondary">
                Filter options are temporarily unavailable.
              </p>
            )}
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
              <FilterSelect
                name="year"
                label="Recruitment year"
                value={filters.get('year') ?? ''}
                options={
                  optionData?.years.map((year) => ({ slug: String(year), name: String(year) })) ??
                  []
                }
                available={!!optionData}
              />
              {facets.map(([name, label, key]) => (
                <FilterSelect
                  key={name}
                  name={name}
                  label={label}
                  value={filters.get(name) ?? ''}
                  options={optionData?.[key] ?? []}
                  available={!!optionData}
                />
              ))}
            </div>
            <Button type="submit" className="w-full">
              <Search size={16} aria-hidden="true" /> Show results
            </Button>
            {filters.size > 0 && (
              <Link
                className={'inline-block text-sm ' + textLink}
                href={scope === 'open' ? '/jobs?scope=open' : path}
              >
                Clear search and filters
              </Link>
            )}
          </form>
        </Card>
        <section aria-labelledby="results-title" className="min-w-0 space-y-4">
          <div>
            <h2 id="results-title" className="text-xl font-semibold">
              {keyword ? (
                <>
                  Results for <span className="wrap-anywhere">“{keyword}”</span>
                </>
              ) : (
                'Recruitments'
              )}
            </h2>
            {page && (
              <p className="mt-1 text-sm text-text-secondary">
                {`${new Intl.NumberFormat('en-IN').format(page.meta.total)} ${page.meta.total === 1 ? 'recruitment' : 'recruitments'}`}
              </p>
            )}
          </div>
          {!page && (
            <Alert tone="error">
              Recruitments are temporarily unavailable. Please try again later.
            </Alert>
          )}
          {page && page.data.length > 0 && <RecruitmentRows jobs={page.data} />}
          {page && page.data.length === 0 && (
            <Card className="space-y-2">
              <h3 className="font-semibold">
                {page.meta.total ? 'No recruitments on this page' : 'No recruitments found'}
              </h3>
              <p className="text-sm text-text-secondary">
                {page.meta.total
                  ? 'Return to the first page of results.'
                  : selection.has('q') ||
                      facets.some(([name]) => selection.has(name)) ||
                      selection.has('year')
                    ? 'Try a different keyword or remove a filter.'
                    : archive
                      ? 'There are no archived recruitments to display yet.'
                      : scope === 'open'
                        ? 'There are no verified recruitments accepting applications right now.'
                        : 'Verified recruitments will appear here when published.'}
              </p>
              {page.meta.total > 0 && (
                <Link className={'inline-block ' + textLink} href={getPageUrl(1)}>
                  First page
                </Link>
              )}
            </Card>
          )}
          {page && currentPage <= lastPage && lastPage > 1 && (
            <nav
              aria-label="Result pages"
              className="flex flex-wrap items-center justify-between gap-3"
            >
              <p className="text-sm text-text-secondary">
                Page {currentPage} of {lastPage}
              </p>
              <div className="flex flex-wrap gap-2">
                {currentPage > 1 && (
                  <Link
                    className="jm-button jm-outline text-sm"
                    rel="prev"
                    href={getPageUrl(currentPage - 1)}
                  >
                    <ArrowLeft size={16} aria-hidden="true" /> Previous
                  </Link>
                )}
                {currentPage < lastPage && (
                  <Link
                    className="jm-button jm-outline text-sm"
                    rel="next"
                    href={getPageUrl(currentPage + 1)}
                  >
                    Next <ArrowRight size={16} aria-hidden="true" />
                  </Link>
                )}
              </div>
            </nav>
          )}
        </section>
      </div>
    </>
  );
}

export function DiscoveryPage({
  searchParams,
  archive = false,
}: {
  searchParams: DiscoveryQuery;
  archive?: boolean;
}) {
  return (
    <main className={`${contentWidth} py-8 sm:py-12`}>
      <header className="mb-5 space-y-2">
        <h1 className="text-3xl font-semibold tracking-tight sm:text-4xl">
          {archive ? 'Recruitment archive' : 'Government jobs'}
        </h1>
        <p className="max-w-2xl text-text-secondary">
          {archive
            ? 'Find past recruitment notices, exam updates and results on their original job pages.'
            : 'Search verified recruitment notices by title, recruiter or advertisement number.'}
        </p>
      </header>
      <Suspense fallback={<p role="status">Loading recruitments…</p>}>
        <DiscoveryResults searchParams={searchParams} archive={archive} />
      </Suspense>
    </main>
  );
}
