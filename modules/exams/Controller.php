<?php
declare(strict_types=1);

namespace Modules\Exams;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Helpers;
use App\Core\Lang;
use App\Core\Uploader;
use App\Core\View;

/**
 * Dersane TYT & AYT Deneme Sınavı Modülü:
 * 1) PDF / Görsel Kitapçık + Yanda Optik Cevap Formu ile Online Sınav Çözme
 * 2) Hızlı Cevap Anahtarı (A-E dizisi) tanımlama (örn. Türkçe: ABDC..., Mat: CC...)
 * 3) Basılı Deneme Sınavı D / Y / Net sonucu girip ÖSYM formatlı karne & sıralama oluşturma
 */
final class Controller
{
    public static function sectionsForType(string $examType): array
    {
        $isEn = Lang::locale() === 'en';
        if (strtoupper($examType) === 'AYT') {
            return [
                'ayt_mat'       => ['label' => $isEn ? 'AYT Mathematics' : 'AYT Matematik', 'std_count' => 40, 'color' => '#2563eb'],
                'ayt_fen'       => ['label' => $isEn ? 'AYT Sciences' : 'AYT Fen Bilimleri', 'std_count' => 40, 'color' => '#059669'],
                'ayt_edeb_sos1' => ['label' => $isEn ? 'Literature & Social 1' : 'Edebiyat - Sosyal 1', 'std_count' => 40, 'color' => '#d97706'],
                'ayt_sos2'      => ['label' => $isEn ? 'Social Sciences 2' : 'Sosyal Bilimler 2', 'std_count' => 40, 'color' => '#7c3aed'],
            ];
        }
        return [
            'turkce'    => ['label' => $isEn ? 'Turkish' : 'Türkçe', 'std_count' => 40, 'color' => '#e11d48'],
            'sosyal'    => ['label' => $isEn ? 'Social Sciences' : 'Sosyal Bilimler', 'std_count' => 20, 'color' => '#d97706'],
            'matematik' => ['label' => $isEn ? 'Basic Mathematics' : 'Temel Matematik', 'std_count' => 40, 'color' => '#2563eb'],
            'fen'       => ['label' => $isEn ? 'Sciences' : 'Fen Bilimleri', 'std_count' => 20, 'color' => '#059669'],
        ];
    }

    public function index(): void
    {
        Auth::requirePermission('exams', 'view');
        $pdo = Database::pdo();

        $typeFilter = strtoupper(trim((string)($_GET['type'] ?? '')));
        $where = '1=1';
        $params = [];
        if (in_array($typeFilter, ['TYT', 'AYT'], true)) {
            $where = 'e.exam_type = :et';
            $params[':et'] = $typeFilter;
        }

        $stmt = $pdo->prepare(
            "SELECT e.*,
                    (SELECT COUNT(*) FROM exam_questions q WHERE q.exam_id = e.id) AS question_count,
                    (SELECT COUNT(*) FROM exam_attempts a WHERE a.exam_id = e.id AND a.status = 'completed') AS attempt_count
             FROM exams e
             WHERE {$where}
             ORDER BY e.is_active DESC, e.id DESC"
        );
        $stmt->execute($params);
        $exams = $stmt->fetchAll();

        $isStudent = Auth::isStudent();
        $studentDisplayName = '';

        if ($isStudent) {
            $stu = Auth::studentRecord();
            $stuId = $stu ? (int)$stu['id'] : 0;
            $u = Auth::user();
            $uId = (int)$u['id'];
            $studentDisplayName = $stu
                ? trim((string)$stu['first_name'] . ' ' . (string)$stu['last_name'])
                : '';
            if ($studentDisplayName === '' && $u) {
                $studentDisplayName = trim((string)$u['first_name'] . ' ' . (string)$u['last_name']);
            }
            $aStmt = $pdo->prepare(
                "SELECT a.*, e.title AS exam_title, e.exam_type, e.slug AS exam_slug
                 FROM exam_attempts a
                 INNER JOIN exams e ON e.id = a.exam_id
                 WHERE a.status = 'completed' AND (a.student_id = :sid OR a.user_id = :uid)
                 ORDER BY a.finished_at DESC LIMIT 20"
            );
            $aStmt->execute([':sid' => $stuId, ':uid' => $uId]);
            $recentAttempts = $aStmt->fetchAll();
            $students = $stu ? [$stu] : [];
        } else {
            $recentAttempts = $pdo->query(
                "SELECT a.*, e.title AS exam_title, e.exam_type, e.slug AS exam_slug
                 FROM exam_attempts a
                 INNER JOIN exams e ON e.id = a.exam_id
                 WHERE a.status = 'completed'
                 ORDER BY a.finished_at DESC LIMIT 20"
            )->fetchAll();
            $students = $pdo->query('SELECT id, first_name, last_name, exam_target FROM students WHERE is_active = 1 ORDER BY first_name ASC')->fetchAll();
        }

        View::render('module:exams/index', [
            'pageTitle'          => Lang::get('exams.title'),
            'activeNav'          => 'exams',
            'exams'              => $exams,
            'recentAttempts'     => $recentAttempts,
            'students'           => $students,
            'isStudent'          => $isStudent,
            'studentDisplayName' => $studentDisplayName,
            'typeFilter'         => $typeFilter,
            'tytSections'        => self::sectionsForType('TYT'),
            'aytSections'        => self::sectionsForType('AYT'),
            'canCreate'          => Auth::can('exams', 'create'),
            'canEdit'            => Auth::can('exams', 'edit'),
            'canDelete'          => Auth::can('exams', 'delete'),
        ]);
    }

    public function storeExam(): void
    {
        Auth::requirePermission('exams', 'create');
        Auth::requireCsrf();

        $title = trim((string)($_POST['title'] ?? ''));
        $examType = in_array(strtoupper((string)($_POST['exam_type'] ?? 'TYT')), ['TYT', 'AYT'], true)
            ? strtoupper((string)$_POST['exam_type']) : 'TYT';
        $aytField = in_array(strtoupper((string)($_POST['ayt_field'] ?? 'GENEL')), ['GENEL', 'SAY', 'EA', 'SOZ'], true)
            ? strtoupper((string)$_POST['ayt_field']) : 'GENEL';
        $duration = max(5, min(300, (int)($_POST['duration_minutes'] ?? ($examType === 'AYT' ? 180 : 165))));

        if ($title === '') {
            Helpers::flash('error', Lang::get('js.error_generic'));
            Helpers::redirect('/sinavlar');
        }

        $bookletPath = '';
        $bookletType = 'none';
        try {
            if (!empty($_FILES['booklet']['name'])) {
                $up = Uploader::uploadExamBooklet($_FILES['booklet']);
                if ($up) {
                    $bookletPath = $up['path'];
                    $bookletType = $up['type'];
                }
            }
        } catch (\RuntimeException $e) {
            Helpers::flash('error', $e->getMessage());
            Helpers::redirect('/sinavlar');
        }

        $slug = Helpers::slugify($examType . '-' . $title) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        Database::pdo()->prepare(
            'INSERT INTO exams (slug, title, exam_type, ayt_field, duration_minutes, penalty_rule, show_solutions, description, booklet_path, booklet_type, is_active, created_by)
             VALUES (:slug, :t, :et, :af, :dur, :pen, :sol, :desc, :bp, :bt, :act, :cb)'
        )->execute([
            ':slug' => $slug,
            ':t'    => $title,
            ':et'   => $examType,
            ':af'   => $examType === 'TYT' ? 'GENEL' : $aytField,
            ':dur'  => $duration,
            ':pen'  => isset($_POST['penalty_rule']) ? 1 : 0,
            ':sol'  => isset($_POST['show_solutions']) ? 1 : 0,
            ':desc' => trim((string)($_POST['description'] ?? '')),
            ':bp'   => $bookletPath,
            ':bt'   => $bookletType,
            ':act'  => isset($_POST['is_active']) ? 1 : 0,
            ':cb'   => (int)Auth::user()['id'],
        ]);

        Helpers::flash('success', Lang::get('exams.created_msg'));
        Helpers::redirect('/sinavlar/' . $slug . '/yonet');
    }

    public function updateExam(array $params): void
    {
        Auth::requirePermission('exams', 'edit');
        Auth::requireCsrf();
        $id = (int)($params['id'] ?? 0);

        $stmt = Database::pdo()->prepare('SELECT * FROM exams WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $exam = $stmt->fetch();
        if (!$exam) {
            Helpers::redirect('/sinavlar');
        }

        $bookletPath = $exam['booklet_path'] ?? '';
        $bookletType = $exam['booklet_type'] ?? 'none';

        if (!empty($_POST['remove_booklet'])) {
            Uploader::deleteOld($bookletPath);
            $bookletPath = '';
            $bookletType = 'none';
        }
        try {
            if (!empty($_FILES['booklet']['name'])) {
                $up = Uploader::uploadExamBooklet($_FILES['booklet']);
                if ($up) {
                    Uploader::deleteOld($bookletPath);
                    $bookletPath = $up['path'];
                    $bookletType = $up['type'];
                }
            }
        } catch (\RuntimeException $e) {
            Helpers::flash('error', $e->getMessage());
            Helpers::redirect('/sinavlar/' . $exam['slug'] . '/yonet');
        }

        $examType = in_array(strtoupper((string)($_POST['exam_type'] ?? $exam['exam_type'])), ['TYT', 'AYT'], true)
            ? strtoupper((string)$_POST['exam_type']) : $exam['exam_type'];
        $aytField = in_array(strtoupper((string)($_POST['ayt_field'] ?? $exam['ayt_field'])), ['GENEL', 'SAY', 'EA', 'SOZ'], true)
            ? strtoupper((string)$_POST['ayt_field']) : $exam['ayt_field'];
        $duration = max(5, min(300, (int)($_POST['duration_minutes'] ?? $exam['duration_minutes'])));

        Database::pdo()->prepare(
            'UPDATE exams
             SET title = :t, exam_type = :et, ayt_field = :af, duration_minutes = :dur,
                 penalty_rule = :pen, show_solutions = :sol, description = :desc,
                 booklet_path = :bp, booklet_type = :bt, is_active = :act
             WHERE id = :id'
        )->execute([
            ':t'    => trim((string)($_POST['title'] ?? $exam['title'])),
            ':et'   => $examType,
            ':af'   => $examType === 'TYT' ? 'GENEL' : $aytField,
            ':dur'  => $duration,
            ':pen'  => isset($_POST['penalty_rule']) ? 1 : 0,
            ':sol'  => isset($_POST['show_solutions']) ? 1 : 0,
            ':desc' => trim((string)($_POST['description'] ?? '')),
            ':bp'   => $bookletPath,
            ':bt'   => $bookletType,
            ':act'  => isset($_POST['is_active']) ? 1 : 0,
            ':id'   => $id,
        ]);

        Helpers::flash('success', Lang::get('common.update'));
        Helpers::redirect('/sinavlar/' . $exam['slug'] . '/yonet');
    }

    public function deleteExam(array $params): void
    {
        Auth::requirePermission('exams', 'delete');
        Auth::requireCsrf();
        $id = (int)($params['id'] ?? 0);
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT booklet_path FROM exams WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if ($row) {
            Uploader::deleteOld($row['booklet_path'] ?? '');
            $pdo->prepare('DELETE FROM exams WHERE id = :id')->execute([':id' => $id]);
        }
        Helpers::flash('success', Lang::get('common.delete'));
        Helpers::redirect('/sinavlar');
    }

    public function manage(array $params): void
    {
        Auth::requirePermission('exams', 'edit');
        $slug = (string)($params['slug'] ?? '');
        $pdo = Database::pdo();

        $stmt = $pdo->prepare('SELECT * FROM exams WHERE slug = :s LIMIT 1');
        $stmt->execute([':s' => $slug]);
        $exam = $stmt->fetch();
        if (!$exam) {
            Helpers::redirect('/sinavlar');
        }

        $sections = self::sectionsForType($exam['exam_type']);
        $qStmt = $pdo->prepare('SELECT * FROM exam_questions WHERE exam_id = :eid ORDER BY question_no ASC, id ASC');
        $qStmt->execute([':eid' => $exam['id']]);
        $questions = $qStmt->fetchAll();

        // Build current Answer Key strings per section (e.g. "ABBCD...")
        $keyStrings = [];
        foreach ($sections as $code => $meta) {
            $keyStrings[$code] = '';
        }
        foreach ($questions as $q) {
            $sc = $q['section_code'];
            if (isset($keyStrings[$sc])) {
                $keyStrings[$sc] .= $q['correct_option'];
            }
        }

        $aStmt = $pdo->prepare(
            "SELECT * FROM exam_attempts WHERE exam_id = :eid AND status = 'completed' ORDER BY estimated_score DESC, total_net DESC LIMIT 40"
        );
        $aStmt->execute([':eid' => $exam['id']]);
        $attempts = $aStmt->fetchAll();

        View::render('module:exams/manage', [
            'pageTitle'  => $exam['title'] . ' — ' . Lang::get('exams.manage_btn'),
            'activeNav'  => 'exams',
            'exam'       => $exam,
            'sections'   => $sections,
            'keyStrings' => $keyStrings,
            'questions'  => $questions,
            'attempts'   => $attempts,
            'canDelete'  => Auth::can('exams', 'delete'),
        ]);
    }

    /**
     * Fast Optical Answer Key Saver:
     * Accepts e.g. keys[turkce]="ABBCD...", keys[matematik]="CCADB..." -> generates clean optical rows 1..N!
     */
    public function saveAnswerKey(array $params): void
    {
        Auth::requirePermission('exams', 'edit');
        Auth::requireCsrf();
        $examId = (int)($params['id'] ?? 0);
        $pdo = Database::pdo();

        $stmt = $pdo->prepare('SELECT * FROM exams WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $examId]);
        $exam = $stmt->fetch();
        if (!$exam) {
            Helpers::redirect('/sinavlar');
        }

        $sections = self::sectionsForType($exam['exam_type']);
        $keysInput = is_array($_POST['keys'] ?? null) ? $_POST['keys'] : [];

        $newRows = [];
        $qNo = 0;
        foreach ($sections as $code => $meta) {
            $raw = strtoupper((string)($keysInput[$code] ?? ''));
            $clean = preg_replace('/[^ABCDE]/', '', $raw) ?? '';
            $len = strlen($clean);
            for ($i = 0; $i < $len; $i++) {
                $qNo++;
                $newRows[] = [
                    'section_code'   => $code,
                    'question_no'    => $qNo,
                    'correct_option' => $clean[$i],
                ];
            }
        }

        if (empty($newRows)) {
            Helpers::flash('error', Lang::get('exams.key_empty_err'));
            Helpers::redirect('/sinavlar/' . $exam['slug'] . '/yonet');
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM exam_questions WHERE exam_id = :eid')->execute([':eid' => $examId]);
            $ins = $pdo->prepare(
                'INSERT INTO exam_questions (exam_id, section_code, question_no, topic, question_text, opt_a, opt_b, opt_c, opt_d, opt_e, correct_option, explanation)
                 VALUES (:eid, :sec, :qno, "", :qt, "A", "B", "C", "D", "E", :cor, "")'
            );
            foreach ($newRows as $r) {
                $ins->execute([
                    ':eid' => $examId,
                    ':sec' => $r['section_code'],
                    ':qno' => $r['question_no'],
                    ':qt'  => 'Soru ' . $r['question_no'],
                    ':cor' => $r['correct_option'],
                ]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            Helpers::flash('error', Lang::get('js.error_generic'));
            Helpers::redirect('/sinavlar/' . $exam['slug'] . '/yonet');
        }

        Helpers::flash('success', Lang::get('exams.key_saved_msg', ['count' => count($newRows)]));
        Helpers::redirect('/sinavlar/' . $exam['slug'] . '/yonet');
    }

    /**
     * Enter Printed / Paper Mock Exam Results (Doğru / Yanlış per TYT/AYT section) -> Generate Scorecard!
     */
    public function storePaperResult(): void
    {
        Auth::requirePermission('exams', 'create');
        Auth::requireCsrf();
        $pdo = Database::pdo();

        $examId = (int)($_POST['exam_id'] ?? 0);
        $studentId = !empty($_POST['student_id']) ? (int)$_POST['student_id'] : null;
        $participantName = trim((string)($_POST['participant_name'] ?? ''));

        $eStmt = $pdo->prepare('SELECT * FROM exams WHERE id = :id LIMIT 1');
        $eStmt->execute([':id' => $examId]);
        $exam = $eStmt->fetch();
        if (!$exam) {
            Helpers::flash('error', Lang::get('js.error_generic'));
            Helpers::redirect('/sinavlar');
        }

        if ($studentId) {
            $sStmt = $pdo->prepare('SELECT first_name, last_name FROM students WHERE id = :id LIMIT 1');
            $sStmt->execute([':id' => $studentId]);
            $stu = $sStmt->fetch();
            if ($stu) {
                $participantName = $stu['first_name'] . ' ' . $stu['last_name'];
            } else {
                $studentId = null;
            }
        }
        if ($participantName === '') {
            Helpers::flash('error', Lang::get('exams.participant_required'));
            Helpers::redirect('/sinavlar');
        }

        $sections = self::sectionsForType($exam['exam_type']);
        $penalty = (int)$exam['penalty_rule'] === 1;
        $correctIn = is_array($_POST['sec_correct'] ?? null) ? $_POST['sec_correct'] : [];
        $wrongIn   = is_array($_POST['sec_wrong'] ?? null) ? $_POST['sec_wrong'] : [];

        $sectionSummary = [];
        $totalCorrect = 0;
        $totalWrong = 0;
        $totalBlank = 0;
        $totalCapacity = 0;

        foreach ($sections as $code => $meta) {
            $maxQ = (int)$meta['std_count'];
            $c = max(0, min($maxQ, (int)($correctIn[$code] ?? 0)));
            $w = max(0, min($maxQ - $c, (int)($wrongIn[$code] ?? 0)));
            $b = max(0, $maxQ - $c - $w);
            $net = round($c - ($penalty ? ($w / 4.0) : 0.0), 2);

            $sectionSummary[$code] = [
                'correct' => $c,
                'wrong'   => $w,
                'blank'   => $b,
                'net'     => $net,
            ];
            $totalCorrect += $c;
            $totalWrong   += $w;
            $totalBlank   += $b;
            $totalCapacity += $maxQ;
        }

        $totalNet = round($totalCorrect - ($penalty ? ($totalWrong / 4.0) : 0.0), 2);
        $estimatedScore = round(max(100.0, min(500.0, 100.0 + ($totalNet / max(1, $totalCapacity)) * 400.0)), 2);

        $user = Auth::user();
        $pdo->prepare(
            "INSERT INTO exam_attempts (exam_id, student_id, user_id, participant_name, started_at, finished_at, status, source, correct_count, wrong_count, blank_count, total_net, estimated_score, section_summary_json)
             VALUES (:eid, :sid, :uid, :pname, NOW(), NOW(), 'completed', 'paper', :cc, :wc, :bc, :tn, :sc, :sj)"
        )->execute([
            ':eid'   => $examId,
            ':sid'   => $studentId,
            ':uid'   => $user ? (int)$user['id'] : null,
            ':pname' => $participantName,
            ':cc'    => $totalCorrect,
            ':wc'    => $totalWrong,
            ':bc'    => $totalBlank,
            ':tn'    => $totalNet,
            ':sc'    => $estimatedScore,
            ':sj'    => json_encode($sectionSummary, JSON_UNESCAPED_UNICODE),
        ]);

        $attemptId = (int)$pdo->lastInsertId();
        Helpers::flash('success', Lang::get('exams.paper_saved_msg'));
        Helpers::redirect('/sinavlar/sonuc/' . $attemptId);
    }

    public function startAttempt(array $params): void
    {
        Auth::requirePermission('exams', 'view');
        Auth::requireCsrf();
        $slug = (string)($params['slug'] ?? '');
        $pdo = Database::pdo();

        $stmt = $pdo->prepare('SELECT * FROM exams WHERE slug = :s AND is_active = 1 LIMIT 1');
        $stmt->execute([':s' => $slug]);
        $exam = $stmt->fetch();
        if (!$exam) {
            Helpers::flash('error', Lang::get('js.error_generic'));
            Helpers::redirect('/sinavlar');
        }

        $qCount = (int)$pdo->query("SELECT COUNT(*) FROM exam_questions WHERE exam_id = " . (int)$exam['id'])->fetchColumn();
        if ($qCount <= 0) {
            Helpers::flash('error', Lang::get('exams.no_questions'));
            Helpers::redirect('/sinavlar');
        }

        $user = Auth::user();
        if (Auth::isStudent()) {
            $stu = Auth::studentRecord();
            $studentId = $stu ? (int)$stu['id'] : null;
            $participantName = $stu
                ? trim((string)$stu['first_name'] . ' ' . (string)$stu['last_name'])
                : '';
            if ($participantName === '' && $user) {
                $participantName = trim((string)$user['first_name'] . ' ' . (string)$user['last_name']);
            }
        } else {
            $studentId = !empty($_POST['student_id']) ? (int)$_POST['student_id'] : null;
            $participantName = trim((string)($_POST['participant_name'] ?? ''));

            if ($studentId) {
                $st = $pdo->prepare('SELECT first_name, last_name FROM students WHERE id = :id LIMIT 1');
                $st->execute([':id' => $studentId]);
                $stu = $st->fetch();
                if ($stu) {
                    $participantName = $stu['first_name'] . ' ' . $stu['last_name'];
                } else {
                    $studentId = null;
                }
            }
            if ($participantName === '' && $user) {
                $participantName = $user['first_name'] . ' ' . $user['last_name'];
            }
        }

        $pdo->prepare(
            "INSERT INTO exam_attempts (exam_id, student_id, user_id, participant_name, started_at, status, source)
             VALUES (:eid, :sid, :uid, :pname, NOW(), 'in_progress', 'online')"
        )->execute([
            ':eid'   => (int)$exam['id'],
            ':sid'   => $studentId,
            ':uid'   => $user ? (int)$user['id'] : null,
            ':pname' => $participantName,
        ]);

        Helpers::redirect('/sinavlar/oturum/' . (int)$pdo->lastInsertId());
    }

    public function take(array $params): void
    {
        Auth::requirePermission('exams', 'view');
        $attemptId = (int)($params['id'] ?? 0);
        $pdo = Database::pdo();

        $stmt = $pdo->prepare(
            'SELECT a.*, e.title AS exam_title, e.slug AS exam_slug, e.exam_type, e.ayt_field,
                    e.duration_minutes, e.penalty_rule, e.booklet_path, e.booklet_type
             FROM exam_attempts a
             INNER JOIN exams e ON e.id = a.exam_id
             WHERE a.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $attemptId]);
        $attempt = $stmt->fetch();
        if (!$attempt) {
            Helpers::redirect('/sinavlar');
        }
        if ($attempt['status'] === 'completed') {
            Helpers::redirect('/sinavlar/sonuc/' . $attemptId);
        }

        $sections = self::sectionsForType($attempt['exam_type']);
        $sectionOrder = array_keys($sections);

        $qStmt = $pdo->prepare('SELECT * FROM exam_questions WHERE exam_id = :eid ORDER BY question_no ASC, id ASC');
        $qStmt->execute([':eid' => (int)$attempt['exam_id']]);
        $allQuestions = $qStmt->fetchAll();

        usort($allQuestions, static function (array $a, array $b) use ($sectionOrder): int {
            $ia = array_search($a['section_code'], $sectionOrder, true);
            $ib = array_search($b['section_code'], $sectionOrder, true);
            $ia = $ia === false ? 99 : $ia;
            $ib = $ib === false ? 99 : $ib;
            return $ia !== $ib ? ($ia <=> $ib) : ((int)$a['question_no'] <=> (int)$b['question_no']);
        });

        $ansStmt = $pdo->prepare('SELECT question_id, selected_option, is_flagged FROM exam_answers WHERE attempt_id = :aid');
        $ansStmt->execute([':aid' => $attemptId]);
        $answersMap = [];
        foreach ($ansStmt->fetchAll() as $row) {
            $answersMap[(int)$row['question_id']] = $row;
        }

        $elapsed = max(0, time() - strtotime($attempt['started_at']));
        $remainingSec = max(0, (int)$attempt['duration_minutes'] * 60 - $elapsed);

        View::render('module:exams/take', [
            'pageTitle'     => $attempt['exam_title'],
            'activeNav'     => 'exams',
            'examFocusMode' => true,
            'attempt'       => $attempt,
            'sections'      => $sections,
            'questions'     => $allQuestions,
            'answersMap'    => $answersMap,
            'remainingSec'  => $remainingSec,
        ]);
    }

    public function saveAnswer(array $params): void
    {
        Auth::requirePermission('exams', 'view', true);
        Auth::requireCsrf(true);
        $attemptId = (int)($params['id'] ?? 0);
        $data = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;

        $questionId = (int)($data['question_id'] ?? 0);
        $opt = isset($data['selected_option']) && $data['selected_option'] !== '' && $data['selected_option'] !== null
            ? strtoupper((string)$data['selected_option']) : null;
        if ($opt !== null && !in_array($opt, ['A', 'B', 'C', 'D', 'E'], true)) {
            $opt = null;
        }

        $pdo = Database::pdo();
        $chk = $pdo->prepare('SELECT status FROM exam_attempts WHERE id = :id LIMIT 1');
        $chk->execute([':id' => $attemptId]);
        $row = $chk->fetch();
        if (!$row) {
            Helpers::json(['ok' => false, 'message' => Lang::get('js.error_generic')], 404);
        }
        if ($row['status'] === 'completed') {
            Helpers::json(['ok' => false, 'message' => Lang::get('exams.already_finished')], 409);
        }

        $pdo->prepare(
            'INSERT INTO exam_answers (attempt_id, question_id, selected_option, is_flagged)
             VALUES (:aid, :qid, :opt, 0)
             ON DUPLICATE KEY UPDATE selected_option = VALUES(selected_option)'
        )->execute([':aid' => $attemptId, ':qid' => $questionId, ':opt' => $opt]);

        Helpers::json(['ok' => true, 'question_id' => $questionId, 'selected_option' => $opt]);
    }

    public function finishAttempt(array $params): void
    {
        Auth::requirePermission('exams', 'view');
        Auth::requireCsrf();
        $attemptId = (int)($params['id'] ?? 0);
        $pdo = Database::pdo();

        $stmt = $pdo->prepare(
            'SELECT a.*, e.exam_type, e.penalty_rule
             FROM exam_attempts a
             INNER JOIN exams e ON e.id = a.exam_id
             WHERE a.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $attemptId]);
        $attempt = $stmt->fetch();
        if (!$attempt) {
            Helpers::redirect('/sinavlar');
        }
        if ($attempt['status'] === 'completed') {
            Helpers::redirect('/sinavlar/sonuc/' . $attemptId);
        }

        $qStmt = $pdo->prepare('SELECT id, section_code, correct_option FROM exam_questions WHERE exam_id = :eid');
        $qStmt->execute([':eid' => (int)$attempt['exam_id']]);
        $questions = $qStmt->fetchAll();

        $ansStmt = $pdo->prepare('SELECT question_id, selected_option FROM exam_answers WHERE attempt_id = :aid');
        $ansStmt->execute([':aid' => $attemptId]);
        $answers = [];
        foreach ($ansStmt->fetchAll() as $r) {
            $answers[(int)$r['question_id']] = $r['selected_option'];
        }

        $penalty = (int)$attempt['penalty_rule'] === 1;
        $totalCorrect = 0;
        $totalWrong = 0;
        $totalBlank = 0;
        $sectionStats = [];

        foreach ($questions as $q) {
            $sec = $q['section_code'];
            if (!isset($sectionStats[$sec])) {
                $sectionStats[$sec] = ['correct' => 0, 'wrong' => 0, 'blank' => 0, 'net' => 0.0];
            }
            $sel = $answers[(int)$q['id']] ?? null;
            if ($sel === null || $sel === '') {
                $totalBlank++;
                $sectionStats[$sec]['blank']++;
            } elseif ($sel === $q['correct_option']) {
                $totalCorrect++;
                $sectionStats[$sec]['correct']++;
            } else {
                $totalWrong++;
                $sectionStats[$sec]['wrong']++;
            }
        }

        foreach ($sectionStats as $sec => &$st) {
            $st['net'] = round($st['correct'] - ($penalty ? ($st['wrong'] / 4.0) : 0.0), 2);
        }
        unset($st);

        $totalNet = round($totalCorrect - ($penalty ? ($totalWrong / 4.0) : 0.0), 2);
        $maxQ = max(1, count($questions));
        $estimatedScore = round(max(100.0, min(500.0, 100.0 + ($totalNet / $maxQ) * 400.0)), 2);

        $pdo->prepare(
            "UPDATE exam_attempts
             SET finished_at = NOW(), status = 'completed',
                 correct_count = :cc, wrong_count = :wc, blank_count = :bc,
                 total_net = :tn, estimated_score = :sc, section_summary_json = :sj
             WHERE id = :id"
        )->execute([
            ':cc' => $totalCorrect,
            ':wc' => $totalWrong,
            ':bc' => $totalBlank,
            ':tn' => $totalNet,
            ':sc' => $estimatedScore,
            ':sj' => json_encode($sectionStats, JSON_UNESCAPED_UNICODE),
            ':id' => $attemptId,
        ]);

        Helpers::redirect('/sinavlar/sonuc/' . $attemptId);
    }

    public function result(array $params): void
    {
        Auth::requirePermission('exams', 'view');
        $attemptId = (int)($params['id'] ?? 0);
        $pdo = Database::pdo();

        $stmt = $pdo->prepare(
            'SELECT a.*, e.title AS exam_title, e.slug AS exam_slug, e.exam_type, e.ayt_field,
                    e.penalty_rule, e.show_solutions, e.booklet_path, e.booklet_type
             FROM exam_attempts a
             INNER JOIN exams e ON e.id = a.exam_id
             WHERE a.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $attemptId]);
        $attempt = $stmt->fetch();
        if (!$attempt) {
            Helpers::redirect('/sinavlar');
        }
        if ($attempt['status'] !== 'completed') {
            Helpers::redirect('/sinavlar/oturum/' . $attemptId);
        }

        $sections = self::sectionsForType($attempt['exam_type']);
        $sectionSummary = json_decode((string)($attempt['section_summary_json'] ?? '{}'), true) ?: [];

        $questions = [];
        $answersMap = [];
        if (($attempt['source'] ?? 'online') === 'online') {
            $qStmt = $pdo->prepare('SELECT * FROM exam_questions WHERE exam_id = :eid ORDER BY question_no ASC, id ASC');
            $qStmt->execute([':eid' => (int)$attempt['exam_id']]);
            $questions = $qStmt->fetchAll();

            $ansStmt = $pdo->prepare('SELECT question_id, selected_option FROM exam_answers WHERE attempt_id = :aid');
            $ansStmt->execute([':aid' => $attemptId]);
            foreach ($ansStmt->fetchAll() as $r) {
                $answersMap[(int)$r['question_id']] = $r['selected_option'];
            }
        }

        // Compute AYT Field Sub-scores (SAY / EA / SÖZ)
        $aytScores = [];
        if ($attempt['exam_type'] === 'AYT') {
            $matNet = (float)($sectionSummary['ayt_mat']['net'] ?? 0);
            $fenNet = (float)($sectionSummary['ayt_fen']['net'] ?? 0);
            $ed1Net = (float)($sectionSummary['ayt_edeb_sos1']['net'] ?? 0);
            $so2Net = (float)($sectionSummary['ayt_sos2']['net'] ?? 0);

            $matCnt = max(1, (int)(($sectionSummary['ayt_mat']['correct'] ?? 0) + ($sectionSummary['ayt_mat']['wrong'] ?? 0) + ($sectionSummary['ayt_mat']['blank'] ?? 0)));
            $fenCnt = max(1, (int)(($sectionSummary['ayt_fen']['correct'] ?? 0) + ($sectionSummary['ayt_fen']['wrong'] ?? 0) + ($sectionSummary['ayt_fen']['blank'] ?? 0)));
            $ed1Cnt = max(1, (int)(($sectionSummary['ayt_edeb_sos1']['correct'] ?? 0) + ($sectionSummary['ayt_edeb_sos1']['wrong'] ?? 0) + ($sectionSummary['ayt_edeb_sos1']['blank'] ?? 0)));
            $so2Cnt = max(1, (int)(($sectionSummary['ayt_sos2']['correct'] ?? 0) + ($sectionSummary['ayt_sos2']['wrong'] ?? 0) + ($sectionSummary['ayt_sos2']['blank'] ?? 0)));

            $aytScores = [
                'SAY' => round(max(100.0, min(500.0, 100.0 + (($matNet + $fenNet) / ($matCnt + $fenCnt)) * 400.0)), 2),
                'EA'  => round(max(100.0, min(500.0, 100.0 + (($matNet + $ed1Net) / ($matCnt + $ed1Cnt)) * 400.0)), 2),
                'SOZ' => round(max(100.0, min(500.0, 100.0 + (($ed1Net + $so2Net) / ($ed1Cnt + $so2Cnt)) * 400.0)), 2),
            ];
        }

        // Institution ranking for this exam
        $rankStmt = $pdo->prepare(
            "SELECT COUNT(*) + 1 FROM exam_attempts
             WHERE exam_id = :eid AND status = 'completed' AND estimated_score > :sc"
        );
        $rankStmt->execute([':eid' => (int)$attempt['exam_id'], ':sc' => (float)$attempt['estimated_score']]);
        $rank = (int)$rankStmt->fetchColumn();
        $totalParticipants = (int)$pdo->query("SELECT COUNT(*) FROM exam_attempts WHERE exam_id = " . (int)$attempt['exam_id'] . " AND status = 'completed'")->fetchColumn();

        View::render('module:exams/result', [
            'pageTitle'         => $attempt['exam_title'] . ' — ' . Lang::get('exams.scorecard'),
            'activeNav'         => 'exams',
            'attempt'           => $attempt,
            'sections'          => $sections,
            'sectionSummary'    => $sectionSummary,
            'aytScores'         => $aytScores,
            'questions'         => $questions,
            'answersMap'        => $answersMap,
            'rank'              => $rank,
            'totalParticipants' => $totalParticipants,
        ]);
    }
}
