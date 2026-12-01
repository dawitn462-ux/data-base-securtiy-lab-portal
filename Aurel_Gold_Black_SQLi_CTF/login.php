<?php
define('PORTAL_BASE', '../');
require_once __DIR__ . '/../functions.php';
require_login();
require_permission($pdo, 'labs.practice');
require_abac($pdo, 'labs.practice', 'training_lab', '', 1);
if (isset($_SESSION['admin'])) { header("Location: dashboard.php"); exit; }
$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Secure Access | AUREL</title><link rel="stylesheet" href="assets/style.css"></head>
<body class="login-body">
<header class="nav"><a class="brand" href="index.php"><span class="brand-mark">A</span><span>AUREL<small>DIGITAL TRUST</small></span></a><nav><a class="back-link" href="../labs.php">← Lab Room</a><a class="back-link" href="index.php">← Back to website</a></nav></header>
<main class="login-wrap">
  <section class="login-aside"><div class="eyebrow"><span></span> AUREL SECURE ENVIRONMENT</div><h1>Your security.<br><em>Our priority.</em></h1><p>Sign in to your organization workspace using your authorized account credentials.</p><div class="secure-note"><span>✦</span><div><b>Protected workspace</b><small>Authorized access only</small></div></div></section>
  <section class="login-card"><div class="card-top"><div class="mini-mark">A</div><div><b>WELCOME BACK</b><small>Sign in to continue</small></div></div>
    <?php if ($error): ?><div class="error-msg"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <form method="POST" action="authenticate.php" autocomplete="off">
      <label for="username">USERNAME</label><input id="username" name="username" type="text" placeholder="Enter your username" required>
      <label for="password">PASSWORD</label><input id="password" name="password" type="password" placeholder="Enter your password" required>
      <div class="form-options"><label class="remember"><input type="checkbox" name="remember"> Remember me</label><span>SECURE LOGIN</span></div>
      <button class="gold-btn submit-btn" type="submit">Sign in securely <b>→</b></button>
    </form>
    <div class="card-foot"><span>◈</span> Your session is protected by Aurel security controls.</div>
  </section>
</main><footer><span>© 2026 AUREL DIGITAL TRUST</span><span>CONFIDENTIAL ACCESS</span></footer>
</body></html>
