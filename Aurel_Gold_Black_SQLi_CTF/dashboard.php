<?php
define('PORTAL_BASE', '../');
require_once __DIR__ . '/../functions.php';
require_login();
require_permission($pdo, 'labs.practice');
require_abac($pdo, 'labs.practice', 'training_lab', '', 1);
if (!isset($_SESSION['admin'])) { header('Location: login.php'); exit; }
$user = $_SESSION['admin'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Console | AUREL</title><link rel="stylesheet" href="assets/style.css"></head>
<body class="dash-body">
<aside class="sidebar"><a class="brand" href="dashboard.php"><span class="brand-mark">A</span><span>AUREL<small>CONTROL CENTER</small></span></a><div class="side-label">WORKSPACE</div><a class="side-active" href="dashboard.php">▦ &nbsp; Overview</a><a href="#users">♙ &nbsp; User directory</a><a href="#activity">◷ &nbsp; Activity logs</a><a href="../labs.php">← &nbsp; Back to Lab Room</a><div class="side-bottom"><div class="avatar"><?= strtoupper(substr($user['full_name'],0,1)) ?></div><div><b><?= htmlspecialchars($user['full_name']) ?></b><small><?= htmlspecialchars($user['role']) ?></small></div><a class="logout" href="logout.php" title="Sign out of Aurel CTF">↗</a></div></aside>
<main class="dashboard">
<header class="dash-header"><div><div class="eyebrow">AUREL / ADMINISTRATION</div><h1>Good to see you, <?= htmlspecialchars($user['full_name']) ?>.</h1><p>Here is what's happening across your workspace today.</p></div><div class="status-pill"><i></i> SYSTEM OPERATIONAL</div></header>
<div class="welcome-banner"><div><div class="eyebrow">ACCESS GRANTED</div><h2>Administrator workspace unlocked.</h2><p>You have successfully accessed the Aurel control center and recorded your Lab 01 completion.</p></div><div class="banner-symbol">A</div></div>
<div class="stat-grid"><article class="stat"><span>REGISTERED USERS</span><strong>1,284</strong><small>↑ 8.2% this month</small></article><article class="stat"><span>ACTIVE SESSIONS</span><strong>36</strong><small>Across all workspaces</small></article><article class="stat"><span>SECURITY EVENTS</span><strong>09</strong><small>Requires review</small></article><article class="stat"><span>SYSTEM HEALTH</span><strong>99.9%</strong><small>All services operational</small></article></div>
<section class="panel" id="activity"><div class="panel-head"><div><h3>Recent activity</h3><p>Latest events from your environment</p></div><span class="live-tag">LIVE FEED</span></div><div class="activity-row"><span class="activity-icon">↗</span><div><b>Administrator sign-in</b><small>Successful access to control center</small></div><time>Just now</time></div><div class="activity-row"><span class="activity-icon">◈</span><div><b>Security policy synchronized</b><small>Workspace policy updated</small></div><time>18 min ago</time></div><div class="activity-row"><span class="activity-icon">♙</span><div><b>User directory reviewed</b><small>Administrative activity</small></div><time>1 hour ago</time></div></section>
<footer><span>© 2026 AUREL DIGITAL TRUST</span><span>ADMIN CONSOLE • <?= htmlspecialchars($user['username']) ?></span></footer>
</main>
<div class="success-toast" id="successToast"><span>✓</span><div><b>CHALLENGE COMPLETED</b><small>Admin access successfully obtained.</small></div><button onclick="this.parentElement.remove()">×</button></div>
<script>if(!sessionStorage.getItem('aurel_ctf_done')){document.getElementById('successToast').classList.add('show');sessionStorage.setItem('aurel_ctf_done','1');}</script>
</body></html>
