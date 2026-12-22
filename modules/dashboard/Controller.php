<?php
declare(strict_types=1);

namespace Modules\Dashboard;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Lang;
use App\Core\View;

final class Controller
{
    public function index(): void
    {
        Auth::requirePermission('dashboard', 'view');
        $pdo = Database::pdo();

        $stats = [
            'total_students'  => (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn(),
            'active_students' => (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status = 'kayitli'")->fetchColumn(),
            'lead_students'   => (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status IN ('aday','gorusmede','deneme')")->fetchColumn(),
            'total_courses'   => (int)$pdo->query('SELECT COUNT(*) FROM courses WHERE is_active = 1')->fetchColumn(),
            'open_cards'      => (int)$pdo->query('SELECT COUNT(*) FROM kanban_cards WHERE is_completed = 0')->fetchColumn(),
            'paid_total'      => (float)$pdo->query('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE is_paid = 1')->fetchColumn(),
            'pending_total'   => (float)$pdo->query('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE is_paid = 0')->fetchColumn(),
            'staff_count'     => (int)$pdo->query('SELECT COUNT(*) FROM users WHERE is_active = 1')->fetchColumn(),
            'active_modules'  => (int)$pdo->query('SELECT COUNT(*) FROM modules WHERE is_active = 1')->fetchColumn(),
            'total_modules'   => (int)$pdo->query('SELECT COUNT(*) FROM modules')->fetchColumn(),
        ];

        $recentCards = $pdo->query(
            'SELECT c.*, l.title AS list_title, b.slug AS board_slug, b.title AS board_title,
                    CONCAT(u.first_name, " ", u.last_name) AS assignee_name
             FROM kanban_cards c
             INNER JOIN kanban_lists l ON l.id = c.list_id
             INNER JOIN kanban_boards b ON b.id = c.board_id
             LEFT JOIN users u ON u.id = c.assigned_to
             ORDER BY c.updated_at DESC LIMIT 6'
        )->fetchAll();

        $upcomingPayments = $pdo->query(
            'SELECT p.*, CONCAT(s.first_name, " ", s.last_name) AS student_name, s.slug AS student_slug
             FROM payments p
             INNER JOIN students s ON s.id = p.student_id
             WHERE p.is_paid = 0
             ORDER BY p.due_date ASC LIMIT 5'
        )->fetchAll();

        $recentStudents = $pdo->query(
            'SELECT s.*, CONCAT(u.first_name, " ", u.last_name) AS staff_name
             FROM students s
             LEFT JOIN users u ON u.id = s.assigned_staff_id
             ORDER BY s.created_at DESC LIMIT 5'
        )->fetchAll();

        View::render('module:dashboard/index', [
            'pageTitle'        => Lang::get('dash.title'),
            'activeNav'        => 'dashboard',
            'stats'            => $stats,
            'recentCards'      => $recentCards,
            'upcomingPayments' => $upcomingPayments,
            'recentStudents'   => $recentStudents,
        ]);
    }
}
