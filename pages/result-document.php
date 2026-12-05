<?php
$pdo=database();
$resultSummary=null;
$marks=[];
$examId=filter_var($_GET['exam_id']??null,FILTER_VALIDATE_INT);
$studentId=filter_var($_GET['student_id']??null,FILTER_VALIDATE_INT);
if($pdo&&$examId&&$examId>0&&$studentId&&$studentId>0){
    $where="rs.exam_id=? AND rs.student_id=? AND rs.result_status IN ('pass','fail')";
    $params=[(int)$examId,(int)$studentId];
    if($role==='student'){
        $where.=' AND s.user_id=?';
        $params[]=(int)($_SESSION['user_id']??0);
    }elseif($role==='center'){
        $where.=' AND s.center_id=?';
        $params[]=(int)($_SESSION['center_id']??0);
    }
    $summaryStmt=$pdo->prepare(
        "SELECT rs.*,e.name AS exam_name,e.semester_no,e.start_date,e.end_date,
                s.name AS student_name,s.reg_no,co.name AS course_name,
                sb.session_name,ce.name AS center_name,
                (SELECT COUNT(*) FROM subjects sub
                 WHERE sub.course_id=s.course_id AND sub.semester_no=e.semester_no) AS expected_subjects,
                (SELECT COUNT(DISTINCT published.subject_id) FROM results published
                 WHERE published.exam_id=e.id AND published.student_id=s.id
                   AND published.status='published') AS published_subjects
         FROM result_summary rs
         JOIN exams e ON e.id=rs.exam_id
         JOIN students s ON s.id=rs.student_id
         LEFT JOIN courses co ON co.id=s.course_id
         LEFT JOIN sessions_batches sb ON sb.id=s.session_id
         LEFT JOIN centers ce ON ce.id=s.center_id
         WHERE $where LIMIT 1"
    );
    $summaryStmt->execute($params);
    $resultSummary=$summaryStmt->fetch()?:null;
    if($resultSummary){
        $marksStmt=$pdo->prepare(
            "SELECT r.theory,r.practical,r.total,r.grade,r.grade_point,
                    sub.name AS subject_name,sub.code,sub.theory_marks,sub.practical_marks,sub.pass_marks
             FROM results r JOIN subjects sub ON sub.id=r.subject_id
             WHERE r.exam_id=? AND r.student_id=? AND r.status='published'
             ORDER BY sub.name"
        );
        $marksStmt->execute([(int)$examId,(int)$studentId]);
        $marks=$marksStmt->fetchAll();
        if((int)$resultSummary['expected_subjects']<1||
            (int)$resultSummary['published_subjects']!==(int)$resultSummary['expected_subjects']||
            count($marks)!==(int)$resultSummary['expected_subjects']){
            $resultSummary=null;
            $marks=[];
        }
    }
}
pageHead('Result Statement','Results');
?>
<?php if(!$resultSummary):?><section class="panel empty-state"><i data-lucide="file-x-2"></i><h2>Result statement unavailable</h2><p>This result is unpublished, incomplete, or not available to your account.</p><a class="btn outline" href="?page=<?=e($role==='admin'?'results':($role==='center'?'center-results':'student-results'))?>">Back to results</a></section><?php else:
$maximumMarks=0;
foreach($marks as $mark){$maximumMarks+=(int)$mark['theory_marks']+(int)$mark['practical_marks'];}
?>
<section class="marksheet-wrap">
  <article class="marksheet">
    <header class="marksheet-header"><img class="brand-mark" src="assets/images/logo.png" alt=""><div><h1><?=e(appSetting('university_name','University'))?></h1><p>Official Statement of Results</p></div><b class="marksheet-status"><?=e(strtoupper($resultSummary['result_status']))?></b></header>
    <div class="marksheet-title"><h2><?=e($resultSummary['exam_name'])?></h2><span>Semester <?=e($resultSummary['semester_no'])?> · <?=e($resultSummary['session_name']??'')?></span></div>
    <div class="marksheet-meta">
      <p><span>Student</span><b><?=e($resultSummary['student_name'])?></b></p>
      <p><span>Registration No.</span><b><?=e($resultSummary['reg_no'])?></b></p>
      <p><span>Course</span><b><?=e($resultSummary['course_name']??'—')?></b></p>
      <p><span>Study Center</span><b><?=e($resultSummary['center_name']??'—')?></b></p>
      <p><span>Examination period</span><b><?=e(date('d M Y',strtotime($resultSummary['start_date'])))?> – <?=e(date('d M Y',strtotime($resultSummary['end_date'])))?></b></p>
      <p><span>Subjects published</span><b><?=count($marks)?></b></p>
    </div>
    <div class="marksheet-table table-wrap"><table><thead><tr><th>Subject</th><th>Maximum</th><th>Pass mark</th><th>Theory</th><th>Practical</th><th>Total</th><th>Grade</th><th>Status</th></tr></thead><tbody>
      <?php foreach($marks as $mark):$subjectMaximum=(int)$mark['theory_marks']+(int)$mark['practical_marks'];$passed=(float)$mark['total']>=(float)$mark['pass_marks'];?>
      <tr><td><b><?=e($mark['subject_name'])?></b><br><small><?=e($mark['code'])?></small></td><td><?=e($subjectMaximum)?></td><td><?=e($mark['pass_marks'])?></td><td><?=e($mark['theory'])?></td><td><?=e($mark['practical'])?></td><td><?=e($mark['total'])?></td><td><b><?=e($mark['grade'])?></b></td><td><?=e($passed?'Pass':'Fail')?></td></tr>
      <?php endforeach;?>
    </tbody><tfoot><tr><th colspan="5">Grand total</th><th><?=e($resultSummary['total'])?> / <?=e($maximumMarks)?></th><th colspan="2"><?=e(number_format((float)$resultSummary['percentage'],2))?>%</th></tr></tfoot></table></div>
    <div class="marksheet-summary"><div><span>GPA</span><b><?=e(number_format((float)$resultSummary['gpa'],2))?></b></div><div><span>CGPA</span><b><?=e(number_format((float)$resultSummary['cgpa'],2))?></b></div><div><span>Final result</span><b><?=e(ucfirst($resultSummary['result_status']))?></b></div></div>
    <footer><span><?=e(appSetting('support_email',''))?><?=appSetting('support_phone','')?' · '.e(appSetting('support_phone')):''?></span><span>Computer-generated statement · Verify with the University</span></footer>
  </article>
  <div class="marksheet-actions print-hide"><button class="btn primary" onclick="window.print()"><i data-lucide="printer"></i> Print / Save as PDF</button><a class="btn outline" href="?page=<?=e($role==='admin'?'results':($role==='center'?'center-results':'student-results'))?>">Back to results</a></div>
</section>
<?php endif;?>
