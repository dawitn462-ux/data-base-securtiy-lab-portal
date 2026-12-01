<?php
require 'functions.php';
require_login();
require_permission($pdo, 'labs.practice');
require_abac($pdo, 'labs.practice', 'training_lab', '', 1);
audit_decision($pdo, 'lab.sqli.open', 'training_lab', 'sqli', true, 'Entered Aurel Gold & Black SQL Injection CTF');
redirect('Aurel_Gold_Black_SQLi_CTF/index.php');
