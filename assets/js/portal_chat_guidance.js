import { apiRequest, getBaseUrl, showToast } from './api.js';
import { t } from './i18n.js';
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
// ============================================================================
// Web Audio API Message Notification Chime (Zero-Framework)
// ============================================================================
let sharedAudioCtx = null;
let audioUnlockWired = false;
function getAudioContext() {
    try {
        const AudioCtx = window.AudioContext ||
            window.webkitAudioContext;
        if (!AudioCtx)
            return null;
        if (!sharedAudioCtx) {
            sharedAudioCtx = new AudioCtx();
        }
        return sharedAudioCtx;
    }
    catch {
        return null;
    }
}
function wireAudioUnlock() {
    if (audioUnlockWired)
        return;
    audioUnlockWired = true;
    const unlock = () => {
        const ctx = getAudioContext();
        if (ctx && ctx.state === 'suspended') {
            ctx.resume().catch(() => { });
        }
        document.removeEventListener('pointerdown', unlock);
        document.removeEventListener('keydown', unlock);
    };
    document.addEventListener('pointerdown', unlock, { passive: true });
    document.addEventListener('keydown', unlock, { passive: true });
}
export function playMessageChime() {
    try {
        const ctx = getAudioContext();
        if (!ctx)
            return;
        if (ctx.state === 'suspended') {
            ctx.resume().catch(() => { });
        }
        const now = ctx.currentTime;
        const notes = [
            { freq: 659.25, start: now, dur: 0.13 }, // E5
            { freq: 880.0, start: now + 0.11, dur: 0.22 }, // A5
        ];
        for (const n of notes) {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(n.freq, n.start);
            gain.gain.setValueAtTime(0.0001, n.start);
            gain.gain.linearRampToValueAtTime(0.14, n.start + 0.018);
            gain.gain.exponentialRampToValueAtTime(0.0001, n.start + n.dur);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(n.start);
            osc.stop(n.start + n.dur + 0.02);
        }
    }
    catch {
        // Ignore audio playback errors if blocked by browser autoplay policy
    }
}
function triggerBellRing(bellBtn) {
    if (!bellBtn)
        return;
    bellBtn.classList.remove('bell-ring');
    void bellBtn.offsetWidth;
    bellBtn.classList.add('bell-ring');
    window.setTimeout(() => bellBtn.classList.remove('bell-ring'), 900);
}
export function initPortalChatGuidance() {
    wireAudioUnlock();
    // 0) Global Header Message Bell + Notification Sound Poller
    const bellBtn = document.getElementById('msgBellBtn');
    const bellBadge = document.getElementById('msgBellBadge');
    let pollUnreadBell = null;
    if (bellBtn && bellBadge) {
        const STORAGE_KEY = 'dcrm_last_notified_msg_id';
        const baseUrl = getBaseUrl();
        const updateBellUi = (count, latestSenderId) => {
            bellBtn.dataset.unread = String(count);
            bellBtn.classList.toggle('has-unread', count > 0);
            bellBadge.textContent = count > 99 ? '99+' : String(count);
            bellBadge.classList.toggle('hidden', count <= 0);
            if (count > 0 && latestSenderId) {
                bellBtn.href = `${baseUrl}/mesajlar/${latestSenderId}`;
            }
            else {
                bellBtn.href = `${baseUrl}/mesajlar`;
            }
        };
        pollUnreadBell = async (initial = false) => {
            if (!initial && document.hidden)
                return;
            try {
                const res = await apiRequest('/api/mesajlar/okunmamis', 'GET');
                const count = Number(res.unread_count || 0);
                const latest = res.latest || null;
                updateBellUi(count, latest?.sender_id);
                const storedRaw = window.sessionStorage.getItem(STORAGE_KEY);
                const storedId = storedRaw !== null ? Number(storedRaw) : null;
                if (latest && latest.id > 0) {
                    if (storedId === null) {
                        // First sync in this session: record current latest ID without replaying sound on reload
                        window.sessionStorage.setItem(STORAGE_KEY, String(latest.id));
                    }
                    else if (latest.id > storedId) {
                        window.sessionStorage.setItem(STORAGE_KEY, String(latest.id));
                        playMessageChime();
                        triggerBellRing(bellBtn);
                        showToast(`${t('msg.new_toast')}: ${latest.sender_name} — ${latest.body}`, 'info');
                    }
                }
                else if (storedId === null) {
                    window.sessionStorage.setItem(STORAGE_KEY, '0');
                }
            }
            catch {
                // Ignore transient network errors during background poll
            }
        };
        pollUnreadBell(true);
        window.setInterval(() => {
            pollUnreadBell?.(false);
        }, 5000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden)
                pollUnreadBell?.(false);
        });
    }
    // 1) Student Portal: Recommendation Completion Switches (AJAX + Live KPI Progress Update)
    const syncRecCounters = () => {
        const allSw = Array.from(document.querySelectorAll('input[data-rec-toggle]'));
        if (allSw.length === 0)
            return;
        const done = allSw.filter((el) => el.checked).length;
        const total = allSw.length;
        const pending = total - done;
        const doneEl = document.getElementById('portalRecDoneCount');
        const pendingEl = document.getElementById('portalRecPendingCount');
        const fillEl = document.getElementById('portalRecProgressFill');
        if (doneEl)
            doneEl.textContent = String(done);
        if (pendingEl)
            pendingEl.textContent = String(pending);
        if (fillEl)
            fillEl.style.width = `${total > 0 ? Math.round((done / total) * 100) : 0}%`;
    };
    document.querySelectorAll('input[data-rec-toggle]').forEach((sw) => {
        sw.addEventListener('change', async () => {
            const id = sw.dataset.recToggle || '';
            const done = sw.checked;
            const row = document.querySelector(`[data-rec-row="${id}"]`);
            sw.disabled = true;
            try {
                await apiRequest(`/api/portal/oneri/${id}/toggle`, 'POST', { is_completed: done ? 1 : 0 });
                row?.classList.toggle('rec-done-row', done);
                sw.setAttribute('aria-checked', done ? 'true' : 'false');
                syncRecCounters();
            }
            catch (err) {
                sw.checked = !done;
                showToast(err.message, 'error');
            }
            finally {
                sw.disabled = false;
            }
        });
    });
    // 2) Independent Messaging Module (Live AJAX Chat + Polling + Contact Search)
    const chatApp = document.getElementById('chatApp');
    if (chatApp) {
        const peerId = Number(chatApp.dataset.peerId || 0);
        const messagesBox = document.getElementById('chatMessagesBox');
        const composer = document.getElementById('chatComposerForm');
        const input = document.getElementById('chatMessageInput');
        const searchInput = document.getElementById('chatContactSearch');
        if (messagesBox) {
            messagesBox.scrollTop = messagesBox.scrollHeight;
        }
        searchInput?.addEventListener('input', () => {
            const q = searchInput.value.trim().toLowerCase();
            document.querySelectorAll('.chat-contact-item').forEach((item) => {
                const hay = (item.dataset.contactSearch || '').toLowerCase();
                item.style.display = !q || hay.includes(q) ? '' : 'none';
            });
        });
        const appendBubble = (msg) => {
            if (!messagesBox)
                return false;
            if (messagesBox.querySelector(`[data-msg-id="${msg.id}"]`))
                return false;
            messagesBox.querySelector('.chat-empty-msg')?.remove();
            const row = document.createElement('div');
            row.className = `chat-bubble-row ${msg.is_mine ? 'mine' : 'theirs'}`;
            row.dataset.msgId = String(msg.id);
            row.innerHTML = `
        <div class="chat-bubble">
          <div class="chat-bubble-text">${escapeHtml(msg.body).replace(/\n/g, '<br>')}</div>
          <div class="chat-bubble-time">${escapeHtml(msg.created_at)}</div>
        </div>
      `;
            messagesBox.appendChild(row);
            messagesBox.scrollTop = messagesBox.scrollHeight;
            return true;
        };
        composer?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const body = (input?.value || '').trim();
            if (!body || !peerId)
                return;
            if (input)
                input.disabled = true;
            try {
                const res = await apiRequest('/api/mesajlar/gonder', 'POST', {
                    receiver_id: peerId,
                    body,
                });
                if (res.msg)
                    appendBubble(res.msg);
                if (input)
                    input.value = '';
            }
            catch (err) {
                showToast(err.message, 'error');
            }
            finally {
                if (input) {
                    input.disabled = false;
                    input.focus();
                }
            }
        });
        // Poll every 5 seconds for incoming messages while chat is open
        if (peerId > 0) {
            window.setInterval(async () => {
                if (document.hidden)
                    return;
                try {
                    const res = await apiRequest(`/api/mesajlar/sohbet/${peerId}`, 'GET');
                    let receivedIncoming = false;
                    for (const m of res.messages || []) {
                        if (appendBubble(m) && !m.is_mine) {
                            receivedIncoming = true;
                        }
                    }
                    if (receivedIncoming) {
                        playMessageChime();
                        triggerBellRing(bellBtn);
                        pollUnreadBell?.(false);
                    }
                }
                catch {
                    // ignore transient poll errors
                }
            }, 5000);
        }
    }
    // 3) Online Guidance Counseling Room (Video Call Switch + Live Session Chat)
    const guidRoom = document.getElementById('guidanceRoom');
    if (guidRoom) {
        const apptId = Number(guidRoom.dataset.appointmentId || 0);
        const jitsiUrl = guidRoom.dataset.jitsiUrl || '';
        const videoSw = document.getElementById('sw_guid_video');
        const startBtn = document.getElementById('startVideoCallBtn');
        const placeholder = document.getElementById('guidanceVideoPlaceholder');
        const frame = document.getElementById('guidanceVideoFrame');
        const setVideoActive = (on) => {
            if (videoSw) {
                videoSw.checked = on;
                videoSw.setAttribute('aria-checked', on ? 'true' : 'false');
            }
            if (on && frame && jitsiUrl) {
                if (!frame.src)
                    frame.src = jitsiUrl;
                frame.classList.remove('hidden');
                placeholder?.classList.add('hidden');
            }
            else if (frame) {
                frame.src = '';
                frame.classList.add('hidden');
                placeholder?.classList.remove('hidden');
            }
        };
        startBtn?.addEventListener('click', () => setVideoActive(true));
        videoSw?.addEventListener('change', () => setVideoActive(videoSw.checked));
        // Live Guidance Room Chat
        const chatLog = document.getElementById('guidanceChatLog');
        const chatForm = document.getElementById('guidanceChatForm');
        const chatInput = document.getElementById('guidanceChatInput');
        if (chatLog)
            chatLog.scrollTop = chatLog.scrollHeight;
        const appendSessionMsg = (m) => {
            if (!chatLog || chatLog.querySelector(`[data-gmsg-id="${m.id}"]`))
                return false;
            const row = document.createElement('div');
            row.className = `chat-bubble-row ${m.is_mine ? 'mine' : 'theirs'}`;
            row.dataset.gmsgId = String(m.id);
            row.innerHTML = `
        <div class="chat-bubble">
          <div class="small" style="font-weight:700;opacity:0.8;margin-bottom:2px">${escapeHtml(m.sender_name || '')}</div>
          <div class="chat-bubble-text">${escapeHtml(m.body).replace(/\n/g, '<br>')}</div>
          <div class="chat-bubble-time">${escapeHtml(m.created_at)}</div>
        </div>
      `;
            chatLog.appendChild(row);
            chatLog.scrollTop = chatLog.scrollHeight;
            return true;
        };
        chatForm?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const body = (chatInput?.value || '').trim();
            if (!body || !apptId)
                return;
            try {
                const res = await apiRequest(`/api/rehberlik/oturum/${apptId}/mesaj`, 'POST', { body });
                if (res.msg)
                    appendSessionMsg(res.msg);
                if (chatInput)
                    chatInput.value = '';
            }
            catch (err) {
                showToast(err.message, 'error');
            }
        });
        if (apptId > 0) {
            window.setInterval(async () => {
                if (document.hidden)
                    return;
                try {
                    const res = await apiRequest(`/api/rehberlik/oturum/${apptId}/mesajlar`, 'GET');
                    let receivedIncoming = false;
                    for (const m of res.messages || []) {
                        if (appendSessionMsg(m) && !m.is_mine) {
                            receivedIncoming = true;
                        }
                    }
                    if (receivedIncoming) {
                        playMessageChime();
                    }
                }
                catch {
                    // ignore poll errors
                }
            }, 5000);
        }
    }
}
