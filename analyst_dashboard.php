<?php
require 'functions.php';
require_login();
require_permission($pdo, 'security.logs.view');

$a = $pdo->prepare('SELECT clearance_level FROM user_attributes WHERE user_id=?');
$a->execute([current_user_id()]);
$clear = (int)$a->fetchColumn();

if ($clear < 2) {
    audit_decision($pdo, 'security.logs.view', 'security_audit_logs', null, false, 'ABAC blocked analyst console: clearance < 2');
    page_start('Analyst Access');
    nav(); ?>
    <main class="content-page narrow">
        <?php render_access_context($pdo); ?>
        <div class="error-card">
            <p class="error-code">ABAC ENFORCEMENT • ACCESS PENDING</p>
            <h1>Analyst access <span class="gold">pending.</span></h1>
            <p class="lead">Security Analyst access requires clearance level 2 or higher. Ask an administrator to update your attribute.</p>
            <div class="alert">Attribute-Based Access Control (ABAC) requires Clearance Level 2+.</div>
            <div class="actions"><a class="btn gold-btn" href="labs.php">Open Lab Room</a></div>
        </div>
    </main>
    <?php
    page_end();
    exit;
}

require_abac($pdo, 'security.logs.view', 'security_audit_logs', '', 2);

$total = (int)$pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
$denied = (int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE decision='denied'")->fetchColumn();
$day = (int)$pdo->query('SELECT COUNT(*) FROM audit_logs WHERE created_at>=NOW()-INTERVAL 1 DAY')->fetchColumn();
$rows = $pdo->query('SELECT a.*, u.full_name FROM audit_logs a LEFT JOIN users u ON u.user_id=a.user_id ORDER BY a.log_id DESC LIMIT 100')->fetchAll();

page_start('Security Analyst Console');
nav(); ?>
<main class="content-page">
    <p class="eyebrow">SECURITY OPERATIONS • READ ONLY</p>
    <h1>Analyst <span class="gold">Console.</span></h1>
    <p class="lead">Investigate recorded RBAC and ABAC access decisions. Analysts cannot edit grades, change roles, or view passwords.</p>
    <?php render_access_context($pdo); ?>
    <?php if (has_permission($pdo, 'admin.dashboard.view')) { render_admin_subnav($pdo, 'audit'); } ?>

    <div class="dashboard-grid">
        <?php foreach (['Total events' => $total, 'Denied actions' => $denied, 'Events last 24 hours' => $day] as $k => $v): ?>
            <article class="dash-card"><h3><?= e($k) ?></h3><p class="metric-value"><?= $v ?></p></article>
        <?php endforeach; ?>
    </div>

    <div class="panel">
        <h2>Security audit events</h2>
        <div class="table-wrap">
            <table class="access-table">
                <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Resource</th><th>Decision</th><th>Reason</th><th>IP</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= e($r['created_at']) ?></td>
                        <td><?= e($r['full_name'] ?? 'Unknown') ?></td>
                        <td><?= e($r['action_name']) ?></td>
                        <td><?= e($r['resource_type'] ?? '-') ?></td>
                        <td><span class="badge <?= $r['decision'] === 'allowed' ? 'badge-allow' : 'badge-deny' ?>"><?= e($r['decision']) ?></span></td>
                        <td><?= e($r['reason'] ?? '') ?></td>
                        <td><?= e($r['ip_address'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                    <tr><td colspan="7">No events yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<?php page_end(); ?>
