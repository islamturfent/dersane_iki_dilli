<?php
declare(strict_types=1);

namespace Modules\Messages;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Helpers;
use App\Core\Lang;
use App\Core\View;

final class Controller
{
    public function index(array $params = []): void
    {
        Auth::requirePermission('messages', 'view');
        $me = Auth::user();
        $myId = (int)$me['id'];
        $isStudent = Auth::isStudent();
        $pdo = Database::pdo();

        // Students can message teachers, counselors, principals, secretaries (non-student active accounts)
        // Staff can message students and colleagues
        $roleFilter = $isStudent ? "AND r.slug <> 'ogrenci'" : '';
        $contactsStmt = $pdo->prepare(
            "SELECT u.id, u.first_name, u.last_name, u.title, u.branch, u.avatar_path,
                    r.name AS role_name, r.slug AS role_slug, r.color AS role_color,
                    (SELECT COUNT(*) FROM messages m WHERE m.sender_id = u.id AND m.receiver_id = :me1 AND m.is_read = 0) AS unread_count,
                    (SELECT m2.body FROM messages m2 WHERE (m2.sender_id = u.id AND m2.receiver_id = :me2) OR (m2.sender_id = :me3 AND m2.receiver_id = u.id) ORDER BY m2.created_at DESC LIMIT 1) AS last_msg,
                    (SELECT m3.created_at FROM messages m3 WHERE (m3.sender_id = u.id AND m3.receiver_id = :me4) OR (m3.sender_id = :me5 AND m3.receiver_id = u.id) ORDER BY m3.created_at DESC LIMIT 1) AS last_at
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.is_active = 1 AND u.id <> :me6 {$roleFilter}
             ORDER BY (last_at IS NULL) ASC, last_at DESC, u.first_name ASC"
        );
        $contactsStmt->execute([
            ':me1' => $myId, ':me2' => $myId, ':me3' => $myId,
            ':me4' => $myId, ':me5' => $myId, ':me6' => $myId,
        ]);
        $contacts = $contactsStmt->fetchAll();

        $activePeerId = (int)($params['userId'] ?? 0);
        $activePeer = null;
        if ($activePeerId > 0) {
            foreach ($contacts as $c) {
                if ((int)$c['id'] === $activePeerId) {
                    $activePeer = $c;
                    break;
                }
            }
        }
        if (!$activePeer && !empty($contacts) && empty($params['userId'])) {
            $activePeer = $contacts[0];
            $activePeerId = (int)$activePeer['id'];
        }

        $thread = [];
        if ($activePeer) {
            $thread = $this->loadAndMarkThread($myId, (int)$activePeer['id']);
            // Zero out unread count in sidebar list for active peer
            foreach ($contacts as &$c) {
                if ((int)$c['id'] === (int)$activePeer['id']) {
                    $c['unread_count'] = 0;
                }
            }
            unset($c);
        }

        View::render('module:messages/index', [
            'pageTitle'    => Lang::get('msg.title'),
            'activeNav'    => 'messages',
            'contacts'     => $contacts,
            'activePeer'   => $activePeer,
            'thread'       => $thread,
            'myId'         => $myId,
            'hasExplicitPeer' => !empty($params['userId']),
            'canCreate'    => Auth::can('messages', 'create'),
        ]);
    }

    public function send(): void
    {
        Auth::requirePermission('messages', 'create', true);
        Auth::requireCsrf(true);
        $data = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;

        $receiverId = (int)($data['receiver_id'] ?? 0);
        $body = trim((string)($data['body'] ?? ''));
        $me = Auth::user();
        $myId = (int)$me['id'];

        if ($receiverId <= 0 || $receiverId === $myId || $body === '') {
            Helpers::json(['ok' => false, 'message' => Lang::get('js.error_generic')], 422);
        }

        $pdo = Database::pdo();
        $chk = $pdo->prepare('SELECT u.id, r.slug AS role_slug FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE u.id = :id AND u.is_active = 1 LIMIT 1');
        $chk->execute([':id' => $receiverId]);
        $peer = $chk->fetch();
        if (!$peer || (Auth::isStudent() && $peer['role_slug'] === 'ogrenci')) {
            Helpers::json(['ok' => false, 'message' => Lang::get('auth.no_permission')], 403);
        }

        $pdo->prepare('INSERT INTO messages (sender_id, receiver_id, body, is_read) VALUES (:s, :r, :b, 0)')
            ->execute([':s' => $myId, ':r' => $receiverId, ':b' => $body]);

        Helpers::json([
            'ok'  => true,
            'msg' => [
                'id'         => (int)$pdo->lastInsertId(),
                'sender_id'  => $myId,
                'body'       => $body,
                'created_at' => date('d.m.Y H:i'),
                'is_mine'    => true,
            ],
        ]);
    }

    public function fetchThread(array $params): void
    {
        Auth::requirePermission('messages', 'view', true);
        $myId = (int)Auth::user()['id'];
        $peerId = (int)($params['userId'] ?? 0);
        if ($peerId <= 0) {
            Helpers::json(['ok' => false, 'message' => Lang::get('js.error_generic')], 422);
        }

        $rows = $this->loadAndMarkThread($myId, $peerId);
        $items = array_map(static fn($r) => [
            'id'         => (int)$r['id'],
            'sender_id'  => (int)$r['sender_id'],
            'body'       => $r['body'],
            'created_at' => date('d.m.Y H:i', strtotime($r['created_at'])),
            'is_mine'    => (int)$r['sender_id'] === $myId,
        ], $rows);

        Helpers::json(['ok' => true, 'messages' => $items]);
    }

    public function unreadSummary(): void
    {
        Auth::requirePermission('messages', 'view', true);
        $myId = (int)Auth::user()['id'];
        $pdo = Database::pdo();

        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = :id AND is_read = 0');
        $cntStmt->execute([':id' => $myId]);
        $unreadCount = (int)$cntStmt->fetchColumn();

        $latest = null;
        if ($unreadCount > 0) {
            $lStmt = $pdo->prepare(
                'SELECT m.id, m.sender_id, m.body, CONCAT(u.first_name, " ", u.last_name) AS sender_name
                 FROM messages m
                 INNER JOIN users u ON u.id = m.sender_id
                 WHERE m.receiver_id = :id AND m.is_read = 0
                 ORDER BY m.id DESC LIMIT 1'
            );
            $lStmt->execute([':id' => $myId]);
            $row = $lStmt->fetch();
            if ($row) {
                $latest = [
                    'id'          => (int)$row['id'],
                    'sender_id'   => (int)$row['sender_id'],
                    'sender_name' => $row['sender_name'],
                    'body'        => mb_substr((string)$row['body'], 0, 80, 'UTF-8'),
                ];
            }
        }

        Helpers::json([
            'ok'           => true,
            'unread_count' => $unreadCount,
            'latest'       => $latest,
        ]);
    }

    private function loadAndMarkThread(int $myId, int $peerId): array
    {
        $pdo = Database::pdo();
        $pdo->prepare('UPDATE messages SET is_read = 1 WHERE sender_id = :p AND receiver_id = :m AND is_read = 0')
            ->execute([':p' => $peerId, ':m' => $myId]);

        $stmt = $pdo->prepare(
            'SELECT * FROM messages
             WHERE (sender_id = :m1 AND receiver_id = :p1) OR (sender_id = :p2 AND receiver_id = :m2)
             ORDER BY created_at ASC, id ASC LIMIT 200'
        );
        $stmt->execute([':m1' => $myId, ':p1' => $peerId, ':p2' => $peerId, ':m2' => $myId]);
        return $stmt->fetchAll();
    }
}
