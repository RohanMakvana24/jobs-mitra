import type { NextConfig } from 'next';

const nextConfig: NextConfig = {
  async headers() {
    return [
      {
        source: '/:path*',
        headers: [
          { key: 'Referrer-Policy', value: 'no-referrer' },
          { key: 'X-Content-Type-Options', value: 'nosniff' },
          { key: 'X-Frame-Options', value: 'DENY' },
        ],
      },
    ];
  },
  async rewrites() {
    const backend = process.env.BACKEND_ORIGIN ?? 'http://127.0.0.1:8000';
    return [
      { source: '/api/v1/auth/:path*', destination: backend + '/api/v1/auth/:path*' },
      { source: '/api/v1/admin/:path*', destination: backend + '/api/v1/admin/:path*' },
      {
        source: '/api/v1/recruitments/:path*',
        destination: backend + '/api/v1/recruitments/:path*',
      },
      { source: '/sanctum/csrf-cookie', destination: backend + '/sanctum/csrf-cookie' },
    ];
  },
  /* config options here */
  cacheComponents: true,
  partialPrefetching: true,
  turbopack: {
    rules: {
      '*.css': {
        loaders: ['@tailwindcss/turbopack'],
        as: '*.css',
      },
    },
  },
};

export default nextConfig;
