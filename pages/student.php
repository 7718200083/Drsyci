<?php
$pdo=database();
$studentId=(int)($_SESSION['student_id']??0);
$student=null;
$attendance=['total'=>0,'present'=>0,'absent'=>0,'late'=>0];
$paid=0.0;$nextExam=null;$latestSummary=null;$recentResults=[];$notices=[];
if($pdo&&$studentId){
    $stmt=$pdo->prepare(
        "SELECT s.*,u.email,c.name AS course_name,c.total_fee,ce.name AS center_name
         FROM students s JOIN users u ON u.id=s.user_id
         LEFT JOIN courses c ON c.id=s.course_id LEFT JOIN centers ce ON ce.id=s.center_id
         WHERE s.id=?"
    );
    $stmt->execute([$studentId]);$student=$stmt->fetch()?:null;
    if($student){
        $stmt=$pdo->prepare(
            "SELECT COUNT(*) AS total,
             COALESCE(SUM(status='present'),0) AS present,
             COALESCE(SUM(status='absent'),0) AS absent,
             COALESCE(SUM(status='late'),0) AS late
             FROM attendance WHERE student_id=?"
        );
        $stmt->execute([$studentId]);$attendance=$stmt->fetch()?:$attendance;
        $stmt=$pdo->prepare("SELECT COALESCE(SUM(amount-discount+fine),0) FROM fee_payments WHERE student_id=? AND status='paid'");
        $stmt->execute([$studentId]);$paid=(float)$stmt->fetchColumn();
        $stmt=$pdo->prepare(
            "SELECT id,name,start_date,semester_no FROM exams
             WHERE course_id=? AND session_id=? AND start_date>=CURDATE()
             ORDER BY start_date,id LIMIT 1"
        );
        $stmt->execute([$student['course_id'],$student['session_id']]);$nextExam=$stmt->fetch()?:null;
        $stmt=$pdo->prepare(
            "SELECT rs.gpa,rs.cgpa,rs.result_status,e.name AS exam_name,e.semester_no
             FROM result_summary rs JOIN exams e ON e.id=rs.exam_id
             WHERE rs.student_id=? AND EXISTS(
               SELECT 1 FROM results r WHERE r.student_id=rs.student_id AND r.exam_id=rs.exam_id AND r.status='published'
             ) ORDER BY e.end_date DESC,e.id DESC LIMIT 1"
        );
        $stmt->execute([$studentId]);$latestSummary=$stmt->fetch()?:null;
        $stmt=$pdo->prepare(
            "SELECT s.name AS subject_name,r.grade,rs.result_status,e.name AS exam_name
             FROM results r JOIN subjects s ON s.id=r.subject_id JOIN exams e ON e.id=r.exam_id
             LEFT JOIN result_summary rs ON rs.student_id=r.student_id AND rs.exam_id=r.exam_id
             WHERE r.student_id=? AND r.status='published'
             ORDER BY r.exam_id DESC,s.name LIMIT 3"
        );
        $stmt->execute([$studentId]);$recentResults=$stmt->fetchAll();
        $stmt=$pdo->prepare(
            "SELECT n.title,n.body,n.publish_at FROM notices n
             WHERE n.publish_at<=NOW() AND (
               n.target='all' OR (n.target='student' AND n.target_id=?) OR
               (n.target='center' AND n.target_id=?)
             ) ORDER BY n.publish_at DESC LIMIT 2"
        );
        $stmt->execute([$studentId,$student['center_id']]);$notices=$stmt->fetchAll();
    }
}
$attendanceCount=(int)$attendance['total'];
$attendancePercent=$attendanceCount?(int)round(((int)$attendance['present']+((int)$attendance['late']*.5))*100/$attendanceCount):0;
$totalFee=(float)($student['total_fee']??0);
$due=max(0,$totalFee-$paid);
$feePercent=$totalFee?min(100,(int)round($paid*100/$totalFee)):0;
$nameParts=$student?preg_split('/\s+/',trim($student['name'])):[];
$initials=$nameParts?strtoupper(mb_substr($nameParts[0],0,1).(isset($nameParts[1])?mb_substr($nameParts[1],0,1):'')):'S';
pageHead($student?'Welcome back, '.$student['name']:'Student Dashboard','Student Dashboard');
?>
<?php if(!$student):?><section class="panel empty-state"><i data-lucide="circle-alert"></i><h2>Student profile unavailable</h2><p>Your student record could not be loaded. Contact your study center.</p></section><?php else:?>
<section class="student-banner"><div class="student-avatar"><?=e($initials)?></div><div><span>Student Dashboard</span><h2><?=e($student['name'])?></h2><p><?=e($student['reg_no'])?> · <?=e($student['course_name']??'Course not assigned')?></p></div><a class="btn outline" href="?page=id-card"><i data-lucide="id-card"></i> View ID Card</a></section>
<section class="stats-grid dashboard-stats">
  <?php statCard('clipboard-check',$attendanceCount?$attendancePercent.'%':'—','Attendance','green',$attendanceCount?($attendancePercent>=75?'Meets 75% requirement':'Below 75% requirement'):'No attendance recorded'); ?>
  <?php statCard('credit-card','₹'.number_format($paid,2),'Fee Paid','blue','₹'.number_format($due,2).' remaining'); ?>
  <?php statCard('calendar-check',$nextExam?date('d M',strtotime($nextExam['start_date'])):'—','Next Exam','purple',$nextExam?'Semester '.(int)$nextExam['semester_no']:'No scheduled exam'); ?>
  <?php statCard('file-check-2',$latestSummary?number_format((float)$latestSummary['gpa'],2):'—','Latest GPA','amber',$latestSummary?e($latestSummary['exam_name']):'No published result'); ?>
</section>
<section class="dashboard-grid student-dashboard"><article class="panel attendance-ring-card"><div class="panel-head"><h2>Overall attendance</h2></div><div class="ring-wrap"><div class="attendance-ring" style="background:radial-gradient(circle,#fff 58%,transparent 59%),conic-gradient(var(--green) <?=$attendancePercent?>%,#edf1f6 0)"><strong><?=$attendancePercent?>%</strong><span>Present</span></div><div class="ring-legend"><p><i class="dot green"></i><b>Present</b><span><?=number_format((int)$attendance['present'])?> days</span></p><p><i class="dot red"></i><b>Absent</b><span><?=number_format((int)$attendance['absent'])?> days</span></p><p><i class="dot amber"></i><b>Late</b><span><?=number_format((int)$attendance['late'])?> days</span></p></div></div></article><article class="panel fee-card"><div class="panel-head"><h2>Fee status</h2><a href="?page=student-fees">Details</a></div><div class="fee-total"><span>Total fee</span><b>₹<?=number_format($totalFee,2)?></b></div><div class="progress"><span style="width:<?=$feePercent?>%"></span></div><div class="fee-values"><p><span>Paid</span><b>₹<?=number_format($paid,2)?></b></p><p><span>Due</span><b class="due">₹<?=number_format($due,2)?></b></p></div><a class="btn outline full" href="?page=student-fees">View payment history <i data-lucide="arrow-right"></i></a></article></section>
<section class="dashboard-grid"><article class="panel table-panel"><div class="panel-head"><h2>Recent results</h2><a href="?page=student-results">View all</a></div><div class="result-list"><?php if(!$recentResults):?><div class="empty-state"><p>No published results yet.</p></div><?php else:foreach($recentResults as $result):$passed=$result['result_status']==='pass';?><div><span class="subject-icon"><i data-lucide="book-open"></i></span><div><b><?=e($result['subject_name'])?></b><small><?=e($result['exam_name'])?></small></div><strong><?=e($result['grade']?:'—')?></strong><span class="status <?=$passed?'approved':'pending'?>"><?=$passed?'Passed':'Review'?></span></div><?php endforeach;endif;?></div></article><article class="panel"><div class="panel-head"><h2>Latest notices</h2><a href="?page=student-notices">View all</a></div><div class="notice-list"><?php if(!$notices):?><div class="empty-state"><p>No published notices.</p></div><?php else:foreach($notices as $index=>$notice):?><?php if($index):?><hr><?php endif;?><b><?=e($notice['title'])?></b><p><?=e($notice['body'])?></p><small><?=e(date('d M Y',strtotime($notice['publish_at'])))?></small><?php endforeach;endif;?></div></article></section>
<?php endif;?>
