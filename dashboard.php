<?php
require 'functions.php'; require_login();
$q=$pdo->prepare('SELECT role,account_status FROM users WHERE user_id=?');$q->execute([current_user_id()]);$u=$q->fetch();
if(!$u||$u['account_status']!=='active'){$_SESSION=[];session_destroy();redirect('login.php');}
$_SESSION['role']=$u['role']; redirect(role_home());
