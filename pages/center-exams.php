<?php
pageHead('Exam Forms','Exams');
$pdo=database();$centerId=(int)($_SESSION['center_id']??0);
$exams=$pdo?$pdo->prepare(
    "SELECT e.*,c.name AS course_name,c.code FROM exams e JOIN courses c ON c.id=e.course_id
     WHERE EXISTS (SELECT 1 FROM students s WHERE s.center_id=? AND s.course_id=e.course_id AND s.session_id=e.session_id)
     ORDER BY e.start_date DESC"
):null;
if($exams){$exams->execute([$centerId]);$exams=$exams->fetchAll();}
$students=$pdo?$pdo->prepare("SELECT id,name,reg_no,course_id,session_id FROM students WHERE center_id=? AND status='active' ORDER BY name"):null;
if($students){$students->execute([$centerId]);$students=$students->fetchAll();}
$forms=$pdo?$pdo->prepare("SELECT ef.*,e.name AS exam_name,s.name AS student_name,s.reg_no FROM exam_forms ef JOIN exams e ON e.id=ef.exam_id JOIN students s ON s.id=ef.student_id WHERE ef.center_id=? ORDER BY ef.id DESC"):null;
if($forms){$forms->execute([$centerId]);$forms=$forms->fetchAll();}
?>
<?php if(($_GET['notice']??'')==='exam-form-submitted'):?><div class="form-success">Exam form submitted. Wallet was charged and the request is pending Admin review.</div><?php elseif(($_GET['notice']??'')==='exam-form-ineligible'):?><div class="form-error">Cannot submit: check exam deadline, attendance (75% minimum), fee dues, wallet balance, and duplicate forms.</div><?php endif;?>
<section class="dashboard-grid course-admin-grid">
 <article class="panel"><div class="panel-head"><div><h2>Submit Exam Form</h2><p>Eligibility is checked before wallet debit</p></div></div><form method="post" class="compact-form"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
  <label class="field">Examination<select name="exam_form_exam_id" required><option value="">Select exam</option><?php foreach($exams as $exam):?><option value="<?=e($exam['id'])?>"><?=e($exam['name'])?> · <?=e($exam['course_name'])?> · Fee ₹<?=number_format((float)$exam['exam_fee'],2)?></option><?php endforeach;?></select></label>
  <label class="field">Eligible student<select name="exam_form_student_id" required><option value="">Select student</option><?php foreach($students as $student):?><option value="<?=e($student['id'])?>"><?=e($student['name'])?> · <?=e($student['reg_no'])?></option><?php endforeach;?></select></label>
  <button class="btn primary full" type="submit">Check &amp; Submit <i data-lucide="send"></i></button>
 </form></article>
 <article class="panel"><div class="panel-head"><div><h2>My Exam Forms</h2><p>Request and admit-card status</p></div></div><div class="exam-form-list"><?php if(!$forms):?><div class="empty-state"><p>No forms submitted yet.</p></div><?php else:foreach($forms as $form):?><div><b><?=e($form['exam_name'])?></b><span><?=e($form['student_name'])?> · <?=e($form['reg_no'])?></span><small>Charged ₹<?=number_format((float)$form['fee_charged'],2)?></small><span class="status <?=$form['status']==='approved'?'approved':'pending'?>"><?=e(ucfirst($form['status']))?></span></div><?php endforeach;endif;?></div></article>
</section>
