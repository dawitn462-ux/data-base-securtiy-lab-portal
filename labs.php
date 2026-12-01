<?php
require 'functions.php';
if (!logged_in()) { $_SESSION['after_login'] = 'labs.php'; redirect('login.php'); }
require_login();
require_permission($pdo, 'labs.practice');
require_abac($pdo, 'labs.practice', 'training_lab', '', 1);

$q = $pdo->prepare('SELECT lab_key, completed_at FROM lab_completions WHERE user_id=?');
$q->execute([current_user_id()]);
$done = [];
foreach ($q->fetchAll() as $row) $done[$row['lab_key']] = $row['completed_at'];

page_start('Lab Room');
nav(); ?>
<main class="content-page">
    <p class="eyebrow">AUTHORIZED PRACTICE ENVIRONMENT</p>
    <h1>Security <span class="gold">Lab Room.</span></h1>
    <p class="lead">Choose an exercise. Each lab has its own page and completion check. These are isolated educational simulations, not tests against real university systems.</p>
    <?php render_access_context($pdo); ?>
    <div class="lab-list">
        <article class="lab-card"><div class="lab-number">01</div><div><p class="eyebrow">WEB APPLICATION SECURITY • AUREL CTF</p><h2>SQL Injection</h2><p>Exploit an intentionally vulnerable authentication endpoint in the isolated Aurel Gold &amp; Black portal to gain administrator access.</p><?php if(isset($done['sqli'])): ?><span class="success inline-status">Successfully solved</span><?php endif; ?><a class="btn gold-btn" href="lab_sqli.php">Open SQL Injection CTF →</a></div></article>
        <article class="lab-card"><div class="lab-number">02</div><div><p class="eyebrow">DATA PROTECTION</p><h2>Cryptographic Failures</h2><p>Identify unsafe cryptographic practices and select suitable password protection.</p><?php if(isset($done['crypto'])): ?><span class="success inline-status">Successfully solved</span><?php endif; ?><a class="btn gold-btn" href="lab_crypto.php">Open Cryptographic Lab →</a></div></article>
        <article class="lab-card"><div class="lab-number">03</div><div><p class="eyebrow">ACCESS CONTROL • AUREL HARD CTF</p><h2>Insecure Direct Object Reference (IDOR)</h2><p>Investigate object-level authorization boundaries inside the isolated Aurel Client Intelligence workspace.</p><?php if(isset($done['idor'])): ?><span class="success inline-status">Successfully solved</span><?php endif; ?><a class="btn gold-btn" href="lab_idor.php">Open IDOR CTF →</a></div></article>
        <article class="lab-card"><div class="lab-number">04</div><div><p class="eyebrow">DATABASE SECURITY • 10 CHALLENGES</p><h2>Database Security Challenge Room</h2><p>SQL injection, UNION-based extraction, IDOR, enumeration, excessive data exposure, mass assignment and access-control challenges.</p><a class="btn gold-btn" href="database_labs.php">Open 10 Database Challenges →</a></div></article>
        <article class="lab-card"><div class="lab-number">05</div><div><p class="eyebrow">NQAT-CTF • ISOLATED DATABASE LABS</p><h2>NQAT-CTF Database Security Labs</h2><p>Hands-on Database Security CTF track with isolated per-player database instances, interactive terminal, and live leaderboard (Phase 1: Labs 01–03 active).</p><a class="btn gold-btn" href="nqat_ctf/nqat_labs.php">Enter NQAT-CTF Labs →</a></div></article>
    </div>
</main>
<?php page_end(); ?>
