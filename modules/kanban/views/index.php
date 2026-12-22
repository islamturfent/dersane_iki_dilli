<?php
use App\Core\Helpers;

$boardBg = $activeBoard ? ($activeBoard['bg_color'] ?: 'var(--color-board-bg)') : 'var(--color-board-bg)';
$priorityLabels = [
    'dusuk'  => [Helpers::t('priority.dusuk'), '#64748b'],
    'normal' => [Helpers::t('priority.normal'), '#0284c7'],
    'yuksek' => [Helpers::t('priority.yuksek'), '#d97706'],
    'acil'   => [Helpers::t('priority.acil'), '#dc2626'],
];
?>
<div class="kanban-workspace" id="kanbanWorkspace"
     style="--board-bg:<?= Helpers::e($boardBg) ?>"
     data-board-id="<?= $activeBoard ? (int)$activeBoard['id'] : 0 ?>"
     data-can-create="<?= $canCreate ? '1' : '0' ?>"
     data-can-edit="<?= $canEdit ? '1' : '0' ?>"
     data-can-delete="<?= $canDelete ? '1' : '0' ?>">

  <div class="kanban-toolbar">
    <div class="kanban-toolbar-left">
      <div class="board-tabs" role="tablist">
        <?php foreach ($boards as $b): ?>
          <a href="<?= Helpers::url('/pano/' . $b['slug']) ?>"
             class="board-tab <?= ($activeBoard && (int)$activeBoard['id'] === (int)$b['id']) ? 'active' : '' ?>">
            <span class="dot" style="background:<?= Helpers::e($b['bg_color']) ?>"></span>
            <?= Helpers::e($b['title']) ?>
          </a>
        <?php endforeach; ?>
      </div>
      <?php if ($canCreate): ?>
        <button type="button" class="btn btn-glass btn-sm" data-modal-open="newBoardModal">
          <?= Helpers::icon('plus', 15) ?> <span class="hide-xs"><?= Helpers::e(Helpers::t('kanban.new_board')) ?></span>
        </button>
      <?php endif; ?>
      <button type="button" class="btn btn-glass btn-sm kanban-mobile-filter-btn" id="kanbanFilterToggleBtn" aria-expanded="false" aria-controls="kanbanToolbarRight">
        <?= Helpers::icon('search', 15) ?>
      </button>
    </div>

    <div class="kanban-toolbar-right" id="kanbanToolbarRight">
      <div class="kanban-search-box">
        <?= Helpers::icon('search', 15) ?>
        <input type="search" id="kanbanSearchInput" placeholder="<?= Helpers::e(Helpers::t('kanban.search_ph')) ?>" aria-label="<?= Helpers::e(Helpers::t('kanban.search_ph')) ?>">
      </div>
      <div class="kanban-filter-switch">
        <?= Helpers::switchHtml('hide_done', false, Helpers::t('kanban.hide_done'), 'sw_hide_done') ?>
      </div>
    </div>
  </div>

  <?php if ($activeBoard): ?>
  <div class="kanban-lists-scroller" id="kanbanBoardContainer">
    <?php foreach ($lists as $list): ?>
      <?php $cards = $cardsByList[(int)$list['id']] ?? []; ?>
      <section class="kanban-list" data-list-id="<?= (int)$list['id'] ?>">
        <div class="kanban-list-header">
          <div class="kanban-list-title-wrap">
            <span class="list-color-bar" style="background:<?= Helpers::e($list['color']) ?>"></span>
            <h3><?= Helpers::e($list['title']) ?></h3>
            <span class="list-count"><?= count($cards) ?></span>
          </div>
          <?php if ($canDelete): ?>
            <button type="button" class="icon-btn icon-btn-xs delete-list-btn" data-delete-list="<?= (int)$list['id'] ?>" title="<?= Helpers::e(Helpers::t('kanban.delete_list')) ?>">
              <?= Helpers::icon('trash', 14) ?>
            </button>
          <?php endif; ?>
        </div>

        <div class="kanban-cards-dropzone" data-list-id="<?= (int)$list['id'] ?>">
          <?php foreach ($cards as $card): ?>
            <?php $pr = $priorityLabels[$card['priority']] ?? $priorityLabels['normal']; ?>
            <article class="kanban-card <?= (int)$card['is_completed'] === 1 ? 'card-completed' : '' ?>"
                     draggable="<?= $canEdit ? 'true' : 'false' ?>"
                     data-card-id="<?= (int)$card['id'] ?>"
                     data-completed="<?= (int)$card['is_completed'] ?>"
                     data-search="<?= Helpers::e(mb_strtolower($card['title'] . ' ' . ($card['label_text'] ?? '') . ' ' . ($card['student_name'] ?? '') . ' ' . ($card['assignee_name'] ?? ''), 'UTF-8')) ?>">
              <?php if (!empty($card['cover_color'])): ?>
                <div class="kanban-card-cover" style="background:<?= Helpers::e($card['cover_color']) ?>"></div>
              <?php endif; ?>

              <div class="kanban-card-badges">
                <?php if (!empty($card['label_text'])): ?>
                  <span class="k-label" style="background:<?= Helpers::e($card['label_color']) ?>"><?= Helpers::e($card['label_text']) ?></span>
                <?php endif; ?>
                <span class="k-priority" style="color:<?= $pr[1] ?>;border-color:<?= $pr[1] ?>40"><?= Helpers::e($pr[0]) ?></span>
                <?php if ((int)$card['is_completed'] === 1): ?>
                  <span class="k-done-pill"><?= Helpers::icon('check', 12) ?> <?= Helpers::e(Helpers::t('kanban.done_pill')) ?></span>
                <?php endif; ?>
              </div>

              <div class="kanban-card-title"><?= Helpers::e($card['title']) ?></div>

              <?php if (!empty($card['student_name'])): ?>
                <div class="kanban-card-student"><?= Helpers::icon('user', 13) ?> <?= Helpers::e($card['student_name']) ?></div>
              <?php endif; ?>

              <div class="kanban-card-footer">
                <div class="kanban-card-meta">
                  <?php if (!empty($card['due_date'])): ?>
                    <span class="k-meta-chip"><?= Helpers::icon('calendar', 12) ?> <?= Helpers::formatDate($card['due_date']) ?></span>
                  <?php endif; ?>
                  <?php if ((int)$card['chk_total'] > 0): ?>
                    <span class="k-meta-chip <?= (int)$card['chk_done'] === (int)$card['chk_total'] ? 'k-meta-done' : '' ?>">
                      <?= Helpers::icon('check', 12) ?> <?= (int)$card['chk_done'] ?>/<?= (int)$card['chk_total'] ?>
                    </span>
                  <?php endif; ?>
                  <?php if ((int)$card['comment_count'] > 0): ?>
                    <span class="k-meta-chip">💬 <?= (int)$card['comment_count'] ?></span>
                  <?php endif; ?>
                </div>
                <div class="kanban-card-actions-right">
                  <?php if ($canEdit): ?>
                    <button type="button" class="k-mobile-move-btn" data-quick-move-card="<?= (int)$card['id'] ?>" title="<?= Helpers::e(Helpers::t('kanban.move_card')) ?>" aria-label="<?= Helpers::e(Helpers::t('kanban.move_card')) ?>">&#8644;</button>
                  <?php endif; ?>
                  <?php if (!empty($card['assignee_name'])): ?>
                    <?php if (!empty($card['assignee_avatar'])): ?>
                      <img src="<?= Helpers::e(Helpers::avatarUrl($card['assignee_avatar'])) ?>" alt="<?= Helpers::e($card['assignee_name']) ?>" title="<?= Helpers::e($card['assignee_name']) ?>" class="avatar avatar-xs">
                    <?php else: ?>
                      <span class="avatar avatar-xs avatar-initials" title="<?= Helpers::e($card['assignee_name']) ?>"><?= Helpers::e(Helpers::initials((string)$card['assignee_first'], (string)$card['assignee_last'])) ?></span>
                    <?php endif; ?>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <?php if ($canCreate): ?>
          <div class="kanban-add-card-area">
            <button type="button" class="btn-add-card-trigger" data-open-quick-add="<?= (int)$list['id'] ?>">
              <?= Helpers::icon('plus', 15) ?> <?= Helpers::e(Helpers::t('kanban.add_card')) ?>
            </button>
            <form class="quick-add-card-form hidden" data-quick-add-list="<?= (int)$list['id'] ?>">
              <textarea name="title" rows="2" placeholder="<?= Helpers::e(Helpers::t('kanban.card_title_ph')) ?>" required></textarea>
              <div class="quick-add-actions">
                <button type="submit" class="btn btn-primary btn-sm"><?= Helpers::e(Helpers::t('common.add')) ?></button>
                <button type="button" class="btn btn-ghost btn-sm" data-cancel-quick-add><?= Helpers::e(Helpers::t('common.cancel')) ?></button>
              </div>
            </form>
          </div>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>

    <?php if ($canCreate): ?>
      <div class="kanban-add-list-col">
        <button type="button" class="btn-add-list-trigger" id="openAddListBtn">
          <?= Helpers::icon('plus', 16) ?> <?= Helpers::e(Helpers::t('kanban.add_list')) ?>
        </button>
        <form class="add-list-form card hidden" id="addListForm">
          <input type="text" name="title" placeholder="<?= Helpers::e(Helpers::t('kanban.list_title_ph')) ?>" required>
          <div class="form-row-inline" style="margin-top:8px">
            <label class="small muted"><?= Helpers::e(Helpers::t('common.color')) ?>:</label>
            <input type="color" name="color" value="#3b82f6" class="color-input-sm">
          </div>
          <div class="quick-add-actions" style="margin-top:10px">
            <button type="submit" class="btn btn-primary btn-sm"><?= Helpers::e(Helpers::t('kanban.add_list_btn')) ?></button>
            <button type="button" class="btn btn-ghost btn-sm" id="cancelAddListBtn"><?= Helpers::e(Helpers::t('common.cancel')) ?></button>
          </div>
        </form>
      </div>
    <?php endif; ?>
  </div>

  <!-- Trello Mobile-Style List Carousel Pagination Dots -->
  <div class="kanban-mobile-pager" id="kanbanMobilePager" aria-label="Lists">
    <div class="kanban-pager-dots" id="kanbanMobileDots">
      <?php foreach ($lists as $idx => $list): ?>
        <button type="button"
                class="kanban-pager-dot <?= $idx === 0 ? 'active' : '' ?>"
                data-scroll-list-idx="<?= $idx ?>"
                data-list-label="<?= Helpers::e($list['title']) ?>"
                aria-label="<?= Helpers::e($list['title']) ?>"></button>
      <?php endforeach; ?>
      <?php if ($canCreate): ?>
        <button type="button"
                class="kanban-pager-dot kanban-pager-dot-add"
                data-scroll-list-idx="<?= count($lists) ?>"
                data-list-label="<?= Helpers::e(Helpers::t('kanban.add_list')) ?>"
                aria-label="<?= Helpers::e(Helpers::t('kanban.add_list')) ?>"></button>
      <?php endif; ?>
    </div>
    <div class="kanban-pager-caption" id="kanbanPagerCaption">
      <?= !empty($lists) ? ('1 / ' . count($lists) . ' • ' . Helpers::e($lists[0]['title'])) : '' ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- Trello Mobile Quick-Move Bottom Sheet -->
<div class="modal-backdrop hidden kanban-move-backdrop" id="kanbanMoveModal" role="dialog" aria-modal="true" aria-labelledby="kanbanMoveTitle">
  <div class="kanban-move-sheet card">
    <div class="pwa-sheet-handle" aria-hidden="true"></div>
    <div class="modal-header" style="margin-bottom:10px">
      <h2 id="kanbanMoveTitle"><?= Helpers::e(Helpers::t('kanban.move_to_list')) ?></h2>
      <button type="button" class="icon-btn" data-modal-close>&times;</button>
    </div>
    <div class="kanban-move-list" id="kanbanMoveOptions">
      <?php foreach ($lists as $list): ?>
        <button type="button" class="kanban-move-option" data-move-target-list="<?= (int)$list['id'] ?>">
          <span class="dot" style="background:<?= Helpers::e($list['color']) ?>"></span>
          <span><?= Helpers::e($list['title']) ?></span>
        </button>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Modal: New Board -->
<div class="modal-backdrop hidden" id="newBoardModal" role="dialog" aria-modal="true" aria-labelledby="newBoardTitle">
  <div class="modal-dialog card">
    <div class="modal-header">
      <h2 id="newBoardTitle"><?= Helpers::e(Helpers::t('kanban.create_board_h')) ?></h2>
      <button type="button" class="icon-btn" data-modal-close>&times;</button>
    </div>
    <form id="createBoardForm" class="form-stack">
      <div class="form-group">
        <label for="boardTitleInput"><?= Helpers::e(Helpers::t('kanban.board_title')) ?></label>
        <input type="text" id="boardTitleInput" name="title" required>
      </div>
      <div class="form-group">
        <label for="boardDescInput"><?= Helpers::e(Helpers::t('kanban.board_desc')) ?></label>
        <input type="text" id="boardDescInput" name="description">
      </div>
      <div class="form-group">
        <label for="boardColorInput"><?= Helpers::e(Helpers::t('kanban.board_bg')) ?></label>
        <input type="color" id="boardColorInput" name="bg_color" value="#0079bf" class="color-input">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close><?= Helpers::e(Helpers::t('common.discard')) ?></button>
        <button type="submit" class="btn btn-primary"><?= Helpers::e(Helpers::t('kanban.create_board_btn')) ?></button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Card Detail -->
<div class="modal-backdrop hidden" id="cardDetailModal" role="dialog" aria-modal="true" aria-labelledby="cardModalTitle">
  <div class="modal-dialog modal-lg card">
    <div class="modal-header">
      <h2 id="cardModalTitle"><?= Helpers::e(Helpers::t('kanban.card_detail')) ?></h2>
      <button type="button" class="icon-btn" data-modal-close>&times;</button>
    </div>

    <div class="card-detail-grid">
      <form id="cardDetailForm" class="form-stack">
        <input type="hidden" id="cdCardId" name="id">
        <div class="form-group">
          <label for="cdTitle"><?= Helpers::e(Helpers::t('common.title')) ?></label>
          <input type="text" id="cdTitle" name="title" required>
        </div>
        <div class="form-group">
          <label for="cdListId"><?= Helpers::e(Helpers::t('kanban.list_column')) ?></label>
          <select id="cdListId" name="list_id">
            <?php foreach ($lists as $list): ?>
              <option value="<?= (int)$list['id'] ?>"><?= Helpers::e($list['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="cdDescription"><?= Helpers::e(Helpers::t('kanban.card_notes')) ?></label>
          <textarea id="cdDescription" name="description" rows="3"></textarea>
        </div>
        <div class="form-grid-2">
          <div class="form-group">
            <label for="cdLabelText"><?= Helpers::e(Helpers::t('kanban.label')) ?></label>
            <input type="text" id="cdLabelText" name="label_text">
          </div>
          <div class="form-group">
            <label for="cdLabelColor"><?= Helpers::e(Helpers::t('kanban.label_color')) ?></label>
            <input type="color" id="cdLabelColor" name="label_color" value="#0079bf" class="color-input">
          </div>
        </div>
        <div class="form-grid-3">
          <div class="form-group">
            <label for="cdPriority"><?= Helpers::e(Helpers::t('kanban.priority')) ?></label>
            <select id="cdPriority" name="priority">
              <option value="dusuk"><?= Helpers::e(Helpers::t('priority.dusuk')) ?></option>
              <option value="normal"><?= Helpers::e(Helpers::t('priority.normal')) ?></option>
              <option value="yuksek"><?= Helpers::e(Helpers::t('priority.yuksek')) ?></option>
              <option value="acil"><?= Helpers::e(Helpers::t('priority.acil')) ?></option>
            </select>
          </div>
          <div class="form-group">
            <label for="cdDueDate"><?= Helpers::e(Helpers::t('kanban.due_date')) ?></label>
            <input type="date" id="cdDueDate" name="due_date">
          </div>
          <div class="form-group">
            <label for="cdCoverColor"><?= Helpers::e(Helpers::t('kanban.cover_color')) ?></label>
            <input type="color" id="cdCoverColor" name="cover_color" value="#e0f2fe" class="color-input">
          </div>
        </div>
        <div class="form-grid-2">
          <div class="form-group">
            <label for="cdAssignedTo"><?= Helpers::e(Helpers::t('kanban.assignee')) ?></label>
            <select id="cdAssignedTo" name="assigned_to">
              <option value=""><?= Helpers::e(Helpers::t('common.unassigned')) ?></option>
              <?php foreach ($staff as $st): ?>
                <option value="<?= (int)$st['id'] ?>"><?= Helpers::e($st['first_name'] . ' ' . $st['last_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="cdStudentId"><?= Helpers::e(Helpers::t('kanban.linked_student')) ?></label>
            <select id="cdStudentId" name="student_id">
              <option value=""><?= Helpers::e(Helpers::t('common.none_selected')) ?></option>
              <?php foreach ($students as $stu): ?>
                <option value="<?= (int)$stu['id'] ?>"><?= Helpers::e($stu['first_name'] . ' ' . $stu['last_name'] . ' (' . $stu['exam_target'] . ')') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row-between" style="padding:8px 0">
          <?= Helpers::switchHtml('is_completed', false, Helpers::t('kanban.mark_completed'), 'cdIsCompleted') ?>
          <div style="display:flex;gap:8px">
            <?php if ($canDelete): ?>
              <button type="button" class="btn btn-danger btn-sm" id="cdDeleteBtn"><?= Helpers::e(Helpers::t('kanban.delete_card')) ?></button>
            <?php endif; ?>
            <?php if ($canEdit): ?>
              <button type="submit" class="btn btn-primary btn-sm"><?= Helpers::e(Helpers::t('kanban.save_changes')) ?></button>
            <?php endif; ?>
          </div>
        </div>
      </form>

      <div class="card-detail-side">
        <div class="side-block">
          <h3><?= Helpers::e(Helpers::t('kanban.checklists')) ?></h3>
          <div id="cdChecklists" class="checklist-stack"></div>
          <?php if ($canEdit): ?>
            <form id="cdAddChecklistForm" class="inline-add-form">
              <input type="text" id="cdNewChecklistTitle" placeholder="<?= Helpers::e(Helpers::t('kanban.add_checklist_ph')) ?>" required>
              <button type="submit" class="btn btn-outline btn-sm"><?= Helpers::e(Helpers::t('common.add')) ?></button>
            </form>
          <?php endif; ?>
        </div>

        <div class="side-block" style="margin-top:18px">
          <h3><?= Helpers::e(Helpers::t('kanban.comments')) ?></h3>
          <?php if ($canEdit): ?>
            <form id="cdAddCommentForm" class="form-stack" style="margin-bottom:12px">
              <textarea id="cdNewCommentBody" rows="2" placeholder="<?= Helpers::e(Helpers::t('kanban.comment_ph')) ?>" required></textarea>
              <button type="submit" class="btn btn-primary btn-sm" style="align-self:flex-start"><?= Helpers::e(Helpers::t('kanban.add_comment')) ?></button>
            </form>
          <?php endif; ?>
          <div id="cdComments" class="comments-stack"></div>
        </div>
      </div>
    </div>
  </div>
</div>
