<?php
/**
 * NQAT-CTF AJAX API
 * Handles: start, stop, reset, submit, interact, status
 * Returns JSON on all requests including auth/RBAC/ABAC errors.
 */
require_once __DIR__ . '/nqat_common.php';

header('Content-Type: application/json; charset=utf-8');

if (!logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Authentication required']);
    exit;
}

if (!has_permission($pdo, 'labs.practice')) {
    audit_decision($pdo, 'labs.practice', 'nqat_api', null, false, 'Missing RBAC permission or inactive account');
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Access denied by RBAC policy']);
    exit;
}

$abac = abac_evaluate($pdo, '', 1, null, false, 'labs.practice', 'training_lab');
if (!$abac['allowed']) {
    audit_decision($pdo, 'labs.practice', 'nqat_api', null, false, $abac['reason']);
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Access denied by ABAC policy: ' . $abac['reason']]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'POST required']);
    exit;
}

if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    http_response_code(419);
    echo json_encode(['ok' => false, 'message' => 'Invalid CSRF token. Reload the page.']);
    exit;
}

$action = $_POST['action'] ?? '';
$slug   = $_POST['slug'] ?? '';

if ($action === '' || $slug === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Missing action or lab slug']);
    exit;
}

$lab = nqat_get_lab($pdo, $slug);
if (!$lab) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Lab not found']);
    exit;
}

if (!$lab['is_active']) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'This lab is not yet available (Phase 2)']);
    exit;
}

$userId = current_user_id();
nqat_cleanup_expired($pdo);

switch ($action) {
    case 'start':
        echo json_encode(nqat_start_env($pdo, $userId, $lab));
        break;

    case 'stop':
        echo json_encode(nqat_stop_env($pdo, $userId, $lab));
        break;

    case 'reset':
        echo json_encode(nqat_reset_env($pdo, $userId, $lab));
        break;

    case 'submit':
        $flag = $_POST['flag'] ?? '';
        if (trim($flag) === '') {
            echo json_encode(['ok' => false, 'correct' => false, 'message' => 'No flag provided']);
            break;
        }
        echo json_encode(nqat_validate_flag($pdo, $userId, $lab, $flag));
        break;

    case 'interact':
        $session = nqat_active_session($pdo, $userId, (int)$lab['lab_id']);
        if (!$session) {
            echo json_encode(['ok' => false, 'message' => 'Environment is stopped. Click START LAB first.']);
            break;
        }
        $labNum = (int)$lab['lab_number'];
        $query  = trim((string)($_POST['query'] ?? ''));

        if ($labNum === 1) {
            if ($query === '') {
                echo json_encode(['ok' => false, 'message' => 'Enter a SQL query (e.g. SHOW TABLES; or SELECT * FROM company_users;)']);
                break;
            }
            if (!preg_match('/^\s*(select|show|describe|desc|explain)\b/i', $query)) {
                echo json_encode(['ok' => false, 'message' => 'Only read-only SELECT / SHOW / DESCRIBE audit queries are allowed in Lab 01']);
                break;
            }
            echo json_encode(nqat_lab_query($session, $query));
        } elseif ($labNum === 2) {
            // Simulated authenticated session is always user_id = 3 (analyst)
            $simUserId = 3;
            $noteId = (int)($_POST['note_id'] ?? 0);

            if ($query === 'list_notes') {
                echo json_encode(nqat_lab_query(
                    $session,
                    "SELECT note_id, user_id, title, classification, created_at FROM notes WHERE user_id = $simUserId ORDER BY note_id"
                ));
            } elseif ($query === 'view_note') {
                if ($noteId < 1) {
                    echo json_encode(['ok' => false, 'message' => 'Provide a valid numeric note_id']);
                    break;
                }
                // INTENTIONALLY VULNERABLE: no ownership or role check on note_id
                echo json_encode(nqat_lab_query(
                    $session,
                    "SELECT note_id, user_id, title, content, classification, created_at FROM notes WHERE note_id = $noteId"
                ));
            } else {
                echo json_encode(['ok' => false, 'message' => 'Unknown Lab 02 action']);
            }
        } elseif ($labNum === 3) {
            $searchTerm = (string)($_POST['search'] ?? '');
            $mode = $_POST['mode'] ?? 'vulnerable';
            if ($mode === 'parameterized') {
                echo json_encode(nqat_lab03_safe_search($session, $searchTerm));
            } else {
                echo json_encode(nqat_lab03_vulnerable_search($session, $searchTerm));
            }
        } else {
            echo json_encode(['ok' => false, 'message' => 'Lab interaction not implemented']);
        }
        break;

    case 'status':
        $session = nqat_active_session($pdo, $userId, (int)$lab['lab_id']);
        $scores = nqat_user_scores($pdo, $userId);
        $solved = isset($scores[(int)$lab['lab_id']]);
        if ($session) {
            unset($session['db_pass']);
        }
        echo json_encode([
            'ok' => true,
            'running' => $session !== null,
            'solved' => $solved,
            'score' => $scores[(int)$lab['lab_id']] ?? null,
            'session' => $session
        ]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Unknown action']);
}
