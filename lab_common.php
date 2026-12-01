<?php
function complete_lab(PDO $pdo,string $key):void{
 $catalog=['sqli'=>['LAB-SQLI','SQL Injection Practical'],'crypto'=>['LAB-CRYPTO','Cryptographic Failures Practical'],'idor'=>['LAB-IDOR','IDOR Practical']];
 if(!isset($catalog[$key]))throw new RuntimeException('Unknown lab');
 [$code,$name]=$catalog[$key];$pdo->beginTransaction();
 try{$s=$pdo->prepare('INSERT INTO lab_completions(user_id,lab_key) VALUES(?,?) ON DUPLICATE KEY UPDATE completed_at=CURRENT_TIMESTAMP');$s->execute([current_user_id(),$key]);
 $g=$pdo->prepare("INSERT INTO grades(user_id,course_code,course_name,score,feedback,grade_type) VALUES(?,?,?,?,?,'lab') ON DUPLICATE KEY UPDATE score=VALUES(score),feedback=VALUES(feedback)");
 $g->execute([current_user_id(),$code,$name,100,'Successfully completed the authorized training simulation.']);$pdo->commit();
 }catch(Throwable $e){$pdo->rollBack();throw $e;}
}
function lab_page_header(string $eyebrow,string $title,string $intro):void{page_start($title);nav();echo '<main class="content-page narrow"><p class="eyebrow">'.e($eyebrow).'</p><h1>'.e($title).'</h1><p class="lead">'.e($intro).'</p>';}
function lab_page_footer():void{echo '</main>';page_end();}
