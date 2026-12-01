<?php
require 'functions.php';
if (logged_in()) redirect('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100 ||
        !preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username) ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12 ||
        !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password)) {
        $error = 'Use a valid name and email, a 3–30 character username, and a password of at least 12 characters including uppercase, lowercase, and a number.';
    } else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (full_name, username, email, password_hash, role) VALUES (?, ?, ?, ?, 'student')");
            $stmt->execute([$name, $username, $email, $hash]);
            $id = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO user_attributes (user_id, department, clearance_level) VALUES (?, 'Unassigned', 1)")->execute([$id]);
            session_regenerate_id(true);
            $_SESSION['user_id'] = $id;
            $_SESSION['full_name'] = $name;
            $_SESSION['role'] = 'student';
            $destination = (($_SESSION['after_login'] ?? '') === 'labs.php') ? 'labs.php' : role_home();
            unset($_SESSION['after_login']);
            redirect($destination);
        } catch (PDOException $ex) {
            $error = 'That email or username may already be registered.';
        }
    }
}
page_start('Create account'); ?>
<main class="auth-layout">
<aside class="auth-visual"><img src="assets/campus.jpg" alt="Students on a university campus"><a class="visual-brand" href="index.php">UNIVERSITY <span class="gold">SECURITY</span></a><div class="visual-message"><p class="eyebrow">JOIN THE COMMUNITY</p><h1>Your next step<br><span class="gold">starts here.</span></h1><p>Create your account for secure access to the university portal and lab room.</p></div><a class="back-home" href="index.php">← Back to home</a></aside>
<section class="auth-panel"><div class="auth-form-wrap"><a class="mobile-brand" href="index.php">UNIVERSITY <span class="gold">SECURITY</span></a><p class="eyebrow">NEW MEMBER</p><h2>Create your account</h2><p class="muted">Public registration creates student accounts only.</p>
<?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<label>Full name<input name="full_name" required maxlength="100" autocomplete="name"></label>
<label>Username<input name="username" required minlength="3" maxlength="30" autocomplete="username"></label>
<label>University email<input type="email" name="email" required maxlength="190" autocomplete="email"></label>
<label>Password<input type="password" name="password" required minlength="12" autocomplete="new-password"></label>
<p class="small-note">Use at least 12 characters, including uppercase, lowercase, and a number.</p>
<button class="btn gold-btn full" type="submit">Create account <span>→</span></button></form>
<p class="switch-auth">Already registered? <a href="login.php">Sign in</a></p></div></section></main>
<?php page_end(); ?>
