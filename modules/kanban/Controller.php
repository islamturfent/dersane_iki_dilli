<?php
declare(strict_types=1);

namespace Modules\Kanban;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Helpers;
use App\Core\Lang;
use App\Core\View;

final class Controller
{
    public function index(array $params = []): void
    {
        Auth::requirePermission('kanban', 'view');
        $pdo = Database::pdo();

        $boards = $pdo->query('SELECT * FROM kanban_boards WHERE is_active = 1 ORDER BY id ASC')->fetchAll();
        $activeBoard = null;
        $slug = $params['slug'] ?? '';

        if ($slug !== '') {
            foreach ($boards as $b) {
                if ($b['slug'] === $slug) {
                    $activeBoard = $b;
                    break;
                }
            }
        }
        if (!$activeBoard && !empty($boards)) {
            $activeBoard = $boards[0];
        }

        $lists = [];
        $cardsByList = [];
        if ($activeBoard) {
            $stmtL = $pdo->prepare('SELECT * FROM kanban_lists WHERE board_id = :bid ORDER BY position ASC, id ASC');
            $stmtL->execute([':bid' => $activeBoard['id']]);
            $lists = $stmtL->fetchAll();

            $stmtC = $pdo->prepare(
                'SELECT c.*,
                        CONCAT(u.first_name, " ", u.last_name) AS assignee_name,
                        u.first_name AS assignee_first, u.last_name AS assignee_last, u.avatar_path AS assignee_avatar,
                        CONCAT(s.first_name, " ", s.last_name) AS student_name, s.slug AS student_slug,
                        (SELECT COUNT(*) FROM kanban_checklists ck WHERE ck.card_id = c.id) AS chk_total,
                        (SELECT COUNT(*) FROM kanban_checklists ck WHERE ck.card_id = c.id AND ck.is_done = 1) AS chk_done,
                        (SELECT COUNT(*) FROM kanban_comments cm WHERE cm.card_id = c.id) AS comment_count
                 FROM kanban_cards c
                 LEFT JOIN users u ON u.id = c.assigned_to
                 LEFT JOIN students s ON s.id = c.student_id
                 WHERE c.board_id = :bid
                 ORDER BY c.position ASC, c.id ASC'
            );
            $stmtC->execute([':bid' => $activeBoard['id']]);
            foreach ($stmtC->fetchAll() as $card) {
                $cardsByList[(int)$card['list_id']][] = $card;
            }
        }

        $staff = $pdo->query('SELECT id, first_name, last_name, avatar_path FROM users WHERE is_active = 1 ORDER BY first_name ASC')->fetchAll();
        $students = $pdo->query('SELECT id, first_name, last_name, exam_target FROM students WHERE is_active = 1 ORDER BY first_name ASC')->fetchAll();

        View::render('module:kanban/index', [
            'pageTitle'   => $activeBoard ? $activeBoard['title'] . ' — ' . Lang::get('kanban.title') : Lang::get('kanban.title'),
            'activeNav'   => 'kanban',
            'boards'      => $boards,
            'activeBoard' => $activeBoard,
            'lists'       => $lists,
            'cardsByList' => $cardsByList,
            'staff'       => $staff,
            'students'    => $students,
            'canCreate'   => Auth::can('kanban', 'create'),
            'canEdit'     => Auth::can('kanban', 'edit'),
            'canDelete'   => Auth::can('kanban', 'delete'),
        ]);
    }

    public function createBoard(): void
    {
        Auth::requirePermission('kanban', 'create', true);
        Auth::requireCsrf(true);
        $data = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;

        $title = trim((string)($data['title'] ?? ''));
        if ($title === '') {
            Helpers::json(['ok' => false, 'message' => Lang::get('js.error_generic')], 422);
        }
        $description = trim((string)($data['description'] ?? ''));
        $bgColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($data['bg_color'] ?? '')) ? $data['bg_color'] : '#0079bf';
        $slug = Helpers::slugify($title) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);

        $pdo = Database::pdo();
        $stmt = $pdo->prepare('INSERT INTO kanban_boards (slug, title, description, bg_color, created_by) VALUES (:s, :t, :d, :bg, :u)');
        $stmt->execute([
            ':s'  => $slug,
            ':t'  => $title,
            ':d'  => $description,
            ':bg' => $bgColor,
            ':u'  => Auth::user()['id'],
        ]);
        $boardId = (int)$pdo->lastInsertId();

        $defaults = Lang::locale() === 'en'
            ? [['To Do', '#3b82f6'], ['In Progress', '#f59e0b'], ['Done', '#10b981']]
            : [['Yapılacaklar', '#3b82f6'], ['İşlemde', '#f59e0b'], ['Tamamlandı', '#10b981']];
        $stmtL = $pdo->prepare('INSERT INTO kanban_lists (board_id, title, color, position) VALUES (:b, :t, :c, :p)');
        foreach ($defaults as $idx => $item) {
            $stmtL->execute([':b' => $boardId, ':t' => $item[0], ':c' => $item[1], ':p' => $idx + 1]);
        }

        Helpers::json(['ok' => true, 'slug' => $slug, 'url' => Helpers::url('/pano/' . $slug)]);
    }

    public function createList(): void
    {
        Auth::requirePermission('kanban', 'create', true);
        Auth::requireCsrf(true);
        $data = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;

        $boardId = (int)($data['board_id'] ?? 0);
        $title = trim((string)($data['title'] ?? ''));
        $color = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($data['color'] ?? '')) ? $data['color'] : '#3b82f6';
        if ($boardId <= 0 || $title === '') {
            Helpers::json(['ok' => false, 'message' => Lang::get('js.error_generic')], 422);
        }

        $pdo = Database::pdo();
        $pos = (int)$pdo->query("SELECT COALESCE(MAX(position), 0) + 1 FROM kanban_lists WHERE board_id = {$boardId}")->fetchColumn();
        $stmt = $pdo->prepare('INSERT INTO kanban_lists (board_id, title, color, position) VALUES (:b, :t, :c, :p)');
        $stmt->execute([':b' => $boardId, ':t' => $title, ':c' => $color, ':p' => $pos]);

        Helpers::json([
            'ok'   => true,
            'list' => ['id' => (int)$pdo->lastInsertId(), 'board_id' => $boardId, 'title' => $title, 'color' => $color, 'position' => $pos],
        ]);
    }

    public function deleteList(array $params): void
    {
        Auth::requirePermission('kanban', 'delete', true);
        Auth::requireCsrf(true);
        $id = (int)($params['id'] ?? 0);
        Database::pdo()->prepare('DELETE FROM kanban_lists WHERE id = :id')->execute([':id' => $id]);
        Helpers::json(['ok' => true]);
    }

    public function createCard(): void
    {
        Auth::requirePermission('kanban', 'create', true);
        Auth::requireCsrf(true);
        $data = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;

        $listId = (int)($data['list_id'] ?? 0);
        $boardId = (int)($data['board_id'] ?? 0);
        $title = trim((string)($data['title'] ?? ''));
        if ($listId <= 0 || $boardId <= 0 || $title === '') {
            Helpers::json(['ok' => false, 'message' => Lang::get('js.error_generic')], 422);
        }

        $pdo = Database::pdo();
        $pos = (int)$pdo->query("SELECT COALESCE(MAX(position), 0) + 1 FROM kanban_cards WHERE list_id = {$listId}")->fetchColumn();
        $stmt = $pdo->prepare(
            'INSERT INTO kanban_cards (list_id, board_id, title, priority, label_text, label_color, assigned_to, position, created_by)
             VALUES (:l, :b, :t, :pr, :lt, :lc, :at, :p, :cb)'
        );
        $stmt->execute([
            ':l'  => $listId,
            ':b'  => $boardId,
            ':t'  => $title,
            ':pr' => in_array($data['priority'] ?? 'normal', ['dusuk', 'normal', 'yuksek', 'acil'], true) ? $data['priority'] : 'normal',
            ':lt' => trim((string)($data['label_text'] ?? '')),
            ':lc' => preg_match('/^#[0-9a-fA-F]{6}$/', (string)($data['label_color'] ?? '')) ? $data['label_color'] : '#0079bf',
            ':at' => !empty($data['assigned_to']) ? (int)$data['assigned_to'] : (int)Auth::user()['id'],
            ':p'  => $pos,
            ':cb' => (int)Auth::user()['id'],
        ]);

        $id = (int)$pdo->lastInsertId();
        Helpers::json(['ok' => true, 'card' => $this->fetchCardDetail($id)]);
    }

    public function getCard(array $params): void
    {
        Auth::requirePermission('kanban', 'view', true);
        $id = (int)($params['id'] ?? 0);
        $card = $this->fetchCardDetail($id);
        if (!$card) {
            Helpers::json(['ok' => false, 'message' => Lang::get('js.error_generic')], 404);
        }
        Helpers::json(['ok' => true, 'card' => $card]);
    }

    public function updateCard(array $params): void
    {
        Auth::requirePermission('kanban', 'edit', true);
        Auth::requireCsrf(true);
        $id = (int)($params['id'] ?? 0);
        $data = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;

        $title = trim((string)($data['title'] ?? ''));
        if ($title === '') {
            Helpers::json(['ok' => false, 'message' => Lang::get('js.error_generic')], 422);
        }

        $priority = in_array($data['priority'] ?? 'normal', ['dusuk', 'normal', 'yuksek', 'acil'], true) ? $data['priority'] : 'normal';
        $labelColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($data['label_color'] ?? '')) ? $data['label_color'] : '#0079bf';
        $coverColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($data['cover_color'] ?? '')) ? $data['cover_color'] : '';
        $dueDate = !empty($data['due_date']) ? $data['due_date'] : null;
        $studentId = !empty($data['student_id']) ? (int)$data['student_id'] : null;
        $assignedTo = !empty($data['assigned_to']) ? (int)$data['assigned_to'] : null;
        $isCompleted = !empty($data['is_completed']) ? 1 : 0;
        $listId = !empty($data['list_id']) ? (int)$data['list_id'] : 0;

        if ($listId > 0) {
            $stmt = Database::pdo()->prepare(
                'UPDATE kanban_cards
                 SET list_id = :lid, title = :t, description = :d, label_text = :lt, label_color = :lc, cover_color = :cc,
                     priority = :pr, due_date = :dd, student_id = :sid, assigned_to = :at, is_completed = :ic
                 WHERE id = :id'
            );
            $paramsExec = [
                ':lid' => $listId,
                ':t'   => $title,
                ':d'   => trim((string)($data['description'] ?? '')),
                ':lt'  => trim((string)($data['label_text'] ?? '')),
                ':lc'  => $labelColor,
                ':cc'  => $coverColor,
                ':pr'  => $priority,
                ':dd'  => $dueDate,
                ':sid' => $studentId,
                ':at'  => $assignedTo,
                ':ic'  => $isCompleted,
                ':id'  => $id,
            ];
        } else {
            $stmt = Database::pdo()->prepare(
                'UPDATE kanban_cards
                 SET title = :t, description = :d, label_text = :lt, label_color = :lc, cover_color = :cc,
                     priority = :pr, due_date = :dd, student_id = :sid, assigned_to = :at, is_completed = :ic
                 WHERE id = :id'
            );
            $paramsExec = [
                ':t'   => $title,
                ':d'   => trim((string)($data['description'] ?? '')),
                ':lt'  => trim((string)($data['label_text'] ?? '')),
                ':lc'  => $labelColor,
                ':cc'  => $coverColor,
                ':pr'  => $priority,
                ':dd'  => $dueDate,
                ':sid' => $studentId,
                ':at'  => $assignedTo,
                ':ic'  => $isCompleted,
                ':id'  => $id,
            ];
        }
        $stmt->execute($paramsExec);

        Helpers::json(['ok' => true, 'card' => $this->fetchCardDetail($id)]);
    }

    public function moveCard(array $params): void
    {
        Auth::requirePermission('kanban', 'edit', true);
        Auth::requireCsrf(true);
        $id = (int)($params['id'] ?? 0);
        $data = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;

        $targetListId = (int)($data['list_id'] ?? 0);
        $orderedIds = is_array($data['ordered_ids'] ?? null) ? $data['ordered_ids'] : [];
        if ($targetListId <= 0) {
            Helpers::json(['ok' => false, 'message' => Lang::get('js.error_generic')], 422);
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE kanban_cards SET list_id = :l WHERE id = :id')->execute([':l' => $targetListId, ':id' => $id]);
            $posStmt = $pdo->prepare('UPDATE kanban_cards SET position = :p, list_id = :l WHERE id = :id');
            foreach ($orderedIds as $index => $cardId) {
                $posStmt->execute([':p' => $index + 1, ':l' => $targetListId, ':id' => (int)$cardId]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            Helpers::json(['ok' => false, 'message' => Lang::get('js.error_generic')], 500);
        }

        Helpers::json(['ok' => true]);
    }

    public function deleteCard(array $params): void
    {
        Auth::requirePermission('kanban', 'delete', true);
        Auth::requireCsrf(true);
        $id = (int)($params['id'] ?? 0);
        Database::pdo()->prepare('DELETE FROM kanban_cards WHERE id = :id')->execute([':id' => $id]);
        Helpers::json(['ok' => true]);
    }

    public function addChecklist(array $params): void
    {
        Auth::requirePermission('kanban', 'edit', true);
        Auth::requireCsrf(true);
        $cardId = (int)($params['id'] ?? 0);
        $data = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '') {
            Helpers::json(['ok' => false, 'message' => Lang::get('js.error_generic')], 422);
        }
        $pdo = Database::pdo();
        $pos = (int)$pdo->query("SELECT COALESCE(MAX(position), 0) + 1 FROM kanban_checklists WHERE card_id = {$cardId}")->fetchColumn();
        $pdo->prepare('INSERT INTO kanban_checklists (card_id, title, is_done, position) VALUES (:c, :t, 0, :p)')
            ->execute([':c' => $cardId, ':t' => $title, ':p' => $pos]);
        Helpers::json(['ok' => true, 'item' => ['id' => (int)$pdo->lastInsertId(), 'card_id' => $cardId, 'title' => $title, 'is_done' => 0]]);
    }

    public function toggleChecklist(array $params): void
    {
        Auth::requirePermission('kanban', 'edit', true);
        Auth::requireCsrf(true);
        $id = (int)($params['id'] ?? 0);
        $data = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
        $isDone = !empty($data['is_done']) ? 1 : 0;
        Database::pdo()->prepare('UPDATE kanban_checklists SET is_done = :d WHERE id = :id')->execute([':d' => $isDone, ':id' => $id]);
        Helpers::json(['ok' => true, 'is_done' => $isDone]);
    }

    public function deleteChecklist(array $params): void
    {
        Auth::requirePermission('kanban', 'edit', true);
        Auth::requireCsrf(true);
        $id = (int)($params['id'] ?? 0);
        Database::pdo()->prepare('DELETE FROM kanban_checklists WHERE id = :id')->execute([':id' => $id]);
        Helpers::json(['ok' => true]);
    }

    public function addComment(array $params): void
    {
        Auth::requirePermission('kanban', 'edit', true);
        Auth::requireCsrf(true);
        $cardId = (int)($params['id'] ?? 0);
        $data = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
        $body = trim((string)($data['body'] ?? ''));
        if ($body === '') {
            Helpers::json(['ok' => false, 'message' => Lang::get('js.error_generic')], 422);
        }
        $user = Auth::user();
        $pdo = Database::pdo();
        $pdo->prepare('INSERT INTO kanban_comments (card_id, user_id, body) VALUES (:c, :u, :b)')
            ->execute([':c' => $cardId, ':u' => (int)$user['id'], ':b' => $body]);

        Helpers::json([
            'ok'      => true,
            'comment' => [
                'id'         => (int)$pdo->lastInsertId(),
                'body'       => $body,
                'author'     => $user['first_name'] . ' ' . $user['last_name'],
                'initials'   => Helpers::initials($user['first_name'], $user['last_name']),
                'avatar_url' => Helpers::avatarUrl($user['avatar_path'] ?? ''),
                'created_at' => date('d.m.Y H:i'),
            ],
        ]);
    }

    private function fetchCardDetail(int $id): ?array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'SELECT c.*,
                    CONCAT(u.first_name, " ", u.last_name) AS assignee_name,
                    u.first_name AS assignee_first, u.last_name AS assignee_last, u.avatar_path AS assignee_avatar,
                    CONCAT(s.first_name, " ", s.last_name) AS student_name, s.slug AS student_slug
             FROM kanban_cards c
             LEFT JOIN users u ON u.id = c.assigned_to
             LEFT JOIN students s ON s.id = c.student_id
             WHERE c.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $card = $stmt->fetch();
        if (!$card) {
            return null;
        }

        $chkStmt = $pdo->prepare('SELECT * FROM kanban_checklists WHERE card_id = :id ORDER BY position ASC, id ASC');
        $chkStmt->execute([':id' => $id]);
        $card['checklists'] = $chkStmt->fetchAll();

        $cmtStmt = $pdo->prepare(
            'SELECT cm.*, CONCAT(u.first_name, " ", u.last_name) AS author, u.first_name, u.last_name, u.avatar_path
             FROM kanban_comments cm
             LEFT JOIN users u ON u.id = cm.user_id
             WHERE cm.card_id = :id ORDER BY cm.created_at DESC'
        );
        $cmtStmt->execute([':id' => $id]);
        $comments = [];
        foreach ($cmtStmt->fetchAll() as $cm) {
            $comments[] = [
                'id'         => (int)$cm['id'],
                'body'       => $cm['body'],
                'author'     => $cm['author'] ?: 'System',
                'initials'   => Helpers::initials((string)$cm['first_name'], (string)$cm['last_name']),
                'avatar_url' => Helpers::avatarUrl($cm['avatar_path'] ?? ''),
                'created_at' => date('d.m.Y H:i', strtotime($cm['created_at'])),
            ];
        }
        $card['comments'] = $comments;
        return $card;
    }
}
