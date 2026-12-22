<?php
declare(strict_types=1);

namespace Modules\Reports;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Lang;
use App\Core\View;

final class Controller
{
    public function index(): void
    {
        Auth::requirePermission('reports', 'view');
        $pdo = Database::pdo();

        $statusBreakdown = $pdo->query('SELECT status, COUNT(*) AS cnt FROM students GROUP BY status')->fetchAll();
        $examBreakdown = $pdo->query('SELECT exam_target, COUNT(*) AS cnt FROM students GROUP BY exam_target ORDER BY cnt DESC')->fetchAll();
        $boardSummary = $pdo->query(
            'SELECT b.title,
                    (SELECT COUNT(*) FROM kanban_cards c WHERE c.board_id = b.id) AS total_cards,
                    (SELECT COUNT(*) FROM kanban_cards c WHERE c.board_id = b.id AND c.is_completed = 1) AS done_cards
             FROM kanban_boards b WHERE b.is_active = 1'
        )->fetchAll();
        $financeSummary = $pdo->query(
            'SELECT
                COALESCE(SUM(CASE WHEN is_paid = 1 THEN amount ELSE 0 END), 0) AS paid_sum,
                COALESCE(SUM(CASE WHEN is_paid = 0 THEN amount ELSE 0 END), 0) AS pending_sum,
                COUNT(*) AS total_count,
                SUM(CASE WHEN is_paid = 1 THEN 1 ELSE 0 END) AS paid_count
             FROM payments'
        )->fetch();
        $roleDistribution = $pdo->query(
            'SELECT r.name, r.color, COUNT(u.id) AS user_count
             FROM roles r LEFT JOIN users u ON u.role_id = r.id
             GROUP BY r.id ORDER BY user_count DESC'
        )->fetchAll();

        View::render('module:reports/index', [
            'pageTitle'        => Lang::get('reports.title'),
            'activeNav'        => 'reports',
            'statusBreakdown'  => $statusBreakdown,
            'examBreakdown'    => $examBreakdown,
            'boardSummary'     => $boardSummary,
            'financeSummary'   => $financeSummary,
            'roleDistribution' => $roleDistribution,
        ]);
    }
}
