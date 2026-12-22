import { apiRequest, showToast } from './api.js';
import { t } from './i18n.js';
export function initAdminFeatures() {
    // 1) Super Admin: Individual Module Active/Inactive Switches (instant AJAX)
    document.querySelectorAll('input[data-module-toggle]').forEach((sw) => {
        sw.addEventListener('change', async () => {
            const slug = sw.dataset.moduleToggle || '';
            const isActive = sw.checked;
            const card = document.querySelector(`[data-module-card="${slug}"]`);
            const labelSpan = sw.closest('.ui-switch')?.querySelector('.switch-label');
            sw.disabled = true;
            try {
                const res = await apiRequest('/api/admin/modules/toggle', 'POST', {
                    slug,
                    is_active: isActive ? 1 : 0,
                });
                if (card) {
                    card.classList.toggle('module-active', isActive);
                    card.classList.toggle('module-inactive', !isActive);
                }
                if (labelSpan) {
                    labelSpan.textContent = isActive ? t('common.active') : t('common.passive');
                }
                showToast(res.message || t('js.module_updated'), 'success');
            }
            catch (err) {
                sw.checked = !isActive;
                sw.setAttribute('aria-checked', sw.checked ? 'true' : 'false');
                showToast(err.message, 'error');
            }
            finally {
                sw.disabled = false;
            }
        });
    });
    // 1b) Super Admin: Bulk Activate / Deactivate ALL Modules
    document.querySelectorAll('[data-bulk-modules]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const activate = btn.dataset.bulkModules === '1';
            btn.disabled = true;
            try {
                const res = await apiRequest('/api/admin/modules/toggle-all', 'POST', {
                    is_active: activate ? 1 : 0,
                });
                document.querySelectorAll('input[data-module-toggle]').forEach((sw) => {
                    sw.checked = activate;
                    sw.setAttribute('aria-checked', activate ? 'true' : 'false');
                    const slug = sw.dataset.moduleToggle || '';
                    const card = document.querySelector(`[data-module-card="${slug}"]`);
                    const labelSpan = sw.closest('.ui-switch')?.querySelector('.switch-label');
                    if (card) {
                        card.classList.toggle('module-active', activate);
                        card.classList.toggle('module-inactive', !activate);
                    }
                    if (labelSpan) {
                        labelSpan.textContent = activate ? t('common.active') : t('common.passive');
                    }
                });
                showToast(res.message || t('js.modules_bulk_updated'), 'success');
            }
            catch (err) {
                showToast(err.message, 'error');
            }
            finally {
                btn.disabled = false;
            }
        });
    });
    // 2) Finance: Payment Paid/Unpaid Switches (instant AJAX)
    document.querySelectorAll('input[data-payment-toggle]').forEach((sw) => {
        sw.addEventListener('change', async () => {
            const id = sw.dataset.paymentToggle || '';
            const isPaid = sw.checked;
            const labelSpan = sw.closest('.ui-switch')?.querySelector('.switch-label');
            sw.disabled = true;
            try {
                await apiRequest(`/api/finans/${id}/toggle`, 'POST', { is_paid: isPaid ? 1 : 0 });
                if (labelSpan) {
                    labelSpan.textContent = isPaid ? t('common.paid') : t('common.pending');
                }
                showToast(isPaid ? t('js.payment_paid_toast') : t('js.payment_pending_toast'), 'success');
            }
            catch (err) {
                sw.checked = !isPaid;
                showToast(err.message, 'error');
            }
            finally {
                sw.disabled = false;
            }
        });
    });
    // 3) Super Admin: Live Theme Color Picker Preview + Presets
    const root = document.documentElement;
    document.querySelectorAll('input[data-live-css]').forEach((input) => {
        input.addEventListener('input', () => {
            const cssVar = input.dataset.liveCss;
            if (cssVar) {
                root.style.setProperty(cssVar, input.value);
            }
        });
    });
    const darkSwitch = document.getElementById('sw_theme_dark');
    darkSwitch?.addEventListener('change', () => {
        const dark = darkSwitch.checked;
        root.setAttribute('data-theme', dark ? 'dark' : 'light');
        if (dark) {
            root.style.setProperty('--color-bg', '#0b1120');
            root.style.setProperty('--color-surface', '#162033');
            root.style.setProperty('--color-text', '#f1f5f9');
            root.style.setProperty('--color-border', '#263449');
        }
        else {
            const bg = document.getElementById('tp_bg')?.value || '#f1f5f9';
            const surf = document.getElementById('tp_surface')?.value || '#ffffff';
            const txt = document.getElementById('tp_text')?.value || '#0f172a';
            root.style.setProperty('--color-bg', bg);
            root.style.setProperty('--color-surface', surf);
            root.style.setProperty('--color-text', txt);
            root.style.setProperty('--color-border', '#e2e8f0');
        }
    });
    document.querySelectorAll('.preset-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const map = {
                presetPrimary: { inputId: 'tp_primary', cssVar: '--color-primary' },
                presetAccent: { inputId: 'tp_accent', cssVar: '--color-accent' },
                presetNavbar: { inputId: 'tp_navbar', cssVar: '--color-navbar' },
                presetBg: { inputId: 'tp_bg', cssVar: '--color-bg' },
                presetSurface: { inputId: 'tp_surface', cssVar: '--color-surface' },
                presetText: { inputId: 'tp_text', cssVar: '--color-text' },
                presetBoard: { inputId: 'tp_board', cssVar: '--color-board-bg' },
            };
            Object.entries(map).forEach(([dataKey, target]) => {
                const val = btn.dataset[dataKey];
                if (!val)
                    return;
                const input = document.getElementById(target.inputId);
                if (input)
                    input.value = val;
                root.style.setProperty(target.cssVar, val);
            });
            if (darkSwitch && darkSwitch.checked) {
                darkSwitch.checked = false;
                darkSwitch.setAttribute('aria-checked', 'false');
                root.setAttribute('data-theme', 'light');
            }
            showToast(t('js.preset_previewed'), 'info');
        });
    });
}
