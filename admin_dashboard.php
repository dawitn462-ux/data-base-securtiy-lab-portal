<?php
require 'functions.php';
require_login();
require_permission($pdo, 'admin.dashboard.view');
require_abac($pdo, 'admin.dashboard.view', 'admin_dashboard', '', 1);

function count_rows(PDO $p, string $s): int {
    return (int)$p->query($s)->fetchColumn();
}

$stats = [
    'Accounts' => count_rows($pdo, 'SELECT COUNT(*) FROM users'),
    'Students' => count_rows($pdo, "SELECT COUNT(*) FROM users WHERE role='student'"),
    'Lecturers' => count_rows($pdo, "SELECT COUNT(*) FROM users WHERE role='lecturer'"),
    'Lab completions' => count_rows($pdo, 'SELECT COUNT(*) FROM lab_completions'),
    'Denied actions' => count_rows($pdo, "SELECT COUNT(*) FROM audit_logs WHERE decision='denied'"),
    'Open support' => count_rows($pdo, "SELECT COUNT(*) FROM support_requests WHERE status IN ('open','in_progress')")
];

$users = $pdo->query('SELECT full_name, email, role, account_status FROM users ORDER BY user_id DESC LIMIT 10')->fetchAll();
$logs = $pdo->query('SELECT a.created_at, a.action_name, a.decision, a.resource_type, u.full_name FROM audit_logs a LEFT JOIN users u ON u.user_id=a.user_id ORDER BY a.log_id DESC LIMIT 12')->fetchAll();

page_start('Administrator Command Center');
nav(); ?>
<main class="content-page">
    <p class="eyebrow">ADMINISTRATION • SYSTEM OVERVIEW</p>
    <h1>Administrator <span class="gold">Command Center.</span></h1>
    <p class="lead">System-wide account, RBAC + ABAC governance, learning, support, and security oversight.</p>
    <?php render_access_context($pdo); ?>
    <?php render_admin_subnav($pdo, 'overview'); ?>

    <div class="dashboard-grid">
        <?php foreach ($stats as $label => $value): ?>
            <article class="dash-card">
                <span class="dash-icon">◇</span>
                <h3><?= e($label) ?></h3>
                <p class="metric-value"><?= $value ?></p>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="panel">
        <h2>Access governance</h2>
        <p class="muted">Assign user roles, account statuses, department attributes, clearance levels, RBAC role permissions, and ABAC policy rules.</p>
        <div class="actions">
            <a class="btn gold-btn" href="admin_users.php">Manage users &amp; attributes →</a>
            <a class="btn outline-btn" href="admin_policies.php">RBAC &amp; ABAC policies →</a>
            <a class="btn outline-btn" href="admin_support.php">Support queue (<?= $stats['Open support'] ?>) →</a>
        </div>
    </div>

    <div class="panel">
        <h2>Recent accounts</h2>
        <div class="table-wrap">
            <table class="access-table">
                <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= e($u['full_name']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td><span class="badge badge-gold"><?= e($u['role']) ?></span></td>
                        <td><span class="badge <?= $u['account_status'] === 'active' ? 'badge-allow' : 'badge-deny' ?>"><?= e($u['account_status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <h2>Recent security activity</h2>
        <div class="table-wrap">
            <table class="access-table">
                <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Resource</th><th>Decision</th></tr></thead>
                <tbody>
                <?php foreach ($logs as $r): ?>
                    <tr>
                        <td><?= e($r['created_at']) ?></td>
                        <td><?= e($r['full_name'] ?? 'Unknown') ?></td>
                        <td><?= e($r['action_name']) ?></td>
                        <td><?= e($r['resource_type'] ?? '-') ?></td>
                        <td><span class="badge <?= $r['decision'] === 'allowed' ? 'badge-allow' : 'badge-deny' ?>"><?= e($r['decision']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="actions">
            <a class="btn outline-btn" href="analyst_dashboard.php">Open Security Audit Console →</a>
        </div>
    </div>
</main>
<?php page_end(); ?>
