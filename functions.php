<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/authorization.php';

function page_start(string $title): void { ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=e($title)?> | University Security Portal</title><link rel="stylesheet" href="<?=e(PORTAL_BASE)?>assets/style.css"></head><body>
<?php }

function role_home(): string {
    return match ($_SESSION['role'] ?? 'student') {
        'admin' => 'admin_dashboard.php',
        'lecturer' => 'lecturer_dashboard.php',
        'security_analyst' => 'analyst_dashboard.php',
        default => 'student_dashboard.php'
    };
}

function nav(): void { ?>
<header class="topbar">
    <a class="brand" href="<?=e(PORTAL_BASE)?>index.php"><span class="brand-mark">U</span><span>UNIVERSITY<span class="gold">SECURITY</span></span></a>
    <nav>
        <a href="<?=e(PORTAL_BASE)?>index.php">Home</a>
        <a href="<?=e(PORTAL_BASE)?>about.php">About</a>
        <a href="<?=e(PORTAL_BASE)?>contact.php">Support</a>
        <?php if (logged_in()): ?>
            <a href="<?=e(PORTAL_BASE)?>labs.php">Lab Room</a>
            <a class="nav-cta" href="<?=e(PORTAL_BASE . role_home())?>">My Portal</a>
            <form method="post" action="<?=e(PORTAL_BASE)?>logout.php" class="nav-logout-form">
                <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
                <button type="submit" class="nav-logout-btn">Sign out</button>
            </form>
        <?php else: ?>
            <a href="<?=e(PORTAL_BASE)?>login.php">Login</a>
            <a class="nav-cta" href="<?=e(PORTAL_BASE)?>register.php">Create account</a>
        <?php endif; ?>
    </nav>
</header>
<?php }

function render_access_context(PDO $pdo): void {
    $profile = current_user_security_profile($pdo);
    if (!$profile) return;
    $perms = $profile['permissions'] ? implode(', ', $profile['permissions']) : 'none';
    ?>
    <div class="access-strip" aria-label="Active access context">
        <span class="access-strip-label">RBAC + ABAC Context</span>
        <span class="access-chip">Role: <strong><?=e($profile['role'])?></strong></span>
        <span class="access-chip">Department: <strong><?=e($profile['department'])?></strong></span>
        <span class="access-chip">Clearance: <strong>Level <?=(int)$profile['clearance_level']?></strong></span>
        <span class="access-chip">Status: <strong><?=e($profile['account_status'])?></strong></span>
        <span class="access-chip">Permissions: <strong><?=e($perms)?></strong></span>
    </div>
    <?php
}

function render_admin_subnav(PDO $pdo, string $active): void { ?>
    <div class="subnav">
        <?php if (has_permission($pdo, 'admin.dashboard.view')): ?>
            <a href="admin_dashboard.php" class="<?=$active==='overview'?'active':''?>">Command Center</a>
        <?php endif; ?>
        <?php if (has_permission($pdo, 'users.manage_roles')): ?>
            <a href="admin_users.php" class="<?=$active==='users'?'active':''?>">Users &amp; Attributes</a>
            <a href="admin_policies.php" class="<?=$active==='policies'?'active':''?>">RBAC &amp; ABAC Policies</a>
        <?php endif; ?>
        <?php if (has_permission($pdo, 'support.manage')): ?>
            <a href="admin_support.php" class="<?=$active==='support'?'active':''?>">Support Queue</a>
        <?php endif; ?>
        <?php if (has_permission($pdo, 'security.logs.view')): ?>
            <a href="analyst_dashboard.php" class="<?=$active==='audit'?'active':''?>">Security Audit Logs</a>
        <?php endif; ?>
    </div>
<?php }

function page_end(): void { ?><footer class="footer">© <?=date('Y')?> University Security Portal <span>Secure access • Academic integrity • Authorized practice</span></footer></body></html><?php }

function flash_message(): void {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="'.($f['type']==='success'?'success':'alert').'">'.e($f['message']).'</div>';
    }
}
