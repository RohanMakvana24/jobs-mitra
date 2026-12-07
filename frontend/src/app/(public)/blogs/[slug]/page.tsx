import type { Metadata } from 'next';
import Link from 'next/link';
import { notFound } from 'next/navigation';
import { Suspense, cache } from 'react';
import { Card } from '@/components/ui';

type Params = Promise<{ slug: string }>;
type Article = {
  title: string;
  excerpt: string | null;
  seo_title: string | null;
  seo_description: string | null;
  html: string;
  published_at: string;
  related: { title: string; slug: string }[];
  recruitments: { title: string; slug: string }[];
};

const getArticle = cache(async (slug: string): Promise<Article> => {
  const backend = process.env.BACKEND_ORIGIN ?? 'http://127.0.0.1:8000';
  const response = await fetch(backend + '/api/v1/blogs/' + encodeURIComponent(slug), {
    cache: 'no-store',
  });
  if (response.status === 404) notFound();
  if (!response.ok) throw new Error('This blog could not be loaded.');
  return (await response.json()).data;
});

export async function generateMetadata({ params }: { params: Params }): Promise<Metadata> {
  const { slug } = await params;
  const article = await getArticle(slug);
  const title = article.seo_title || article.title;
  const description = article.seo_description || article.excerpt || undefined;
  const canonical = new URL(
    '/blogs/' + encodeURIComponent(slug),
    process.env.NEXT_PUBLIC_SITE_URL ?? 'http://localhost:3000',
  );
  return {
    title,
    description,
    alternates: { canonical },
    openGraph: { title, description, type: 'article', url: canonical },
  };
}

async function ArticleView({ params }: { params: Params }) {
  const article = await getArticle((await params).slug);
  return (
    <main className="mx-auto max-w-4xl space-y-5 p-6 sm:p-10">
      <Link className="underline" href="/blogs">
        All articles
      </Link>
      <Card className="space-y-4">
        <h1 className="text-3xl font-semibold">{article.title}</h1>
        <time className="text-sm text-text-secondary" dateTime={article.published_at}>
          {new Intl.DateTimeFormat('en-IN', {
            dateStyle: 'medium',
            timeZone: 'Asia/Kolkata',
          }).format(new Date(article.published_at))}
        </time>
        <div
          className="space-y-3 break-words [&_a]:underline [&_h2]:text-xl [&_h2]:font-semibold [&_h3]:font-semibold [&_ol]:list-decimal [&_ol]:ps-6 [&_ul]:list-disc [&_ul]:ps-6"
          dangerouslySetInnerHTML={{ __html: article.html }}
        />
      </Card>
      {article.related.length > 0 && (
        <Card className="space-y-2">
          <h2 className="font-semibold">Related articles</h2>
          {article.related.map((item) => (
            <p key={item.slug}>
              <Link className="underline" href={'/blogs/' + item.slug}>
                {item.title}
              </Link>
            </p>
          ))}
        </Card>
      )}
      {article.recruitments.length > 0 && (
        <Card className="space-y-2">
          <h2 className="font-semibold">Related recruitments</h2>
          {article.recruitments.map((item) => (
            <p key={item.slug}>
              <Link className="underline" href={'/jobs/' + item.slug}>
                {item.title}
              </Link>
            </p>
          ))}
        </Card>
      )}
    </main>
  );
}

export default function Page({ params }: { params: Params }) {
  return (
    <Suspense fallback={<p>Loading blog…</p>}>
      <ArticleView params={params} />
    </Suspense>
  );
}
