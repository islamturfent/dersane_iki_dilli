<?php
use App\Core\Helpers;
?>
<div class="chat-shell card <?= $hasExplicitPeer ? 'chat-mobile-thread-open' : '' ?>" id="chatApp"
     data-peer-id="<?= $activePeer ? (int)$activePeer['id'] : 0 ?>">

  <!-- Left: Contacts & Conversations -->
  <aside class="chat-sidebar">
    <div class="chat-sidebar-head">
      <h2><?= Helpers::e(Helpers::t('msg.contacts')) ?></h2>
      <input type="search" id="chatContactSearch" placeholder="<?= Helpers::e(Helpers::t('msg.search_contact')) ?>" class="chat-search-input">
    </div>
    <div class="chat-contact-list" id="chatContactList">
      <?php foreach ($contacts as $c): ?>
        <?php $isActive = $activePeer && (int)$activePeer['id'] === (int)$c['id']; ?>
        <a href="<?= Helpers::url('/mesajlar/' . (int)$c['id']) ?>"
           class="chat-contact-item <?= $isActive ? 'active' : '' ?>"
           data-contact-search="<?= Helpers::e(mb_strtolower($c['first_name'] . ' ' . $c['last_name'] . ' ' . $c['role_name'] . ' ' . ($c['branch'] ?? ''), 'UTF-8')) ?>">
          <?php if (!empty($c['avatar_path'])): ?>
            <img src="<?= Helpers::e(Helpers::avatarUrl($c['avatar_path'])) ?>" alt="" class="avatar avatar-sm">
          <?php else: ?>
            <span class="avatar avatar-sm avatar-initials" style="background:<?= Helpers::e($c['role_color']) ?>">
              <?= Helpers::e(Helpers::initials($c['first_name'], $c['last_name'])) ?>
            </span>
          <?php endif; ?>
          <div class="chat-contact-meta">
            <div class="chat-contact-top">
              <strong><?= Helpers::e($c['first_name'] . ' ' . $c['last_name']) ?></strong>
              <?php if ((int)$c['unread_count'] > 0): ?>
                <span class="chat-unread-badge"><?= (int)$c['unread_count'] ?></span>
              <?php endif; ?>
            </div>
            <div class="chat-contact-sub">
              <span class="role-pill" style="background:<?= Helpers::e($c['role_color']) ?>;font-size:0.65rem;padding:1px 6px"><?= Helpers::e($c['role_name']) ?></span>
              <?php if (!empty($c['last_msg'])): ?>
                <span class="chat-last-preview"><?= Helpers::e(mb_substr($c['last_msg'], 0, 36, 'UTF-8')) ?></span>
              <?php endif; ?>
            </div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </aside>

  <!-- Right: Active Conversation Thread -->
  <section class="chat-main">
    <?php if ($activePeer): ?>
      <header class="chat-main-head">
        <a href="<?= Helpers::url('/mesajlar') ?>" class="btn btn-outline btn-xs chat-back-btn">&larr;</a>
        <?php if (!empty($activePeer['avatar_path'])): ?>
          <img src="<?= Helpers::e(Helpers::avatarUrl($activePeer['avatar_path'])) ?>" alt="" class="avatar avatar-sm">
        <?php else: ?>
          <span class="avatar avatar-sm avatar-initials" style="background:<?= Helpers::e($activePeer['role_color']) ?>">
            <?= Helpers::e(Helpers::initials($activePeer['first_name'], $activePeer['last_name'])) ?>
          </span>
        <?php endif; ?>
        <div>
          <strong><?= Helpers::e($activePeer['first_name'] . ' ' . $activePeer['last_name']) ?></strong>
          <div class="muted small">
            <?= Helpers::e($activePeer['role_name']) ?>
            <?php if (!empty($activePeer['branch'])): ?> • <?= Helpers::e($activePeer['branch']) ?><?php endif; ?>
          </div>
        </div>
      </header>

      <div class="chat-messages-box" id="chatMessagesBox">
        <?php if (empty($thread)): ?>
          <div class="chat-empty-msg muted small"><?= Helpers::e(Helpers::t('msg.empty_thread')) ?></div>
        <?php else: ?>
          <?php foreach ($thread as $m): ?>
            <?php $mine = (int)$m['sender_id'] === $myId; ?>
            <div class="chat-bubble-row <?= $mine ? 'mine' : 'theirs' ?>" data-msg-id="<?= (int)$m['id'] ?>">
              <div class="chat-bubble">
                <div class="chat-bubble-text"><?= nl2br(Helpers::e($m['body'])) ?></div>
                <div class="chat-bubble-time"><?= date('d.m.Y H:i', strtotime($m['created_at'])) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <?php if ($canCreate): ?>
      <form class="chat-composer" id="chatComposerForm">
        <input type="text" id="chatMessageInput" placeholder="<?= Helpers::e(Helpers::t('msg.type_ph')) ?>" required autocomplete="off">
        <button type="submit" class="btn btn-primary btn-sm">
          <?= Helpers::icon('send', 15) ?> <span><?= Helpers::e(Helpers::t('msg.send_btn')) ?></span>
        </button>
      </form>
      <?php endif; ?>
    <?php else: ?>
      <div class="chat-empty-msg muted"><?= Helpers::e(Helpers::t('msg.select_contact')) ?></div>
    <?php endif; ?>
  </section>
</div>
