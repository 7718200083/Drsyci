<?php
pageHead('Attendance','Daily Attendance');
$pdo=database();$centerId=(int)($_SESSION['center_id']??0);
$courses=$pdo?$pdo->prepare("SELECT DISTINCT c.id,c.name,c.code FROM courses c JOIN students s ON s.course_id=c.id WHERE s.center_id=? ORDER BY c.name"):null;
if($courses){$courses->execute([$centerId]);$courses=$courses->fetchAll();}
$courseId=(int)($_GET['course']??($courses[0]['id']??0));
$attendanceDate=$_GET['date']??date('Y-m-d');
$students=[];
if($pdo&&$courseId){
    $stmt=$pdo->prepare(
        "SELECT s.id,s.name,s.reg_no,a.status AS attendance_status
         FROM students s LEFT JOIN attendance a ON a.student_id=s.id AND a.course_id=s.course_id AND a.subject_id IS NULL AND a.date=?
         WHERE s.center_id=? AND s.course_id=? AND s.status='active'
         ORDER BY s.name"
    );
    $stmt->execute([$attendanceDate,$centerId,$courseId]);$students=$stmt->fetchAll();
}
?>
<?php if(($_GET['notice']??'')==='attendance-saved'):?><div class="form-success">Attendance saved for <?=e($_GET['date']??$attendanceDate)?>.</div><?php endif;?>
<form class="attendance-filter" method="get"><input type="hidden" name="page" value="attendance"><label>Course<select name="course" onchange="this.form.submit()"><?php foreach($courses as $course):?><option value="<?=e($course['id'])?>" <?=$courseId===(int)$course['id']?'selected':''?>><?=e($course['name'])?> (<?=e($course['code'])?>)</option><?php endforeach;?></select></label><label>Date<input type="date" name="date" value="<?=e($attendanceDate)?>"></label><button class="btn outline" type="submit"><i data-lucide="calendar-search"></i> Load</button></form>
<form method="post"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>"><input type="hidden" name="attendance_course" value="<?=e($courseId)?>"><input type="hidden" name="attendance_date" value="<?=e($attendanceDate)?>">
<section class="panel module-panel"><div class="module-heading"><div class="module-icon"><i data-lucide="clipboard-check"></i></div><div><h2>Mark Attendance</h2><p><?=count($students)?> active students · <?=e(date('d M Y',strtotime($attendanceDate)))?></p></div><button class="btn primary" type="submit"><i data-lucide="save"></i> Save Attendance</button></div><div class="module-table table-wrap"><table><thead><tr><th>Student</th><th>Registration No.</th><th>Attendance</th></tr></thead><tbody><?php if(!$students):?><tr><td colspan="3">No active students in this course.</td></tr><?php else:foreach($students as $student):$current=$student['attendance_status']??'present';?><tr><td><b><?=e($student['name'])?></b></td><td><?=e($student['reg_no'])?></td><td><div class="attendance-options"><?php foreach(['present'=>'Present','absent'=>'Absent','late'=>'Late'] as $value=>$label):?><label><input type="radio" name="attendance_records[<?=e($student['id'])?>]" value="<?=e($value)?>" <?=$current===$value?'checked':''?>><span><?=e($label)?></span></label><?php endforeach;?></div></td></tr><?php endforeach;endif;?></tbody></table></div></section>
</form>
