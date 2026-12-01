<?php
require 'functions.php';
require_login();
require_permission($pdo,'labs.practice');
require_abac($pdo,'database.lab.open','database_training_lab','',1);
require 'lab_common.php';

$challenges = [
1=>['SQL Injection: Authentication Bypass','A legacy training login check is vulnerable. Demonstrate how an always-true condition changes the intended authentication logic.','Hint: Think about how the WHERE condition is evaluated.'],
2=>['UNION SELECT: Column Alignment','The training search endpoint returns account names. Demonstrate a UNION-based extraction against the isolated training dataset and identify the account named Hana Tadesse.','Hint: UNION requires compatible column counts and data types.'],
3=>['UNION SELECT: Training Secret Extraction','A deliberately exposed training lookup can reveal a dummy value from the training-only secret store. Retrieve the value named training_api_key.','Hint: First determine the output column count, then align the selected text column.'],
4=>['IDOR: Document Ownership','A document endpoint accepts a numeric document identifier. Identify the document owned by training account 2 and submit its document ID.','Hint: Object identifiers are not authorization. Check ownership separately.'],
5=>['IDOR: Confidential Record Access','The training portal should restrict confidential documents to their owner. Identify the ID of the confidential document owned by account 3.','Hint: Filter the training document records by owner and classification.'],
6=>['Excessive Data Exposure','A profile endpoint returns more fields than the UI needs. Identify the account note for the disabled training account.','Hint: Review the training account fields; status is not the same as authorization.'],
7=>['Database Enumeration','A database error leaks schema information. Identify the name of the training table that stores dummy payment records.','Hint: Look at the names of the training-only tables in this lab.'],
8=>['Sensitive Data in Query Results','A report endpoint exposes payment data. Find the reference code for the payment with status pending.','Hint: Filter by the status field, not by the payer name.'],
9=>['Mass Assignment','A profile update accepts fields that should be server-controlled. Identify the privileged field name that determines whether a training account is active.','Hint: Compare the account record fields with the profile-editable fields.'],
10=>['Broken Access Control: Department Scope','A lecturer should only access records in their own department. Identify the department assigned to training account 3 and explain the missing server-side check by submitting the department name.','Hint: Department is an attribute; the role alone is insufficient.']
];

$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
if (!$id || !isset($challenges[$id])) {
    http_response_code(404);
    page_start('Challenge Not Found');
    nav();
    echo '<main class="content-page narrow"><div class="error-card"><p class="error-code">DATABASE LAB • HTTP 404</p><h1>Challenge <span class="gold">not found.</span></h1><p class="lead">Select a valid challenge from the Database Challenge Room.</p><div class="actions"><a class="btn gold-btn" href="database_labs.php">Return to Challenge Room</a></div></div></main>';
    page_end();
    exit;
}
[$title,$description,$hint] = $challenges[$id];
$solvedQ=$pdo->prepare('SELECT solved_at FROM database_lab_progress WHERE user_id=? AND challenge_id=?');
$solvedQ->execute([current_user_id(),$id]);$already=$solvedQ->fetchColumn();
$error='';$success=false;
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $answer=trim((string)($_POST['answer']??''));
 $expected='';
 switch($id){
  case 1: $success=(bool)preg_match("/('|\\x22)\\s*OR\\s*['\\x22]?1['\\x22]?\\s*=\\s*['\\x22]?1/i",$answer); break;
  case 2: $success=stripos($answer,'UNION')!==false && stripos($answer,'SELECT')!==false && stripos($answer,'training_accounts')!==false; break;
  case 3: $q=$pdo->query("SELECT secret_value FROM training_secrets WHERE secret_name='training_api_key'");$expected=(string)$q->fetchColumn();$success=hash_equals($expected,$answer);break;
  case 4: $success=trim($answer)==='102';break;
  case 5: $success=trim($answer)==='103';break;
  case 6: $q=$pdo->query("SELECT account_note FROM training_accounts WHERE account_id=4");$expected=(string)$q->fetchColumn();$success=hash_equals($expected,$answer);break;
  case 7: $success=strcasecmp($answer,'training_payments')===0;break;
  case 8: $q=$pdo->query("SELECT reference_code FROM training_payments WHERE payment_status='pending' LIMIT 1");$expected=(string)$q->fetchColumn();$success=hash_equals($expected,$answer);break;
  case 9: $success=strcasecmp($answer,'is_active')===0;break;
  case 10: $q=$pdo->query("SELECT department FROM training_accounts WHERE account_id=3");$expected=(string)$q->fetchColumn();$success=hash_equals(strtolower($expected),strtolower($answer));break;
 }
 if($success){
  $s=$pdo->prepare('INSERT IGNORE INTO database_lab_progress(user_id,challenge_id) VALUES(?,?)');$s->execute([current_user_id(),$id]);
  audit_decision($pdo,'database.lab.solved','database_training_lab',(string)$id,true,'Challenge completed');
  $gradeCode='DBLAB-'.str_pad((string)$id,2,'0',STR_PAD_LEFT);
  $grade=$pdo->prepare("INSERT INTO grades(user_id,course_code,course_name,score,feedback,grade_type) VALUES(?,?,?,?,?,'lab') ON DUPLICATE KEY UPDATE score=VALUES(score),feedback=VALUES(feedback)");
  $grade->execute([current_user_id(),$gradeCode,$title,10.00,'Completed database security challenge.']);
  $already=true;
 }else{
  $error='Not solved yet. Re-check the objective and try again.';
  audit_decision($pdo,'database.lab.attempt','database_training_lab',(string)$id,false,'Challenge answer did not match');
 }
}
$progressQ=$pdo->prepare('SELECT COUNT(*) FROM database_lab_progress WHERE user_id=?');$progressQ->execute([current_user_id()]);$progress=(int)$progressQ->fetchColumn();
page_start('Database Security Challenge');nav();?>
<main class="content-page narrow">
<p class="eyebrow">DATABASE SECURITY LAB • CHALLENGE <?=str_pad((string)$id,2,'0',STR_PAD_LEFT)?> / 10</p>
<h1><?=e($title)?></h1><p class="lead"><?=e($description)?></p>
<div class="panel"><p class="eyebrow">YOUR PROGRESS</p><h2><?=$progress?> / 10 challenges solved</h2><div class="progress-track"><div class="progress-fill" style="width:<?=($progress/10)*100?>%"></div></div></div>
<?php if($already):?><div class="success lab-success">Successfully solved! Your result has been recorded.</div><?php elseif($error):?><div class="alert"><?=e($error)?></div><?php endif;?>
<div class="panel"><p class="eyebrow">CHALLENGE OBJECTIVE</p><h2>Complete the task</h2><p><?=e($description)?></p><form method="post" class="form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Your finding / extracted value<input name="answer" required autocomplete="off" placeholder="Submit your finding"></label><button class="btn gold-btn" type="submit">Submit finding</button></form></div>
<details class="panel"><summary><strong>Hint</strong></summary><p><?=e($hint)?></p></details>
<div class="panel"><h2>Training environment boundaries</h2><p>These challenges use only seeded <code>training_*</code> tables and dummy values. Submitted text is validated by the challenge checker; arbitrary SQL is never executed with the application's database account.</p><a href="database_labs.php">← All database challenges</a></div>
</main><?php page_end();?>
