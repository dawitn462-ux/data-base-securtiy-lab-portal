<?php
require 'functions.php';
require_login();
require_permission($pdo, 'users.manage_roles');
require_abac($pdo, 'users.manage_roles', 'access_policies', '', 1);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $actionType = $_POST['form_action'] ?? '';

    if ($actionType === 'save_rbac') {
        $posted = $_POST['rp'] ?? [];
        $roles = $pdo->query('SELECT role_id, role_name FROM roles ORDER BY role_id')->fetchAll();
        $perms = $pdo->query('SELECT permission_id, permission_key FROM permissions ORDER BY permission_id')->fetchAll();
        $permKeysById = [];
        foreach ($perms as $p) {
            $permKeysById[(int)$p['permission_id']] = $p['permission_key'];
        }

        $pdo->beginTransaction();
        try {
            $del = $pdo->prepare('DELETE FROM role_permissions WHERE role_id = ?');
            $ins = $pdo->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
            foreach ($roles as $r) {
                $rid = (int)$r['role_id'];
                $del->execute([$rid]);
                $selectedIds = isset($posted[$rid]) && is_array($posted[$rid])
                    ? array_map('intval', $posted[$rid])
                    : [];
                foreach ($perms as $p) {
                    $pid = (int)$p['permission_id'];
                    $isCoreAdminLock = ($r['role_name'] === 'admin' &&
                        in_array($p['permission_key'], ['users.manage_roles', 'admin.dashboard.view'], true));
                    if ($isCoreAdminLock || in_array($pid, $selectedIds, true)) {
                        $ins->execute([$rid, $pid]);
                    }
                }
            }
            $pdo->commit();
            $success = 'RBAC role-permission matrix saved.';
            audit_decision($pdo, 'rbac.matrix.update', 'role_permissions', null, true, 'Administrator updated RBAC role-permission matrix');
        } catch (Throwable $ex) {
            $pdo->rollBack();
            $error = 'Failed to update RBAC permissions.';
            audit_decision($pdo, 'rbac.matrix.update', 'role_permissions', null, false, 'Failed to update RBAC matrix');
        }
    } elseif ($actionType === 'create_abac') {
        $name = trim($_POST['policy_name'] ?? '');
        $resType = trim($_POST['resource_type'] ?? '');
        $actName = trim($_POST['action_name'] ?? '');
        $reqDept = trim($_POST['required_department'] ?? '');
        $minClear = (int)($_POST['minimum_clearance'] ?? 1);
        $ownerOnly = isset($_POST['owner_only']) ? 1 : 0;

        if ($name === '' || $resType === '' || $actName === '' || $minClear < 1 || $minClear > 5 ||
            mb_strlen($name) > 100 || mb_strlen($resType) > 100 || mb_strlen($actName) > 100 || mb_strlen($reqDept) > 100) {
            $error = 'Provide a valid policy name, resource type, action name, and clearance level (1–5).';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO access_policies
                 (policy_name, resource_type, action_name, required_department, minimum_clearance, owner_only, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, 1)'
            );
            $stmt->execute([$name, $resType, $actName, $reqDept === '' ? null : $reqDept, $minClear, $ownerOnly]);
            $newId = (string)$pdo->lastInsertId();
            $success = 'ABAC policy created and activated.';
            audit_decision($pdo, 'abac.policy.create', 'access_policies', $newId, true, "Created ABAC policy $name ($resType:$actName)");
        }
    } elseif ($actionType === 'update_abac') {
        $policyId = (int)($_POST['policy_id'] ?? 0);
        $reqDept = trim($_POST['required_department'] ?? '');
        $minClear = (int)($_POST['minimum_clearance'] ?? 1);
        $ownerOnly = isset($_POST['owner_only']) ? 1 : 0;
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($policyId < 1 || $minClear < 1 || $minClear > 5 || mb_strlen($reqDept) > 100) {
            $error = 'Invalid ABAC policy update parameters.';
        } else {
            $stmt = $pdo->prepare(
                'UPDATE access_policies
                 SET required_department = ?, minimum_clearance = ?, owner_only = ?, is_active = ?
                 WHERE policy_id = ?'
            );
            $stmt->execute([$reqDept === '' ? null : $reqDept, $minClear, $ownerOnly, $isActive, $policyId]);
            $success = 'ABAC policy updated.';
            audit_decision($pdo, 'abac.policy.update', 'access_policies', (string)$policyId, true, "Updated policy #$policyId (clearance=$minClear, active=$isActive)");
        }
    }
}

$roles = $pdo->query('SELECT role_id, role_name, description FROM roles ORDER BY role_id')->fetchAll();
$permissions = $pdo->query('SELECT permission_id, permission_key, description FROM permissions ORDER BY permission_id')->fetchAll();
$assignedRows = $pdo->query('SELECT role_id, permission_id FROM role_permissions')->fetchAll();
$assignedMap = [];
foreach ($assignedRows as $row) {
    $assignedMap[(int)$row['role_id']][(int)$row['permission_id']] = true;
}
$policies = $pdo->query('SELECT * FROM access_policies ORDER BY policy_id DESC')->fetchAll();

page_start('RBAC & ABAC Policies');
nav(); ?>
<main class="content-page">
    <p class="eyebrow">ACCESS GOVERNANCE • RBAC + ABAC ENGINE</p>
    <h1>Policy <span class="gold">Control Matrix.</span></h1>
    <p class="lead">Manage Role-Based Access Control (role permissions) and Attribute-Based Access Control (clearance, department, and ownership policies).</p>
    <?php render_access_context($pdo); ?>
    <?php render_admin_subnav($pdo, 'policies'); ?>

    <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="success"><?= e($success) ?></div><?php endif; ?>

    <section class="panel">
        <p class="eyebrow">LAYER 1 • RBAC MATRIX</p>
        <h2>Role-to-Permission Assignments</h2>
        <p class="muted">Every route checks a required permission before granting access. Core admin locks remain enabled on the admin role.</p>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_action" value="save_rbac">
            <div class="table-wrap">
                <table class="access-table matrix-table">
                    <thead>
                        <tr>
                            <th>Permission</th>
                            <?php foreach ($roles as $role): ?>
                                <th><?= e($role['role_name']) ?><br><small><?= e($role['description'] ?? '') ?></small></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($permissions as $perm): ?>
                        <tr>
                            <td>
                                <strong><?= e($perm['permission_key']) ?></strong><br>
                                <small><?= e($perm['description'] ?? '') ?></small>
                            </td>
                            <?php foreach ($roles as $role):
                                $rid = (int)$role['role_id'];
                                $pid = (int)$perm['permission_id'];
                                $checked = !empty($assignedMap[$rid][$pid]);
                                $locked = ($role['role_name'] === 'admin' && in_array($perm['permission_key'], ['users.manage_roles', 'admin.dashboard.view'], true));
                            ?>
                                <td>
                                    <input
                                        class="matrix-check"
                                        type="checkbox"
                                        name="rp[<?= $rid ?>][]"
                                        value="<?= $pid ?>"
                                        <?= $checked || $locked ? 'checked' : '' ?>
                                        <?= $locked ? 'disabled title="Core administrator permission"' : '' ?>
                                        aria-label="<?= e($role['role_name'] . ' ' . $perm['permission_key']) ?>"
                                    >
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="actions">
                <button class="btn gold-btn" type="submit">Save RBAC matrix</button>
            </div>
        </form>
    </section>

    <section class="panel">
        <p class="eyebrow">LAYER 2 • ABAC POLICIES</p>
        <h2>Active Attribute Policies</h2>
        <p class="muted">Enforced live by <code>require_abac()</code> against <code>access_policies</code>. Route keys: <code>training_lab / labs.practice</code>, <code>database_training_lab / database.lab.open</code>, <code>student_gradebook / grades.manage</code>, <code>security_audit_logs / security.logs.view</code>, <code>own_student_records / grades.view_own</code>, <code>support_requests / support.manage</code>.</p>
        <div class="table-wrap">
            <table class="access-table">
                <thead>
                    <tr>
                        <th>Policy</th>
                        <th>Resource &amp; Action</th>
                        <th>Department Rule</th>
                        <th>Min Clearance</th>
                        <th>Owner Only</th>
                        <th>Active</th>
                        <th>Update</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($policies as $pol): ?>
                    <tr>
                        <td><strong><?= e($pol['policy_name']) ?></strong><br><small>#<?= (int)$pol['policy_id'] ?></small></td>
                        <td><code><?= e($pol['resource_type']) ?></code><br><small><?= e($pol['action_name']) ?></small></td>
                        <td colspan="5">
                            <form method="post" class="inline-actions">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="form_action" value="update_abac">
                                <input type="hidden" name="policy_id" value="<?= (int)$pol['policy_id'] ?>">
                                <input name="required_department" value="<?= e($pol['required_department'] ?? '') ?>" placeholder="Any department" maxlength="100" aria-label="Required department">
                                <select name="minimum_clearance" aria-label="Minimum clearance">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <option value="<?= $i ?>" <?= $i === (int)$pol['minimum_clearance'] ? 'selected' : '' ?>>Level <?= $i ?></option>
                                    <?php endfor; ?>
                                </select>
                                <label class="choice"><input type="checkbox" name="owner_only" value="1" <?= !empty($pol['owner_only']) ? 'checked' : '' ?>> Owner only</label>
                                <label class="choice"><input type="checkbox" name="is_active" value="1" <?= !empty($pol['is_active']) ? 'checked' : '' ?>> Active</label>
                                <button class="btn gold-btn btn-sm" type="submit">Update</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$policies): ?>
                    <tr><td colspan="7">No ABAC policies defined yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <p class="eyebrow">NEW POLICY RULE</p>
        <h2>Add ABAC Policy</h2>
        <form method="post" class="form">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_action" value="create_abac">
            <div class="policy-grid">
                <label>Policy name<input name="policy_name" required maxlength="100" placeholder="Cybersecurity Lab Clearance"></label>
                <label>Resource type<input name="resource_type" required maxlength="100" placeholder="training_lab"></label>
                <label>Action name<input name="action_name" required maxlength="100" placeholder="labs.practice"></label>
                <label>Required department (optional)<input name="required_department" maxlength="100" placeholder="Leave blank for any"></label>
                <label>Minimum clearance level
                    <select name="minimum_clearance">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <option value="<?= $i ?>">Level <?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </label>
                <label class="choice"><input type="checkbox" name="owner_only" value="1"> Require resource ownership (owner_only)</label>
            </div>
            <button class="btn gold-btn" type="submit">Create ABAC policy</button>
        </form>
    </section>
</main>
<?php page_end(); ?>
