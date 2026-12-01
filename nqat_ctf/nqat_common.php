<?php
/**
 * NQAT-CTF Common Functions
 * Shared utilities for the Database Security CTF module.
 * Uses the main portal's config.php, functions.php, and authorization.php.
 */

if (!defined('PORTAL_BASE')) {
    define('PORTAL_BASE', '../');
}
require_once __DIR__ . '/../functions.php';

const NQAT_ENV_TTL_HOURS = 2;

// ── Lab data helpers ───────────────────────────────────────────────

function nqat_is_admin(PDO $pdo): bool {
    return has_permission($pdo, 'users.manage_roles');
}

function nqat_get_all_labs(PDO $pdo): array {
    return $pdo->query('SELECT * FROM nqat_labs ORDER BY lab_number')->fetchAll();
}

function nqat_get_lab(PDO $pdo, string $slug): ?array {
    $stmt = $pdo->prepare('SELECT * FROM nqat_labs WHERE slug = ? LIMIT 1');
    $stmt->execute([$slug]);
    $lab = $stmt->fetch();
    return $lab ?: null;
}

function nqat_user_scores(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare('SELECT lab_id, points, solved_at, solve_time_seconds FROM nqat_scores WHERE user_id = ?');
    $stmt->execute([$userId]);
    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $map[(int)$row['lab_id']] = $row;
    }
    return $map;
}

function nqat_total_score(PDO $pdo, int $userId): int {
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(points), 0) FROM nqat_scores WHERE user_id = ?');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function nqat_leaderboard(PDO $pdo, int $limit = 25): array {
    $stmt = $pdo->prepare(
        'SELECT u.user_id, u.full_name, u.username, SUM(s.points) AS total_points,
                COUNT(s.score_id) AS labs_solved,
                MAX(s.solved_at) AS last_solve
         FROM nqat_scores s
         JOIN users u ON u.user_id = s.user_id
         GROUP BY u.user_id, u.full_name, u.username
         ORDER BY total_points DESC, last_solve ASC
         LIMIT ?'
    );
    $stmt->bindValue(1, max(1, min(100, $limit)), PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

// ── Isolated Environment Helpers ───────────────────────────────────

function nqat_env_db_name(int $labNumber, int $userId): string {
    return 'nqat_lab' . $labNumber . '_u' . $userId;
}

function nqat_env_db_user(int $labNumber, int $userId): string {
    return 'nqat_l' . $labNumber . '_u' . $userId;
}

function nqat_active_session(PDO $pdo, int $userId, int $labId): ?array {
    $stmt = $pdo->prepare(
        'SELECT * FROM nqat_sessions
         WHERE user_id = ? AND lab_id = ? AND status = "running"
         ORDER BY session_id DESC LIMIT 1'
    );
    $stmt->execute([$userId, $labId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function nqat_split_sql_statements(string $sql): array {
    $lines = preg_split('/\R/', $sql);
    $cleaned = [];
    foreach ($lines as $line) {
        if (preg_match('/^\s*--/', $line)) {
            continue;
        }
        $cleaned[] = $line;
    }
    $joined = implode("\n", $cleaned);
    $parts = explode(';', $joined);
    $statements = [];
    foreach ($parts as $part) {
        $stmt = trim($part);
        if ($stmt !== '') {
            $statements[] = $stmt;
        }
    }
    return $statements;
}

function nqat_drop_isolated_resources(PDO $pdo, string $dbName, ?string $dbUser): void {
    try {
        if (preg_match('/^nqat_lab\d+_u\d+$/', $dbName)) {
            $pdo->exec('DROP DATABASE IF EXISTS `' . $dbName . '`');
        }
    } catch (PDOException $e) {
        // Ignore cleanup drop errors
    }
    if ($dbUser !== null && preg_match('/^nqat_l\d+_u\d+$/', $dbUser)) {
        try {
            $pdo->exec("DROP USER IF EXISTS '" . $dbUser . "'@'127.0.0.1'");
            $pdo->exec("DROP USER IF EXISTS '" . $dbUser . "'@'localhost'");
            $pdo->exec('FLUSH PRIVILEGES');
        } catch (PDOException $e) {
            // Ignore user cleanup errors
        }
    }
}

function nqat_cleanup_expired(PDO $pdo): int {
    $expired = $pdo->query(
        'SELECT session_id, db_name, db_user
         FROM nqat_sessions
         WHERE status = "running" AND expires_at IS NOT NULL AND expires_at < NOW()'
    )->fetchAll();

    $count = 0;
    $upd = $pdo->prepare('UPDATE nqat_sessions SET status = "stopped", stopped_at = CURRENT_TIMESTAMP WHERE session_id = ?');
    foreach ($expired as $row) {
        nqat_drop_isolated_resources($pdo, $row['db_name'], $row['db_user'] ?? null);
        $upd->execute([(int)$row['session_id']]);
        $count++;
    }
    return $count;
}

function nqat_start_env(PDO $pdo, int $userId, array $lab): array {
    nqat_cleanup_expired($pdo);

    $existing = nqat_active_session($pdo, $userId, (int)$lab['lab_id']);
    if ($existing) {
        return ['ok' => true, 'session' => $existing, 'message' => 'Environment already running'];
    }

    $labNum = (int)$lab['lab_number'];
    $dbName = nqat_env_db_name($labNum, $userId);
    $dbUser = nqat_env_db_user($labNum, $userId);
    $dbPass = bin2hex(random_bytes(16));

    $sqlFile = __DIR__ . '/envs/lab' . str_pad((string)$labNum, 2, '0', STR_PAD_LEFT) . '_' . $lab['slug'] . '.sql';
    if (!file_exists($sqlFile)) {
        return ['ok' => false, 'message' => 'Lab environment seed file not found'];
    }

    try {
        // Recreate clean isolated database
        nqat_drop_isolated_resources($pdo, $dbName, $dbUser);
        $pdo->exec('CREATE DATABASE `' . $dbName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo->exec('USE `' . $dbName . '`');

        $statements = nqat_split_sql_statements((string)file_get_contents($sqlFile));
        foreach ($statements as $statement) {
            $pdo->exec($statement);
        }

        // Create least-privilege read-only lab user scoped strictly to this user's lab DB with resource limits
        $quotedPass = $pdo->quote($dbPass);
        $pdo->exec(
            "CREATE USER '" . $dbUser . "'@'127.0.0.1' IDENTIFIED BY " . $quotedPass .
            " WITH MAX_QUERIES_PER_HOUR 500 MAX_USER_CONNECTIONS 5"
        );
        $pdo->exec("GRANT SELECT ON `" . $dbName . "`.* TO '" . $dbUser . "'@'127.0.0.1'");
        $pdo->exec('FLUSH PRIVILEGES');
    } catch (PDOException $e) {
        try { $pdo->exec('USE `' . DB_NAME . '`'); } catch (PDOException $ignored) {}
        nqat_drop_isolated_resources($pdo, $dbName, $dbUser);
        return ['ok' => false, 'message' => 'Failed to provision isolated lab environment'];
    }

    try { $pdo->exec('USE `' . DB_NAME . '`'); } catch (PDOException $ignored) {}

    $stmt = $pdo->prepare(
        'INSERT INTO nqat_sessions (user_id, lab_id, db_name, db_user, db_pass, status, expires_at)
         VALUES (?, ?, ?, ?, ?, "running", DATE_ADD(NOW(), INTERVAL ? HOUR))'
    );
    $stmt->execute([$userId, (int)$lab['lab_id'], $dbName, $dbUser, $dbPass, NQAT_ENV_TTL_HOURS]);

    audit_decision($pdo, 'nqat.lab.start', 'nqat_lab', $lab['slug'], true,
        'Started isolated lab environment ' . $dbName . ' (user ' . $dbUser . ')');

    $session = nqat_active_session($pdo, $userId, (int)$lab['lab_id']);
    if ($session) {
        unset($session['db_pass']);
    }
    return ['ok' => true, 'session' => $session, 'message' => 'Isolated environment started'];
}

function nqat_stop_env(PDO $pdo, int $userId, array $lab): array {
    $session = nqat_active_session($pdo, $userId, (int)$lab['lab_id']);
    if (!$session) {
        return ['ok' => true, 'message' => 'No active environment'];
    }

    nqat_drop_isolated_resources($pdo, $session['db_name'], $session['db_user'] ?? null);

    $stmt = $pdo->prepare(
        'UPDATE nqat_sessions SET status = "stopped", stopped_at = CURRENT_TIMESTAMP
         WHERE session_id = ?'
    );
    $stmt->execute([(int)$session['session_id']]);

    audit_decision($pdo, 'nqat.lab.stop', 'nqat_lab', $lab['slug'], true,
        'Stopped and cleaned up lab environment ' . $session['db_name']);

    return ['ok' => true, 'message' => 'Environment stopped and cleaned up'];
}

function nqat_reset_env(PDO $pdo, int $userId, array $lab): array {
    nqat_stop_env($pdo, $userId, $lab);
    return nqat_start_env($pdo, $userId, $lab);
}

// ── Isolated Lab DB Connection (Never Production Credentials) ──────

function nqat_open_lab_pdo(array $session): PDO {
    $dbName = $session['db_name'];
    $dbUser = $session['db_user'] ?? '';
    $dbPass = $session['db_pass'] ?? '';
    if ($dbUser === '' || $dbPass === '') {
        throw new RuntimeException('Isolated lab credentials unavailable. Reset the lab environment.');
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if (defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')) {
        $options[PDO::MYSQL_ATTR_MULTI_STATEMENTS] = false;
    }

    return new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . $dbName . ';charset=utf8mb4',
        $dbUser,
        $dbPass,
        $options
    );
}

// ── Flag Validation ────────────────────────────────────────────────

function nqat_validate_flag(PDO $pdo, int $userId, array $lab, string $submittedFlag): array {
    $submittedFlag = trim($submittedFlag);
    $labId = (int)$lab['lab_id'];

    // Check if already solved (prevent duplicate points)
    $existing = $pdo->prepare('SELECT score_id FROM nqat_scores WHERE user_id = ? AND lab_id = ?');
    $existing->execute([$userId, $labId]);
    $alreadySolved = (bool)$existing->fetchColumn();

    $isCorrect = password_verify($submittedFlag, $lab['flag_hash']);

    // Record submission history
    $stmt = $pdo->prepare(
        'INSERT INTO nqat_submissions (user_id, lab_id, submitted_flag, is_correct, ip_address)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $userId, $labId,
        mb_substr($submittedFlag, 0, 255),
        $isCorrect ? 1 : 0,
        substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45)
    ]);

    if ($isCorrect && !$alreadySolved) {
        $sessionStmt = $pdo->prepare(
            'SELECT session_id, db_name, db_user, started_at FROM nqat_sessions
             WHERE user_id = ? AND lab_id = ? AND status = "running"
             ORDER BY session_id DESC LIMIT 1'
        );
        $sessionStmt->execute([$userId, $labId]);
        $activeSession = $sessionStmt->fetch();
        $startedAt = $activeSession ? $activeSession['started_at'] : null;
        $solveTime = $startedAt ? max(1, time() - strtotime($startedAt)) : null;

        $points = (int)$lab['points'];
        $stmt = $pdo->prepare(
            'INSERT INTO nqat_scores (user_id, lab_id, points, solve_time_seconds)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE points = VALUES(points)'
        );
        $stmt->execute([$userId, $labId, $points, $solveTime]);

        if ($activeSession) {
            nqat_drop_isolated_resources($pdo, $activeSession['db_name'], $activeSession['db_user'] ?? null);
            $pdo->prepare(
                'UPDATE nqat_sessions SET status = "completed", stopped_at = CURRENT_TIMESTAMP
                 WHERE session_id = ?'
            )->execute([(int)$activeSession['session_id']]);
        }

        // Record completion in main portal grades table (score column is 0-100 percentage)
        $gradeCode = 'NQAT-' . str_pad((string)$lab['lab_number'], 2, '0', STR_PAD_LEFT);
        $pdo->prepare(
            "INSERT INTO grades (user_id, course_code, course_name, score, feedback, grade_type)
             VALUES (?, ?, ?, ?, ?, 'lab')
             ON DUPLICATE KEY UPDATE score = VALUES(score), feedback = VALUES(feedback)"
        )->execute([
            $userId,
            $gradeCode,
            $lab['title'],
            100.00,
            'NQAT-CTF solved (+' . $points . ' CTF pts). Solve time: ' . ($solveTime ? gmdate('H:i:s', $solveTime) : 'N/A')
        ]);

        audit_decision($pdo, 'nqat.flag.correct', 'nqat_lab', $lab['slug'], true,
            'Flag accepted, ' . $points . ' points awarded');

        return [
            'ok' => true,
            'correct' => true,
            'already_solved' => false,
            'points' => $points,
            'solve_time' => $solveTime,
            'lab_title' => $lab['title'],
            'total_score' => nqat_total_score($pdo, $userId),
            'message' => 'FLAG ACCEPTED'
        ];
    }

    if ($isCorrect && $alreadySolved) {
        audit_decision($pdo, 'nqat.flag.duplicate', 'nqat_lab', $lab['slug'], true,
            'Correct flag resubmitted, no additional points');
        return [
            'ok' => true,
            'correct' => true,
            'already_solved' => true,
            'points' => 0,
            'total_score' => nqat_total_score($pdo, $userId),
            'message' => 'Correct flag — already solved, no additional points'
        ];
    }

    audit_decision($pdo, 'nqat.flag.incorrect', 'nqat_lab', $lab['slug'], false,
        'Incorrect flag submission');
    return [
        'ok' => true,
        'correct' => false,
        'already_solved' => false,
        'points' => 0,
        'message' => 'INCORRECT FLAG'
    ];
}

// ── Isolated Lab Query Helpers ─────────────────────────────────────

function nqat_lab_query(array $session, string $sql): array {
    try {
        $labPdo = nqat_open_lab_pdo($session);
        $stmt = $labPdo->query($sql);
        $rows = $stmt ? $stmt->fetchAll() : [];
        return ['ok' => true, 'rows' => $rows, 'count' => count($rows)];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage(), 'rows' => []];
    }
}

// Lab 03: intentionally vulnerable search on isolated DB (never touches production DB)
function nqat_lab03_vulnerable_search(array $session, string $searchTerm): array {
    $sql = "SELECT product_id, product_name, category, price FROM products WHERE product_name LIKE '%$searchTerm%'";
    try {
        $labPdo = nqat_open_lab_pdo($session);
        $stmt = $labPdo->query($sql);
        $rows = $stmt ? $stmt->fetchAll() : [];
        return ['ok' => true, 'rows' => $rows, 'query' => $sql, 'mode' => 'vulnerable'];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage(), 'rows' => [], 'query' => $sql, 'mode' => 'vulnerable'];
    }
}

// Lab 03: parameterized query demonstration for side-by-side comparison
function nqat_lab03_safe_search(array $session, string $searchTerm): array {
    $template = "SELECT product_id, product_name, category, price FROM products WHERE product_name LIKE ?";
    try {
        $labPdo = nqat_open_lab_pdo($session);
        $stmt = $labPdo->prepare($template);
        $stmt->execute(['%' . $searchTerm . '%']);
        $rows = $stmt->fetchAll();
        return ['ok' => true, 'rows' => $rows, 'query' => $template . ' [bound: ' . json_encode('%' . $searchTerm . '%') . ']', 'mode' => 'parameterized'];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage(), 'rows' => [], 'query' => $template, 'mode' => 'parameterized'];
    }
}
