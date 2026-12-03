export interface ApiResponse<T> {
  success: boolean;
  message: string;
  data: T;
}
export interface Health {
  service: string;
  version: string;
  status: string;
}
export class ApiError extends Error {
  constructor(
    message: string,
    public readonly status: number,
  ) {
    super(message);
    this.name = 'ApiError';
  }
}
