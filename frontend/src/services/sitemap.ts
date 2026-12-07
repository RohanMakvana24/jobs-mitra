import 'server-only';

export function sitemapOrigin() {
  return new URL(process.env.NEXT_PUBLIC_SITE_URL ?? 'http://localhost:3000').origin;
}

export function sitemapFetch(path = '') {
  const backend = process.env.BACKEND_ORIGIN ?? 'http://127.0.0.1:8000';
  return fetch(backend + '/api/v1/recruitment-discovery/sitemap' + path, {
    next: { revalidate: 300 },
  });
}

export function xml(value: string) {
  return value
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&apos;');
}

export function xmlResponse(body: string) {
  return new Response('<?xml version="1.0" encoding="UTF-8"?>\n' + body, {
    headers: {
      'Content-Type': 'application/xml; charset=utf-8',
      'Cache-Control': 'public, max-age=300',
    },
  });
}
