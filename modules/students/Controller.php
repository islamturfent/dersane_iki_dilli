<?php
declare(strict_types=1);

namespace Modules\Students;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Helpers;
use App\Core\Lang;
use App\Core\Uploader;
use App\Core\View;

final class Controller
{
    public function index(): void
    {
        Auth::requirePermission('students', 'view');
        $pdo = Database::pdo();

        $q = trim((string)($_GET['q'] ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));

        $where = ['1=1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(s.first_name LIKE :q OR s.last_name LIKE :q OR s.phone LIKE :q OR s.parent_name LIKE :q OR s.exam_target LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        if ($status !== '' && in_array($status, ['aday', 'gorusmede', 'deneme', 'kayitli', 'pasif'], true)) {
            $where[] = 's.status = :st';
            $params[':st'] = $status;
        }

        $sql = 'SELECT s.*, CONCAT(u.first_name, " ", u.last_name) AS staff_name
                FROM students s
                LEFT JOIN users u ON u.id = s.assigned_staff_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY s.created_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $students = $stmt->fetchAll();

        $staff = $pdo->query('SELECT id, first_name, last_name FROM users WHERE is_active = 1 ORDER BY first_name ASC')->fetchAll();
        $systemClasses = $pdo->query('SELECT id, title, exam_type, room FROM courses WHERE is_active = 1 ORDER BY title ASC')->fetchAll();

        View::render('module:students/index', [
            'pageTitle'     => Lang::get('students.title'),
            'activeNav'     => 'students',
            'students'      => $students,
            'staff'         => $staff,
            'systemClasses' => $systemClasses,
            'q'             => $q,
            'status'        => $status,
            'canCreate'     => Auth::can('students', 'create'),
            'canEdit'       => Auth::can('students', 'edit'),
            'canDelete'     => Auth::can('students', 'delete'),
        ]);
    }

    public function detail(array $params): void
    {
        Auth::requirePermission('students', 'view');
        $slug = $params['slug'] ?? '';
        $pdo = Database::pdo();

        $stmt = $pdo->prepare(
            'SELECT s.*, CONCAT(u.first_name, " ", u.last_name) AS staff_name
             FROM students s
             LEFT JOIN users u ON u.id = s.assigned_staff_id
             WHERE s.slug = :slug LIMIT 1'
        );
        $stmt->execute([':slug' => $slug]);
        $student = $stmt->fetch();
        if (!$student) {
            Helpers::redirect('/ogrenciler');
        }

        $payStmt = $pdo->prepare('SELECT * FROM payments WHERE student_id = :id ORDER BY due_date ASC');
        $payStmt->execute([':id' => $student['id']]);
        $payments = $payStmt->fetchAll();

        $crsStmt = $pdo->prepare(
            'SELECT c.*, e.status AS enroll_status
             FROM enrollments e
             INNER JOIN courses c ON c.id = e.course_id
             WHERE e.student_id = :id'
        );
        $crsStmt->execute([':id' => $student['id']]);
        $enrolledCourses = $crsStmt->fetchAll();

        $staff = $pdo->query('SELECT id, first_name, last_name FROM users WHERE is_active = 1 ORDER BY first_name ASC')->fetchAll();
        $systemClasses = $pdo->query('SELECT id, title, exam_type, room FROM courses WHERE is_active = 1 ORDER BY title ASC')->fetchAll();

        $linkedUser = null;
        if (!empty($student['user_id'])) {
            $uStmt = $pdo->prepare('SELECT id, email, is_active FROM users WHERE id = :uid LIMIT 1');
            $uStmt->execute([':uid' => (int)$student['user_id']]);
            $linkedUser = $uStmt->fetch() ?: null;
        }

        View::render('module:students/detail', [
            'pageTitle'       => $student['first_name'] . ' ' . $student['last_name'] . ' — ' . Lang::get('students.profile_head'),
            'activeNav'       => 'students',
            'student'         => $student,
            'linkedUser'      => $linkedUser,
            'payments'        => $payments,
            'enrolledCourses' => $enrolledCourses,
            'staff'           => $staff,
            'systemClasses'   => $systemClasses,
            'canEdit'         => Auth::can('students', 'edit'),
            'canDelete'       => Auth::can('students', 'delete'),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('students', 'create');
        Auth::requireCsrf();

        $firstName = trim((string)($_POST['first_name'] ?? ''));
        $lastName  = trim((string)($_POST['last_name'] ?? ''));
        if ($firstName === '' || $lastName === '') {
            Helpers::flash('error', Lang::get('js.error_generic'));
            Helpers::redirect('/ogrenciler');
        }

        $avatarPath = '';
        try {
            if (!empty($_FILES['avatar']['name'])) {
                $avatarPath = Uploader::uploadAvatar($_FILES['avatar'], 'student') ?? '';
            }
        } catch (\RuntimeException $e) {
            Helpers::flash('error', $e->getMessage());
            Helpers::redirect('/ogrenciler');
        }

        $slug = Helpers::slugify($firstName . '-' . $lastName) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        $status = in_array($_POST['status'] ?? 'aday', ['aday', 'gorusmede', 'deneme', 'kayitli', 'pasif'], true)
            ? $_POST['status'] : 'aday';

        $pdo = Database::pdo();
        $email = trim(mb_strtolower((string)($_POST['email'] ?? ''), 'UTF-8'));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $grade = trim((string)($_POST['grade_level'] ?? ''));
        $examTarget = trim((string)($_POST['exam_target'] ?? 'YKS'));

        $pdo->prepare(
            'INSERT INTO students (slug, first_name, last_name, email, phone, national_id, birth_date, grade_level, exam_target, parent_name, parent_phone, parent_relation, address, notes, avatar_path, status, assigned_staff_id, is_active)
             VALUES (:slug, :fn, :ln, :em, :ph, :nid, :bd, :gl, :et, :pn, :pp, :pr, :addr, :notes, :av, :st, :staff, :act)'
        )->execute([
            ':slug'  => $slug,
            ':fn'    => $firstName,
            ':ln'    => $lastName,
            ':em'    => $email,
            ':ph'    => $phone,
            ':nid'   => trim((string)($_POST['national_id'] ?? '')),
            ':bd'    => !empty($_POST['birth_date']) ? $_POST['birth_date'] : null,
            ':gl'    => $grade,
            ':et'    => $examTarget,
            ':pn'    => trim((string)($_POST['parent_name'] ?? '')),
            ':pp'    => trim((string)($_POST['parent_phone'] ?? '')),
            ':pr'    => trim((string)($_POST['parent_relation'] ?? 'Veli')),
            ':addr'  => trim((string)($_POST['address'] ?? '')),
            ':notes' => trim((string)($_POST['notes'] ?? '')),
            ':av'    => $avatarPath,
            ':st'    => $status,
            ':staff' => !empty($_POST['assigned_staff_id']) ? (int)$_POST['assigned_staff_id'] : (int)Auth::user()['id'],
            ':act'   => isset($_POST['is_active']) ? 1 : 0,
        ]);

        $newStudentId = (int)$pdo->lastInsertId();
        $loginErr = null;
        if (!empty($_POST['enable_login'])) {
            $loginErr = $this->syncStudentLoginAccount(
                $newStudentId,
                null,
                $firstName,
                $lastName,
                $email,
                $phone,
                $grade,
                $examTarget,
                $avatarPath,
                true,
                (string)($_POST['login_password'] ?? '')
            );
        }

        if ($loginErr !== null) {
            Helpers::flash('error', $loginErr);
        } else {
            Helpers::flash('success', $firstName . ' ' . $lastName . ' — ' . Lang::get('common.save'));
        }
        Helpers::redirect('/ogrenciler/' . $slug);
    }

    public function update(array $params): void
    {
        Auth::requirePermission('students', 'edit');
        Auth::requireCsrf();
        $id = (int)($params['id'] ?? 0);

        $pdo = Database::pdo();
        $curStmt = $pdo->prepare('SELECT * FROM students WHERE id = :id LIMIT 1');
        $curStmt->execute([':id' => $id]);
        $current = $curStmt->fetch();
        if (!$current) {
            Helpers::redirect('/ogrenciler');
        }

        $avatarPath = $current['avatar_path'];
        if (!empty($_POST['remove_avatar'])) {
            Uploader::deleteOld($avatarPath);
            $avatarPath = '';
        }
        try {
            if (!empty($_FILES['avatar']['name'])) {
                $newAvatar = Uploader::uploadAvatar($_FILES['avatar'], 'student');
                if ($newAvatar) {
                    Uploader::deleteOld($avatarPath);
                    $avatarPath = $newAvatar;
                }
            }
        } catch (\RuntimeException $e) {
            Helpers::flash('error', $e->getMessage());
            Helpers::redirect('/ogrenciler/' . $current['slug']);
        }

        $status = in_array($_POST['status'] ?? $current['status'], ['aday', 'gorusmede', 'deneme', 'kayitli', 'pasif'], true)
            ? $_POST['status'] : $current['status'];

        $fn = trim((string)($_POST['first_name'] ?? $current['first_name']));
        $ln = trim((string)($_POST['last_name'] ?? $current['last_name']));
        $em = trim(mb_strtolower((string)($_POST['email'] ?? ''), 'UTF-8'));
        $ph = trim((string)($_POST['phone'] ?? ''));
        $gl = trim((string)($_POST['grade_level'] ?? ''));
        $et = trim((string)($_POST['exam_target'] ?? ''));

        $pdo->prepare(
            'UPDATE students
             SET first_name = :fn, last_name = :ln, email = :em, phone = :ph, national_id = :nid,
                 birth_date = :bd, grade_level = :gl, exam_target = :et, parent_name = :pn,
                 parent_phone = :pp, parent_relation = :pr, address = :addr, notes = :notes,
                 avatar_path = :av, status = :st, assigned_staff_id = :staff, is_active = :act
             WHERE id = :id'
        )->execute([
            ':fn'    => $fn,
            ':ln'    => $ln,
            ':em'    => $em,
            ':ph'    => $ph,
            ':nid'   => trim((string)($_POST['national_id'] ?? '')),
            ':bd'    => !empty($_POST['birth_date']) ? $_POST['birth_date'] : null,
            ':gl'    => $gl,
            ':et'    => $et,
            ':pn'    => trim((string)($_POST['parent_name'] ?? '')),
            ':pp'    => trim((string)($_POST['parent_phone'] ?? '')),
            ':pr'    => trim((string)($_POST['parent_relation'] ?? 'Veli')),
            ':addr'  => trim((string)($_POST['address'] ?? '')),
            ':notes' => trim((string)($_POST['notes'] ?? '')),
            ':av'    => $avatarPath,
            ':st'    => $status,
            ':staff' => !empty($_POST['assigned_staff_id']) ? (int)$_POST['assigned_staff_id'] : null,
            ':act'   => isset($_POST['is_active']) ? 1 : 0,
            ':id'    => $id,
        ]);

        $enableLogin = !empty($_POST['enable_login']);
        $existingUid = !empty($current['user_id']) ? (int)$current['user_id'] : null;
        $loginErr = null;
        if ($enableLogin || $existingUid !== null) {
            $loginErr = $this->syncStudentLoginAccount(
                $id,
                $existingUid,
                $fn,
                $ln,
                $em,
                $ph,
                $gl,
                $et,
                $avatarPath,
                $enableLogin,
                (string)($_POST['login_password'] ?? '')
            );
        }

        if ($loginErr !== null) {
            Helpers::flash('error', $loginErr);
        } else {
            Helpers::flash('success', Lang::get('students.update_btn'));
        }
        Helpers::redirect('/ogrenciler/' . $current['slug']);
    }

    private function syncStudentLoginAccount(
        int $studentId,
        ?int $existingUserId,
        string $firstName,
        string $lastName,
        string $email,
        string $phone,
        string $grade,
        string $examTarget,
        string $avatarPath,
        bool $enableLogin,
        string $password
    ): ?string {
        $pdo = Database::pdo();

        // If disabling an existing login account
        if (!$enableLogin) {
            if ($existingUserId) {
                $pdo->prepare('UPDATE users SET is_active = 0 WHERE id = :id')->execute([':id' => $existingUserId]);
            }
            return null;
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return Lang::get('students.login_email_err');
        }

        $roleId = (int)$pdo->query("SELECT id FROM roles WHERE slug = 'ogrenci' LIMIT 1")->fetchColumn();
        if ($roleId <= 0) {
            return Lang::get('js.error_generic');
        }

        // Update existing linked user account
        if ($existingUserId) {
            $dup = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :em AND id <> :id');
            $dup->execute([':em' => $email, ':id' => $existingUserId]);
            if ((int)$dup->fetchColumn() > 0) {
                return Lang::get('students.login_dup_err');
            }

            $sql = 'UPDATE users SET first_name = :fn, last_name = :ln, email = :em, phone = :ph, title = :ti, branch = :br, is_active = 1';
            $bind = [
                ':fn' => $firstName,
                ':ln' => $lastName,
                ':em' => $email,
                ':ph' => $phone,
                ':ti' => $grade ?: 'Öğrenci',
                ':br' => $examTarget,
                ':id' => $existingUserId,
            ];
            if ($password !== '') {
                if (strlen($password) < 6) {
                    return Lang::get('students.login_pass_err');
                }
                $sql .= ', password_hash = :pw';
                $bind[':pw'] = password_hash($password, PASSWORD_BCRYPT);
            }
            $sql .= ' WHERE id = :id';
            $pdo->prepare($sql)->execute($bind);
            return null;
        }

        // Creating a brand-new Student login account
        if (strlen($password) < 6) {
            return Lang::get('students.login_pass_err');
        }

        $dup = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :em');
        $dup->execute([':em' => $email]);
        if ((int)$dup->fetchColumn() > 0) {
            return Lang::get('students.login_dup_err');
        }

        $pdo->prepare(
            'INSERT INTO users (role_id, first_name, last_name, email, password_hash, phone, title, branch, avatar_path, preferred_lang, is_active)
             VALUES (:rid, :fn, :ln, :em, :pw, :ph, :ti, :br, :av, :pl, 1)'
        )->execute([
            ':rid' => $roleId,
            ':fn'  => $firstName,
            ':ln'  => $lastName,
            ':em'  => $email,
            ':pw'  => password_hash($password, PASSWORD_BCRYPT),
            ':ph'  => $phone,
            ':ti'  => $grade ?: 'Öğrenci',
            ':br'  => $examTarget,
            ':av'  => $avatarPath,
            ':pl'  => Lang::locale(),
        ]);
        $newUid = (int)$pdo->lastInsertId();
        $pdo->prepare('UPDATE students SET user_id = :uid WHERE id = :sid')->execute([':uid' => $newUid, ':sid' => $studentId]);
        return null;
    }

    public function delete(array $params): void
    {
        Auth::requirePermission('students', 'delete');
        Auth::requireCsrf();
        $id = (int)($params['id'] ?? 0);
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT avatar_path FROM students WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if ($row) {
            Uploader::deleteOld($row['avatar_path']);
            $pdo->prepare('DELETE FROM students WHERE id = :id')->execute([':id' => $id]);
        }
        Helpers::redirect('/ogrenciler');
    }
}
