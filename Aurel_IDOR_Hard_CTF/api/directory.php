<?php
// INTENTIONAL CTF DATA-EXPOSURE CLUE: includes each employee's document reference.
define('PORTAL_BASE', '../../');
require_once __DIR__ . '/../../functions.php';

header('Content-Type: application/json');

if (!logged_in() || !has_permission($pdo, 'labs.practice') || !abac_allows($pdo, '', 1, null, false, 'labs.practice', 'training_lab')) {
    http_response_code(403);
    echo json_encode(['error' => 'Portal authorization required']);
    exit;
}

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication required']);
    exit;
}

require __DIR__ . '/../config.php';
$r = $conn->query('SELECT u.full_name, u.role, u.department, d.id AS vault_ref FROM users u LEFT JOIN documents d ON d.owner_id=u.id ORDER BY u.full_name');
$a = [];
while ($x = $r->fetch_assoc()) {
    $a[] = $x;
}
echo json_encode(['directory' => $a], JSON_PRETTY_PRINT);
