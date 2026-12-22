import { getBaseUrl, showToast } from './api.js';
import { t } from './i18n.js';
function isStandalonePwa() {
    const nav = window.navigator;
    const fromQuery = new URLSearchParams(window.location.search).get('source') === 'pwa';
    if (fromQuery) {
        try {
            sessionStorage.setItem('dcrm_pwa_mode', '1');
        }
        catch {
            // ignore storage errors
        }
    }
    let fromSession = false;
    try {
        fromSession = sessionStorage.getItem('dcrm_pwa_mode') === '1';
    }
    catch {
        fromSession = false;
    }
    return (window.matchMedia('(display-mode: standalone)').matches ||
        window.matchMedia('(display-mode: minimal-ui)').matches ||
        window.matchMedia('(display-mode: fullscreen)').matches ||
        window.matchMedia('(display-mode: window-controls-overlay)').matches ||
        nav.standalone === true ||
        fromQuery ||
        fromSession);
}
export function initPwa() {
    const base = getBaseUrl();
    const standalone = isStandalonePwa();
    if (standalone) {
        document.documentElement.classList.add('pwa-standalone');
        // Remove top-left hamburger button strictly in PWA mode
        document.getElementById('sidebarOpenBtn')?.remove();
        // Ensure installed PWA starts on Login screen instead of marketing homepage
        if (document.body.dataset.route === '/') {
            window.location.replace(`${base}/giris?source=pwa`);
            return;
        }
    }
    // 1) Register Service Worker
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            const swUrl = `${base}/sw.js`;
            const scope = `${base}/`;
            navigator.serviceWorker.register(swUrl, { scope }).catch(() => {
                // Ignore SW errors on non-HTTPS non-localhost origins
            });
        });
    }
    // 2) PWA Install Prompt Button
    const installBtn = document.getElementById('pwaInstallBtn');
    let deferredPrompt = null;
    window.addEventListener('beforeinstallprompt', (ev) => {
        ev.preventDefault();
        deferredPrompt = ev;
        if (installBtn && !standalone) {
            installBtn.classList.remove('hidden');
        }
    });
    installBtn?.addEventListener('click', async () => {
        if (!deferredPrompt)
            return;
        await deferredPrompt.prompt();
        const choice = await deferredPrompt.userChoice;
        if (choice.outcome === 'accepted') {
            installBtn.classList.add('hidden');
        }
        deferredPrompt = null;
    });
    window.addEventListener('appinstalled', () => {
        installBtn?.classList.add('hidden');
        showToast(t('pwa.installed_toast'), 'success');
    });
    // 3) Native Mobile-App Bottom Sheet Menu ("More / Menu" Tab)
    const moreBtn = document.getElementById('pwaMoreBtn');
    const sheetBackdrop = document.getElementById('pwaAppSheet');
    const closeSheetBtn = document.getElementById('pwaSheetCloseBtn');
    if (!moreBtn || !sheetBackdrop)
        return;
    const openSheet = () => {
        sheetBackdrop.classList.remove('hidden');
        requestAnimationFrame(() => sheetBackdrop.classList.add('open'));
        moreBtn.setAttribute('aria-expanded', 'true');
        moreBtn.classList.add('active');
        document.body.style.overflow = 'hidden';
    };
    const closeSheet = () => {
        sheetBackdrop.classList.remove('open');
        moreBtn.setAttribute('aria-expanded', 'false');
        moreBtn.classList.remove('active');
        document.body.style.overflow = '';
        window.setTimeout(() => sheetBackdrop.classList.add('hidden'), 220);
    };
    moreBtn.addEventListener('click', () => {
        if (sheetBackdrop.classList.contains('hidden')) {
            openSheet();
        }
        else {
            closeSheet();
        }
    });
    closeSheetBtn?.addEventListener('click', closeSheet);
    sheetBackdrop.addEventListener('click', (ev) => {
        if (ev.target === sheetBackdrop)
            closeSheet();
    });
    document.addEventListener('keydown', (ev) => {
        if (ev.key === 'Escape' && !sheetBackdrop.classList.contains('hidden')) {
            closeSheet();
        }
    });
}
