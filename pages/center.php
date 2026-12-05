<?php
$pdo=database();
$centerId=(int)($_SESSION['center_id']??0);
$yearInput=$_GET['year']??date('Y');
$selectedYear=(is_string($yearInput)&&preg_match('/^\d{4}$/',$yearInput)&&$yearInput>='2000'&&$yearInput<='2100')?(int)$yearInput:(int)date('Y');
$stats=['students'=>0,'active_students'=>0,'monthly_fees'=>0,'wallet_balance'=>0];
$monthlyAdmissions=array_fill(1,12,0);$upcoming=[];$notices=[];
if($pdo&&$centerId){
    $stmt=$pdo->prepare(
        "SELECT
         (SELECT COUNT(*) FROM students WHERE center_id=? AND deleted_at IS NULL) AS students,
         (SELECT COUNT(*) FROM students WHERE center_id=? AND deleted_at IS NULL AND status='active') AS active_students,
         (SELECT COALESCE(SUM(amount-discount+fine),0) FROM fee_payments
          WHERE center_id=? AND status='paid' AND paid_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01')) AS monthly_fees,
         (SELECT wallet_balance FROM centers WHERE id=?) AS wallet_balance"
    );
    $stmt->execute([$centerId,$centerId,$centerId,$centerId]);$stats=$stmt->fetch()?:$stats;
    $stmt=$pdo->prepare(
        "SELECT MONTH(admission_date) AS month_no,COUNT(*) AS total FROM admissions
         WHERE center_id=? AND YEAR(admission_date)=? GROUP BY MONTH(admission_date)"
    );
    $stmt->execute([$centerId,$selectedYear]);
    foreach($stmt->fetchAll() as $row)$monthlyAdmissions[(int)$row['month_no']]=(int)$row['total'];
    $stmt=$pdo->prepare(
        "SELECT e.name,e.start_date,e.form_deadline,c.code AS course_code FROM exams e
         JOIN courses c ON c.id=e.course_id WHERE e.start_date>=CURDATE()
         AND EXISTS (SELECT 1 FROM students s WHERE s.center_id=? AND s.course_id=e.course_id)
         ORDER BY e.start_date LIMIT 3"
    );
    $stmt->execute([$centerId]);$upcoming=$stmt->fetchAll();
    $stmt=$pdo->prepare(
        "SELECT title,body,publish_at FROM notices
         WHERE (target='all' OR (target='center' AND target_id=?)) AND publish_at<=NOW()
         ORDER BY publish_at DESC LIMIT 2"
    );
    $stmt->execute([$centerId]);$notices=$stmt->fetchAll();
}
$maxAdmissions=max(1,max($monthlyAdmissions));
$months=['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
pageHead('Center Dashboard','Overview');
?>
<section class="stats-grid dashboard-stats">
  <?php statCard('users',number_format((int)$stats['students']),'Total Students','blue','Enrolled at this center'); ?>
  <?php statCard('circle-check-big',number_format((int)$stats['active_students']),'Active Students','green',$stats['students']?round(100*(int)$stats['active_students']/(int)$stats['students']).'% active':'No students yet'); ?>
  <?php statCard('wallet-cards','₹'.number_format((float)$stats['monthly_fees'],2),'Fee Collected','purple','This month'); ?>
  <?php statCard('wallet','₹'.number_format((float)$stats['wallet_balance'],2),'Wallet Balance','amber','Available'); ?>
</section>
<section class="dashboard-grid"><article class="panel chart-panel"><div class="panel-head"><div><h2>Monthly admissions</h2><p>Current academic year · <?=e($selectedYear)?></p></div><form method="get" class="year-filter"><input type="hidden" name="page" value="center"><select name="year" aria-label="Admissions year" onchange="this.form.submit()"><?php for($optionYear=(int)date('Y');$optionYear>=(int)date('Y')-5;$optionYear--):?><option value="<?=$optionYear?>" <?=$selectedYear===$optionYear?'selected':''?>><?=$optionYear?></option><?php endfor;?></select></form></div><div class="chart-bars"><?php foreach($months as $index=>$month):$monthNo=$index+1;$total=$monthlyAdmissions[$monthNo];$height=$total?max(8,(int)round($total*90/$maxAdmissions)):2;$active=$selectedYear===(int)date('Y')&&$monthNo===(int)date('n');?><div><span class="<?=$active?'active':''?>" style="height:<?=$height?>%"></span><b><?=$month?></b></div><?php endforeach;?></div></article><article class="panel quick-panel"><div class="panel-head"><div><h2>Quick actions</h2><p>Common tasks</p></div></div><div class="quick-actions"><a href="?page=admissions"><i data-lucide="user-plus"></i><span>New Admission</span></a><a href="?page=collections"><i data-lucide="receipt-text"></i><span>Collect Fee</span></a><a href="?page=wallet"><i data-lucide="wallet-cards"></i><span>Recharge Wallet</span></a><a href="?page=attendance"><i data-lucide="clipboard-check"></i><span>Mark Attendance</span></a></div></article></section>
<section class="dashboard-grid"><article class="panel table-panel"><div class="panel-head"><div><h2>Upcoming exams</h2><p>For courses in this center</p></div><a href="?page=center-exams">View all</a></div><div class="exam-list"><?php if(!$upcoming):?><div class="empty-state"><p>No upcoming exams.</p></div><?php else:foreach($upcoming as $exam):?><div><span class="date-box"><b><?=e(date('d',strtotime($exam['start_date'])))?></b><?=e(strtoupper(date('M',strtotime($exam['start_date']))))?></span><div><b><?=e($exam['name'])?></b><small><?=e($exam['course_code'])?> · Form deadline <?=e($exam['form_deadline']?date('d M',strtotime($exam['form_deadline'])):'-')?></small></div><span class="status approved">Scheduled</span></div><?php endforeach;endif;?></div></article><article class="panel"><div class="panel-head"><div><h2>Recent notices</h2></div><a href="?page=center-notices">View all</a></div><div class="notice-list"><?php if(!$notices):?><div class="empty-state"><p>No published notices.</p></div><?php else:foreach($notices as $index=>$notice):?><?php if($index):?><hr><?php endif;?><b><?=e($notice['title'])?></b><p><?=e($notice['body'])?></p><small><?=e(date('d M Y, h:i A',strtotime($notice['publish_at'])))?></small><?php endforeach;endif;?></div></article></section>
