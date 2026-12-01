<?php
define('PORTAL_BASE', '../');
require_once __DIR__ . '/../functions.php';
unset($_SESSION['user'], $_SESSION['error']);
header('Location: index.php');
exit;
