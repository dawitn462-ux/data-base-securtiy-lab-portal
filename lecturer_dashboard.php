<?php
require 'functions.php';
require_login();
require_permission($pdo, 'grades.manage');

$a = $pdo->prepare('SELECT department, clearance_level FROM user_attributes WHERE user_id=?');
$a->execute([current_user_id()]);
$attr = $a->fetch() ?: ['department' => 'Unassigned', 'clearance_level' => 1];

if ((int)$attr['clearance_level'] < 2 || strcasecmp((string)$attr['department'], 'Unassigned') === 0) {
    audit_decision($pdo, 'grades.manage', 'student_gradebook', null, false, 'ABAC blocked lecturer gradebook: department unassigned or clearance < 2');
    page_start('Lecturer Access');
    nav(); ?>
    <main class="content-page narrow">
        <?php render_access_context($pdo); ?>
        <div class="error-card">
            <p class="error-code">ABAC ENFORCEMENT • ACCESS PENDING</p>
            <h1>Gradebook <span class="gold">access pending.</span></h1>
            <p class="lead">Ask an administrator to assign a real department and clearance level 2 or higher.</p>
            <div class="alert">Attribute-Based Access Control (ABAC) requires an assigned department and Clearance Level 2+.</div>
            <div class="actions"><a class="btn gold-btn" href="labs.php">Open Lab Room</a></div>
        </div>
    </main>
    <?php
    page_end();
    exit;
}

require_abac($pdo, 'grades.manage', 'student_gradebook', (string)$attr['department'], 2);

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $sid = (int)($_POST['student_id'] ?? 0);
    $gid = (int)($_POST['grade_id'] ?? 0);
    $code = strtoupper(trim($_POST['course_code'] ?? ''));
    $course = trim($_POST['course_name'] ?? '');
    $score = filter_var($_POST['score'] ?? null, FILTER_VALIDATE_FLOAT);
    $feedback = trim($_POST['feedback'] ?? '');

    $check = $pdo->prepare("SELECT u.user_id FROM users u JOIN user_attributes a ON a.user_id=u.user_id WHERE u.user_id=? AND u.role='student' AND a.department=?");
    $check->execute([$sid, $attr['department']]);
    if (!$check->fetch() || !preg_match('/^[A-Z0-9_-]{2,20}$/', $code) || $course === '' || $score === false || $score < 0 || $score > 100) {
        $error = 'Invalid grade or student outside your assigned department.';
        audit_decision($pdo, 'grades.manage', 'student_grade', (string)$sid, false, 'ABAC department boundary or validation check failed');
    } elseif ($gid > 0) {
        $own = $pdo->prepare("SELECT g.grade_id FROM grades g JOIN user_attributes a ON a.user_id=g.user_id WHERE g.grade_id=? AND g.user_id=? AND g.grade_type='academic' AND a.department=?");
        $own->execute([$gid, $sid, $attr['department']]);
        if (!$own->fetch()) {
            $error = 'You cannot edit this grade.';
            audit_decision($pdo, 'grades.manage', 'student_grade', (string)$gid, false, 'Grade outside assigned department or non-academic');
        } else {
            $pdo->prepare('UPDATE grades SET course_code=?, course_name=?, score=?, feedback=?, entered_by=? WHERE grade_id=?')
                ->execute([$code, $course, $score, $feedback, current_user_id(), $gid]);
            $success = 'Academic grade updated.';
        }
    } else {
        $pdo->prepare("INSERT INTO grades(user_id, course_code, course_name, score, feedback, grade_type, entered_by) VALUES(?, ?, ?, ?, ?, 'academic', ?)")
            ->execute([$sid, $code, $course, $score, $feedback, current_user_id()]);
        $success = 'Academic grade added.';
    }
    if ($success) {
        audit_decision($pdo, 'grades.manage', 'student_grade', (string)$sid, true, 'Lecturer saved grade in assigned department');
    }
}

$s = $pdo->prepare("SELECT u.user_id, u.full_name, u.email FROM users u JOIN user_attributes a ON a.user_id=u.user_id WHERE u.role='student' AND a.department=? ORDER BY u.full_name");
$s->execute([$attr['department']]);
$students = $s->fetchAll();

$g = $pdo->prepare("SELECT g.*, u.full_name FROM grades g JOIN users u ON u.user_id=g.user_id JOIN user_attributes a ON a.user_id=u.user_id WHERE u.role='student' AND a.department=? ORDER BY u.full_name, g.course_code");
$g->execute([$attr['department']]);
$grades = $g->fetchAll();

page_start('Lecturer Gradebook');
nav(); ?>
<main class="content-page">
    <p class="eyebrow">ACADEMIC MANAGEMENT • LECTURER</p>
    <h1>Lecturer <span class="gold">Gradebook.</span></h1>
    <p class="lead">Department: <?= e($attr['department']) ?> · Clearance <?= (int)$attr['clearance_level'] ?>. Only students in this department are visible.</p>
    <?php render_access_context($pdo); ?>

    <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="success"><?= e($success) ?></div><?php endif; ?>

    <div class="panel">
        <h2>Add or edit an academic grade</h2>
        <form method="post" class="form">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <label>Student
                <select name="student_id" required>
                    <?php foreach ($students as $st): ?>
                        <option value="<?= $st['user_id'] ?>"><?= e($st['full_name']) ?> — <?= e($st['email']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Grade ID (0 means new)<input type="number" name="grade_id" min="0" value="0"></label>
            <label>Course code<input name="course_code" required placeholder="SEC101"></label>
            <label>Course name<input name="course_name" required placeholder="Introduction to Cybersecurity"></label>
            <label>Score (0–100)<input type="number" name="score" min="0" max="100" step=".01" required></label>
            <label>Feedback<textarea name="feedback" rows="3"></textarea></label>
            <button class="btn gold-btn">Save grade</button>
        </form>
    </div>

    <div class="panel">
        <h2>Student grade records</h2>
        <div class="table-wrap">
            <table class="access-table">
                <thead><tr><th>Student</th><th>Course</th><th>Score</th><th>Type</th><th>Feedback</th><th>Grade ID</th></tr></thead>
                <tbody>
                <?php foreach ($grades as $r): ?>
                    <tr>
                        <td><?= e($r['full_name']) ?></td>
                        <td><?= e($r['course_code']) ?> — <?= e($r['course_name']) ?></td>
                        <td><?= number_format((float)$r['score'], 2) ?>%</td>
                        <td><span class="badge badge-gold"><?= e($r['grade_type']) ?></span></td>
                        <td><?= e($r['feedback'] ?? '') ?></td>
                        <td><?= $r['grade_id'] ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$grades): ?>
                    <tr><td colspan="6">No grades found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<?php page_end(); ?>
