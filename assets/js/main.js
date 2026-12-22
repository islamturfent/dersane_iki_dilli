import { initAdminFeatures } from './admin.js';
import { initExams } from './exams.js';
import { initKanban } from './kanban.js';
import { initPortalChatGuidance } from './portal_chat_guidance.js';
import { initPwa } from './pwa.js';
import { initAvatarPreviews, initDemoLoginButtons, initModals, initSidebar, initSwitchesAccessibility, } from './ui.js';
document.addEventListener('DOMContentLoaded', () => {
    initPwa();
    initModals();
    initSidebar();
    initSwitchesAccessibility();
    initAvatarPreviews();
    initDemoLoginButtons();
    initAdminFeatures();
    initKanban();
    initExams();
    initPortalChatGuidance();
});
