<?php
require 'functions.php';
require_login();
require_permission($pdo, 'labs.practice');
require_abac($pdo, 'labs.practice', 'training_lab', '', 1);
audit_decision($pdo, 'lab.idor.open', 'training_lab', 'idor', true, 'Entered Aurel IDOR Hard CTF');
redirect('Aurel_IDOR_Hard_CTF/index.php');
