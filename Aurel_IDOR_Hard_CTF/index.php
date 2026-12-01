<?php
define('PORTAL_BASE', '../');
require_once __DIR__ . '/../functions.php';
require_login();
require_permission($pdo, 'labs.practice');
require_abac($pdo, 'labs.practice', 'training_lab', '', 1);
if (isset($_SESSION['user'])) { header('Location: portal.php'); exit; }
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>AUREL | Client Intelligence</title><link rel="stylesheet" href="assets/style.css"></head><body><header><a class="brand" href="index.php"><b>A</b> AUREL <small>CLIENT INTELLIGENCE</small></a><nav style="display:flex;gap:18px;align-items:center;"><a href="../labs.php" style="font-size:11px;color:#aaa;">← Lab Room</a><a class="goldlink" href="login.php">Client sign in ↗</a></nav></header><main class="hero"><section><small class="eyebrow">PRIVATE CLIENT SERVICES</small><h1>Every detail.<br><em>In its right place.</em></h1><p>A secure workspace for teams to access client records, operational documents, and important account information.</p><a class="btn" href="login.php">Enter client workspace →</a><div class="metrics"><b>256-bit<small>DATA ENCRYPTION</small></b><b>24 / 7<small>WORKSPACE ACCESS</small></b></div></section><div class="orb"><div>A<span>✦</span></div></div></main><section class="strip">DESIGNED AROUND TRUST　　PRIVACY　　PRECISION　　ACCOUNTABILITY　　CONTINUITY</section><footer>© 2026 AUREL DIGITAL TRUST <span>CLIENT INTELLIGENCE PLATFORM</span></footer></body></html>
