<?php
$pdo=database();
$yearInput=$_GET['year']??date('Y');
$selectedYear=(is_string($yearInput)&&preg_match('/^\d{4}$/',$yearInput)&&$yearInput>='2000'&&$yearInput<='2100')?(int)$yearInput:(int)date('Y');
$counts=['centers'=>0,'active_centers'=>0,'students'=>0,'monthly_fees'=>0];
$monthlyAdmissions=array_fill(1,12,0);
$pendingCenters=[];$pendingWallets=[];$pendingCertificates=0;$recentAdmissions=[];
if($pdo){
    $counts=$pdo->query(
        "SELECT
         (SELECT COUNT(*) FROM centers WHERE deleted_at IS NULL) AS centers,
         (SELECT COUNT(*) FROM centers WHERE deleted_at IS NULL AND status='active') AS active_centers,
         (SELECT COUNT(*) FROM students WHERE deleted_at IS NULL) AS students,
         (SELECT COALESCE(SUM(amount-discount+fine),0) FROM fee_payments
          WHERE status='paid' AND paid_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01')) AS monthly_fees"
    )->fetch()?:$counts;
    $stmt=$pdo->prepare(
        "SELECT MONTH(admission_date) AS month_no,COUNT(*) AS total
         FROM admissions WHERE YEAR(admission_date)=? GROUP BY MONTH(admission_date)"
    );
    $stmt->execute([$selectedYear]);
    foreach($stmt->fetchAll() as $row)$monthlyAdmissions[(int)$row['month_no']]=(int)$row['total'];
    $pendingCenters=$pdo->query("SELECT name,district,state FROM centers WHERE status='pending' AND deleted_at IS NULL ORDER BY id DESC LIMIT 3")->fetchAll();
    $pendingWallets=$pdo->query(
        "SELECT wr.amount,c.name AS center_name FROM wallet_requests wr
         JOIN centers c ON c.id=wr.center_id WHERE wr.status='pending' ORDER BY wr.id DESC LIMIT 3"
    )->fetchAll();
    $pendingCertificates=(int)$pdo->query("SELECT COUNT(*) FROM certificates WHERE status='pending'")->fetchColumn();
    $recentAdmissions=$pdo->query(
        "SELECT a.admission_date,a.approval_status,s.name AS student_name,s.reg_no,s.email,
         c.name AS center_name,co.name AS course_name
         FROM admissions a JOIN students s ON s.id=a.student_id
         LEFT JOIN centers c ON c.id=a.center_id LEFT JOIN courses co ON co.id=s.course_id
         ORDER BY a.admission_date DESC,a.id DESC LIMIT 6"
    )->fetchAll();
}
$maxAdmissions=max(1,max($monthlyAdmissions));
$months=['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
pageHead('Admin Dashboard','Dashboard');
?>
<section class="stats-grid dashboard-stats">
  <?php statCard('building-2',number_format((int)$counts['centers']),'Total Centers','blue',number_format((int)$counts['active_centers']).' active'); ?>
  <?php statCard('circle-check-big',number_format((int)$counts['active_centers']),'Active Centers','green',$counts['centers']?round(100*(int)$counts['active_centers']/(int)$counts['centers']).'% of total':'No centers yet'); ?>
  <?php statCard('users',number_format((int)$counts['students']),'Total Students','purple','Across all study centers'); ?>
  <?php statCard('wallet-cards','₹'.number_format((float)$counts['monthly_fees'],2),'Fee Collected','amber','This month'); ?>
</section>
<section class="dashboard-grid">
  <article class="panel chart-panel"><div class="panel-head"><div><h2>Student admissions</h2><p>Monthly overview · <?=e($selectedYear)?></p></div><form method="get" class="year-filter"><input type="hidden" name="page" value="admin"><select name="year" aria-label="Admissions year" onchange="this.form.submit()"><?php for($optionYear=(int)date('Y');$optionYear>=(int)date('Y')-5;$optionYear--):?><option value="<?=$optionYear?>" <?=$selectedYear===$optionYear?'selected':''?>><?=$optionYear?></option><?php endfor;?></select></form></div><div class="chart-bars"><?php foreach($months as $index=>$month):$monthNo=$index+1;$total=$monthlyAdmissions[$monthNo];$height=$total?max(8,(int)round($total*90/$maxAdmissions)):2;$active=$selectedYear===(int)date('Y')&&$monthNo===(int)date('n');?><div><span class="<?=$active?'active':''?>" style="height:<?=$height?>%"></span><b><?=$month?></b></div><?php endforeach;?></div></article>
  <article class="panel approvals"><div class="panel-head"><div><h2>Pending approvals</h2><p>Live queue summary</p></div><a href="?page=centers">Review</a></div>
    <div class="approval-item"><div class="approval-icon"><i data-lucide="building-2"></i></div><div><b><?=count($pendingCenters)?> recent center requests</b><span><?=$pendingCenters?e($pendingCenters[0]['name'].' · '.($pendingCenters[0]['district']?:$pendingCenters[0]['state'])):'No pending center requests'?></span></div><a class="approval-review" href="?page=centers">Open</a></div>
    <div class="approval-item"><div class="approval-icon orange"><i data-lucide="wallet-cards"></i></div><div><b><?=count($pendingWallets)?> recent wallet requests</b><span><?=$pendingWallets?'₹'.number_format((float)$pendingWallets[0]['amount'],2).' · '.e($pendingWallets[0]['center_name']):'No pending wallet requests'?></span></div><a class="approval-review" href="?page=wallet-requests">Open</a></div>
    <div class="approval-item"><div class="approval-icon purple"><i data-lucide="award"></i></div><div><b><?=number_format($pendingCertificates)?> certificate requests</b><span>Awaiting eligibility review</span></div><a class="approval-review" href="?page=certificates">Open</a></div>
  </article>
</section>
<section class="panel table-panel"><div class="panel-head"><div><h2>Recent admissions</h2><p>Latest student admission records</p></div><a class="btn outline" href="?page=students">View all <i data-lucide="arrow-right"></i></a></div><div class="table-wrap"><table><thead><tr><th>Student</th><th>Registration No.</th><th>Center</th><th>Course</th><th>Status</th><th>Date</th></tr></thead><tbody><?php if(!$recentAdmissions):?><tr><td colspan="6">No admissions recorded yet.</td></tr><?php else:foreach($recentAdmissions as $admission):$status=(string)$admission['approval_status'];?><tr><td><div class="student-cell"><span><?=e(strtoupper(substr($admission['student_name'],0,2)))?></span><div><b><?=e($admission['student_name'])?></b><small><?=e($admission['email']?:'-')?></small></div></div></td><td><?=e($admission['reg_no'])?></td><td><?=e($admission['center_name']?:'-')?></td><td><?=e($admission['course_name']?:'-')?></td><td><span class="status <?=$status==='approved'?'approved':'pending'?>"><?=e(ucfirst($status))?></span></td><td><?=e(date('d M Y',strtotime($admission['admission_date'])))?></td></tr><?php endforeach;endif;?></tbody></table></div></section>
