export function initModals() {
    document.addEventListener('click', (ev) => {
        const target = ev.target;
        if (!target)
            return;
        const opener = target.closest('[data-modal-open]');
        if (opener) {
            const id = opener.dataset.modalOpen;
            if (id)
                openModal(id);
            return;
        }
        if (target.closest('[data-modal-close]') || target.classList.contains('modal-backdrop')) {
            const backdrop = target.closest('.modal-backdrop');
            if (backdrop)
                closeModal(backdrop);
        }
    });
    document.addEventListener('keydown', (ev) => {
        if (ev.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop:not(.hidden)').forEach((el) => {
                closeModal(el);
            });
        }
    });
}
export function openModal(id) {
    const el = document.getElementById(id);
    if (!el)
        return;
    el.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
export function closeModal(el) {
    const modal = typeof el === 'string' ? document.getElementById(el) : el;
    if (!modal)
        return;
    modal.classList.add('hidden');
    if (document.querySelectorAll('.modal-backdrop:not(.hidden)').length === 0) {
        document.body.style.overflow = '';
    }
}
const SIDEBAR_SCROLL_KEY = 'dcrm_sidebar_scroll';
export function initSidebar() {
    const sidebar = document.getElementById('appSidebar');
    const openBtn = document.getElementById('sidebarOpenBtn');
    const closeBtn = document.getElementById('sidebarCloseBtn');
    if (!sidebar)
        return;
    openBtn?.addEventListener('click', () => sidebar.classList.add('open'));
    closeBtn?.addEventListener('click', () => sidebar.classList.remove('open'));
    const nav = sidebar.querySelector('.sidebar-nav');
    if (!nav)
        return;
    let loggingOut = false;
    const readSavedScroll = () => {
        try {
            const raw = sessionStorage.getItem(SIDEBAR_SCROLL_KEY);
            if (raw === null)
                return null;
            const parsed = parseInt(raw, 10);
            return Number.isFinite(parsed) && parsed >= 0 ? parsed : null;
        }
        catch {
            return null;
        }
    };
    const saveScroll = () => {
        if (loggingOut || nav.clientHeight === 0)
            return;
        try {
            sessionStorage.setItem(SIDEBAR_SCROLL_KEY, String(Math.round(nav.scrollTop)));
        }
        catch {
            // ignore storage errors
        }
    };
    let userScrolled = false;
    const markUserInteraction = () => {
        userScrolled = true;
    };
    const initialSaved = readSavedScroll();
    if (initialSaved !== null) {
        nav.scrollTop = initialSaved;
    }
    else {
        const activeLink = nav.querySelector('.nav-link.active');
        activeLink?.scrollIntoView({ block: 'nearest' });
    }
    window.addEventListener('load', () => {
        if (!userScrolled && initialSaved !== null) {
            nav.scrollTop = initialSaved;
        }
    }, { once: true });
    window.addEventListener('pageshow', (ev) => {
        if (!ev.persisted)
            return;
        const saved = readSavedScroll();
        if (saved !== null) {
            nav.scrollTop = saved;
        }
    });
    nav.addEventListener('wheel', markUserInteraction, { passive: true });
    nav.addEventListener('touchstart', markUserInteraction, { passive: true });
    nav.addEventListener('pointerdown', markUserInteraction, { passive: true });
    nav.addEventListener('keydown', markUserInteraction);
    let scrollRaf = 0;
    nav.addEventListener('scroll', () => {
        if (!userScrolled || scrollRaf)
            return;
        scrollRaf = window.requestAnimationFrame(() => {
            scrollRaf = 0;
            saveScroll();
        });
    }, { passive: true });
    sidebar.addEventListener('click', (ev) => {
        const target = ev.target;
        if (target?.closest('a[href]')) {
            saveScroll();
        }
    });
    const logoutForm = sidebar.querySelector('form[action*="/cikis"]');
    logoutForm?.addEventListener('submit', () => {
        loggingOut = true;
        try {
            sessionStorage.removeItem(SIDEBAR_SCROLL_KEY);
        }
        catch {
            // ignore storage errors
        }
    });
    window.addEventListener('pagehide', saveScroll);
}
export function initSwitchesAccessibility() {
    document.addEventListener('change', (ev) => {
        const input = ev.target;
        if (!input || !input.classList.contains('ui-switch-input'))
            return;
        input.setAttribute('aria-checked', input.checked ? 'true' : 'false');
        const targetId = input.dataset.toggleTarget;
        if (targetId) {
            const box = document.getElementById(targetId);
            if (box) {
                box.classList.toggle('hidden', !input.checked);
                const passInput = box.querySelector('input[type="password"]');
                if (passInput && targetId === 'newStuLoginBox') {
                    passInput.required = input.checked;
                }
            }
        }
    });
}
export function initAvatarPreviews() {
    document.querySelectorAll('input[data-avatar-input]').forEach((input) => {
        input.addEventListener('change', () => {
            const file = input.files?.[0];
            const key = input.dataset.avatarInput;
            if (!file || !key)
                return;
            const box = document.querySelector(`[data-preview-box="${key}"]`);
            if (!box)
                return;
            const reader = new FileReader();
            reader.onload = () => {
                if (typeof reader.result === 'string') {
                    box.innerHTML = `<img src="${reader.result}" alt="Önizleme" class="avatar avatar-xl">`;
                }
            };
            reader.readAsDataURL(file);
        });
    });
    // Live preview for System Logo & Favicon uploads (Super Admin)
    document.querySelectorAll('input[data-branding-input]').forEach((input) => {
        input.addEventListener('change', () => {
            const file = input.files?.[0];
            const key = input.dataset.brandingInput;
            if (!file || !key)
                return;
            const box = document.querySelector(`[data-branding-preview="${key}"]`);
            if (!box)
                return;
            const reader = new FileReader();
            reader.onload = () => {
                if (typeof reader.result === 'string') {
                    const isFav = key.toLowerCase().includes('favicon');
                    const cls = isFav ? 'branding-img-fav' : 'branding-img-logo';
                    box.innerHTML = `<img src="${reader.result}" alt="Preview" class="${cls}">`;
                }
            };
            reader.readAsDataURL(file);
        });
    });
}
export function initDemoLoginButtons() {
    const emailInput = document.getElementById('loginEmail');
    const passInput = document.getElementById('loginPassword');
    if (!emailInput || !passInput)
        return;
    document.querySelectorAll('[data-demo-email]').forEach((btn) => {
        btn.addEventListener('click', () => {
            emailInput.value = btn.dataset.demoEmail || '';
            passInput.value = '123456';
            emailInput.focus();
        });
    });
}
