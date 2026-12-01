<?php
define('PORTAL_BASE', '../');
require_once __DIR__ . '/../functions.php';
require_login();
require_permission($pdo, 'labs.practice');
require_abac($pdo, 'labs.practice', 'training_lab', '', 1);
require __DIR__ . '/config.php';

$u = $_POST['username'] ?? '';
$p = $_POST['password'] ?? '';
$s = $conn->prepare('SELECT id, username, full_name, role FROM users WHERE username=? AND password=?');
$s->bind_param('ss', $u, $p);
$s->execute();
$r = $s->get_result();
if ($x = $r->fetch_assoc()) {
    session_regenerate_id(true);
    $_SESSION['user'] = $x;
    header('Location: portal.php');
    exit;
}
$_SESSION['error'] = 'The username or password was not recognized.';
header('Location: login.php');
exit;
