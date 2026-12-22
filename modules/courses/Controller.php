<?php
declare(strict_types=1);

namespace Modules\Courses;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Helpers;
use App\Core\Lang;
use App\Core\View;

final class Controller
{
    public function index(): void
    {
        Auth::requirePermission('courses', 'view');
        $pdo = Database::pdo();

        $courses = $pdo->query(
            'SELECT c.*, CONCAT(u.first_name, " ", u.last_name) AS teacher_name,
                    (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = "aktif") AS enrolled_count
             FROM courses c
             LEFT JOIN users u ON u.id = c.teacher_id
             ORDER BY c.is_active DESC, c.id DESC'
        )->fetchAll();

        $teachers = $pdo->query(
            'SELECT u.id, u.first_name, u.last_name, r.name AS role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.is_active = 1
             ORDER BY u.first_name ASC'
        )->fetchAll();

        View::render('module:courses/index', [
            'pageTitle' => Lang::get('courses.title'),
            'activeNav' => 'courses',
            'courses'   => $courses,
            'teachers'  => $teachers,
            'canCreate' => Auth::can('courses', 'create'),
            'canEdit'   => Auth::can('courses', 'edit'),
            'canDelete' => Auth::can('courses', 'delete'),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('courses', 'create');
        Auth::requireCsrf();

        $title = trim((string)($_POST['title'] ?? ''));
        if ($title === '') {
            Helpers::redirect('/dersler');
        }
        $slug = Helpers::slugify($title) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);

        Database::pdo()->prepare(
            'INSERT INTO courses (slug, title, exam_type, teacher_id, schedule_text, room, capacity, tuition_fee, description, is_active)
             VALUES (:slug, :t, :et, :tid, :sch, :rm, :cap, :fee, :desc, :act)'
        )->execute([
            ':slug' => $slug,
            ':t'    => $title,
            ':et'   => trim((string)($_POST['exam_type'] ?? 'YKS')),
            ':tid'  => !empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null,
            ':sch'  => trim((string)($_POST['schedule_text'] ?? '')),
            ':rm'   => trim((string)($_POST['room'] ?? '')),
            ':cap'  => max(1, (int)($_POST['capacity'] ?? 15)),
            ':fee'  => (float)($_POST['tuition_fee'] ?? 0),
            ':desc' => trim((string)($_POST['description'] ?? '')),
            ':act'  => isset($_POST['is_active']) ? 1 : 0,
        ]);

        Helpers::redirect('/dersler');
    }

    public function update(array $params): void
    {
        Auth::requirePermission('courses', 'edit');
        Auth::requireCsrf();
        $id = (int)($params['id'] ?? 0);

        Database::pdo()->prepare(
            'UPDATE courses
             SET title = :t, exam_type = :et, teacher_id = :tid, schedule_text = :sch,
                 room = :rm, capacity = :cap, tuition_fee = :fee, description = :desc, is_active = :act
             WHERE id = :id'
        )->execute([
            ':t'    => trim((string)($_POST['title'] ?? '')),
            ':et'   => trim((string)($_POST['exam_type'] ?? 'YKS')),
            ':tid'  => !empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null,
            ':sch'  => trim((string)($_POST['schedule_text'] ?? '')),
            ':rm'   => trim((string)($_POST['room'] ?? '')),
            ':cap'  => max(1, (int)($_POST['capacity'] ?? 15)),
            ':fee'  => (float)($_POST['tuition_fee'] ?? 0),
            ':desc' => trim((string)($_POST['description'] ?? '')),
            ':act'  => isset($_POST['is_active']) ? 1 : 0,
            ':id'   => $id,
        ]);

        Helpers::redirect('/dersler');
    }

    public function delete(array $params): void
    {
        Auth::requirePermission('courses', 'delete');
        Auth::requireCsrf();
        Database::pdo()->prepare('DELETE FROM courses WHERE id = :id')->execute([':id' => (int)($params['id'] ?? 0)]);
        Helpers::redirect('/dersler');
    }
}
