<?php
use App\Core\Auth;
use App\Core\Helpers;

$aid = (int)$appt['id'];
$roomCode = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$appt['room_code']) ?: ('DersaneRehberlik' . $aid);
$jitsiUrl = 'https://meet.jit.si/' . $roomCode . '#config.prejoinPageEnabled=false&interfaceConfig.SHOW_JITSI_WATERMARK=false';
$externalUrl = !empty($appt['meeting_url']) ? $appt['meeting_url'] : ('https://meet.jit.si/' . $roomCode);
?>
<div class="page-toolbar">
  <a href="<?= Helpers::url('/rehberlik') ?>" class="btn btn-outline btn-sm">&larr; <?= Helpers::e(Helpers::t('guid.title')) ?></a>
  <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
    <span class="badge badge-primary"><?= Helpers::formatDate($appt['appointment_date']) ?> • <?= Helpers::e($appt['time_slot']) ?></span>
    <span class="badge badge-info"><?= Helpers::e(Helpers::t('guid.status_' . $appt['status'])) ?></span>
    <a href="<?= Helpers::e($externalUrl) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-xs">
      <?= Helpers::icon('video', 14) ?> <?= Helpers::e(Helpers::t('guid.open_external')) ?>
    </a>
  </div>
</div>

<div class="guidance-room-layout" id="guidanceRoom" data-appointment-id="<?= $aid ?>" data-jitsi-url="<?= Helpers::e($jitsiUrl) ?>">
  <!-- Left: Live Online Video Counseling Room -->
  <section class="card guidance-video-card">
    <div class="card-header" style="margin-bottom:10px">
      <div>
        <h2><?= Helpers::e($appt['topic']) ?></h2>
        <div class="muted small">
          <?= Helpers::e($appt['student_name']) ?> &harr; <?= Helpers::e($appt['counselor_name']) ?>
        </div>
      </div>
      <?= Helpers::switchHtml('video_active', false, Helpers::t('guid.video_switch'), 'sw_guid_video') ?>
    </div>

    <div class="guidance-video-stage" id="guidanceVideoStage">
      <div class="guidance-video-placeholder" id="guidanceVideoPlaceholder">
        <div class="brand-mark brand-mark-lg"><?= Helpers::icon('video', 24) ?></div>
        <h3><?= Helpers::e(Helpers::t('guid.room_ready')) ?></h3>
        <p class="muted small" style="max-width:440px"><?= Helpers::e(Helpers::t('guid.room_ready_desc')) ?></p>
        <button type="button" class="btn btn-primary" id="startVideoCallBtn">
          <?= Helpers::icon('video', 16) ?> <?= Helpers::e(Helpers::t('guid.start_video_btn')) ?>
        </button>
      </div>
      <iframe id="guidanceVideoFrame" class="guidance-video-frame hidden"
              allow="camera; microphone; fullscreen; display-capture; autoplay"
              title="Online Rehberlik"></iframe>
    </div>
  </section>

  <!-- Right: Live Counseling Chat + Counselor Notes -->
  <aside class="form-stack">
    <section class="card guidance-chat-card">
      <h3 style="margin-bottom:10px"><?= Helpers::e(Helpers::t('guid.live_chat_h')) ?></h3>
      <div class="guidance-chat-log" id="guidanceChatLog">
        <?php foreach ($sessionMessages as $sm): ?>
          <?php $mine = (int)$sm['sender_id'] === $myId; ?>
          <div class="chat-bubble-row <?= $mine ? 'mine' : 'theirs' ?>" data-gmsg-id="<?= (int)$sm['id'] ?>">
            <div class="chat-bubble">
              <div class="small" style="font-weight:700;opacity:0.8;margin-bottom:2px"><?= Helpers::e($sm['sender_name']) ?></div>
              <div class="chat-bubble-text"><?= nl2br(Helpers::e($sm['body'])) ?></div>
              <div class="chat-bubble-time"><?= date('H:i', strtotime($sm['created_at'])) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <form class="chat-composer" id="guidanceChatForm" style="margin-top:10px;padding:0;border:none">
        <input type="text" id="guidanceChatInput" placeholder="<?= Helpers::e(Helpers::t('msg.type_ph')) ?>" required autocomplete="off">
        <button type="submit" class="btn btn-primary btn-sm"><?= Helpers::icon('send', 14) ?></button>
      </form>
    </section>

    <section class="card">
      <h3 style="margin-bottom:10px"><?= Helpers::e(Helpers::t('guid.counselor_notes')) ?></h3>
      <?php if ($isCounselor): ?>
        <form action="<?= Helpers::url('/rehberlik/randevu/' . $aid . '/durum') ?>" method="post" class="form-stack">
          <input type="hidden" name="_csrf" value="<?= Helpers::e(Auth::csrfToken()) ?>">
          <input type="hidden" name="return_to_session" value="1">
          <div class="form-group">
            <label><?= Helpers::e(Helpers::t('common.status')) ?></label>
            <select name="status">
              <?php foreach (['beklemede', 'onaylandi', 'devam_ediyor', 'tamamlandi', 'iptal'] as $st): ?>
                <option value="<?= $st ?>" <?= $appt['status'] === $st ? 'selected' : '' ?>><?= Helpers::e(Helpers::t('guid.status_' . $st)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label><?= Helpers::e(Helpers::t('guid.custom_link')) ?></label>
            <input type="text" name="meeting_url" value="<?= Helpers::e($appt['meeting_url']) ?>" placeholder="https://meet.google.com/...">
          </div>
          <div class="form-group">
            <label><?= Helpers::e(Helpers::t('guid.notes_label')) ?></label>
            <textarea name="counselor_notes" rows="3"><?= Helpers::e($appt['counselor_notes']) ?></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-sm"><?= Helpers::e(Helpers::t('common.save')) ?></button>
        </form>
      <?php else: ?>
        <p class="muted small"><?= nl2br(Helpers::e($appt['counselor_notes'] ?: Helpers::t('guid.no_notes_yet'))) ?></p>
      <?php endif; ?>
    </section>
  </aside>
</div>
