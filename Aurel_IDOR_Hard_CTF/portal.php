<?php
define('PORTAL_BASE', '../');
require_once __DIR__ . '/../functions.php';
require_login();
require_permission($pdo, 'labs.practice');
require_abac($pdo, 'labs.practice', 'training_lab', '', 1);
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
require __DIR__ . '/config.php';

$u = $_SESSION['user'];
$s = $conn->prepare('SELECT id, title, created_at FROM documents WHERE owner_id=? ORDER BY created_at DESC');
$s->bind_param('i', $u['id']);
$s->execute();
$docs = $s->get_result();
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>AUREL Workspace</title><link rel="stylesheet" href="assets/style.css"></head><body class="app"><aside><a class="brand" href="portal.php"><b>A</b> AUREL <small>CLIENT WORKSPACE</small></a><p class="eyebrow">WORKSPACE</p><a class="active" href="portal.php">▦　 Overview</a><a href="#records">▤　 My records</a><a href="#directory">♙　 Team directory</a><a href="../labs.php">←　 Lab Room</a><div class="profile"><?= htmlspecialchars($u['full_name'], ENT_QUOTES, 'UTF-8') ?><small><?= htmlspecialchars($u['role'], ENT_QUOTES, 'UTF-8') ?></small><a href="logout.php">Logout ↗</a></div></aside><main class="content"><small class="eyebrow">AUREL / CLIENT WORKSPACE</small><h1>Good day, <?= htmlspecialchars($u['full_name'], ENT_QUOTES, 'UTF-8') ?>.</h1><p class="muted">Your workspace overview and assigned information.</p><section class="banner"><small class="eyebrow">YOUR PRIVATE WORKSPACE</small><h2>Everything in one place.</h2><p>Review your assigned records and stay up to date with your team.</p></section><div class="stats"><article><small>MY RECORDS</small><strong><?= $docs->num_rows ?></strong><small>Assigned to your account</small></article><article><small>ACCOUNT STATUS</small><strong>Active</strong><small>Identity verified</small></article><article><small>ACCESS LEVEL</small><strong><?= htmlspecialchars($u['role'], ENT_QUOTES, 'UTF-8') ?></strong><small>Current account role</small></article></div><section class="panel" id="records"><h2>My records <small>PRIVATE</small></h2><p class="muted">Documents assigned to your account</p><?php while ($d = $docs->fetch_assoc()): ?><a class="record" href="document.php?ref=<?= urlencode($d['id']) ?>"><b>▤　<?= htmlspecialchars($d['title'], ENT_QUOTES, 'UTF-8') ?></b><small>Ref <?= htmlspecialchars($d['id'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($d['created_at'], ENT_QUOTES, 'UTF-8') ?></small><strong>View →</strong></a><?php endwhile; ?></section><section class="panel" id="directory"><h2>Team directory <small>INTERNAL</small></h2><div class="people" id="teamPeople"><span>Maya Chen · Finance Director</span><span>Jonas Bekele · Operations Manager</span><span>Selam Tesfaye · Security Analyst</span></div><p class="muted">Organization colleagues and departments.</p></section><footer>© 2026 AUREL DIGITAL TRUST <span>ACCOUNT: <?= htmlspecialchars($u['username'], ENT_QUOTES, 'UTF-8') ?></span></footer></main><script>
fetch('api/directory.php').then(r => r.ok ? r.json() : null).then(data => {
    if (!data || !Array.isArray(data.directory)) return;
    const box = document.getElementById('teamPeople');
    box.innerHTML = '';
    data.directory.forEach(p => {
        const s = document.createElement('span');
        s.textContent = p.full_name + ' · ' + p.role;
        box.appendChild(s);
    });
}).catch(() => {});
</script></body></html>
