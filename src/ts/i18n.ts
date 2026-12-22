let dictCache: Record<string, string> | null = null;

export function t(key: string, fallback?: string): string {
  if (dictCache === null) {
    dictCache = {};
    const el = document.getElementById('i18n-data');
    if (el && el.textContent) {
      try {
        dictCache = JSON.parse(el.textContent) as Record<string, string>;
      } catch {
        dictCache = {};
      }
    }
  }
  return dictCache[key] || fallback || key;
}
