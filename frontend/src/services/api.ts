import { env } from '@/config/env';
import { ApiError, type ApiResponse, type Health } from '@/types/api';
export async function apiGet<T>(path: string): Promise<ApiResponse<T>> {
  const response = await fetch(`${env.apiUrl}/${path.replace(/^\//, '')}`, {
    headers: { Accept: 'application/json' },
    cache: 'no-store',
    signal: AbortSignal.timeout(5000),
  });
  if (!response.ok) throw new ApiError(`API request failed (${response.status})`, response.status);
  const body: ApiResponse<T> = await response.json();
  if (!body.success) throw new ApiError(body.message || 'API request failed', response.status);
  return body;
}
export async function apiHealth(): Promise<ApiResponse<Health> | null> {
  try {
    return await apiGet<Health>('health');
  } catch {
    return null;
  }
}
