<?php
/**
 * NQAT-CTF — Individual Lab Detail, Isolated Terminal & Flag Submission
 */
require_once __DIR__ . '/nqat_common.php';
require_login();
require_permission($pdo, 'labs.practice');
require_abac($pdo, 'labs.practice', 'training_lab', '', 1);

nqat_cleanup_expired($pdo);

$slug = trim((string)($_GET['lab'] ?? ''));
$lab = $slug !== '' ? nqat_get_lab($pdo, $slug) : null;

if (!$lab) {
    http_response_code(404);
    ?>
    <!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lab Not Found | NQAT-CTF</title><link rel="stylesheet" href="<?= e(PORTAL_BASE) ?>assets/style.css"><link rel="stylesheet" href="assets/nqat.css"></head>
    <body class="nqat-page"><?php nav(); ?><div class="nqat-container"><div class="nqat-panel"><h3>Lab not found</h3><p>Return to the Database Security Labs overview to select an active lab.</p><a class="nqat-btn nqat-btn-gold" style="max-width:260px;margin-top:16px;" href="nqat_labs.php">← All NQAT-CTF Labs</a></div></div><?php page_end(); ?></body></html>
    <?php
    exit;
}

if (!$lab['is_active']) {
    http_response_code(403);
    ?>
    <!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Phase 2 Lab | NQAT-CTF</title><link rel="stylesheet" href="<?= e(PORTAL_BASE) ?>assets/style.css"><link rel="stylesheet" href="assets/nqat.css"></head>
    <body class="nqat-page"><?php nav(); ?><div class="nqat-container"><div class="nqat-panel"><div class="nqat-panel-header"><span>PHASE 2 • LOCKED</span></div><h3><?= e($lab['title']) ?></h3><p>This lab belongs to Phase 2 (Labs 04–10) and is not yet unlocked.</p><a class="nqat-btn nqat-btn-gold" style="max-width:260px;margin-top:16px;" href="nqat_labs.php">← Back to Active Labs</a></div></div><?php page_end(); ?></body></html>
    <?php
    exit;
}

$userId = current_user_id();
$labId = (int)$lab['lab_id'];
$labNum = (int)$lab['lab_number'];
$scores = nqat_user_scores($pdo, $userId);
$solveRecord = $scores[$labId] ?? null;
$solved = $solveRecord !== null;
$isAdmin = nqat_is_admin($pdo);

$objectives = array_filter(array_map('trim', explode("\n", (string)$lab['objectives'])));
$hints = array_filter(array_map('trim', explode("\n", (string)$lab['hints'])));
$diffColors = ['easy' => 'easy', 'medium' => 'medium', 'hard' => 'hard', 'insane' => 'insane'];
$diff = $diffColors[$lab['difficulty']] ?? 'medium';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>LAB <?= str_pad((string)$labNum, 2, '0', STR_PAD_LEFT) ?>: <?= e($lab['title']) ?> | NQAT-CTF</title>
    <link rel="stylesheet" href="<?= e(PORTAL_BASE) ?>assets/style.css">
    <link rel="stylesheet" href="assets/nqat.css">
</head>
<body class="nqat-page">

<?php nav(); ?>

<div class="nqat-container">

    <div class="nqat-header">
        <div class="nqat-breadcrumb">
            <a href="<?= e(PORTAL_BASE) ?>labs.php">Lab Room</a>
            <span class="sep">›</span>
            <a href="nqat_labs.php">Database Security CTF</a>
            <span class="sep">›</span>
            <span>LAB <?= str_pad((string)$labNum, 2, '0', STR_PAD_LEFT) ?></span>
        </div>
        <h1 class="nqat-title">LAB <?= str_pad((string)$labNum, 2, '0', STR_PAD_LEFT) ?>: <span class="gold"><?= e($lab['title']) ?></span></h1>
        <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:14px;">
            <span class="nqat-badge nqat-badge-<?= $diff ?>"><?= strtoupper($lab['difficulty']) ?></span>
            <span class="nqat-badge nqat-badge-points"><?= (int)$lab['points'] ?> PTS</span>
            <span class="nqat-badge"><?= e($lab['topic']) ?></span>
            <span id="headerSolvedBadge" class="nqat-badge nqat-badge-solved" style="display:<?= $solved ? 'inline-flex' : 'none' ?>;">✓ SOLVED</span>
        </div>
    </div>

    <div class="nqat-lab-layout">

        <!-- Main Column -->
        <div class="nqat-lab-main">

            <section class="nqat-panel">
                <div class="nqat-panel-header">
                    <span>SCENARIO BRIEFING</span>
                    <span>ISOLATED SANDBOX</span>
                </div>
                <h3>Mission Overview</h3>
                <p><?= e($lab['scenario']) ?></p>

                <?php if ($objectives): ?>
                    <div class="nqat-panel-header" style="margin-top:24px;"><span>LEARNING OBJECTIVES</span></div>
                    <ul>
                        <?php foreach ($objectives as $obj): ?>
                            <li><?= e($obj) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <!-- Practical Lab Terminal -->
            <section class="nqat-panel" style="padding:0; overflow:hidden;">
                <div class="nqat-terminal">
                    <div class="nqat-terminal-bar">
                        <div class="dots">
                            <span class="dot dot-r"></span>
                            <span class="dot dot-y"></span>
                            <span class="dot dot-g"></span>
                        </div>
                        <div class="title">
                            <?php if ($labNum === 1): ?>
                                NQAT-SQL AUDIT CONSOLE — ISOLATED TARGET
                            <?php elseif ($labNum === 2): ?>
                                SECURENOTE API EXPLORER — ROLE: ANALYST (ID #3)
                            <?php else: ?>
                                BYTEMART PRODUCT SEARCH — SQLI VS PARAMETERIZED
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($labNum === 1): ?>
                        <div class="nqat-quick-btns">
                            <button type="button" class="nqat-quick-btn" onclick="NQAT.lab01Query('SHOW TABLES;')">SHOW TABLES;</button>
                            <button type="button" class="nqat-quick-btn" onclick="NQAT.lab01Query('SELECT user_id, username, full_name, role_name, is_active FROM company_users;')">List Users</button>
                            <button type="button" class="nqat-quick-btn" onclick="NQAT.lab01Query('SELECT * FROM db_roles;')">List Roles</button>
                            <button type="button" class="nqat-quick-btn" onclick="NQAT.lab01Query('SELECT * FROM db_privileges;')">Inspect Privileges</button>
                        </div>
                    <?php elseif ($labNum === 2): ?>
                        <div class="nqat-quick-btns">
                            <button type="button" class="nqat-quick-btn" onclick="NQAT.lab02ListNotes()">GET /api/notes (List My Notes)</button>
                            <button type="button" class="nqat-quick-btn" onclick="NQAT.lab02ViewNote(3)">GET /api/notes/3 (Own)</button>
                            <button type="button" class="nqat-quick-btn" onclick="NQAT.lab02ViewNote(4)">GET /api/notes/4 (Own)</button>
                        </div>
                    <?php elseif ($labNum === 3): ?>
                        <div class="nqat-quick-btns">
                            <button type="button" class="nqat-quick-btn" onclick="document.getElementById('lab03Search').value='SecureKey'; NQAT.lab03Search('vulnerable');">Sample: SecureKey</button>
                            <button type="button" class="nqat-quick-btn" onclick="document.getElementById('lab03Search').value='Firewall'; NQAT.lab03Search('vulnerable');">Sample: Firewall</button>
                        </div>
                    <?php endif; ?>

                    <div class="nqat-terminal-body" id="terminalBody">
                        <div class="info">NQAT-CTF Practical Console ready. Click START LAB in the right panel to spin up your isolated database.</div>
                    </div>

                    <?php if ($labNum === 1): ?>
                        <div class="nqat-input-row">
                            <input id="lab01Input" type="text" placeholder="Enter read-only audit SQL (e.g. SELECT * FROM company_users;)" autocomplete="off">
                            <button type="button" onclick="NQAT.lab01Query()">RUN SQL</button>
                        </div>
                    <?php elseif ($labNum === 2): ?>
                        <div class="nqat-input-row">
                            <input id="lab02NoteId" type="number" min="1" placeholder="Enter note_id to request (e.g. 3)" autocomplete="off">
                            <button type="button" onclick="NQAT.lab02ViewNote()">FETCH NOTE</button>
                        </div>
                    <?php elseif ($labNum === 3): ?>
                        <div class="nqat-input-row">
                            <input id="lab03Search" type="text" placeholder="Search products (try payloads or normal keywords)..." autocomplete="off">
                            <button type="button" onclick="NQAT.lab03Search('vulnerable')">SEARCH (VULN)</button>
                            <button type="button" class="nqat-btn-secondary-inline" onclick="NQAT.lab03Search('parameterized')">TEST PARAMETERIZED</button>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <?php if ($isAdmin && !empty($lab['admin_solution'])): ?>
                <section class="nqat-admin-solution">
                    <div class="nqat-panel-header">
                        <span>ADMINISTRATOR ONLY • SOLUTION &amp; REMEDIATION</span>
                        <span>RBAC PROTECTED</span>
                    </div>
                    <p style="font-size:13px; color:#e8e6e3; margin:0;">Visible only to users with <code>users.manage_roles</code> permission.</p>
                    <pre><?= e($lab['admin_solution']) ?></pre>
                </section>
            <?php endif; ?>

        </div>

        <!-- Sidebar Column -->
        <aside class="nqat-sidebar">

            <div class="nqat-panel" style="padding:20px;">
                <div class="nqat-panel-header" style="margin-bottom:12px;"><span>ENVIRONMENT STATUS</span></div>
                <div class="nqat-status">
                    <span id="statusDot" class="nqat-status-dot stopped"></span>
                    <span id="statusLabel" style="font-weight:700;">STOPPED</span>
                </div>
                <div id="envMetaInfo" class="nqat-env-meta">Click START LAB to provision an isolated per-player database.</div>
            </div>

            <div class="nqat-panel" style="padding:20px; display:flex; flex-direction:column; gap:10px;">
                <div class="nqat-panel-header" style="margin-bottom:6px;"><span>LAB CONTROLS</span></div>
                <button id="startBtn" type="button" class="nqat-btn nqat-btn-gold" onclick="NQAT.startLab()">START LAB</button>
                <button id="resetBtn" type="button" class="nqat-btn nqat-btn-outline" onclick="NQAT.resetLab()" disabled>RESET LAB</button>
                <button id="stopBtn" type="button" class="nqat-btn nqat-btn-danger" onclick="NQAT.stopLab()" disabled>STOP LAB</button>
            </div>

            <div class="nqat-panel" style="padding:20px;">
                <div class="nqat-panel-header" style="margin-bottom:12px;"><span>SUBMIT FLAG</span></div>
                <div class="nqat-flag-form">
                    <input id="flagInput" class="nqat-flag-input" type="text" placeholder="NQAT{...}" autocomplete="off">
                    <button id="submitBtn" type="button" class="nqat-btn nqat-btn-gold" onclick="NQAT.submitFlag()">SUBMIT FLAG</button>
                    <div id="flagFeedback" style="display:none; margin-top:8px;"></div>
                </div>
                <?php if ($solved): ?>
                    <div class="success" style="margin-top:12px;">
                        Already solved on <?= e($solveRecord['solved_at']) ?> (+<?= (int)$solveRecord['points'] ?> pts).
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($hints): ?>
                <details class="nqat-hints">
                    <summary>HINTS (<?= count($hints) ?>)</summary>
                    <div class="hint-list">
                        <?php foreach ($hints as $idx => $hint): ?>
                            <div class="hint-item"><strong>Hint <?= $idx + 1 ?>:</strong> <?= e($hint) ?></div>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endif; ?>

            <a href="nqat_labs.php" class="nqat-btn nqat-btn-outline">← All NQAT-CTF Labs</a>
            <a href="nqat_leaderboard.php" class="nqat-btn nqat-btn-outline">View Leaderboard →</a>

        </aside>

    </div>

</div>

<!-- GOLD LAB SOLVED Overlay -->
<div class="nqat-solved-overlay" id="solvedOverlay" role="dialog" aria-modal="true" aria-labelledby="solvedTitle">
    <div class="nqat-solved-card">
        <div class="nqat-solved-icon">✦</div>
        <div class="nqat-solved-label">GOLD LAB SOLVED</div>
        <h2 class="nqat-solved-title" id="solvedTitle"><?= e($lab['title']) ?></h2>
        <div class="nqat-solved-points">+<?= (int)$lab['points'] ?> <small>POINTS</small></div>
        <div class="nqat-solved-time">Completion recorded</div>
        <div class="nqat-solved-close" style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap;">
            <button type="button" class="nqat-btn nqat-btn-gold" style="width:auto;" onclick="NQAT.closeSolved()">Continue</button>
            <a href="nqat_labs.php" class="nqat-btn nqat-btn-outline" style="width:auto;">All Labs</a>
        </div>
    </div>
</div>

<script src="assets/nqat.js"></script>
<script>
    NQAT.init(<?= json_encode(csrf_token()) ?>, <?= json_encode($lab['slug']) ?>);
</script>
<?php page_end(); ?>
