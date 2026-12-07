import { sitemapFetch, sitemapOrigin, xml, xmlResponse } from '@/services/sitemap';

export async function GET() {
  const response = await sitemapFetch();
  if (!response.ok) return new Response('Sitemap unavailable', { status: 503 });
  const { data }: { data: Record<'jobs' | 'blogs', number> } = await response.json();
  const files = ['pages.xml'];
  for (const kind of ['jobs', 'blogs'] as const) {
    for (let page = 1; page <= data[kind]; page++) files.push(kind + '-' + page + '.xml');
  }
  const origin = sitemapOrigin();
  return xmlResponse(
    '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' +
      files
        .map((file) => '<sitemap><loc>' + xml(origin + '/sitemaps/' + file) + '</loc></sitemap>')
        .join('') +
      '</sitemapindex>',
  );
}
