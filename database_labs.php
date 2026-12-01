<?php
require 'functions.php';require_login();require_permission($pdo,'labs.practice');require_abac($pdo,'database.lab.list','database_training_lab','',1);
$items=[
['SQL Injection: Authentication Bypass','SQL injection','1'],
['UNION SELECT: Column Alignment','UNION-based extraction','2'],
['UNION SELECT: Training Secret Extraction','Database value extraction','3'],
['IDOR: Document Ownership','Object-level authorization','4'],
['IDOR: Confidential Record Access','Confidential record access','5'],
['Excessive Data Exposure','Sensitive fields','6'],
['Database Enumeration','Schema discovery','7'],
['Sensitive Data in Query Results','Payment data exposure','8'],
['Mass Assignment','Unsafe field updates','9'],
['Broken Access Control: Department Scope','RBAC + ABAC','10']
];
$q=$pdo->prepare('SELECT challenge_id FROM database_lab_progress WHERE user_id=?');$q->execute([current_user_id()]);$done=array_flip(array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN)));
page_start('Database Security Labs');nav();?>
<main class="content-page"><p class="eyebrow">DATABASE SECURITY • HANDS-ON RANGE</p><h1>Database <span class="gold">Challenge Room.</span></h1><p class="lead">Ten independent challenges using real rows in isolated training tables. Hints guide your investigation without giving away the answer.</p><?php render_access_context($pdo); ?>
<div class="dashboard-grid"><?php foreach($items as $i=>$it):$n=(int)$it[2];?><article class="dash-card"><p class="eyebrow">CHALLENGE <?=str_pad((string)$n,2,'0',STR_PAD_LEFT)?></p><h3><?=e($it[0])?></h3><p><?=e($it[1])?></p><?php if(isset($done[$n])):?><span class="success inline-status">Solved</span><?php endif;?><a class="btn gold-btn" href="database_lab.php?id=<?=$n?>">Open challenge →</a></article><?php endforeach;?></div>
<div class="panel"><h2>Rules of engagement</h2><p>Only the training tables are in scope: training_accounts, training_documents, training_assets, training_payments and training_secrets. Do not run tests against users, grades, support requests or any non-training records.</p></div></main><?php page_end();?>
