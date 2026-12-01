<?php
// INTENTIONALLY VULNERABLE CTF LOGIN.
// Keep this application on localhost or an isolated training network.
// Never reuse this query pattern in a real application.
define('PORTAL_BASE', '../');
require_once __DIR__ . '/../functions.php';
require_login();
require_permission($pdo, 'labs.practice');
require_abac($pdo, 'labs.practice', 'training_lab', '', 1);
require_once __DIR__ . '/../lab_common.php';
require_once __DIR__ . '/config.php';

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

if (!is_string($username) || !is_string($password) || strlen($username) > 120 || strlen($password) > 120) {
    $_SESSION['login_error'] = 'Unable to sign in. Check your details and try again.';
    audit_decision($pdo, 'lab.sqli.attempt', 'training_lab', 'sqli', false, 'Invalid CTF input length');
    header('Location: login.php'); exit;
}

// Deliberately unsafe SQL construction for this local SQL-injection challenge.
$sql = "SELECT id, username, full_name, role FROM users WHERE username = '$username' AND password = '$password' LIMIT 1";
$result = $conn->query($sql);

if ($result && $result->num_rows >= 1) {
    $user = $result->fetch_assoc();
    session_regenerate_id(true);
    $_SESSION['admin'] = [
        'id' => (int)$user['id'],
        'username' => $user['username'],
        'full_name' => $user['full_name'],
        'role' => $user['role']
    ];
    complete_lab($pdo, 'sqli');
    audit_decision($pdo, 'lab.sqli.solved', 'training_lab', 'sqli', true, 'Aurel SQLi CTF solved as ' . $user['username']);
    header('Location: dashboard.php'); exit;
}

audit_decision($pdo, 'lab.sqli.attempt', 'training_lab', 'sqli', false, 'Aurel SQLi CTF login attempt failed');
$_SESSION['login_error'] = 'Invalid username or password. Please try again.';
header('Location: login.php'); exit;
