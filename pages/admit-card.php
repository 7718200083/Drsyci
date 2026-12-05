<?php
pageHead('Admit Card','Exams');
$pdo=database();$studentId=(int)($_SESSION['student_id']??0);
$stmt=$pdo?$pdo->prepare(
    "SELECT ac.roll_no,e.id AS exam_id,e.name AS exam_name,e.start_date,e.end_date,s.name AS student_name,s.reg_no,
            c.name AS course_name,ce.name AS center_name
     FROM admit_cards ac JOIN exam_forms ef ON ef.id=ac.exam_form_id
     JOIN exams e ON e.id=ef.exam_id JOIN students s ON s.id=ef.student_id
     JOIN courses c ON c.id=s.course_id LEFT JOIN centers ce ON ce.id=s.center_id
     WHERE ef.student_id=? AND ac.released=1 AND ef.status='approved'
     ORDER BY e.start_date DESC LIMIT 1"
):null;
if($stmt){$stmt->execute([$studentId]);$card=$stmt->fetch();}
$schedules=[];
if($pdo&&!empty($card)){
    $scheduleStmt=$pdo->prepare(
        "SELECT es.exam_date,es.start_time,es.end_time,sub.name AS subject_name,sub.code
         FROM exam_schedules es JOIN subjects sub ON sub.id=es.subject_id
         WHERE es.exam_id=? ORDER BY es.exam_date,es.start_time,sub.name"
    );
    $scheduleStmt->execute([$card['exam_id']]);
    $schedules=$scheduleStmt->fetchAll();
}
?>
<?php if(!$card):?><section class="panel empty-state"><i data-lucide="lock-keyhole"></i><h2>Admit card not available</h2><p>Your approved admit card has not been released yet.</p></section><?php else:?>
<section class="admit-card-wrap"><article class="admit-card"><header><img class="brand-mark" src="assets/images/logo.png" alt=""><div><b><?=e(strtoupper(appSetting('university_name','University')))?></b><span>Examination Admit Card</span></div></header><h2><?=e($card['exam_name'])?></h2><div class="admit-student"><div class="id-photo"><?=e(strtoupper(substr($card['student_name'],0,2)))?></div><div><b><?=e($card['student_name'])?></b><span><?=e($card['reg_no'])?></span></div></div><div class="admit-details"><p><span>Course</span><b><?=e($card['course_name'])?></b></p><p><span>Center</span><b><?=e($card['center_name'])?></b></p><p><span>Roll number</span><b><?=e($card['roll_no'])?></b></p><p><span>Exam period</span><b><?=e(date('d M Y',strtotime($card['start_date'])))?> – <?=e(date('d M Y',strtotime($card['end_date'])))?></b></p></div><?php if($schedules):?><div class="admit-timetable"><h3>Subject timetable</h3><div class="table-wrap"><table><thead><tr><th>Subject</th><th>Date</th><th>Time</th></tr></thead><tbody><?php foreach($schedules as $schedule):?><tr><td><?=e($schedule['subject_name'])?><br><small><?=e($schedule['code'])?></small></td><td><?=e(date('d M Y',strtotime($schedule['exam_date'])))?></td><td><?=e(date('h:i A',strtotime($schedule['start_time'])))?> – <?=e(date('h:i A',strtotime($schedule['end_time'])))?></td></tr><?php endforeach;?></tbody></table></div></div><?php endif;?><footer><span>Bring this admit card to the examination hall.</span><i data-lucide="qr-code"></i></footer></article><button class="btn primary print-hide" onclick="window.print()"><i data-lucide="printer"></i> Print Admit Card</button></section>
<?php endif;?>
