<?php
$pdo=database();$studentId=(int)($_SESSION['student_id']??0);
$stmt=$pdo?$pdo->prepare("SELECT s.*,c.name AS course_name,ce.name AS center_name FROM students s LEFT JOIN courses c ON c.id=s.course_id LEFT JOIN centers ce ON ce.id=s.center_id WHERE s.id=?"):null;
if($stmt&&$studentId>0){$stmt->execute([$studentId]);$student=$stmt->fetch()?:null;}else{$student=null;}
pageHead('Student ID Card','ID Card');
?>
<?php if(!$student):?><section class="panel empty-state"><i data-lucide="id-card"></i><h2>Student ID unavailable</h2><p>No student record is linked to this account.</p></section><?php else:$initials=strtoupper(substr($student['name'],0,2));?>
<section class="id-card-wrap"><article class="digital-id"><header><img class="brand-mark" src="assets/images/logo.png" alt=""><div><b><?=e(strtoupper(appSetting('university_name','University')))?></b><span>Student Identity Card</span></div></header><div class="id-body"><div class="id-photo"><?=e($initials)?></div><div><h2><?=e($student['name'])?></h2><p><?=e($student['reg_no'])?></p></div></div><div class="id-details"><p><span>Course</span><b><?=e($student['course_name'])?></b></p><p><span>Center</span><b><?=e($student['center_name'])?></b></p><p><span>Status</span><b><?=e(ucfirst($student['status']??'Active'))?></b></p></div><footer><span>Valid Student · <?=e(appSetting('academic_year','2026-27'))?></span><i data-lucide="qr-code"></i></footer></article><button class="btn primary" onclick="window.print()"><i data-lucide="printer"></i> Print / Download</button></section>
<?php endif;?>
