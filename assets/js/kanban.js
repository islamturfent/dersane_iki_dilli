import { apiRequest, showToast } from './api.js';
import { t } from './i18n.js';
import { closeModal, openModal } from './ui.js';
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
export function initKanban() {
    const workspace = document.getElementById('kanbanWorkspace');
    if (!workspace)
        return;
    const boardId = Number(workspace.dataset.boardId || 0);
    const canEdit = workspace.dataset.canEdit === '1';
    let draggedCard = null;
    let activeCardId = 0;
    let quickMoveCardId = 0;
    let suppressNextClick = false;
    // --- Trello Mobile: Filter Toggle + Carousel Pagination Dots ---
    const filterToggleBtn = document.getElementById('kanbanFilterToggleBtn');
    const toolbarRight = document.getElementById('kanbanToolbarRight');
    filterToggleBtn?.addEventListener('click', () => {
        const open = toolbarRight?.classList.toggle('open') ?? false;
        filterToggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            document.getElementById('kanbanSearchInput')?.focus();
        }
    });
    const scroller = document.getElementById('kanbanBoardContainer');
    const pagerDots = document.getElementById('kanbanMobileDots');
    const pagerCaption = document.getElementById('kanbanPagerCaption');
    const getCarouselItems = () => scroller ? Array.from(scroller.querySelectorAll(':scope > .kanban-list, :scope > .kanban-add-list-col')) : [];
    const syncMobilePager = () => {
        if (!scroller || !pagerDots)
            return;
        const items = getCarouselItems();
        if (!items.length)
            return;
        const centerX = scroller.scrollLeft + scroller.clientWidth / 2;
        let activeIdx = 0;
        let bestDist = Number.POSITIVE_INFINITY;
        items.forEach((item, idx) => {
            const itemCenter = item.offsetLeft + item.offsetWidth / 2;
            const dist = Math.abs(itemCenter - centerX);
            if (dist < bestDist) {
                bestDist = dist;
                activeIdx = idx;
            }
        });
        const dots = Array.from(pagerDots.querySelectorAll('.kanban-pager-dot'));
        const listCount = scroller.querySelectorAll(':scope > .kanban-list').length;
        dots.forEach((dot, idx) => dot.classList.toggle('active', idx === activeIdx));
        if (pagerCaption) {
            const activeDot = dots[activeIdx];
            const label = activeDot?.dataset.listLabel || '';
            pagerCaption.textContent = activeIdx < listCount ? `${activeIdx + 1} / ${listCount} • ${label}` : label;
        }
    };
    let pagerRaf = 0;
    scroller?.addEventListener('scroll', () => {
        if (pagerRaf)
            return;
        pagerRaf = window.requestAnimationFrame(() => {
            pagerRaf = 0;
            syncMobilePager();
        });
    }, { passive: true });
    pagerDots?.addEventListener('click', (ev) => {
        const dot = ev.target?.closest('[data-scroll-list-idx]');
        if (!dot)
            return;
        const idx = Number(dot.dataset.scrollListIdx || 0);
        const items = getCarouselItems();
        items[idx]?.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
    });
    // --- Trello Mobile: Quick-Move Bottom Sheet ---
    const persistCardMove = async (cardEl, targetZone) => {
        const cardId = Number(cardEl.dataset.cardId || 0);
        const targetListId = Number(targetZone.dataset.listId || 0);
        const orderedIds = Array.from(targetZone.querySelectorAll('.kanban-card')).map((c) => Number(c.dataset.cardId || 0));
        updateListCounts();
        try {
            await apiRequest(`/api/kanban/cards/${cardId}/move`, 'POST', {
                list_id: targetListId,
                ordered_ids: orderedIds,
            });
            showToast(t('js.card_moved'), 'success');
        }
        catch (err) {
            showToast(err.message, 'error');
        }
    };
    workspace.addEventListener('click', (ev) => {
        const moveBtn = ev.target?.closest('[data-quick-move-card]');
        if (!moveBtn)
            return;
        ev.stopPropagation();
        quickMoveCardId = Number(moveBtn.dataset.quickMoveCard || 0);
        const cardEl = workspace.querySelector(`.kanban-card[data-card-id="${quickMoveCardId}"]`);
        const currentListId = Number(cardEl?.closest('.kanban-cards-dropzone')?.dataset.listId || 0);
        document.querySelectorAll('[data-move-target-list]').forEach((opt) => {
            const lid = Number(opt.dataset.moveTargetList || 0);
            opt.classList.toggle('current', lid === currentListId);
        });
        openModal('kanbanMoveModal');
    });
    document.getElementById('kanbanMoveOptions')?.addEventListener('click', async (ev) => {
        const opt = ev.target?.closest('[data-move-target-list]');
        if (!opt || !quickMoveCardId)
            return;
        const targetListId = Number(opt.dataset.moveTargetList || 0);
        const cardEl = workspace.querySelector(`.kanban-card[data-card-id="${quickMoveCardId}"]`);
        const targetZone = workspace.querySelector(`.kanban-cards-dropzone[data-list-id="${targetListId}"]`);
        if (!cardEl || !targetZone)
            return;
        targetZone.appendChild(cardEl);
        closeModal('kanbanMoveModal');
        await persistCardMove(cardEl, targetZone);
        targetZone.closest('.kanban-list')?.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
    });
    // --- Trello Mobile: Touch Long-Press Drag & Drop ---
    if (canEdit && scroller) {
        let holdTimer = 0;
        let touchDragging = false;
        let touchCard = null;
        let ghostEl = null;
        let startX = 0;
        let startY = 0;
        let offsetX = 0;
        let offsetY = 0;
        let autoScrollTimer = 0;
        const cleanupTouchDrag = () => {
            window.clearTimeout(holdTimer);
            window.clearInterval(autoScrollTimer);
            autoScrollTimer = 0;
            if (ghostEl) {
                ghostEl.remove();
                ghostEl = null;
            }
            if (touchCard) {
                touchCard.classList.remove('dragging');
            }
            document.querySelectorAll('.kanban-cards-dropzone.drag-over').forEach((z) => z.classList.remove('drag-over'));
            scroller.classList.remove('touch-dragging');
            touchDragging = false;
            touchCard = null;
        };
        workspace.addEventListener('touchstart', (ev) => {
            if (ev.touches.length !== 1)
                return;
            const target = ev.target;
            if (target?.closest('button, input, textarea, select, a'))
                return;
            const card = target?.closest('.kanban-card');
            if (!card)
                return;
            const touch = ev.touches[0];
            startX = touch.clientX;
            startY = touch.clientY;
            const rect = card.getBoundingClientRect();
            offsetX = touch.clientX - rect.left;
            offsetY = touch.clientY - rect.top;
            window.clearTimeout(holdTimer);
            holdTimer = window.setTimeout(() => {
                touchDragging = true;
                suppressNextClick = true;
                touchCard = card;
                card.classList.add('dragging');
                scroller.classList.add('touch-dragging');
                if ('vibrate' in navigator) {
                    try {
                        navigator.vibrate(18);
                    }
                    catch {
                        // ignore
                    }
                }
                ghostEl = card.cloneNode(true);
                ghostEl.className = 'kanban-card touch-drag-ghost';
                ghostEl.style.width = `${rect.width}px`;
                ghostEl.style.left = `${rect.left}px`;
                ghostEl.style.top = `${rect.top}px`;
                document.body.appendChild(ghostEl);
            }, 260);
        }, { passive: true });
        workspace.addEventListener('touchmove', (ev) => {
            const touch = ev.touches[0];
            if (!touch)
                return;
            if (!touchDragging) {
                if (Math.hypot(touch.clientX - startX, touch.clientY - startY) > 10) {
                    window.clearTimeout(holdTimer);
                }
                return;
            }
            ev.preventDefault();
            if (ghostEl) {
                ghostEl.style.left = `${touch.clientX - offsetX}px`;
                ghostEl.style.top = `${touch.clientY - offsetY}px`;
            }
            // Edge auto-scroll across lists
            const edge = 46;
            const vw = window.innerWidth;
            window.clearInterval(autoScrollTimer);
            autoScrollTimer = 0;
            if (touch.clientX < edge) {
                autoScrollTimer = window.setInterval(() => {
                    scroller.scrollLeft -= 14;
                }, 16);
            }
            else if (touch.clientX > vw - edge) {
                autoScrollTimer = window.setInterval(() => {
                    scroller.scrollLeft += 14;
                }, 16);
            }
            if (ghostEl)
                ghostEl.style.display = 'none';
            const under = document.elementFromPoint(touch.clientX, touch.clientY);
            if (ghostEl)
                ghostEl.style.display = '';
            document.querySelectorAll('.kanban-cards-dropzone.drag-over').forEach((z) => z.classList.remove('drag-over'));
            const zone = under?.closest('.kanban-cards-dropzone')
                || under?.closest('.kanban-list')?.querySelector('.kanban-cards-dropzone')
                || null;
            if (zone && touchCard) {
                zone.classList.add('drag-over');
                const siblings = Array.from(zone.querySelectorAll('.kanban-card:not(.dragging)'));
                let inserted = false;
                for (const sib of siblings) {
                    const box = sib.getBoundingClientRect();
                    if (touch.clientY < box.top + box.height / 2) {
                        zone.insertBefore(touchCard, sib);
                        inserted = true;
                        break;
                    }
                }
                if (!inserted)
                    zone.appendChild(touchCard);
            }
        }, { passive: false });
        workspace.addEventListener('touchend', async () => {
            window.clearTimeout(holdTimer);
            if (!touchDragging || !touchCard) {
                cleanupTouchDrag();
                return;
            }
            const movedCard = touchCard;
            const targetZone = movedCard.closest('.kanban-cards-dropzone');
            cleanupTouchDrag();
            window.setTimeout(() => {
                suppressNextClick = false;
            }, 250);
            if (targetZone) {
                await persistCardMove(movedCard, targetZone);
            }
        });
        workspace.addEventListener('touchcancel', cleanupTouchDrag);
    }
    // --- Search & Hide Completed Switch Filter ---
    const searchInput = document.getElementById('kanbanSearchInput');
    const hideDoneSwitch = document.getElementById('sw_hide_done');
    const applyFilters = () => {
        const q = (searchInput?.value || '').trim().toLowerCase();
        const hideDone = Boolean(hideDoneSwitch?.checked);
        document.querySelectorAll('.kanban-card').forEach((card) => {
            const hay = (card.dataset.search || '').toLowerCase();
            const isDone = card.dataset.completed === '1';
            const matches = (!q || hay.includes(q)) && (!hideDone || !isDone);
            card.style.display = matches ? '' : 'none';
        });
    };
    searchInput?.addEventListener('input', applyFilters);
    hideDoneSwitch?.addEventListener('change', applyFilters);
    const updateListCounts = () => {
        document.querySelectorAll('.kanban-list').forEach((list) => {
            const count = list.querySelectorAll('.kanban-card').length;
            const badge = list.querySelector('.list-count');
            if (badge)
                badge.textContent = String(count);
        });
    };
    // --- Native HTML5 Drag & Drop (Trello-like) ---
    if (canEdit) {
        workspace.addEventListener('dragstart', (ev) => {
            const target = ev.target?.closest('.kanban-card');
            if (!target)
                return;
            draggedCard = target;
            target.classList.add('dragging');
            ev.dataTransfer?.setData('text/plain', target.dataset.cardId || '');
        });
        workspace.addEventListener('dragend', () => {
            if (draggedCard) {
                draggedCard.classList.remove('dragging');
                draggedCard = null;
            }
            document.querySelectorAll('.kanban-cards-dropzone.drag-over').forEach((z) => z.classList.remove('drag-over'));
        });
        const getDragAfterElement = (container, y) => {
            const siblings = Array.from(container.querySelectorAll('.kanban-card:not(.dragging)'));
            let closest = {
                offset: Number.NEGATIVE_INFINITY,
                element: null,
            };
            for (const child of siblings) {
                const box = child.getBoundingClientRect();
                const offset = y - box.top - box.height / 2;
                if (offset < 0 && offset > closest.offset) {
                    closest = { offset, element: child };
                }
            }
            return closest.element;
        };
        workspace.addEventListener('dragover', (ev) => {
            const zone = ev.target?.closest('.kanban-cards-dropzone');
            if (!zone || !draggedCard)
                return;
            ev.preventDefault();
            zone.classList.add('drag-over');
            const afterEl = getDragAfterElement(zone, ev.clientY);
            if (afterEl) {
                zone.insertBefore(draggedCard, afterEl);
            }
            else {
                zone.appendChild(draggedCard);
            }
        });
        workspace.addEventListener('dragleave', (ev) => {
            const zone = ev.target?.closest('.kanban-cards-dropzone');
            if (zone && !zone.contains(ev.relatedTarget)) {
                zone.classList.remove('drag-over');
            }
        });
        workspace.addEventListener('drop', async (ev) => {
            const zone = ev.target?.closest('.kanban-cards-dropzone');
            if (!zone || !draggedCard)
                return;
            ev.preventDefault();
            zone.classList.remove('drag-over');
            const cardId = Number(draggedCard.dataset.cardId || 0);
            const targetListId = Number(zone.dataset.listId || 0);
            const orderedIds = Array.from(zone.querySelectorAll('.kanban-card')).map((c) => Number(c.dataset.cardId || 0));
            updateListCounts();
            try {
                await apiRequest(`/api/kanban/cards/${cardId}/move`, 'POST', {
                    list_id: targetListId,
                    ordered_ids: orderedIds,
                });
                showToast(t('js.card_moved'), 'success');
            }
            catch (err) {
                showToast(err.message, 'error');
            }
        });
    }
    // --- Create New Board ---
    const createBoardForm = document.getElementById('createBoardForm');
    createBoardForm?.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const fd = new FormData(createBoardForm);
        try {
            const res = await apiRequest('/api/kanban/boards', 'POST', {
                title: String(fd.get('title') || ''),
                description: String(fd.get('description') || ''),
                bg_color: String(fd.get('bg_color') || '#0079bf'),
            });
            if (res.url) {
                window.location.href = res.url;
            }
        }
        catch (err) {
            showToast(err.message, 'error');
        }
    });
    // --- Add New List (Column) ---
    const openAddListBtn = document.getElementById('openAddListBtn');
    const addListForm = document.getElementById('addListForm');
    const cancelAddListBtn = document.getElementById('cancelAddListBtn');
    openAddListBtn?.addEventListener('click', () => {
        openAddListBtn.classList.add('hidden');
        addListForm?.classList.remove('hidden');
        addListForm?.querySelector('input[name="title"]')?.focus();
    });
    cancelAddListBtn?.addEventListener('click', () => {
        addListForm?.classList.add('hidden');
        openAddListBtn?.classList.remove('hidden');
    });
    addListForm?.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const fd = new FormData(addListForm);
        try {
            const res = await apiRequest('/api/kanban/lists', 'POST', {
                board_id: boardId,
                title: String(fd.get('title') || ''),
                color: String(fd.get('color') || '#3b82f6'),
            });
            if (res.list) {
                window.location.reload();
            }
        }
        catch (err) {
            showToast(err.message, 'error');
        }
    });
    // --- Delete List ---
    workspace.addEventListener('click', async (ev) => {
        const delBtn = ev.target?.closest('[data-delete-list]');
        if (!delBtn)
            return;
        const listId = Number(delBtn.dataset.deleteList || 0);
        if (!confirm(t('js.confirm_delete_list')))
            return;
        try {
            await apiRequest(`/api/kanban/lists/${listId}/delete`, 'POST');
            delBtn.closest('.kanban-list')?.remove();
            showToast(t('js.list_deleted'), 'success');
        }
        catch (err) {
            showToast(err.message, 'error');
        }
    });
    // --- Quick Add Card Inline ---
    workspace.addEventListener('click', (ev) => {
        const target = ev.target;
        if (!target)
            return;
        const trigger = target.closest('[data-open-quick-add]');
        if (trigger) {
            const area = trigger.closest('.kanban-add-card-area');
            trigger.classList.add('hidden');
            const form = area?.querySelector('.quick-add-card-form');
            form?.classList.remove('hidden');
            form?.querySelector('textarea')?.focus();
            return;
        }
        const cancel = target.closest('[data-cancel-quick-add]');
        if (cancel) {
            const area = cancel.closest('.kanban-add-card-area');
            area?.querySelector('.quick-add-card-form')?.classList.add('hidden');
            area?.querySelector('.btn-add-card-trigger')?.classList.remove('hidden');
        }
    });
    workspace.addEventListener('submit', async (ev) => {
        const form = ev.target?.closest('.quick-add-card-form');
        if (!form)
            return;
        ev.preventDefault();
        const listId = Number(form.dataset.quickAddList || 0);
        const textarea = form.querySelector('textarea[name="title"]');
        const title = (textarea?.value || '').trim();
        if (!title)
            return;
        try {
            const res = await apiRequest('/api/kanban/cards', 'POST', {
                board_id: boardId,
                list_id: listId,
                title,
            });
            if (res.card) {
                const zone = workspace.querySelector(`.kanban-cards-dropzone[data-list-id="${listId}"]`);
                if (zone) {
                    const el = document.createElement('article');
                    el.className = 'kanban-card';
                    el.draggable = canEdit;
                    el.dataset.cardId = String(res.card.id);
                    el.dataset.completed = '0';
                    el.dataset.search = title.toLowerCase();
                    el.innerHTML = `
            <div class="kanban-card-badges">
              <span class="k-priority" style="color:#0284c7;border-color:#0284c740">${escapeHtml(t('priority.normal'))}</span>
            </div>
            <div class="kanban-card-title">${escapeHtml(res.card.title)}</div>
          `;
                    zone.appendChild(el);
                    updateListCounts();
                }
                if (textarea)
                    textarea.value = '';
                form.classList.add('hidden');
                form.closest('.kanban-add-card-area')?.querySelector('.btn-add-card-trigger')?.classList.remove('hidden');
                showToast(t('js.card_added'), 'success');
            }
        }
        catch (err) {
            showToast(err.message, 'error');
        }
    });
    // --- Card Detail Modal ---
    const renderChecklists = (items) => {
        const container = document.getElementById('cdChecklists');
        if (!container)
            return;
        if (!items.length) {
            container.innerHTML = `<div class="muted small">${escapeHtml(t('js.no_checklists'))}</div>`;
            return;
        }
        container.innerHTML = items
            .map((item) => {
            const checked = Number(item.is_done) === 1;
            return `
          <div class="checklist-row ${checked ? 'done' : ''}" data-chk-row="${item.id}">
            <label class="ui-switch" for="sw_chk_${item.id}">
              <input type="checkbox" class="ui-switch-input" role="switch" aria-checked="${checked}" id="sw_chk_${item.id}" data-chk-toggle="${item.id}" ${checked ? 'checked' : ''} ${canEdit ? '' : 'disabled'}>
              <span class="ui-switch-track" aria-hidden="true"><span class="ui-switch-thumb"></span></span>
              <span class="switch-label">${escapeHtml(item.title)}</span>
            </label>
            ${canEdit ? `<button type="button" class="icon-btn icon-btn-xs" data-chk-delete="${item.id}" title="${escapeHtml(t('common.delete'))}">&times;</button>` : ''}
          </div>
        `;
        })
            .join('');
    };
    const renderComments = (comments) => {
        const container = document.getElementById('cdComments');
        if (!container)
            return;
        if (!comments.length) {
            container.innerHTML = `<div class="muted small">${escapeHtml(t('js.no_comments'))}</div>`;
            return;
        }
        container.innerHTML = comments
            .map((cm) => {
            const av = cm.avatar_url
                ? `<img src="${escapeHtml(cm.avatar_url)}" class="avatar avatar-xs" alt="">`
                : `<span class="avatar avatar-xs avatar-initials">${escapeHtml(cm.initials)}</span>`;
            return `
          <div class="comment-item">
            ${av}
            <div class="comment-body">
              <div class="comment-head"><strong>${escapeHtml(cm.author)}</strong> <span class="muted small">${escapeHtml(cm.created_at)}</span></div>
              <div>${escapeHtml(cm.body)}</div>
            </div>
          </div>
        `;
        })
            .join('');
    };
    workspace.addEventListener('click', async (ev) => {
        if (suppressNextClick)
            return;
        if (ev.target?.closest('[data-quick-move-card]'))
            return;
        const cardEl = ev.target?.closest('.kanban-card');
        if (!cardEl)
            return;
        const cardId = Number(cardEl.dataset.cardId || 0);
        if (!cardId)
            return;
        try {
            const res = await apiRequest(`/api/kanban/cards/${cardId}`, 'GET');
            const card = res.card;
            if (!card)
                return;
            activeCardId = card.id;
            document.getElementById('cdCardId').value = String(card.id);
            const listSel = document.getElementById('cdListId');
            if (listSel)
                listSel.value = String(card.list_id);
            document.getElementById('cdTitle').value = card.title || '';
            document.getElementById('cdDescription').value = card.description || '';
            document.getElementById('cdLabelText').value = card.label_text || '';
            document.getElementById('cdLabelColor').value = card.label_color || '#0079bf';
            document.getElementById('cdCoverColor').value = card.cover_color || '#e0f2fe';
            document.getElementById('cdPriority').value = card.priority || 'normal';
            document.getElementById('cdDueDate').value = card.due_date || '';
            document.getElementById('cdAssignedTo').value = card.assigned_to ? String(card.assigned_to) : '';
            document.getElementById('cdStudentId').value = card.student_id ? String(card.student_id) : '';
            const doneSw = document.getElementById('cdIsCompleted');
            doneSw.checked = Number(card.is_completed) === 1;
            doneSw.setAttribute('aria-checked', doneSw.checked ? 'true' : 'false');
            renderChecklists(card.checklists || []);
            renderComments(card.comments || []);
            openModal('cardDetailModal');
        }
        catch (err) {
            showToast(err.message, 'error');
        }
    });
    // Update Card Details
    const cardDetailForm = document.getElementById('cardDetailForm');
    cardDetailForm?.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        if (!activeCardId)
            return;
        const fd = new FormData(cardDetailForm);
        const doneSw = document.getElementById('cdIsCompleted');
        try {
            await apiRequest(`/api/kanban/cards/${activeCardId}/update`, 'POST', {
                list_id: String(fd.get('list_id') || ''),
                title: String(fd.get('title') || ''),
                description: String(fd.get('description') || ''),
                label_text: String(fd.get('label_text') || ''),
                label_color: String(fd.get('label_color') || '#0079bf'),
                cover_color: String(fd.get('cover_color') || ''),
                priority: String(fd.get('priority') || 'normal'),
                due_date: String(fd.get('due_date') || ''),
                assigned_to: String(fd.get('assigned_to') || ''),
                student_id: String(fd.get('student_id') || ''),
                is_completed: doneSw?.checked ? 1 : 0,
            });
            showToast(t('js.card_updated'), 'success');
            window.location.reload();
        }
        catch (err) {
            showToast(err.message, 'error');
        }
    });
    // Delete Card
    document.getElementById('cdDeleteBtn')?.addEventListener('click', async () => {
        if (!activeCardId)
            return;
        if (!confirm(t('js.confirm_delete_card')))
            return;
        try {
            await apiRequest(`/api/kanban/cards/${activeCardId}/delete`, 'POST');
            workspace.querySelector(`.kanban-card[data-card-id="${activeCardId}"]`)?.remove();
            updateListCounts();
            closeModal('cardDetailModal');
            showToast(t('js.card_deleted'), 'success');
        }
        catch (err) {
            showToast(err.message, 'error');
        }
    });
    // Checklist Add / Toggle (Switch) / Delete
    const addChkForm = document.getElementById('cdAddChecklistForm');
    addChkForm?.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const input = document.getElementById('cdNewChecklistTitle');
        const title = (input?.value || '').trim();
        if (!title || !activeCardId)
            return;
        try {
            await apiRequest(`/api/kanban/cards/${activeCardId}/checklists`, 'POST', { title });
            const res = await apiRequest(`/api/kanban/cards/${activeCardId}`, 'GET');
            if (res.card)
                renderChecklists(res.card.checklists || []);
            if (input)
                input.value = '';
        }
        catch (err) {
            showToast(err.message, 'error');
        }
    });
    document.getElementById('cdChecklists')?.addEventListener('change', async (ev) => {
        const sw = ev.target?.closest('input[data-chk-toggle]');
        if (!sw)
            return;
        const id = Number(sw.dataset.chkToggle || 0);
        const done = sw.checked;
        try {
            await apiRequest(`/api/kanban/checklists/${id}/toggle`, 'POST', { is_done: done ? 1 : 0 });
            sw.closest('.checklist-row')?.classList.toggle('done', done);
        }
        catch (err) {
            sw.checked = !done;
            showToast(err.message, 'error');
        }
    });
    document.getElementById('cdChecklists')?.addEventListener('click', async (ev) => {
        const del = ev.target?.closest('[data-chk-delete]');
        if (!del)
            return;
        const id = Number(del.dataset.chkDelete || 0);
        try {
            await apiRequest(`/api/kanban/checklists/${id}/delete`, 'POST');
            del.closest('.checklist-row')?.remove();
        }
        catch (err) {
            showToast(err.message, 'error');
        }
    });
    // Comments Add
    const addCmtForm = document.getElementById('cdAddCommentForm');
    addCmtForm?.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const ta = document.getElementById('cdNewCommentBody');
        const body = (ta?.value || '').trim();
        if (!body || !activeCardId)
            return;
        try {
            await apiRequest(`/api/kanban/cards/${activeCardId}/comments`, 'POST', { body });
            const res = await apiRequest(`/api/kanban/cards/${activeCardId}`, 'GET');
            if (res.card)
                renderComments(res.card.comments || []);
            if (ta)
                ta.value = '';
            showToast(t('js.comment_added'), 'success');
        }
        catch (err) {
            showToast(err.message, 'error');
        }
    });
}
