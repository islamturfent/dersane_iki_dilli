<?php
declare(strict_types=1);

namespace Modules\Guidance;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Helpers;
use App\Core\Lang;
use App\Core\View;

final class Controller
{
    public function index(): void
    {
        Auth::requirePermission('guidance', 'view');
        $pdo = Database::pdo();
        $isStudent = Auth::isStudent();

        if ($isStudent) {
            $stu = Auth::studentRecord();
            $sid = $stu ? (int)$stu['id'] : 0;
            $stmt = $pdo->prepare(
                'SELECT g.*,
                        CONCAT(s.first_name, " ", s.last_name) AS student_name, s.grade_level, s.exam_target,
                        CONCAT(c.first_name, " ", c.last_name) AS counselor_name, c.title AS counselor_title
                 FROM guidance_appointments g
                 INNER JOIN students s ON s.id = g.student_id
                 INNER JOIN users c ON c.id = g.counselor_id
                 WHERE g.student_id = :sid
                 ORDER BY g.appointment_date DESC, g.time_slot ASC'
            );
            $stmt->execute([':sid' => $sid]);
            $appointments = $stmt->fetchAll();
            $students = $stu ? [$stu] : [];
        } else {
            $appointments = $pdo->query(
                'SELECT g.*,
                        CONCAT(s.first_name, " ", s.last_name) AS student_name, s.grade_level, s.exam_target,
                        CONCAT(c.first_name, " ", c.last_name) AS counselor_name, c.title AS counselor_title
                 FROM guidance_appointments g
                 INNER JOIN students s ON s.id = g.student_id
                 INNER JOIN users c ON c.id = g.counselor_id
                 ORDER BY FIELD(g.status, "devam_ediyor", "onaylandi", "beklemede", "tamamlandi", "iptal"), g.appointment_date ASC, g.time_slot ASC'
            )->fetchAll();
            $students = $pdo->query('SELECT id, first_name, last_name, exam_target FROM students WHERE is_active = 1 ORDER BY first_name ASC')->fetchAll();
        }

        // Counselors: Rehberlik Uzmanı, Öğretmen, Müdür, Süper Admin
        $counselors = $pdo->query(
            "SELECT u.id, u.first_name, u.last_name, u.title, r.name AS role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.is_active = 1 AND r.slug IN ('rehberlik', 'ogretmen', 'mudur', 'super-admin')
             ORDER BY (r.slug = 'rehberlik') DESC, u.first_name ASC"
        )->fetchAll();

        View::render('module:guidance/index', [
            'pageTitle'    => Lang::get('guid.title'),
            'activeNav'    => 'guidance',
            'isStudent'    => $isStudent,
            'appointments' => $appointments,
            'counselors'   => $counselors,
            'students'     => $students,
            'canBook'      => Auth::can('guidance', 'create'),
            'canManage'    => !$isStudent && Auth::can('guidance', 'edit'),
            'canDelete'    => !$isStudent && Auth::can('guidance', 'delete'),
        ]);
    }

    public function book(): void
    {
        Auth::requirePermission('guidance', 'create');
        Auth::requireCsrf();

        $isStudent = Auth::isStudent();
        if ($isStudent) {
            $stu = Auth::studentRecord();
            $studentId = $stu ? (int)$stu['id'] : 0;
        } else {
            $studentId = (int)($_POST['student_id'] ?? 0);
        }

        $counselorId = (int)($_POST['counselor_id'] ?? 0);
        $topic = trim((string)($_POST['topic'] ?? ''));
        $date = (string)($_POST['appointment_date'] ?? date('Y-m-d', strtotime('+1 day')));
        $slot = trim((string)($_POST['time_slot'] ?? '14:00'));
        $isOnline = isset($_POST['is_online']) ? 1 : 0;

        if ($studentId <= 0 || $counselorId <= 0 || $topic === '') {
            Helpers::flash('error', Lang::get('js.error_generic'));
            Helpers::redirect('/rehberlik');
        }

        $roomCode = 'DersaneRehberlik' . date('Ymd') . strtoupper(bin2hex(random_bytes(4)));
        $status = $isStudent ? 'beklemede' : 'onaylandi';

        Database::pdo()->prepare(
            'INSERT INTO guidance_appointments (student_id, counselor_id, topic, appointment_date, time_slot, is_online, status, room_code, student_notes, counselor_notes)
             VALUES (:sid, :cid, :top, :dt, :ts, :onl, :st, :rc, :sn, "")'
        )->execute([
            ':sid' => $studentId,
            ':cid' => $counselorId,
            ':top' => $topic,
            ':dt'  => $date,
            ':ts'  => $slot,
            ':onl' => $isOnline,
            ':st'  => $status,
            ':rc'  => $roomCode,
            ':sn'  => trim((string)($_POST['student_notes'] ?? '')),
        ]);

        Helpers::flash('success', Lang::get('guid.booked_msg'));
        Helpers::redirect('/rehberlik');
    }

    public function updateStatus(array $params): void
    {
        Auth::requirePermission('guidance', 'edit');
        Auth::requireCsrf();
        $id = (int)($params['id'] ?? 0);

        $status = (string)($_POST['status'] ?? 'onaylandi');
        if (!in_array($status, ['beklemede', 'onaylandi', 'devam_ediyor', 'tamamlandi', 'iptal'], true)) {
            $status = 'onaylandi';
        }

        $notes = isset($_POST['counselor_notes']) ? trim((string)$_POST['counselor_notes']) : null;
        $meetUrl = isset($_POST['meeting_url']) ? trim((string)$_POST['meeting_url']) : null;

        if ($notes !== null || $meetUrl !== null) {
            Database::pdo()->prepare(
                'UPDATE guidance_appointments SET status = :st, counselor_notes = :cn, meeting_url = :mu WHERE id = :id'
            )->execute([
                ':st' => $status,
                ':cn' => $notes ?? '',
                ':mu' => $meetUrl ?? '',
                ':id' => $id,
            ]);
        } else {
            Database::pdo()->prepare('UPDATE guidance_appointments SET status = :st WHERE id = :id')
                ->execute([':st' => $status, ':id' => $id]);
        }

        $backToSession = !empty($_POST['return_to_session']);
        Helpers::flash('success', Lang::get('guid.updated_msg'));
        Helpers::redirect($backToSession ? ('/rehberlik/oturum/' . $id) : '/rehberlik');
    }

    public function delete(array $params): void
    {
        Auth::requirePermission('guidance', 'delete');
        Auth::requireCsrf();
        Database::pdo()->prepare('DELETE FROM guidance_appointments WHERE id = :id')->execute([':id' => (int)($params['id'] ?? 0)]);
        Helpers::redirect('/rehberlik');
    }

    public function session(array $params): void
    {
        Auth::requirePermission('guidance', 'view');
        $id = (int)($params['id'] ?? 0);
        $pdo = Database::pdo();

        $stmt = $pdo->prepare(
            'SELECT g.*,
                    CONCAT(s.first_name, " ", s.last_name) AS student_name, s.grade_level, s.exam_target, s.user_id AS student_user_id,
                    CONCAT(c.first_name, " ", c.last_name) AS counselor_name, c.title AS counselor_title
             FROM guidance_appointments g
             INNER JOIN students s ON s.id = g.student_id
             INNER JOIN users c ON c.id = g.counselor_id
             WHERE g.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $appt = $stmt->fetch();
        if (!$appt) {
            Helpers::redirect('/rehberlik');
        }

        // Security: Students may only join their own appointment
        if (Auth::isStudent()) {
            $stu = Auth::studentRecord();
            if (!$stu || (int)$stu['id'] !== (int)$appt['student_id']) {
                Helpers::flash('error', Lang::get('auth.no_permission'));
                Helpers::redirect('/rehberlik');
            }
        }

        // Ensure room_code exists
        if (empty($appt['room_code'])) {
            $rc = 'DersaneRehberlikOda' . $id . strtoupper(bin2hex(random_bytes(3)));
            $pdo->prepare('UPDATE guidance_appointments SET room_code = :rc WHERE id = :id')->execute([':rc' => $rc, ':id' => $id]);
            $appt['room_code'] = $rc;
        }

        $mStmt = $pdo->prepare(
            'SELECT gm.*, CONCAT(u.first_name, " ", u.last_name) AS sender_name, r.name AS sender_role
             FROM guidance_session_messages gm
             INNER JOIN users u ON u.id = gm.sender_id
             INNER JOIN roles r ON r.id = u.role_id
             WHERE gm.appointment_id = :aid
             ORDER BY gm.created_at ASC, gm.id ASC'
        );
        $mStmt->execute([':aid' => $id]);
        $sessionMessages = $mStmt->fetchAll();

        View::render('module:guidance/session', [
            'pageTitle'       => Lang::get('guid.room_title') . ' — ' . $appt['topic'],
            'activeNav'       => 'guidance',
            'appt'            => $appt,
            'sessionMessages' => $sessionMessages,
            'myId'            => (int)Auth::user()['id'],
            'isCounselor'     => !Auth::isStudent() && Auth::can('guidance', 'edit'),
        ]);
    }

    public function postSessionMessage(array $params): void
    {
        Auth::requirePermission('guidance', 'view', true);
        Auth::requireCsrf(true);
        $id = (int)($params['id'] ?? 0);
        $data = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
        $body = trim((string)($data['body'] ?? ''));

        if ($id <= 0 || $body === '') {
            Helpers::json(['ok' => false, 'message' => Lang::get('js.error_generic')], 422);
        }

        $pdo = Database::pdo();
        $chk = $pdo->prepare('SELECT student_id FROM guidance_appointments WHERE id = :id LIMIT 1');
        $chk->execute([':id' => $id]);
        $row = $chk->fetch();
        if (!$row) {
            Helpers::json(['ok' => false, 'message' => Lang::get('js.error_generic')], 404);
        }
        if (Auth::isStudent()) {
            $stu = Auth::studentRecord();
            if (!$stu || (int)$stu['id'] !== (int)$row['student_id']) {
                Helpers::json(['ok' => false, 'message' => Lang::get('auth.no_permission')], 403);
            }
        }

        $me = Auth::user();
        $pdo->prepare('INSERT INTO guidance_session_messages (appointment_id, sender_id, body) VALUES (:a, :s, :b)')
            ->execute([':a' => $id, ':s' => (int)$me['id'], ':b' => $body]);

        Helpers::json([
            'ok'  => true,
            'msg' => [
                'id'          => (int)$pdo->lastInsertId(),
                'sender_id'   => (int)$me['id'],
                'sender_name' => $me['first_name'] . ' ' . $me['last_name'],
                'body'        => $body,
                'created_at'  => date('H:i'),
                'is_mine'     => true,
            ],
        ]);
    }

    public function fetchSessionMessages(array $params): void
    {
        Auth::requirePermission('guidance', 'view', true);
        $id = (int)($params['id'] ?? 0);
        $myId = (int)Auth::user()['id'];
        $pdo = Database::pdo();

        $stmt = $pdo->prepare(
            'SELECT gm.*, CONCAT(u.first_name, " ", u.last_name) AS sender_name
             FROM guidance_session_messages gm
             INNER JOIN users u ON u.id = gm.sender_id
             WHERE gm.appointment_id = :aid
             ORDER BY gm.created_at ASC, gm.id ASC'
        );
        $stmt->execute([':aid' => $id]);
        $items = array_map(static fn($r) => [
            'id'          => (int)$r['id'],
            'sender_id'   => (int)$r['sender_id'],
            'sender_name' => $r['sender_name'],
            'body'        => $r['body'],
            'created_at'  => date('H:i', strtotime($r['created_at'])),
            'is_mine'     => (int)$r['sender_id'] === $myId,
        ], $stmt->fetchAll());

        Helpers::json(['ok' => true, 'messages' => $items]);
    }
}
