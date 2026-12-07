import type { MetadataRoute } from 'next';
import { sitemapOrigin } from '@/services/sitemap';

export default function robots(): MetadataRoute.Robots {
  return {
    rules: {
      userAgent: '*',
      allow: '/',
      disallow: ['/admin', '/dashboard', '/api/', '/dev/'],
    },
    sitemap: sitemapOrigin() + '/sitemap.xml',
  };
}
