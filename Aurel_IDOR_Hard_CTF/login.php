<?php
define('PORTAL_BASE', '../');
require_once __DIR__ . '/../functions.php';
require_login();
require_permission($pdo, 'labs.practice');
require_abac($pdo, 'labs.practice', 'training_lab', '', 1);
if (isset($_SESSION['user'])) { header('Location: portal.php'); exit; }
$e = $_SESSION['error'] ?? '';
unset($_SESSION['error']);
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Client Sign In | AUREL</title><link rel="stylesheet" href="assets/style.css"></head><body><header><a class="brand" href="index.php"><b>A</b> AUREL <small>CLIENT INTELLIGENCE</small></a><nav style="display:flex;gap:18px;align-items:center;"><a href="../labs.php" style="font-size:11px;color:#aaa;">← Lab Room</a><a href="index.php" style="font-size:11px;color:#aaa;">← Back to website</a></nav></header><main class="login"><section><small class="eyebrow">AUREL PRIVATE WORKSPACE</small><h1>Welcome to your<br><em>secure space.</em></h1><p>Sign in to review your assigned records and workspace activity.</p><p class="muted">✦　Private client access · Authorized account holders only</p></section><form class="box" method="post" action="authenticate.php"><h2>CLIENT SIGN IN</h2><p>Enter your account details</p><?php if ($e): ?><div class="error"><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?><label>USERNAME</label><input name="username" required placeholder="Your username"><label>PASSWORD</label><input type="password" name="password" required placeholder="Your password"><button class="btn">Continue securely →</button><small class="muted">◈ Protected Aurel client environment</small></form></main><footer>© 2026 AUREL DIGITAL TRUST <span>CONFIDENTIAL ACCESS</span></footer></body></html>
