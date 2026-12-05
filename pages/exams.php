<?php
pageHead('Exam Management','Exams');
$pdo=database();
$courses=$pdo?$pdo->query("SELECT id,name,code FROM courses WHERE status='active' ORDER BY name")->fetchAll():[];
$exams=$pdo?$pdo->query(
    "SELECT e.*,c.name AS course_name,s.session_name
     FROM exams e LEFT JOIN courses c ON c.id=e.course_id
     LEFT JOIN sessions_batches s ON s.id=e.session_id
     ORDER BY e.start_date DESC"
)->fetchAll():[];
$subjects=$pdo?$pdo->query(
    "SELECT sub.id,sub.course_id,sub.semester_no,sub.name,sub.code,c.name AS course_name
     FROM subjects sub JOIN courses c ON c.id=sub.course_id
     ORDER BY c.name,sub.semester_no,sub.name"
)->fetchAll():[];
$schedules=$pdo?$pdo->query(
    "SELECT es.exam_id,es.subject_id,es.exam_date,es.start_time,es.end_time,
            e.name AS exam_name,c.name AS course_name,sub.name AS subject_name,sub.code,sub.semester_no
     FROM exam_schedules es
     JOIN exams e ON e.id=es.exam_id
     JOIN subjects sub ON sub.id=es.subject_id
     JOIN courses c ON c.id=e.course_id
     ORDER BY es.exam_date,es.start_time,e.name,sub.name"
)->fetchAll():[];
$forms=$pdo?$pdo->query(
    "SELECT ef.*,e.name AS exam_name,s.name AS student_name,s.reg_no,c.name AS center_name,ac.roll_no,ac.released
     FROM exam_forms ef JOIN exams e ON e.id=ef.exam_id JOIN students s ON s.id=ef.student_id
     JOIN centers c ON c.id=ef.center_id LEFT JOIN admit_cards ac ON ac.exam_form_id=ef.id
     ORDER BY ef.id DESC"
)->fetchAll():[];
?>
<?php if(($_GET['notice']??'')==='exam-created'):?><div class="form-success">Exam schedule created.</div><?php endif;?>
<?php if(($_GET['notice']??'')==='exam-schedule-saved'):?><div class="form-success">Subject timetable saved.</div><?php elseif(($_GET['notice']??'')==='exam-schedule-invalid'):?><div class="form-error">Choose a subject matching the exam and schedule it within the exam dates with a valid time range.</div><?php elseif(($_GET['notice']??'')==='exam-schedule-conflict'):?><div class="form-error">This time overlaps another subject in the same examination.</div><?php endif;?>
<section class="dashboard-grid course-admin-grid">
  <article class="panel module-panel"><div class="module-heading"><div class="module-icon"><i data-lucide="calendar-check"></i></div><div><h2>Exam Schedule</h2><p><?=count($exams)?> examinations</p></div></div><div class="module-table table-wrap"><table><thead><tr><th>Exam</th><th>Course</th><th>Semester</th><th>Dates</th><th>Form Deadline</th><th>Exam Fee</th></tr></thead><tbody><?php if(!$exams):?><tr><td colspan="6">No exams scheduled yet.</td></tr><?php else:foreach($exams as $exam):?><tr><td><b><?=e($exam['name'])?></b><br><small><?=e($exam['session_name']??'')?></small></td><td><?=e($exam['course_name']??'-')?></td><td><?=e($exam['semester_no'])?></td><td><?=e(date('d M',strtotime($exam['start_date'])))?> – <?=e(date('d M Y',strtotime($exam['end_date'])))?></td><td><?=e($exam['form_deadline']?date('d M Y',strtotime($exam['form_deadline'])):'-')?></td><td>₹<?=number_format((float)$exam['exam_fee'],2)?></td></tr><?php endforeach;endif;?></tbody></table></div></article>
  <article class="panel course-add-form"><div class="panel-head"><div><h2>Create Exam</h2><p>Schedule an examination for active session</p></div></div><form method="post" class="compact-form">
    <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
    <label class="field">Exam name<input name="exam_name" required placeholder="Semester Examination"></label>
    <label class="field">Course<select name="exam_course" required><option value="">Select course</option><?php foreach($courses as $course):?><option value="<?=e($course['id'])?>"><?=e($course['name'])?> (<?=e($course['code'])?>)</option><?php endforeach;?></select></label>
    <label class="field">Semester<input name="exam_semester" type="number" min="1" max="12" value="1" required></label>
    <div class="form-grid"><label class="field">Start date<input name="exam_start" type="date" required></label><label class="field">End date<input name="exam_end" type="date" required></label></div>
    <label class="field">Form deadline<input name="exam_deadline" type="date"></label>
    <label class="field">Exam fee<input name="exam_fee" type="number" min="0" step="0.01" value="0"></label>
    <button class="btn primary full" type="submit">Create Exam <i data-lucide="plus"></i></button>
  </form></article>
</section>
<section class="panel course-add-form">
 <div class="panel-head"><div><h2>Subject-wise Exam Timetable</h2><p>Schedule each subject within the exam period. Saving an existing subject updates its time.</p></div></div>
 <form method="post" class="compact-form exam-timetable-form">
  <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
  <input type="hidden" name="exam_schedule_save" value="1">
  <label class="field">Examination<select name="schedule_exam_id" required><option value="">Select exam</option><?php foreach($exams as $exam):?><option value="<?=e($exam['id'])?>"><?=e($exam['name'].' · '.$exam['course_name'].' · Semester '.$exam['semester_no'])?></option><?php endforeach;?></select></label>
  <label class="field">Subject<select name="schedule_subject_id" required><option value="">Select subject for the exam course and semester</option><?php foreach($subjects as $subject):?><option value="<?=e($subject['id'])?>"><?=e($subject['course_name'].' · Semester '.$subject['semester_no'].' · '.$subject['name'].' ('.$subject['code'].')')?></option><?php endforeach;?></select></label>
  <div class="form-grid"><label class="field">Exam date<input type="date" name="schedule_exam_date" required></label><label class="field">Start time<input type="time" name="schedule_start_time" required></label><label class="field">End time<input type="time" name="schedule_end_time" required></label></div>
  <button class="btn primary" type="submit">Save timetable</button>
 </form>
</section>
<section class="panel module-panel exam-timetable-list">
 <div class="module-heading"><div class="module-icon"><i data-lucide="calendar-clock"></i></div><div><h2>Scheduled Subjects</h2><p><?=count($schedules)?> subject sessions</p></div></div>
 <div class="module-table table-wrap"><table><thead><tr><th>Examination</th><th>Subject</th><th>Date</th><th>Time</th></tr></thead><tbody><?php if(!$schedules):?><tr><td colspan="4">No subject timetable has been created.</td></tr><?php else:foreach($schedules as $schedule):?><tr><td><b><?=e($schedule['exam_name'])?></b><br><small><?=e($schedule['course_name'])?> · Semester <?=e($schedule['semester_no'])?></small></td><td><?=e($schedule['subject_name'])?><br><small><?=e($schedule['code'])?></small></td><td><?=e(date('d M Y',strtotime($schedule['exam_date'])))?></td><td><?=e(date('h:i A',strtotime($schedule['start_time'])))?> – <?=e(date('h:i A',strtotime($schedule['end_time'])))?></td></tr><?php endforeach;endif;?></tbody></table></div>
</section>
<section class="panel table-panel"><div class="panel-head"><div><h2>Exam Form Requests</h2><p>Approve or reject submitted forms; release admit cards after approval.</p></div></div><div class="module-table table-wrap"><table><thead><tr><th>Exam / Student</th><th>Center</th><th>Fee Charged</th><th>Status</th><th>Admit Card</th><th>Action</th></tr></thead><tbody><?php if(!$forms):?><tr><td colspan="6">No exam form requests.</td></tr><?php else:foreach($forms as $form):?><tr><td><b><?=e($form['exam_name'])?></b><br><?=e($form['student_name'])?> · <?=e($form['reg_no'])?></td><td><?=e($form['center_name'])?></td><td>₹<?=number_format((float)$form['fee_charged'],2)?></td><td><span class="status <?=$form['status']==='approved'?'approved':($form['status']==='rejected'?'pending':'pending')?>"><?=e(ucfirst($form['status']))?></span></td><td><?=e($form['roll_no']?:'Not generated')?><?=$form['released']?' · Released':''?></td><td><div class="decision-actions"><?php if($form['status']==='pending'):?><form method="post"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>"><input type="hidden" name="exam_form_id" value="<?=e($form['id'])?>"><button class="btn primary compact" name="exam_form_action" value="approve">Approve</button></form><form method="post"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>"><input type="hidden" name="exam_form_id" value="<?=e($form['id'])?>"><button class="btn reject compact" name="exam_form_action" value="reject">Reject</button></form><?php elseif($form['status']==='approved'&&!$form['released']):?><form method="post"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>"><input type="hidden" name="exam_form_id" value="<?=e($form['id'])?>"><button class="btn primary compact" name="exam_form_action" value="release">Release Admit Card</button></form><?php else:?>—<?php endif;?></div></td></tr><?php endforeach;endif;?></tbody></table></div></section>
