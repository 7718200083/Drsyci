<?php
$pdo=database();$studentId=(int)($_SESSION['student_id']??0);$course=null;$subjects=[];
$stmt=$pdo?$pdo->prepare(
    "SELECT s.course_id,c.name,c.code,c.duration,c.total_semesters,c.total_fee,c.status
     FROM students s JOIN courses c ON c.id=s.course_id WHERE s.id=?"
):null;
if($stmt&&$studentId>0){
    $stmt->execute([$studentId]);
    $course=$stmt->fetch()?:null;
}
if($pdo&&$course){
    $subjectStmt=$pdo->prepare("SELECT semester_no,name,code,credit FROM subjects WHERE course_id=? ORDER BY semester_no,name");
    $subjectStmt->execute([$course['course_id']]);
    $subjects=$subjectStmt->fetchAll();
}
$subjectsBySemester=[];
foreach($subjects as $subject){
    $subjectsBySemester[(int)$subject['semester_no']][]=$subject;
}
pageHead('My Course','Course');
?>
<?php if(!$course):?><section class="panel empty-state"><i data-lucide="book-x"></i><h2>Course unavailable</h2><p>No course is linked to this student account.</p></section><?php else:?>
<section class="dashboard-grid course-profile-grid">
  <article class="panel">
    <div class="course-banner"><div class="course-icon blue"><i data-lucide="graduation-cap"></i></div><div><span><?=e($course['code'])?></span><h2><?=e($course['name'])?></h2><p><?=e($course['duration'])?> · <?=e($course['total_semesters'])?> semesters</p></div></div>
    <div class="course-detail-grid"><p><span>Total Fee</span><b>₹<?=number_format((float)$course['total_fee'],2)?></b></p><p><span>Course Status</span><b><?=e(ucfirst($course['status']))?></b></p></div>
  </article>
  <article class="panel">
    <div class="panel-head"><h2>Academic Plan</h2></div>
    <div class="semester-list"><?php for($i=1;$i<=(int)$course['total_semesters'];$i++):?><div><span>Semester <?=e($i)?></span><b><?=count($subjectsBySemester[$i]??[])?> subjects</b></div><?php endfor;?></div>
  </article>
</section>
<section class="panel"><div class="panel-head"><div><h2>Course Subjects</h2><p>Curriculum published for this course</p></div></div><?php if(!$subjectsBySemester):?><div class="empty-state"><p>No subjects have been added to this course yet.</p></div><?php else:?><div class="semester-list"><?php foreach($subjectsBySemester as $semester=>$semesterSubjects):?><div><span>Semester <?=e($semester)?></span><ul><?php foreach($semesterSubjects as $subject):?><li><?=e($subject['name'])?><?=!empty($subject['code'])?' · '.e($subject['code']):''?><?=!empty($subject['credit'])?' · '.e($subject['credit']).' credits':''?></li><?php endforeach;?></ul></div><?php endforeach;?></div><?php endif;?></section>
<?php endif;?>
