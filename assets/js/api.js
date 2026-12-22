import { t } from './i18n.js';
export function getBaseUrl() {
    const meta = document.querySelector('meta[name="base-url"]');
    return meta ? meta.content.replace(/\/$/, '') : '';
}
export function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.content : '';
}
export function showToast(message, type = 'info') {
    const container = document.getElementById('toastContainer');
    if (!container)
        return;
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
export async function apiRequest(path, method = 'GET', body) {
    const url = `${getBaseUrl()}${path}`;
    const headers = {
        Accept: 'application/json',
    };
    const options = { method, headers, credentials: 'same-origin' };
    if (method === 'POST') {
        headers['Content-Type'] = 'application/json';
        headers['X-CSRF-Token'] = getCsrfToken();
        options.body = JSON.stringify(body ?? {});
    }
    const res = await fetch(url, options);
    const data = (await res.json());
    if (!res.ok || !data.ok) {
        throw new Error(data.message || t('js.error_generic'));
    }
    return data;
}
