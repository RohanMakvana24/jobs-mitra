import { sitemapFetch, sitemapOrigin, xml, xmlResponse } from '@/services/sitemap';

const pages = ['/', '/jobs', '/jobs/archive', '/job-activity', '/blogs', '/exam-resources'];

export async function GET(_request: Request, { params }: { params: Promise<{ file: string }> }) {
  const { file } = await params;
  let entries: { path: string; modified?: string | null }[];
  if (file === 'pages.xml') {
    entries = pages.map((path) => ({ path }));
  } else {
    const match = /^(jobs|blogs)-([1-9][0-9]{0,4}|100000)\.xml$/.exec(file);
    if (!match) return new Response('Not found', { status: 404 });
    const [, kind, page] = match;
    const response = await sitemapFetch('/' + kind + '?page=' + page);
    if (!response.ok) return new Response('Sitemap unavailable', { status: 503 });
    const { data }: { data: { slug: string; last_modified: string | null }[] } =
      await response.json();
    if (!data.length) return new Response('Not found', { status: 404 });
    entries = data.map((item) => ({
      path: '/' + kind + '/' + encodeURIComponent(item.slug),
      modified: item.last_modified,
    }));
  }

  const origin = sitemapOrigin();
  return xmlResponse(
    '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' +
      entries
        .map(({ path, modified }) => {
          const timestamp = modified
            ? Date.parse(modified.includes('T') ? modified : modified.replace(' ', 'T') + 'Z')
            : NaN;
          return (
            '<url><loc>' +
            xml(origin + path) +
            '</loc>' +
            (Number.isFinite(timestamp)
              ? '<lastmod>' + new Date(timestamp).toISOString() + '</lastmod>'
              : '') +
            '</url>'
          );
        })
        .join('') +
      '</urlset>',
  );
}
