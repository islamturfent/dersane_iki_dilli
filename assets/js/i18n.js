let dictCache = null;
export function t(key, fallback) {
    if (dictCache === null) {
        dictCache = {};
        const el = document.getElementById('i18n-data');
        if (el && el.textContent) {
            try {
                dictCache = JSON.parse(el.textContent);
            }
            catch {
                dictCache = {};
            }
        }
    }
    return dictCache[key] || fallback || key;
}
