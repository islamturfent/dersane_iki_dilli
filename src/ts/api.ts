import { t } from './i18n.js';
import type { ApiResponse } from './types.js';

export function getBaseUrl(): string {
  const meta = document.querySelector<HTMLMetaElement>('meta[name="base-url"]');
  return meta ? meta.content.replace(/\/$/, '') : '';
}

export function getCsrfToken(): string {
  const meta = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]');
  return meta ? meta.content : '';
}

export function showToast(message: string, type: 'success' | 'error' | 'info' = 'info'): void {
  const container = document.getElementById('toastContainer');
  if (!container) return;

  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.textContent = message;
  container.appendChild(toast);

  requestAnimationFrame(() => toast.classList.add('show'));
  window.setTimeout(() => {
    toast.classList.remove('show');
    window.setTimeout(() => toast.remove(), 260);
  }, 3200);
}

export async function apiRequest<T extends ApiResponse = ApiResponse>(
  path: string,
  method: 'GET' | 'POST' = 'GET',
  body?: Record<string, unknown>
): Promise<T> {
  const url = `${getBaseUrl()}${path}`;
  const headers: Record<string, string> = {
    Accept: 'application/json',
  };

  const options: RequestInit = { method, headers, credentials: 'same-origin' };
  if (method === 'POST') {
    headers['Content-Type'] = 'application/json';
    headers['X-CSRF-Token'] = getCsrfToken();
    options.body = JSON.stringify(body ?? {});
  }

  const res = await fetch(url, options);
  const data = (await res.json()) as T;
  if (!res.ok || !data.ok) {
    throw new Error(data.message || t('js.error_generic'));
  }
  return data;
}
