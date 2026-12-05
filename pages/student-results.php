<?php
pageHead('My Results','Results');
$pdo=database();
$studentId=(int)($_SESSION['student_id']??0);
$summary=$pdo?$pdo->prepare(
    "SELECT rs.*,e.name AS exam_name FROM result_summary rs
     JOIN exams e ON e.id=rs.exam_id
     WHERE rs.student_id=? AND rs.result_status IN ('pass','fail')
     ORDER BY rs.id DESC"
):null;
if($summary){$summary->execute([$studentId]);$summary=$summary->fetchAll();}
$details=$pdo?$pdo->prepare(
    "SELECT r.*,s.name AS subject_name,e.name AS exam_name
     FROM results r JOIN subjects s ON s.id=r.subject_id
     JOIN exams e ON e.id=r.exam_id
     WHERE r.student_id=? AND r.status='published'
     ORDER BY r.exam_id DESC,s.name"
):null;
if($details){$details->execute([$studentId]);$details=$details->fetchAll();}
?>
<section class="panel"><div class="panel-head"><h2>Semester Results</h2></div><div class="module-table table-wrap"><table><thead><tr><th>Exam</th><th>Total</th><th>Percentage</th><th>GPA</th><th>CGPA</th><th>Result</th><th>Statement</th></tr></thead><tbody><?php if(!$summary):?><tr><td colspan="7">No published results yet.</td></tr><?php else:foreach($summary as $row):?><tr><td><?=e($row['exam_name'])?></td><td><?=e($row['total'])?></td><td><?=e($row['percentage'])?>%</td><td><?=e($row['gpa'])?></td><td><?=e($row['cgpa'])?></td><td><span class="status <?=e($row['result_status']==='pass'?'approved':'pending')?>"><?=e(ucfirst($row['result_status']))?></span></td><td><a class="icon-btn small" title="Print result statement" href="?page=result-document&amp;exam_id=<?=e($row['exam_id'])?>&amp;student_id=<?=e($studentId)?>"><i data-lucide="printer"></i></a></td></tr><?php endforeach;endif;?></tbody></table></div></section>
<section class="panel table-panel"><div class="panel-head"><h2>Subject Marks</h2></div><div class="module-table table-wrap"><table><thead><tr><th>Exam</th><th>Subject</th><th>Theory</th><th>Practical</th><th>Total</th><th>Grade</th></tr></thead><tbody><?php if(!$details):?><tr><td colspan="6">No published subject marks.</td></tr><?php else:foreach($details as $row):?><tr><td><?=e($row['exam_name'])?></td><td><?=e($row['subject_name'])?></td><td><?=e($row['theory'])?></td><td><?=e($row['practical'])?></td><td><?=e($row['total'])?></td><td><b><?=e($row['grade'])?></b></td></tr><?php endforeach;endif;?></tbody></table></div></section>
