<?php
/**
 * NQAT-CTF — Database Security Labs Listing
 */
require_once __DIR__ . '/nqat_common.php';
require_login();
require_permission($pdo, 'labs.practice');
require_abac($pdo, 'labs.practice', 'training_lab', '', 1);

nqat_cleanup_expired($pdo);

$labs = nqat_get_all_labs($pdo);
$userId = current_user_id();
$scores = nqat_user_scores($pdo, $userId);
$totalScore = nqat_total_score($pdo, $userId);
$phase1Labs = array_filter($labs, fn($l) => (bool)$l['is_active']);
$phase2Labs = array_filter($labs, fn($l) => !(bool)$l['is_active']);
$solvedCount = count($scores);
$phase1Points = array_sum(array_column($phase1Labs, 'points'));
$allPoints = array_sum(array_column($labs, 'points'));

$diffColors = ['easy' => 'easy', 'medium' => 'medium', 'hard' => 'hard', 'insane' => 'insane'];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Database Security Labs | NQAT-CTF</title>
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
            <span>NQAT-CTF • Database Security</span>
        </div>
        <h1 class="nqat-title">NQAT-CTF <span class="gold">Database Security.</span></h1>
        <p class="nqat-subtitle">Hands-on Database Security CTF track. Launch your own isolated lab database, investigate realistic misconfigurations and vulnerabilities, and submit the flag (<code>NQAT{...}</code>) to earn points.</p>
        <?php render_access_context($pdo); ?>
    </div>

    <div class="nqat-stats">
        <div class="nqat-stat">
            <div class="nqat-stat-label">NQAT-CTF Score</div>
            <div class="nqat-stat-value"><?= $totalScore ?></div>
            <div class="nqat-stat-note">of <?= $phase1Points ?> Phase 1 pts (<?= $allPoints ?> total)</div>
        </div>
        <div class="nqat-stat">
            <div class="nqat-stat-label">Phase 1 Solved</div>
            <div class="nqat-stat-value"><?= $solvedCount ?> / <?= count($phase1Labs) ?></div>
            <div class="nqat-stat-note"><?= count($labs) ?> labs across 2 phases</div>
        </div>
        <div class="nqat-stat">
            <div class="nqat-stat-label">Progress</div>
            <div class="nqat-stat-value"><?= count($phase1Labs) > 0 ? round(($solvedCount / count($phase1Labs)) * 100) : 0 ?>%</div>
            <div class="nqat-stat-note">Active phase completion</div>
        </div>
        <div class="nqat-stat">
            <a href="nqat_leaderboard.php" style="text-decoration:none; color:inherit; display:block;">
                <div class="nqat-stat-label">Leaderboard</div>
                <div class="nqat-stat-value" style="font-size:18px;">View Rankings →</div>
                <div class="nqat-stat-note">Top CTF performers</div>
            </a>
        </div>
    </div>

    <div class="nqat-section-label">Phase 1 — Active Database Security Labs (01–03)</div>
    <div class="nqat-lab-grid">
        <?php foreach ($phase1Labs as $lab):
            $labId = (int)$lab['lab_id'];
            $solved = isset($scores[$labId]);
            $diff = $diffColors[$lab['difficulty']] ?? 'medium';
            $cardClass = 'nqat-lab-card' . ($solved ? ' solved' : '');
        ?>
            <a href="nqat_lab.php?lab=<?= e($lab['slug']) ?>" class="<?= $cardClass ?>">
                <div class="nqat-lab-num"><?= str_pad((string)$lab['lab_number'], 2, '0', STR_PAD_LEFT) ?></div>
                <div class="nqat-lab-info">
                    <div class="topic"><?= e($lab['topic']) ?></div>
                    <h3><?= e($lab['title']) ?></h3>
                    <p><?= e($lab['description']) ?></p>
                </div>
                <div class="nqat-lab-meta">
                    <?php if ($solved): ?>
                        <span class="nqat-badge nqat-badge-solved">✓ SOLVED</span>
                    <?php endif; ?>
                    <span class="nqat-badge nqat-badge-<?= $diff ?>"><?= strtoupper($lab['difficulty']) ?></span>
                    <span class="nqat-badge nqat-badge-points"><?= (int)$lab['points'] ?> PTS</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="nqat-section-label">Phase 2 — Upcoming Database Security Labs (04–10)</div>
    <div class="nqat-lab-grid">
        <?php foreach ($phase2Labs as $lab):
            $diff = $diffColors[$lab['difficulty']] ?? 'medium';
        ?>
            <div class="nqat-lab-card locked">
                <div class="nqat-lab-num"><?= str_pad((string)$lab['lab_number'], 2, '0', STR_PAD_LEFT) ?></div>
                <div class="nqat-lab-info">
                    <div class="topic"><?= e($lab['topic']) ?></div>
                    <h3><?= e($lab['title']) ?></h3>
                    <p><?= e($lab['description']) ?></p>
                </div>
                <div class="nqat-lab-meta">
                    <span class="nqat-badge nqat-badge-locked">PHASE 2</span>
                    <span class="nqat-badge nqat-badge-<?= $diff ?>"><?= strtoupper($lab['difficulty']) ?></span>
                    <span class="nqat-badge nqat-badge-points"><?= (int)$lab['points'] ?> PTS</span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<?php page_end(); ?>
