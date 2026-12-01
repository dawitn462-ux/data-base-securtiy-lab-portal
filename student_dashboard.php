<?php
require 'functions.php';
require_login();
require_permission($pdo, 'grades.view_own');
require_abac($pdo, 'grades.view_own', 'own_student_records', '', 1, current_user_id(), true);

$p = $pdo->prepare('SELECT u.full_name, u.email, a.department FROM users u LEFT JOIN user_attributes a ON a.user_id=u.user_id WHERE u.user_id=?');
$p->execute([current_user_id()]);
$me = $p->fetch();

$g = $pdo->prepare('SELECT course_code, course_name, score, feedback, grade_type FROM grades WHERE user_id=? ORDER BY created_at DESC');
$g->execute([current_user_id()]);
$grades = $g->fetchAll();

$c = $pdo->prepare('SELECT lab_key, completed_at FROM lab_completions WHERE user_id=? ORDER BY completed_at DESC');
$c->execute([current_user_id()]);
$labs = $c->fetchAll();

$avg = $grades ? array_sum(array_map(fn($x) => (float)$x['score'], $grades)) / count($grades) : 0;

page_start('Student Portal');
nav(); ?>
<main class="content-page">
    <p class="eyebrow">STUDENT SERVICES • PRIVATE RECORD</p>
    <h1>Student <span class="gold">Portal.</span></h1>
    <p class="lead">Welcome, <?= e($me['full_name']) ?>. Owner-only ABAC rules scope this portal strictly to your own records.</p>
    <?php render_access_context($pdo); ?>

    <div class="dashboard-grid">
        <article class="dash-card"><h3>My department</h3><p class="metric-value"><?= e($me['department'] ?? 'Unassigned') ?></p></article>
        <article class="dash-card"><h3>Labs completed</h3><p class="metric-value"><?= count($labs) ?> / 3</p></article>
        <article class="dash-card"><h3>Grade average</h3><p class="metric-value"><?= $grades ? number_format($avg, 1) . '%' : '—' ?></p></article>
    </div>

    <div class="panel">
        <h2>My grades</h2>
        <div class="table-wrap">
            <table class="access-table">
                <thead><tr><th>Course / Lab</th><th>Score</th><th>Type</th><th>Feedback</th></tr></thead>
                <tbody>
                <?php foreach ($grades as $r): ?>
                    <tr>
                        <td><?= e($r['course_code']) ?> — <?= e($r['course_name']) ?></td>
                        <td><strong><?= number_format((float)$r['score'], 2) ?>%</strong></td>
                        <td><span class="badge badge-gold"><?= e($r['grade_type']) ?></span></td>
                        <td><?= e($r['feedback'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$grades): ?>
                    <tr><td colspan="4">No grades published yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <h2>My completed labs</h2>
        <ul class="principles">
            <?php foreach ($labs as $l): ?>
                <li><?= e(strtoupper($l['lab_key'])) ?> — <?= e($l['completed_at']) ?></li>
            <?php endforeach; ?>
            <?php if (!$labs): ?>
                <li>No labs completed yet.</li>
            <?php endif; ?>
        </ul>
        <a class="btn gold-btn" href="labs.php">Enter Lab Room →</a>
    </div>

    <div class="panel">
        <h2>My profile</h2>
        <p><?= e($me['email']) ?></p>
    </div>
</main>
<?php page_end(); ?>
