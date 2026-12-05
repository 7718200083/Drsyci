<?php
pageHead('Student Results','Results');
$pdo=database();
$centerId=(int)($_SESSION['center_id']??0);
$results=[];
if($pdo){
    $resultStmt=$pdo->prepare(
    "SELECT rs.exam_id,rs.student_id,rs.total,rs.percentage,rs.gpa,rs.cgpa,rs.result_status,
            e.name AS exam_name,e.semester_no,s.name AS student_name,s.reg_no,co.name AS course_name
     FROM result_summary rs
     JOIN exams e ON e.id=rs.exam_id
     JOIN students s ON s.id=rs.student_id
     LEFT JOIN courses co ON co.id=s.course_id
     WHERE s.center_id=? AND rs.result_status IN ('pass','fail')
     ORDER BY e.start_date DESC,s.name"
    );
    $resultStmt->execute([$centerId]);
    $results=$resultStmt->fetchAll();
}
?>
<section class="panel module-panel">
  <div class="module-heading"><div class="module-icon"><i data-lucide="file-check-2"></i></div><div><h2>Published Student Results</h2><p><?=count($results)?> result statements for this center</p></div></div>
  <div class="module-table table-wrap"><table><thead><tr><th>Student</th><th>Examination</th><th>Course</th><th>Percentage</th><th>GPA / CGPA</th><th>Result</th><th>Statement</th></tr></thead><tbody>
  <?php if(!$results):?><tr><td colspan="7">No published results for your students yet.</td></tr><?php else:foreach($results as $result):?>
  <tr><td><b><?=e($result['student_name'])?></b><br><small><?=e($result['reg_no'])?></small></td><td><?=e($result['exam_name'])?><br><small>Semester <?=e($result['semester_no'])?></small></td><td><?=e($result['course_name']??'—')?></td><td><?=e(number_format((float)$result['percentage'],2))?>%</td><td><?=e(number_format((float)$result['gpa'],2))?> / <?=e(number_format((float)$result['cgpa'],2))?></td><td><span class="status <?=e($result['result_status']==='pass'?'approved':'pending')?>"><?=e(ucfirst($result['result_status']))?></span></td><td><a class="icon-btn small" title="Print result statement" href="?page=result-document&amp;exam_id=<?=e($result['exam_id'])?>&amp;student_id=<?=e($result['student_id'])?>"><i data-lucide="printer"></i></a></td></tr>
  <?php endforeach;endif;?>
  </tbody></table></div>
</section>
