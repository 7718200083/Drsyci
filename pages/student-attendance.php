<?php
pageHead('My Attendance','Attendance');
$pdo=database();$studentId=(int)($_SESSION['student_id']??0);
$summary=$pdo?$pdo->prepare(
    "SELECT status,COUNT(*) AS total FROM attendance
     WHERE student_id=? AND subject_id IS NULL GROUP BY status"
):null;
if($summary){$summary->execute([$studentId]);$summary=$summary->fetchAll(PDO::FETCH_KEY_PAIR);}
$present=(int)($summary['present']??0);$absent=(int)($summary['absent']??0);$late=(int)($summary['late']??0);$total=$present+$absent+$late;
$percentage=$total?round(($present+$late*0.5)*100/$total):0;
$stmt=$pdo?$pdo->prepare("SELECT date,status FROM attendance WHERE student_id=? AND subject_id IS NULL ORDER BY date DESC LIMIT 60"):null;
if($stmt){$stmt->execute([$studentId]);$days=$stmt->fetchAll();}
?>
<section class="stats-grid dashboard-stats">
  <?php statCard('chart-no-axes-column-increasing',$percentage.'%','Attendance Rate',$percentage>=75?'green':'amber','Minimum required: 75%');statCard('circle-check-big',(string)$present,'Present','green');statCard('circle-x',(string)$absent,'Absent','purple');statCard('clock-3',(string)$late,'Late','amber');?>
</section>
<section class="panel table-panel"><div class="panel-head"><div><h2>Attendance History</h2><p>Most recent 60 records</p></div></div><div class="module-table table-wrap"><table><thead><tr><th>Date</th><th>Status</th></tr></thead><tbody><?php if(!$days):?><tr><td colspan="2">No attendance records yet.</td></tr><?php else:foreach($days as $day):?><tr><td><?=e(date('d M Y',strtotime($day['date'])))?></td><td><span class="status <?=e($day['status']==='present'?'approved':'pending')?>"><?=e(ucfirst($day['status']))?></span></td></tr><?php endforeach;endif;?></tbody></table></div></section>
