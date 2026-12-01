<?php
/**
 * NQAT-CTF — Database Security Leaderboard
 */
require_once __DIR__ . '/nqat_common.php';
require_login();
require_permission($pdo, 'labs.practice');
require_abac($pdo, 'labs.practice', 'training_lab', '', 1);

$leaders = nqat_leaderboard($pdo, 25);
$myId = current_user_id();
$myScore = nqat_total_score($pdo, $myId);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Leaderboard | NQAT-CTF</title>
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
            <span>Leaderboard</span>
        </div>
        <h1 class="nqat-title">NQAT-CTF <span class="gold">Leaderboard.</span></h1>
        <p class="nqat-subtitle">Ranked by total points earned in the Database Security Labs, with earliest last-solve timestamp breaking ties.</p>
    </div>

    <div class="nqat-stats">
        <div class="nqat-stat">
            <div class="nqat-stat-label">Your Current Score</div>
            <div class="nqat-stat-value"><?= $myScore ?> PTS</div>
        </div>
        <div class="nqat-stat">
            <a href="nqat_labs.php" style="text-decoration:none; color:inherit; display:block;">
                <div class="nqat-stat-label">Return to Labs</div>
                <div class="nqat-stat-value" style="font-size:18px;">← Database Labs</div>
            </a>
        </div>
    </div>

    <div class="nqat-panel">
        <div class="nqat-panel-header"><span>TOP PERFORMERS</span><span>PHASE 1 STANDINGS</span></div>
        <div class="table-wrap">
            <table class="nqat-lb-table">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Player</th>
                        <th>Labs Solved</th>
                        <th>Total Score</th>
                        <th>Last Solve</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($leaders as $idx => $row):
                    $isMe = ((int)$row['user_id'] === $myId);
                ?>
                    <tr style="<?= $isMe ? 'background:rgba(212,175,55,.08);' : '' ?>">
                        <td class="nqat-lb-rank">#<?= $idx + 1 ?></td>
                        <td class="nqat-lb-name">
                            <?= e($row['full_name']) ?>
                            <small style="color:var(--nq-muted);">(@<?= e($row['username']) ?>)</small>
                            <?php if ($isMe): ?>
                                <span class="nqat-badge nqat-badge-points" style="margin-left:8px;">YOU</span>
                            <?php endif; ?>
                        </td>
                        <td><?= (int)$row['labs_solved'] ?></td>
                        <td class="nqat-lb-score"><?= (int)$row['total_points'] ?> PTS</td>
                        <td style="color:var(--nq-muted);"><?= e($row['last_solve']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$leaders): ?>
                    <tr><td colspan="5" style="color:var(--nq-muted);">No labs solved yet. Be the first on the board!</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php page_end(); ?>
