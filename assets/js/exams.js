import { apiRequest, showToast } from './api.js';
import { t } from './i18n.js';
function formatTimer(totalSec) {
    const s = Math.max(0, totalSec);
    const hrs = Math.floor(s / 3600);
    const mins = Math.floor((s % 3600) / 60);
    const secs = s % 60;
    const pad = (n) => String(n).padStart(2, '0');
    return hrs > 0 ? `${pad(hrs)}:${pad(mins)}:${pad(secs)}` : `${pad(mins)}:${pad(secs)}`;
}
function fmtNum(val) {
    return val.toFixed(2).replace('.', ',');
}
export function initExams() {
    // 1) Auto-set TYT (165 min) / AYT (180 min) duration in New Exam modal
    const typeSelect = document.getElementById('newExamTypeSelect');
    const durInput = document.getElementById('newExamDurationInput');
    typeSelect?.addEventListener('change', () => {
        if (!durInput)
            return;
        durInput.value = typeSelect.value === 'AYT' ? '180' : '165';
    });
    // 2) Fast Optical Answer Key live sanitizer & counter (manage.php)
    const fastKeyForm = document.getElementById('fastKeyForm');
    if (fastKeyForm) {
        const keyInputs = Array.from(fastKeyForm.querySelectorAll('input[data-key-input]'));
        const totalEl = document.getElementById('fastKeyTotalCount');
        const updateKeyCounts = () => {
            let total = 0;
            keyInputs.forEach((inp) => {
                const cleaned = inp.value.toUpperCase().replace(/[^ABCDE]/g, '');
                if (inp.value !== cleaned)
                    inp.value = cleaned;
                const badge = fastKeyForm.querySelector(`[data-key-count="${inp.dataset.keyInput}"]`);
                if (badge)
                    badge.textContent = String(cleaned.length);
                total += cleaned.length;
            });
            if (totalEl)
                totalEl.textContent = String(total);
        };
        keyInputs.forEach((inp) => inp.addEventListener('input', updateKeyCounts));
        updateKeyCounts();
    }
    // 3) Printed (Paper) Exam Result Modal live D/Y/B/Net calculator (index.php)
    const paperForm = document.getElementById('paperResultForm');
    if (paperForm) {
        const examSel = document.getElementById('paperExamSelect');
        const secTyt = document.getElementById('paperSecTYT');
        const secAyt = document.getElementById('paperSecAYT');
        const summaryEl = document.getElementById('paperLiveSummary');
        const syncPaperSections = () => {
            const opt = examSel?.selectedOptions[0];
            const isAyt = opt?.dataset.type === 'AYT';
            secTyt?.classList.toggle('hidden', isAyt);
            secAyt?.classList.toggle('hidden', !isAyt);
            secTyt?.querySelectorAll('input').forEach((i) => { i.disabled = isAyt; });
            secAyt?.querySelectorAll('input').forEach((i) => { i.disabled = !isAyt; });
            recalcPaper();
        };
        const recalcPaper = () => {
            const opt = examSel?.selectedOptions[0];
            const penalty = opt?.dataset.penalty !== '0';
            const activeGroup = opt?.dataset.type === 'AYT' ? secAyt : secTyt;
            if (!activeGroup)
                return;
            let totalNet = 0;
            let totalCap = 0;
            activeGroup.querySelectorAll('.paper-calc-row').forEach((row) => {
                const maxQ = Number(row.dataset.max || 40);
                const cInp = row.querySelector('.paper-in-c');
                const wInp = row.querySelector('.paper-in-w');
                let c = Math.max(0, Math.min(maxQ, Number(cInp?.value || 0)));
                let w = Math.max(0, Math.min(maxQ - c, Number(wInp?.value || 0)));
                if (wInp && Number(wInp.value) > maxQ - c)
                    wInp.value = String(w);
                const b = Math.max(0, maxQ - c - w);
                const net = c - (penalty ? w / 4 : 0);
                const bEl = row.querySelector('.paper-out-b');
                const nEl = row.querySelector('.paper-out-n strong');
                if (bEl)
                    bEl.textContent = String(b);
                if (nEl)
                    nEl.textContent = fmtNum(net);
                totalNet += net;
                totalCap += maxQ;
            });
            const score = Math.max(100, Math.min(500, 100 + (totalNet / Math.max(1, totalCap)) * 400));
            if (summaryEl) {
                summaryEl.textContent = `${fmtNum(totalNet)} Net • ${fmtNum(score)} Puan`;
            }
        };
        examSel?.addEventListener('change', syncPaperSections);
        paperForm.addEventListener('input', recalcPaper);
        syncPaperSections();
    }
    // 4) PDF Booklet + Optical Answer Sheet Runner (take.php)
    const runner = document.getElementById('examRunner');
    if (!runner)
        return;
    const attemptId = Number(runner.dataset.attemptId || 0);
    let remaining = Number(runner.dataset.remainingSec || 0);
    const timerEl = document.getElementById('examTimerDisplay');
    const progressTop = document.getElementById('examProgressText');
    const progressBadge = document.getElementById('examProgressBadge');
    const progressMob = document.getElementById('examProgressMobile');
    const finishForm = document.getElementById('examFinishForm');
    const finishBottomBtn = document.getElementById('examFinishBottomBtn');
    const opticalRows = Array.from(runner.querySelectorAll('.classic-optical-row'));
    const totalCount = opticalRows.length;
    const updateProgress = () => {
        const coded = opticalRows.filter((row) => row.classList.contains('answered')).length;
        if (progressTop)
            progressTop.textContent = `${coded} / ${totalCount}`;
        if (progressBadge)
            progressBadge.textContent = `${coded} / ${totalCount}`;
        if (progressMob)
            progressMob.textContent = `${coded}/${totalCount}`;
    };
    updateProgress();
    // Mobile Tab Switcher: Booklet (PDF) <-> Optical Sheet
    const mobTabs = document.getElementById('pdfMobileTabs');
    const paneBooklet = document.getElementById('paneBooklet');
    const paneOptical = document.getElementById('paneOptical');
    mobTabs?.addEventListener('click', (ev) => {
        const btn = ev.target?.closest('[data-pdf-pane]');
        if (!btn)
            return;
        const mode = btn.dataset.pdfPane;
        mobTabs.querySelectorAll('.pdf-mob-tab').forEach((b) => b.classList.toggle('active', b === btn));
        paneBooklet?.classList.toggle('active', mode === 'booklet');
        paneOptical?.classList.toggle('active', mode === 'optical');
    });
    // Countdown Timer (Auto-Submits at 00:00)
    const renderTimer = () => {
        if (!timerEl)
            return;
        timerEl.textContent = formatTimer(remaining);
        timerEl.classList.toggle('timer-danger', remaining <= 300);
    };
    renderTimer();
    const timerId = window.setInterval(() => {
        remaining -= 1;
        renderTimer();
        if (remaining <= 0) {
            window.clearInterval(timerId);
            finishForm?.submit();
        }
    }, 1000);
    finishForm?.addEventListener('submit', (ev) => {
        if (remaining > 0 && !confirm(t('exams.confirm_finish'))) {
            ev.preventDefault();
        }
    });
    finishBottomBtn?.addEventListener('click', () => {
        if (remaining <= 0 || confirm(t('exams.confirm_finish'))) {
            finishForm?.submit();
        }
    });
    // Optical Bubble Coding (Click filled bubble again to erase -> blank) + Instant Autosave
    runner.addEventListener('click', async (ev) => {
        const bubble = ev.target?.closest('.classic-bubble[data-choose-opt]');
        if (!bubble)
            return;
        const qid = Number(bubble.dataset.questionId || 0);
        const letter = bubble.dataset.chooseOpt || '';
        const alreadyFilled = bubble.classList.contains('filled');
        const nextVal = alreadyFilled ? null : letter;
        const row = bubble.closest('.classic-optical-row');
        if (row) {
            row.classList.toggle('answered', nextVal !== null);
            row.querySelectorAll('.classic-bubble').forEach((b) => {
                const isOn = nextVal !== null && b.dataset.chooseOpt === nextVal;
                b.classList.toggle('filled', isOn);
                b.setAttribute('aria-pressed', isOn ? 'true' : 'false');
            });
        }
        updateProgress();
        try {
            await apiRequest(`/api/sinav/oturum/${attemptId}/cevap`, 'POST', {
                question_id: qid,
                selected_option: nextVal ?? '',
            });
        }
        catch (err) {
            showToast(err.message, 'error');
        }
    });
}
