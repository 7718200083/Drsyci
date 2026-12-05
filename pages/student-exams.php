<?php
$pdo=database();$studentId=(int)($_SESSION['student_id']??0);$exam=null;
$examStmt=$pdo?$pdo->prepare("SELECT e.*,ef.status AS form_status,ac.roll_no,ac.released FROM students s JOIN exams e ON e.course_id=s.course_id AND e.session_id=s.session_id LEFT JOIN exam_forms ef ON ef.exam_id=e.id AND ef.student_id=s.id LEFT JOIN admit_cards ac ON ac.exam_form_id=ef.id WHERE s.id=? ORDER BY e.start_date DESC LIMIT 1"):null;
if($examStmt&&$studentId>0){$examStmt->execute([$studentId]);$exam=$examStmt->fetch()?:null;}
$schedules=[];
if($pdo&&$exam){
    $scheduleStmt=$pdo->prepare(
        "SELECT es.exam_date,es.start_time,es.end_time,sub.name AS subject_name,sub.code
         FROM exam_schedules es JOIN subjects sub ON sub.id=es.subject_id
         WHERE es.exam_id=? ORDER BY es.exam_date,es.start_time,sub.name"
    );
    $scheduleStmt->execute([$exam['id']]);
    $schedules=$scheduleStmt->fetchAll();
}
pageHead('My Exams','Exams');
?>
<?php if(!$exam):?><section class="panel empty-state"><i data-lucide="calendar-x"></i><h2>No examination scheduled</h2><p>There are no examinations scheduled for your current course and academic session.</p></section><?php else:?>
<section class="dashboard-grid student-exam-grid"><article class="panel"><div class="panel-head"><div><h2>Examination</h2><p><?=e($exam['name'])?></p></div><span class="status <?=e(in_array($exam['form_status'],['approved','eligible'],true)?'approved':'pending')?>"><?=e(ucfirst($exam['form_status']?:'Not applied'))?></span></div><div class="exam-detail"><p><span>Start date</span><b><?=e(date('d M Y',strtotime($exam['start_date'])))?></b></p><p><span>End date</span><b><?=e(date('d M Y',strtotime($exam['end_date'])))?></b></p><p><span>Roll number</span><b><?=e($exam['roll_no']?:'Not generated')?></b></p></div></article><article class="panel"><div class="panel-head"><h2>Admit Card</h2></div><div class="download-card"><i data-lucide="id-card"></i><p><?=$exam['released']?'Your admit card has been released.':'Admit card is available after Admin release.'?></p><?php if($exam['released']):?><a class="btn outline" href="?page=admit-card">View / Print Admit Card</a><?php else:?><button class="btn outline" disabled>Not released</button><?php endif;?></div></article></section>
<section class="panel module-panel exam-timetable-list"><div class="module-heading"><div class="module-icon"><i data-lucide="calendar-clock"></i></div><div><h2>Subject Timetable</h2><p><?=count($schedules)?> scheduled subjects</p></div></div><div class="module-table table-wrap"><table><thead><tr><th>Subject</th><th>Date</th><th>Time</th></tr></thead><tbody><?php if(!$schedules):?><tr><td colspan="3">The subject timetable has not been published yet.</td></tr><?php else:foreach($schedules as $schedule):?><tr><td><b><?=e($schedule['subject_name'])?></b><br><small><?=e($schedule['code'])?></small></td><td><?=e(date('d M Y',strtotime($schedule['exam_date'])))?></td><td><?=e(date('h:i A',strtotime($schedule['start_time'])))?> – <?=e(date('h:i A',strtotime($schedule['end_time'])))?></td></tr><?php endforeach;endif;?></tbody></table></div></section>
<?php endif;?>
