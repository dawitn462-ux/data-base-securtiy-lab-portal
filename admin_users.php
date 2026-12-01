<?php
require 'functions.php';
require_login();
require_permission($pdo, 'users.manage_roles');
require_abac($pdo, 'users.manage_roles', 'user_accounts', '', 1);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $userId = (int)($_POST['user_id'] ?? 0);
    $role = $_POST['role'] ?? '';
    $department = trim($_POST['department'] ?? 'Unassigned');
    $clearance = (int)($_POST['clearance_level'] ?? 1);
    $accountStatus = $_POST['account_status'] ?? 'active';
    $validRoles = ['student', 'lecturer', 'admin', 'security_analyst'];
    $validStatuses = ['active', 'disabled'];

    if ($department === '') {
        $department = 'Unassigned';
    }

    if (!in_array($role, $validRoles, true) || !in_array($accountStatus, $validStatuses, true) ||
        $userId < 1 || $userId === current_user_id() || $clearance < 1 || $clearance > 5 ||
        mb_strlen($department) > 100) {
        $error = 'Invalid update. You cannot modify your own role or account status here.';
        audit_decision($pdo, 'users.manage_roles', 'user_account', (string)$userId, false, 'Invalid role/attribute update rejected');
    } else {
        $pdo->beginTransaction();
        try {
            $update = $pdo->prepare('UPDATE users SET role=?, account_status=? WHERE user_id=?');
            $update->execute([$role, $accountStatus, $userId]);
            if ($update->rowCount() === 0) {
                $exists = $pdo->prepare('SELECT COUNT(*) FROM users WHERE user_id=?');
                $exists->execute([$userId]);
                if (!(int)$exists->fetchColumn()) {
                    throw new RuntimeException('User not found');
                }
            }
            $attrs = $pdo->prepare(
                'INSERT INTO user_attributes (user_id, department, clearance_level)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE department=VALUES(department), clearance_level=VALUES(clearance_level)'
            );
            $attrs->execute([$userId, $department, $clearance]);
            $pdo->commit();
            $success = 'User role, account status, and ABAC attributes updated.';
            audit_decision(
                $pdo,
                'users.manage_roles',
                'user_account',
                (string)$userId,
                true,
                "Updated role=$role, status=$accountStatus, dept=$department, clearance=$clearance"
            );
        } catch (Throwable $ex) {
            $pdo->rollBack();
            $error = 'Update failed. Check the selected account and database migration.';
        }
    }
}

$users = $pdo->query(
    'SELECT u.user_id, u.full_name, u.username, u.email, u.role, u.account_status,
            COALESCE(a.department, "Unassigned") AS department,
            COALESCE(a.clearance_level, 1) AS clearance_level
     FROM users u
     LEFT JOIN user_attributes a ON a.user_id = u.user_id
     ORDER BY u.user_id'
)->fetchAll();

page_start('User Access Management');
nav(); ?>
<main class="content-page">
    <p class="eyebrow">ADMINISTRATION • RBAC + ABAC</p>
    <h1>User <span class="gold">access management.</span></h1>
    <p class="lead">Assign approved RBAC roles, account status, department attributes, and clearance levels. Public registration creates student accounts only.</p>
    <?php render_access_context($pdo); ?>
    <?php render_admin_subnav($pdo, 'users'); ?>

    <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="success"><?= e($success) ?></div><?php endif; ?>

    <div class="panel table-wrap">
        <table class="access-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Role (RBAC)</th>
                    <th>Status (ABAC)</th>
                    <th>Department (ABAC)</th>
                    <th>Clearance (ABAC)</th>
                    <th>Update access</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td>
                        <?= e($user['full_name']) ?><br>
                        <small><?= e($user['email']) ?> • @<?= e($user['username']) ?> • #<?= (int)$user['user_id'] ?></small>
                    </td>
                    <td><span class="badge badge-gold"><?= e($user['role']) ?></span></td>
                    <td>
                        <span class="badge <?= $user['account_status'] === 'active' ? 'badge-allow' : 'badge-deny' ?>">
                            <?= e($user['account_status']) ?>
                        </span>
                    </td>
                    <td><?= e($user['department']) ?></td>
                    <td><span class="badge badge-muted">Level <?= (int)$user['clearance_level'] ?></span></td>
                    <td>
                        <?php if ((int)$user['user_id'] !== current_user_id()): ?>
                            <form method="post" class="compact-form">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="user_id" value="<?= (int)$user['user_id'] ?>">
                                <select name="role" aria-label="Role">
                                    <option value="student" <?= $user['role']==='student'?'selected':'' ?>>Student</option>
                                    <option value="lecturer" <?= $user['role']==='lecturer'?'selected':'' ?>>Lecturer</option>
                                    <option value="admin" <?= $user['role']==='admin'?'selected':'' ?>>Admin</option>
                                    <option value="security_analyst" <?= $user['role']==='security_analyst'?'selected':'' ?>>Security analyst</option>
                                </select>
                                <select name="account_status" aria-label="Account status">
                                    <option value="active" <?= $user['account_status']==='active'?'selected':'' ?>>Active</option>
                                    <option value="disabled" <?= $user['account_status']==='disabled'?'selected':'' ?>>Disabled</option>
                                </select>
                                <input name="department" value="<?= e($user['department']) ?>" maxlength="100" aria-label="Department" placeholder="Department">
                                <select name="clearance_level" aria-label="Clearance level">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <option value="<?= $i ?>" <?= $i === (int)$user['clearance_level'] ? 'selected' : '' ?>>Level <?= $i ?></option>
                                    <?php endfor; ?>
                                </select>
                                <button class="btn gold-btn" type="submit">Save</button>
                            </form>
                        <?php else: ?>
                            <small>Current administrator</small>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
<?php page_end(); ?>
