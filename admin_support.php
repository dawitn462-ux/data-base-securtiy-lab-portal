<?php
require 'functions.php';
require_login();
require_permission($pdo, 'support.manage');
require_abac($pdo, 'support.manage', 'support_requests', '', 1);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $reqId = (int)($_POST['request_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $validStatuses = ['open', 'in_progress', 'closed'];
    if ($reqId < 1 || !in_array($status, $validStatuses, true)) {
        $error = 'Invalid support request update.';
    } else {
        $stmt = $pdo->prepare('UPDATE support_requests SET status = ? WHERE request_id = ?');
        $stmt->execute([$status, $reqId]);
        $success = 'Support request #' . $reqId . ' updated to ' . $status . '.';
        audit_decision($pdo, 'support.manage', 'support_requests', (string)$reqId, true, 'Updated support status to ' . $status);
    }
}

$requests = $pdo->query('SELECT * FROM support_requests ORDER BY request_id DESC LIMIT 100')->fetchAll();

page_start('Support Queue');
nav(); ?>
<main class="content-page">
    <p class="eyebrow">SUPPORT OPERATIONS • RBAC + ABAC PROTECTED</p>
    <h1>Support <span class="gold">Queue.</span></h1>
    <p class="lead">Review incoming campus support tickets. Protected by the <code>support.manage</code> permission and ABAC policies.</p>
    <?php render_access_context($pdo); ?>
    <?php render_admin_subnav($pdo, 'support'); ?>

    <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="success"><?= e($success) ?></div><?php endif; ?>

    <div class="panel table-wrap">
        <table class="access-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Sender</th>
                    <th>Message</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Update</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($requests as $req): ?>
                <tr>
                    <td>#<?= (int)$req['request_id'] ?></td>
                    <td><?= e($req['name']) ?><br><small><?= e($req['email']) ?></small></td>
                    <td><?= e($req['message']) ?></td>
                    <td>
                        <span class="badge <?= $req['status'] === 'closed' ? 'badge-allow' : ($req['status'] === 'in_progress' ? 'badge-gold' : 'badge-muted') ?>">
                            <?= e($req['status']) ?>
                        </span>
                    </td>
                    <td><?= e($req['created_at']) ?></td>
                    <td>
                        <form method="post" class="inline-actions">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="request_id" value="<?= (int)$req['request_id'] ?>">
                            <select name="status" aria-label="Status">
                                <option value="open" <?= $req['status']==='open'?'selected':'' ?>>Open</option>
                                <option value="in_progress" <?= $req['status']==='in_progress'?'selected':'' ?>>In progress</option>
                                <option value="closed" <?= $req['status']==='closed'?'selected':'' ?>>Closed</option>
                            </select>
                            <button class="btn gold-btn btn-sm" type="submit">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$requests): ?>
                <tr><td colspan="6">No support requests submitted yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
<?php page_end(); ?>
