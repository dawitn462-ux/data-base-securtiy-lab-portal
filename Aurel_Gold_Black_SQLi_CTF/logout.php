<?php
define('PORTAL_BASE', '../');
require_once __DIR__ . '/../functions.php';
unset($_SESSION['admin']);
header('Location: index.php');
exit;
