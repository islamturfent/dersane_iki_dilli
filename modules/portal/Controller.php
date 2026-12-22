<?php
declare(strict_types=1);

namespace Modules\Portal;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Helpers;
use App\Core\Lang;
use App\Core\ModuleManager;
use App\Core\View;

final class Controller
{
    public function index(): void
    {
        Auth::requirePermission('portal', 'view');
        $pdo = Database::pdo();
        $isStudent = Auth::isStudent();

        $allStudents = [];
        $student = null;

        if ($isStudent) {
            $student = Auth::studentRecord();
        } else {
            $allStudents = $pdo->query('SELECT id, first_name, last_name, grade_level, exam_target FROM students ORDER BY first_name ASC')->fetchAll();
            $selectedId = (int)($_GET['student_id'] ?? 0);
            if ($selectedId > 0) {
                $st = $pdo->prepare('SELECT * FROM students WHERE id = :id LIMIT 1');
                $st->execute([':id' => $selectedId]);
                $student = $st->fetch() ?: null;
            }
            if (!$student && !empty($allStudents)) {
                $st = $pdo->prepare('SELECT * FROM students WHERE id = :id LIMIT 1');
                $st->execute([':id' => (int)$allStudents[0]['id']]);
                $student = $st->fetch() ?: null;
            }
        }

        $grades = [];
        $recommendations = [];
        $examResults = [];
        $availableExams = [];
        $enrolledCourses = [];
        $appointments = [];
        $avgGrade = 0.0;

        if ($student) {
            $sid = (int)$student['id'];

            $gStmt = $pdo->prepare(
                'SELECT g.*, CONCAT(u.first_name, " ", u.last_name) AS teacher_name
                 FROM student_grades g
                 LEFT JOIN users u ON u.id = g.teacher_id
                 WHERE g.student_id = :sid
                 ORDER BY g.graded_at DESC, g.id DESC'
            );
            $gStmt->execute([':sid' => $sid]);
            $grades = $gStmt->fetchAll();

            if (!empty($grades)) {
                $sumPct = 0.0;
                foreach ($grades as $g) {
                    $max = max(1.0, (float)$g['max_score']);
                    $sumPct += ((float)$g['score'] / $max) * 100.0;
                }
                $avgGrade = round($sumPct / count($grades), 1);
            }

            $rStmt = $pdo->prepare(
                'SELECT r.*, CONCAT(u.first_name, " ", u.last_name) AS author_name
                 FROM student_recommendations r
                 LEFT JOIN users u ON u.id = r.created_by
                 WHERE r.student_id = :sid
                 ORDER BY r.is_completed ASC, r.event_date ASC, r.id DESC'
            );
            $rStmt->execute([':sid' => $sid]);
            $recommendations = $rStmt->fetchAll();

            $cStmt = $pdo->prepare(
                'SELECT c.*, e.status AS enroll_status, CONCAT(u.first_name, " ", u.last_name) AS teacher_name
                 FROM enrollments e
                 INNER JOIN courses c ON c.id = e.course_id
                 LEFT JOIN users u ON u.id = c.teacher_id
                 WHERE e.student_id = :sid'
            );
            $cStmt->execute([':sid' => $sid]);
            $enrolledCourses = $cStmt->fetchAll();

            if (ModuleManager::isActive('exams')) {
                $eStmt = $pdo->prepare(
                    "SELECT a.*, e.title AS exam_title, e.exam_type
                     FROM exam_attempts a
                     INNER JOIN exams e ON e.id = a.exam_id
                     WHERE a.student_id = :sid AND a.status = 'completed'
                     ORDER BY a.finished_at DESC LIMIT 10"
                );
                $eStmt->execute([':sid' => $sid]);
                $examResults = $eStmt->fetchAll();

                $availableExams = $pdo->query(
                    "SELECT e.*, (SELECT COUNT(*) FROM exam_questions q WHERE q.exam_id = e.id) AS q_count
                     FROM exams e WHERE e.is_active = 1
                     HAVING q_count > 0
                     ORDER BY e.id DESC LIMIT 6"
                )->fetchAll();
            }

            if (ModuleManager::isActive('guidance')) {
                $apStmt = $pdo->prepare(
                    'SELECT g.*, CONCAT(u.first_name, " ", u.last_name) AS counselor_name
                     FROM guidance_appointments g
                     INNER JOIN users u ON u.id = g.counselor_id
                     WHERE g.student_id = :sid
                     ORDER BY g.appointment_date DESC, g.time_slot ASC LIMIT 5'
                );
                $apStmt->execute([':sid' => $sid]);
                $appointments = $apStmt->fetchAll();
            }
        }

        $courses = $pdo->query('SELECT id, title FROM courses WHERE is_active = 1 ORDER BY title ASC')->fetchAll();

        View::render('module:portal/index', [
            'pageTitle'       => $isStudent ? Lang::get('portal.my_title') : Lang::get('portal.title'),
            'activeNav'       => 'portal',
            'isStudent'       => $isStudent,
            'student'         => $student,
            'allStudents'     => $allStudents,
            'grades'          => $grades,
            'avgGrade'        => $avgGrade,
            'recommendations' => $recommendations,
            'enrolledCourses' => $enrolledCourses,
            'examResults'     => $examResults,
            'availableExams'  => $availableExams,
            'appointments'    => $appointments,
            'courses'         => $courses,
            'canManage'       => !$isStudent && Auth::can('portal', 'create'),
        ]);
    }

    public function storeGrade(): void
    {
        Auth::requirePermission('portal', 'create');
        Auth::requireCsrf();

        $studentId = (int)($_POST['student_id'] ?? 0);
        $subject = trim((string)($_POST['subject_name'] ?? ''));
        $title = trim((string)($_POST['assessment_title'] ?? ''));
        $score = (float)($_POST['score'] ?? 0);
        $maxScore = max(1.0, (float)($_POST['max_score'] ?? 100));
        $gradedAt = (string)($_POST['graded_at'] ?? date('Y-m-d'));

        if ($studentId <= 0 || $subject === '' || $title === '') {
            Helpers::flash('error', Lang::get('js.error_generic'));
            Helpers::redirect('/ogrenci-paneli?student_id=' . $studentId);
        }

        Database::pdo()->prepare(
            'INSERT INTO student_grades (student_id, course_id, teacher_id, subject_name, assessment_title, score, max_score, graded_at, teacher_note)
             VALUES (:sid, :cid, :tid, :sub, :t, :sc, :ms, :ga, :nt)'
        )->execute([
            ':sid' => $studentId,
            ':cid' => !empty($_POST['course_id']) ? (int)$_POST['course_id'] : null,
            ':tid' => (int)Auth::user()['id'],
            ':sub' => $subject,
            ':t'   => $title,
            ':sc'  => max(0, min($maxScore, $score)),
            ':ms'  => $maxScore,
            ':ga'  => $gradedAt,
            ':nt'  => trim((string)($_POST['teacher_note'] ?? '')),
        ]);

        Helpers::flash('success', Lang::get('portal.grade_added'));
        Helpers::redirect('/ogrenci-paneli?student_id=' . $studentId);
    }

    public function deleteGrade(array $params): void
    {
        Auth::requirePermission('portal', 'delete');
        Auth::requireCsrf();
        $id = (int)($params['id'] ?? 0);
        $sid = (int)($_POST['student_id'] ?? 0);
        Database::pdo()->prepare('DELETE FROM student_grades WHERE id = :id')->execute([':id' => $id]);
        Helpers::redirect('/ogrenci-paneli' . ($sid ? '?student_id=' . $sid : ''));
    }

    public function storeRecommendation(): void
    {
        Auth::requirePermission('portal', 'create');
        Auth::requireCsrf();

        $studentId = (int)($_POST['student_id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $recType = in_array($_POST['rec_type'] ?? 'calisma_plani', ['etut', 'sinav', 'kaynak', 'calisma_plani', 'duyuru'], true)
            ? (string)$_POST['rec_type'] : 'calisma_plani';

        if ($studentId <= 0 || $title === '') {
            Helpers::flash('error', Lang::get('js.error_generic'));
            Helpers::redirect('/ogrenci-paneli?student_id=' . $studentId);
        }

        Database::pdo()->prepare(
            'INSERT INTO student_recommendations (student_id, created_by, rec_type, title, description, event_date, is_completed)
             VALUES (:sid, :cb, :rt, :t, :d, :ed, 0)'
        )->execute([
            ':sid' => $studentId,
            ':cb'  => (int)Auth::user()['id'],
            ':rt'  => $recType,
            ':t'   => $title,
            ':d'   => trim((string)($_POST['description'] ?? '')),
            ':ed'  => !empty($_POST['event_date']) ? $_POST['event_date'] : null,
        ]);

        Helpers::flash('success', Lang::get('portal.rec_added'));
        Helpers::redirect('/ogrenci-paneli?student_id=' . $studentId);
    }

    public function toggleRecommendation(array $params): void
    {
        Auth::requirePermission('portal', 'edit', true);
        Auth::requireCsrf(true);
        $id = (int)($params['id'] ?? 0);
        $data = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
        $done = !empty($data['is_completed']) ? 1 : 0;

        $pdo = Database::pdo();
        if (Auth::isStudent()) {
            $stu = Auth::studentRecord();
            $stmt = $pdo->prepare('UPDATE student_recommendations SET is_completed = :d WHERE id = :id AND student_id = :sid');
            $stmt->execute([':d' => $done, ':id' => $id, ':sid' => $stu ? (int)$stu['id'] : 0]);
        } else {
            $stmt = $pdo->prepare('UPDATE student_recommendations SET is_completed = :d WHERE id = :id');
            $stmt->execute([':d' => $done, ':id' => $id]);
        }

        Helpers::json(['ok' => true, 'is_completed' => $done]);
    }

    public function deleteRecommendation(array $params): void
    {
        Auth::requirePermission('portal', 'delete');
        Auth::requireCsrf();
        $id = (int)($params['id'] ?? 0);
        $sid = (int)($_POST['student_id'] ?? 0);
        Database::pdo()->prepare('DELETE FROM student_recommendations WHERE id = :id')->execute([':id' => $id]);
        Helpers::redirect('/ogrenci-paneli' . ($sid ? '?student_id=' . $sid : ''));
    }
}
