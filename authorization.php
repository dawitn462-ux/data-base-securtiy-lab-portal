<?php
function current_user_id(): int {
    return (int)($_SESSION['user_id'] ?? 0);
}

function current_user_security_profile(PDO $pdo): ?array {
    if (!logged_in()) return null;
    $stmt = $pdo->prepare(
        'SELECT u.user_id, u.full_name, u.role, u.account_status,
                COALESCE(ua.department, "Unassigned") AS department,
                COALESCE(ua.clearance_level, 1) AS clearance_level
         FROM users u
         LEFT JOIN user_attributes ua ON ua.user_id = u.user_id
         WHERE u.user_id = ? LIMIT 1'
    );
    $stmt->execute([current_user_id()]);
    $profile = $stmt->fetch();
    if (!$profile) return null;

    $_SESSION['role'] = $profile['role'];

    $permStmt = $pdo->prepare(
        'SELECT p.permission_key
         FROM roles r
         JOIN role_permissions rp ON rp.role_id = r.role_id
         JOIN permissions p ON p.permission_id = rp.permission_id
         WHERE r.role_name = ?
         ORDER BY p.permission_key'
    );
    $permStmt->execute([$profile['role']]);
    $profile['permissions'] = $permStmt->fetchAll(PDO::FETCH_COLUMN);
    return $profile;
}

function audit_decision(PDO $pdo, string $action, string $resourceType,
                        ?string $resourceId, bool $allowed, string $reason): void {
    $stmt = $pdo->prepare(
        'INSERT INTO audit_logs
        (user_id, action_name, resource_type, resource_id, decision, reason, ip_address)
        VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        logged_in() ? current_user_id() : null,
        $action, $resourceType, $resourceId,
        $allowed ? 'allowed' : 'denied',
        mb_substr($reason, 0, 250),
        substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45)
    ]);
}

function render_access_denied(string $eyebrow, string $title, string $message, string $detail = ''): never {
    http_response_code(403);
    page_start('Access Denied');
    nav();
    ?>
    <main class="content-page narrow">
        <div class="error-card">
            <p class="error-code"><?= e($eyebrow) ?></p>
            <h1><?= e($title) ?> <span class="gold">Restricted.</span></h1>
            <p class="lead"><?= e($message) ?></p>
            <?php if ($detail !== ''): ?>
                <div class="alert"><?= e($detail) ?></div>
            <?php endif; ?>
            <div class="actions">
                <a class="btn gold-btn" href="<?= e(PORTAL_BASE . (logged_in() ? 'dashboard.php' : 'login.php')) ?>">Return to my portal</a>
                <a class="btn outline-btn" href="<?= e(PORTAL_BASE . 'index.php') ?>">Home</a>
            </div>
        </div>
    </main>
    <?php
    page_end();
    exit;
}

/* RBAC: role must be assigned the named permission, and account must be active. */
function has_permission(PDO $pdo, string $permission): bool {
    if (!logged_in()) return false;
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM users u
         JOIN roles r ON r.role_name = u.role
         JOIN role_permissions rp ON rp.role_id = r.role_id
         JOIN permissions p ON p.permission_id = rp.permission_id
         WHERE u.user_id = ? AND u.account_status = "active"
           AND p.permission_key = ?'
    );
    $stmt->execute([current_user_id(), $permission]);
    return (int)$stmt->fetchColumn() > 0;
}

function require_permission(PDO $pdo, string $permission): void {
    $allowed = has_permission($pdo, $permission);
    audit_decision($pdo, $permission, 'application_route', null, $allowed,
        $allowed ? 'RBAC permission granted' : 'Missing RBAC permission or inactive account');
    if (!$allowed) {
        render_access_denied(
            'RBAC ENFORCEMENT • HTTP 403',
            'Role Access',
            'Your current role does not hold the required permission (' . $permission . ') or your account is inactive.',
            'Role-Based Access Control (RBAC) blocked this request.'
        );
    }
}

/* ABAC: checks active account, department, clearance, ownership, and database access_policies. */
function abac_evaluate(PDO $pdo, string $department = '', int $minimumClearance = 1,
                       ?int $resourceOwnerId = null, bool $ownerOnly = false,
                       string $action = '', string $resourceType = ''): array {
    if (!logged_in()) {
        return ['allowed' => false, 'reason' => 'Unauthenticated session'];
    }
    $stmt = $pdo->prepare(
        'SELECT u.account_status, ua.department, ua.clearance_level
         FROM users u
         LEFT JOIN user_attributes ua ON ua.user_id = u.user_id
         WHERE u.user_id = ? LIMIT 1'
    );
    $stmt->execute([current_user_id()]);
    $attrs = $stmt->fetch();

    if (!$attrs || $attrs['account_status'] !== 'active') {
        return ['allowed' => false, 'reason' => 'Account status is not active'];
    }

    $effectiveMinClearance = $minimumClearance;
    $effectiveDepartment = trim($department);
    $effectiveOwnerOnly = $ownerOnly;

    if ($resourceType !== '' && $action !== '') {
        try {
            $pStmt = $pdo->prepare(
                'SELECT policy_name, required_department, minimum_clearance, owner_only
                 FROM access_policies
                 WHERE is_active = 1
                   AND resource_type = ?
                   AND (action_name = ? OR action_name = "*")'
            );
            $pStmt->execute([$resourceType, $action]);
            foreach ($pStmt->fetchAll() as $policy) {
                $effectiveMinClearance = max($effectiveMinClearance, (int)$policy['minimum_clearance']);
                $policyDept = trim((string)($policy['required_department'] ?? ''));
                if ($policyDept !== '' && strcasecmp($policyDept, 'ANY') !== 0 && $policyDept !== '*') {
                    if ($effectiveDepartment !== '' && strcasecmp($effectiveDepartment, $policyDept) !== 0) {
                        return ['allowed' => false, 'reason' => 'Policy "' . $policy['policy_name'] . '" requires department ' . $policyDept];
                    }
                    $effectiveDepartment = $policyDept;
                }
                if ((bool)$policy['owner_only']) {
                    $effectiveOwnerOnly = true;
                }
            }
        } catch (PDOException $e) {
            // Fallback gracefully to inline policy parameters if access_policies is unavailable.
        }
    }

    $userClearance = (int)($attrs['clearance_level'] ?? 1);
    $userDept = trim((string)($attrs['department'] ?? 'Unassigned'));

    if ($userClearance < $effectiveMinClearance) {
        return [
            'allowed' => false,
            'reason' => 'Clearance level ' . $effectiveMinClearance . ' required (current level: ' . $userClearance . ')'
        ];
    }
    if ($effectiveDepartment !== '') {
        if (strcasecmp($userDept, 'Unassigned') === 0 || strcasecmp($userDept, $effectiveDepartment) !== 0) {
            return [
                'allowed' => false,
                'reason' => 'Department "' . $effectiveDepartment . '" required (current department: ' . $userDept . ')'
            ];
        }
    }
    if ($effectiveOwnerOnly && ($resourceOwnerId === null || $resourceOwnerId !== current_user_id())) {
        return ['allowed' => false, 'reason' => 'Resource ownership check failed'];
    }

    return ['allowed' => true, 'reason' => 'ABAC attributes and policies satisfied'];
}

function abac_allows(PDO $pdo, string $department = '', int $minimumClearance = 1,
                     ?int $resourceOwnerId = null, bool $ownerOnly = false,
                     string $action = '', string $resourceType = ''): bool {
    return abac_evaluate($pdo, $department, $minimumClearance, $resourceOwnerId, $ownerOnly, $action, $resourceType)['allowed'];
}

function require_abac(PDO $pdo, string $action, string $resourceType,
                      string $department = '', int $minimumClearance = 1,
                      ?int $resourceOwnerId = null, bool $ownerOnly = false): void {
    $result = abac_evaluate($pdo, $department, $minimumClearance, $resourceOwnerId, $ownerOnly, $action, $resourceType);
    $allowed = $result['allowed'];
    audit_decision(
        $pdo,
        $action,
        $resourceType,
        $resourceOwnerId === null ? null : (string)$resourceOwnerId,
        $allowed,
        $result['reason']
    );
    if (!$allowed) {
        render_access_denied(
            'ABAC ENFORCEMENT • HTTP 403',
            'Attribute Policy',
            'Your account attributes do not satisfy the access policy for this resource.',
            $result['reason']
        );
    }
}
