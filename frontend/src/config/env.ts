const apiUrl = process.env.NEXT_PUBLIC_API_URL ?? 'http://localhost:8000/api/v1';
const appUrl = process.env.NEXT_PUBLIC_APP_URL ?? 'http://localhost:3000';
if (!URL.canParse(apiUrl) || !['http:', 'https:'].includes(new URL(apiUrl).protocol))
  throw new Error('NEXT_PUBLIC_API_URL must be an HTTP URL');
if (!URL.canParse(appUrl) || !['http:', 'https:'].includes(new URL(appUrl).protocol))
  throw new Error('NEXT_PUBLIC_APP_URL must be an HTTP URL');
export const env = {
  appName: process.env.NEXT_PUBLIC_APP_NAME ?? 'JobsMitra',
  appUrl,
  apiUrl: apiUrl.replace(/\/$/, ''),
};
