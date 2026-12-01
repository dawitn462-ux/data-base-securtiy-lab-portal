<?php
require 'functions.php';
require_login();
require_permission($pdo, 'labs.practice');
require_abac($pdo, 'labs.practice', 'training_lab', '', 1);
require 'lab_common.php';
$solved = false; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $choice = $_POST['choice'] ?? '';
    if ($choice === 'password_hash') {
        $solved = true;
        complete_lab($pdo, 'crypto');
        audit_decision($pdo, 'lab.crypto.solved', 'training_lab', 'crypto', true, 'Secure password storage selected');
    } else {
        $error = 'Not solved. Select the appropriate password-storage approach.';
        audit_decision($pdo, 'lab.crypto.attempt', 'training_lab', 'crypto', false, 'Incorrect training choice');
    }
}
lab_page_header('LAB 02 • DATA PROTECTION', 'Cryptographic Failures',
    'Choose the appropriate way for an application to store user passwords securely.');
if ($solved): ?><div class="success lab-success">Successfully solved! You selected the appropriate password-storage approach.</div><?php elseif ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
<div class="panel"><h2>Exercise</h2><p>Which approach should an application use to store user passwords?</p>
<form method="post" class="form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<label class="choice"><input type="radio" name="choice" value="md5" required> Store a plain MD5 digest</label>
<label class="choice"><input type="radio" name="choice" value="plaintext"> Store the password as readable text</label>
<label class="choice"><input type="radio" name="choice" value="password_hash"> Use a password-hashing function designed for passwords, such as Argon2id or bcrypt, with appropriate parameters</label>
<button class="btn gold-btn" type="submit">Submit answer</button></form></div>
<div class="panel"><h2>Learning objective</h2><p>Understand why fast general-purpose hashes are not suitable for password storage and why sensitive data needs appropriate protection.</p><a href="labs.php">← Back to Lab Room</a></div>
<?php lab_page_footer(); ?>
