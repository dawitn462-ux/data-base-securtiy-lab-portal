<?php
// INTENTIONALLY VULNERABLE IDOR: authentication is checked, ownership is not.
define('PORTAL_BASE', '../');
require_once __DIR__ . '/../functions.php';
require_login();
require_permission($pdo, 'labs.practice');
require_abac($pdo, 'labs.practice', 'training_lab', '', 1);
require_once __DIR__ . '/../lab_common.php';
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
require __DIR__ . '/config.php';

$ref = $_GET['ref'] ?? '';
$s = $conn->prepare('SELECT d.id, d.owner_id, d.title, d.body, d.classification, d.created_at, u.full_name owner FROM documents d JOIN users u ON u.id=d.owner_id WHERE d.id=? LIMIT 1');
$s->bind_param('s', $ref);
$s->execute();
$d = $s->get_result()->fetch_assoc();

if ($d && (int)$d['owner_id'] === 2 && (int)$_SESSION['user']['id'] !== 2) {
    complete_lab($pdo, 'idor');
    audit_decision($pdo, 'lab.idor.solved', 'training_lab', 'idor', true, 'Aurel IDOR Hard CTF solved');
} elseif ($d && (int)$d['owner_id'] !== (int)$_SESSION['user']['id']) {
    audit_decision($pdo, 'lab.idor.attempt', 'training_lab', 'idor', false, 'Accessed another non-target record');
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Record | AUREL</title><link rel="stylesheet" href="assets/style.css"></head><body class="app"><main class="doc"><a href="portal.php">← Return to workspace</a><?php if (!$d): ?><section class="panel"><h1>Record unavailable</h1><p class="muted">The reference may be invalid or inactive.</p></section><?php else: ?><section class="panel"><small class="eyebrow">AUREL / RECORD VAULT</small><h1><?= htmlspecialchars($d['title'], ENT_QUOTES, 'UTF-8') ?></h1><span class="tag"><?= htmlspecialchars($d['classification'], ENT_QUOTES, 'UTF-8') ?></span><div class="meta">REFERENCE <b><?= htmlspecialchars($d['id'], ENT_QUOTES, 'UTF-8') ?></b>　 OWNER <b><?= htmlspecialchars($d['owner'], ENT_QUOTES, 'UTF-8') ?></b>　 CREATED <b><?= htmlspecialchars($d['created_at'], ENT_QUOTES, 'UTF-8') ?></b></div><p class="docbody"><?= nl2br(htmlspecialchars($d['body'], ENT_QUOTES, 'UTF-8')) ?></p></section><?php endif; ?></main></body></html>
