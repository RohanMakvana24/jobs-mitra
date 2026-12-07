import { NextRequest, NextResponse } from 'next/server';

export const config = { matcher: '/jobs/:slug' };

export async function proxy(request: NextRequest) {
  const slug = request.nextUrl.pathname.split('/')[2];
  if (slug === 'archive') return NextResponse.next();
  if (!slug || !/^[a-z0-9-]{1,160}$/.test(slug)) return missing();

  const origin = process.env.BACKEND_ORIGIN ?? 'http://127.0.0.1:8000';
  let response: Response;
  try {
    response = await fetch(origin + '/api/v1/recruitment-discovery/slug/' + slug, {
      method: 'HEAD',
      cache: 'no-store',
      redirect: 'manual',
      signal: AbortSignal.timeout(2500),
    });
  } catch {
    return unavailable();
  }

  if (response.status === 204) return NextResponse.next();
  if (response.status === 404) return missing();
  if (response.status === 301) {
    const target = response.headers
      .get('location')
      ?.match(/^(?:https?:\/\/[^/]+)?(\/jobs\/[a-z0-9-]{1,160})$/)?.[1];
    if (target && target !== request.nextUrl.pathname) {
      const destination = request.nextUrl.clone();
      destination.pathname = target;
      return NextResponse.redirect(destination, 308);
    }
  }

  return unavailable();
}

function missing() {
  return new NextResponse('Recruitment not found.', {
    status: 404,
    headers: { 'Content-Type': 'text/plain; charset=utf-8', 'X-Robots-Tag': 'noindex' },
  });
}

function unavailable() {
  return new NextResponse('Recruitments are temporarily unavailable.', {
    status: 503,
    headers: { 'Content-Type': 'text/plain; charset=utf-8', 'Retry-After': '30' },
  });
}
