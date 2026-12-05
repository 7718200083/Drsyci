<?php
pageHead('Result Management','Results');
$pdo=database();
$exams=$pdo?$pdo->query("SELECT e.id,e.name,e.course_id,e.semester_no,c.name AS course_name FROM exams e JOIN courses c ON c.id=e.course_id ORDER BY e.id DESC")->fetchAll():[];
$students=$pdo?$pdo->query("SELECT s.id,s.name,s.reg_no,s.course_id,s.session_id FROM students s WHERE s.status='active' ORDER BY s.name")->fetchAll():[];
$subjects=$pdo?$pdo->query("SELECT id,name,code,course_id,semester_no,theory_marks,practical_marks FROM subjects ORDER BY name")->fetchAll():[];
$results=$pdo?$pdo->query(
    "SELECT r.exam_id,r.student_id,e.name AS exam_name,s.name AS student_name,s.reg_no,
            COUNT(*) AS subject_count,SUM(r.status='published') AS published_count,
            GROUP_CONCAT(CONCAT(sub.name,': ',r.total,' (',r.grade,')') ORDER BY sub.name SEPARATOR ' | ') AS marks
     FROM results r JOIN exams e ON e.id=r.exam_id JOIN students s ON s.id=r.student_id
     JOIN subjects sub ON sub.id=r.subject_id
     GROUP BY r.exam_id,r.student_id,e.name,s.name,s.reg_no ORDER BY r.exam_id DESC,s.name"
)->fetchAll():[];
?>
<?php if(($_GET['notice']??'')==='marks-saved'):?><div class="form-success">Marks saved as draft.</div><?php elseif(($_GET['notice']??'')==='result-published'):?><div class="form-success">Result published to the student portal.</div><?php elseif(($_GET['notice']??'')==='marks-incomplete'):?><div class="form-error">Cannot publish: enter marks for every subject in the exam semester first.</div><?php elseif(($_GET['notice']??'')==='result-locked'):?><div class="form-error">Published results are locked. Use an audited correction workflow.</div><?php endif;?>
<section class="dashboard-grid course-admin-grid">
  <article class="panel module-panel"><div class="module-heading"><div class="module-icon"><i data-lucide="file-check-2"></i></div><div><h2>Marks &amp; Publication</h2><p><?=count($results)?> student result sets</p></div></div><div class="module-table table-wrap"><table><thead><tr><th>Exam / Student</th><th>Subject marks</th><th>State</th><th>Action</th></tr></thead><tbody>
  <?php if(!$results):?><tr><td colspan="4">No marks entered yet.</td></tr><?php else:foreach($results as $result):$subjectCount=(int)$result['subject_count'];$publishedCount=(int)$result['published_count'];$fullyPublished=$subjectCount>0&&$publishedCount===$subjectCount;?>
  <tr><td><b><?=e($result['exam_name'])?></b><br><?=e($result['student_name'])?><small> · <?=e($result['reg_no'])?></small></td><td class="marks-cell"><?=e($result['marks'])?></td><td><span class="status <?=$fullyPublished?'approved':'pending'?>"><?=$fullyPublished?'Published':'Draft'?></span></td><td>
  <?php if(!$fullyPublished):?><form method="post"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>"><input type="hidden" name="publish_exam_id" value="<?=e($result['exam_id'])?>"><input type="hidden" name="publish_student_id" value="<?=e($result['student_id'])?>"><button class="btn primary compact" type="submit">Publish</button></form><?php else:?><a class="icon-btn small" title="Print result statement" href="?page=result-document&amp;exam_id=<?=e($result['exam_id'])?>&amp;student_id=<?=e($result['student_id'])?>"><i data-lucide="printer"></i></a><?php endif;?>
  </td></tr><?php endforeach;endif;?>
  </tbody></table></div></article>
  <article class="panel course-add-form"><div class="panel-head"><div><h2>Enter Marks</h2><p>Save a subject result as draft</p></div></div><form method="post" class="compact-form"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
    <label class="field">Exam<select name="result_exam_id" required><option value="">Select exam</option><?php foreach($exams as $exam):?><option value="<?=e($exam['id'])?>"><?=e($exam['name'])?> · <?=e($exam['course_name'])?> · Sem <?=e($exam['semester_no'])?></option><?php endforeach;?></select></label>
    <label class="field">Student<select name="result_student_id" required><option value="">Select student</option><?php foreach($students as $student):?><option value="<?=e($student['id'])?>"><?=e($student['name'])?> · <?=e($student['reg_no'])?></option><?php endforeach;?></select></label>
    <label class="field">Subject<select name="result_subject_id" required><option value="">Select subject</option><?php foreach($subjects as $subject):?><option value="<?=e($subject['id'])?>"><?=e($subject['name'])?> (<?=e($subject['code'])?> · Sem <?=e($subject['semester_no'])?>)</option><?php endforeach;?></select></label>
    <div class="form-grid"><label class="field">Theory marks<input name="theory_marks" type="number" min="0" step="0.01" value="0" required></label><label class="field">Practical marks<input name="practical_marks" type="number" min="0" step="0.01" value="0" required></label></div>
    <button class="btn primary full" type="submit">Save Draft <i data-lucide="save"></i></button>
  </form></article>
</section>
