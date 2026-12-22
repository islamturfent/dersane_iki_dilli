<?php
declare(strict_types=1);

namespace Modules\Finance;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Helpers;
use App\Core\Lang;
use App\Core\View;

final class Controller
{
    public function index(): void
    {
        Auth::requirePermission('finance', 'view');
        $pdo = Database::pdo();

        $payments = $pdo->query(
            'SELECT p.*, CONCAT(s.first_name, " ", s.last_name) AS student_name, s.slug AS student_slug
             FROM payments p
             INNER JOIN students s ON s.id = p.student_id
             ORDER BY p.is_paid ASC, p.due_date ASC'
        )->fetchAll();

        $students = $pdo->query('SELECT id, first_name, last_name FROM students ORDER BY first_name ASC')->fetchAll();

        $totalPaid = 0.0;
        $totalPending = 0.0;
        foreach ($payments as $p) {
            if ((int)$p['is_paid'] === 1) {
                $totalPaid += (float)$p['amount'];
            } else {
                $totalPending += (float)$p['amount'];
            }
        }

        View::render('module:finance/index', [
            'pageTitle'    => Lang::get('finance.title'),
            'activeNav'    => 'finance',
            'payments'     => $payments,
            'students'     => $students,
            'totalPaid'    => $totalPaid,
            'totalPending' => $totalPending,
            'canCreate'    => Auth::can('finance', 'create'),
            'canEdit'      => Auth::can('finance', 'edit'),
            'canDelete'    => Auth::can('finance', 'delete'),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('finance', 'create');
        Auth::requireCsrf();

        $studentId = (int)($_POST['student_id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $amount = (float)($_POST['amount'] ?? 0);
        $dueDate = (string)($_POST['due_date'] ?? date('Y-m-d'));
        $isPaid = isset($_POST['is_paid']) ? 1 : 0;

        if ($studentId <= 0 || $title === '' || $amount <= 0) {
            Helpers::flash('error', Lang::get('js.error_generic'));
            Helpers::redirect('/finans');
        }

        Database::pdo()->prepare(
            'INSERT INTO payments (student_id, title, amount, due_date, paid_at, is_paid, payment_method, notes, created_by)
             VALUES (:sid, :t, :amt, :dd, :pat, :ip, :pm, :nt, :cb)'
        )->execute([
            ':sid' => $studentId,
            ':t'   => $title,
            ':amt' => $amount,
            ':dd'  => $dueDate,
            ':pat' => $isPaid ? date('Y-m-d H:i:s') : null,
            ':ip'  => $isPaid,
            ':pm'  => trim((string)($_POST['payment_method'] ?? 'Nakit')),
            ':nt'  => trim((string)($_POST['notes'] ?? '')),
            ':cb'  => (int)Auth::user()['id'],
        ]);

        Helpers::redirect('/finans');
    }

    public function togglePaid(array $params): void
    {
        Auth::requirePermission('finance', 'edit', true);
        Auth::requireCsrf(true);
        $id = (int)($params['id'] ?? 0);
        $data = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
        $isPaid = !empty($data['is_paid']) ? 1 : 0;

        Database::pdo()->prepare('UPDATE payments SET is_paid = :ip, paid_at = :pat WHERE id = :id')->execute([
            ':ip'  => $isPaid,
            ':pat' => $isPaid ? date('Y-m-d H:i:s') : null,
            ':id'  => $id,
        ]);

        Helpers::json(['ok' => true, 'is_paid' => $isPaid]);
    }

    public function delete(array $params): void
    {
        Auth::requirePermission('finance', 'delete');
        Auth::requireCsrf();
        Database::pdo()->prepare('DELETE FROM payments WHERE id = :id')->execute([':id' => (int)($params['id'] ?? 0)]);
        Helpers::redirect('/finans');
    }
}
