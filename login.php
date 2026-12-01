<?php
require 'functions.php';
if (logged_in()) redirect('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $identity = trim($_POST['identity'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare("SELECT user_id, full_name, email, password_hash, role, account_status, failed_attempts, locked_until FROM users WHERE email = ? OR username = ? LIMIT 1");
    $stmt->execute([$identity, $identity]);
    $user = $stmt->fetch();
    if ($user && $user['account_status'] === 'active' &&
        (!$user['locked_until'] || strtotime($user['locked_until']) <= time()) &&
        password_verify($password, $user['password_hash'])) {
        $pdo->prepare("UPDATE users SET failed_attempts=0, locked_until=NULL, last_login=NOW() WHERE user_id=?")->execute([$user['user_id']]);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['user_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        $destination = (($_SESSION['after_login'] ?? '') === 'labs.php') ? 'labs.php' : role_home();
        unset($_SESSION['after_login']);
        redirect($destination);
    }
    if ($user) {
        $attempts = (int)$user['failed_attempts'] + 1;
        $locked = $attempts >= 5 ? date('Y-m-d H:i:s', time() + 900) : null;
        $pdo->prepare("UPDATE users SET failed_attempts=?, locked_until=? WHERE user_id=?")->execute([$attempts, $locked, $user['user_id']]);
    }
    $error = 'Sign-in failed. Check your details or contact support if your account is locked.';
}
page_start('Sign in'); ?>
<main class="auth-layout">
<aside class="auth-visual"><img src="assets/campus.jpg" alt="Students sitting together on a university campus"><a class="visual-brand" href="index.php">UNIVERSITY <span class="gold">SECURITY</span></a><div class="visual-message"><p class="eyebrow">YOUR CAMPUS. YOUR COMMUNITY.</p><h1>Good to<br><span class="gold">see you again.</span></h1><p>Sign in to continue to your university workspace and security labs.</p></div><a class="back-home" href="index.php">← Back to home</a></aside>
<section class="auth-panel"><div class="auth-form-wrap"><a class="mobile-brand" href="index.php">UNIVERSITY <span class="gold">SECURITY</span></a><p class="eyebrow">MEMBER ACCESS</p><h2>Welcome back</h2><p class="muted">Enter your account details to sign in.</p>
<?php flash_message(); if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<label>Email or username<input name="identity" required autocomplete="username"></label>
<label>Password<input type="password" name="password" required autocomplete="current-password"></label>
<button class="btn gold-btn full" type="submit">Sign in <span>→</span></button></form>
<p class="switch-auth">New to the portal? <a href="register.php">Create an account</a></p><p class="small-note">Account activity may be recorded for security monitoring.</p></div></section></main>
<?php page_end(); ?>
