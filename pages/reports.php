<?php
pageHead('Reports & Analytics','Reports');
$pdo=database();
$today=date('Y-m-d');
$monthStart=date('Y-m-01');
$parseDate=static function($value){
    if(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value))return false;
    $date=DateTime::createFromFormat('!Y-m-d',$value);
    return $date&&$date->format('Y-m-d')===$value?$value:false;
};
$start=$parseDate($_GET['start']??$monthStart);
$end=$parseDate($_GET['end']??$today);
$invalidDates=!$start||!$end||$start>$end;
if($invalidDates){$start=$monthStart;$end=$today;}
$admissionTotals=['total'=>0,'approved'=>0,'pending'=>0,'rejected'=>0,'fees'=>0];
$paymentTotals=['receipts'=>0,'collected'=>0];
$admissionCenters=[];$paymentCenters=[];
if($pdo){
    $stmt=$pdo->prepare(
        "SELECT COUNT(*) AS total,
         COALESCE(SUM(approval_status='approved'),0) AS approved,
         COALESCE(SUM(approval_status='pending'),0) AS pending,
         COALESCE(SUM(approval_status='rejected'),0) AS rejected,
         COALESCE(SUM(fee_paid),0) AS fees
         FROM admissions WHERE admission_date BETWEEN ? AND ?"
    );
    $stmt->execute([$start,$end]);$admissionTotals=$stmt->fetch()?:$admissionTotals;
    $stmt=$pdo->prepare(
        "SELECT COUNT(*) AS receipts,COALESCE(SUM(amount-discount+fine),0) AS collected
         FROM fee_payments WHERE status='paid' AND paid_at>=? AND paid_at<DATE_ADD(?,INTERVAL 1 DAY)"
    );
    $stmt->execute([$start,$end]);$paymentTotals=$stmt->fetch()?:$paymentTotals;
    $stmt=$pdo->prepare(
        "SELECT c.name AS center_name,COUNT(a.id) AS total,
         COALESCE(SUM(a.approval_status='approved'),0) AS approved,
         COALESCE(SUM(a.approval_status='pending'),0) AS pending,
         COALESCE(SUM(a.approval_status='rejected'),0) AS rejected
         FROM admissions a LEFT JOIN centers c ON c.id=a.center_id
         WHERE a.admission_date BETWEEN ? AND ?
         GROUP BY a.center_id,c.name ORDER BY total DESC,c.name"
    );
    $stmt->execute([$start,$end]);$admissionCenters=$stmt->fetchAll();
    $stmt=$pdo->prepare(
        "SELECT c.name AS center_name,COUNT(f.id) AS receipts,
         COALESCE(SUM(f.amount-f.discount+f.fine),0) AS collected
         FROM fee_payments f LEFT JOIN centers c ON c.id=f.center_id
         WHERE f.status='paid' AND f.paid_at>=? AND f.paid_at<DATE_ADD(?,INTERVAL 1 DAY)
         GROUP BY f.center_id,c.name ORDER BY collected DESC,c.name"
    );
    $stmt->execute([$start,$end]);$paymentCenters=$stmt->fetchAll();
}
?>
<?php if($invalidDates):?><div class="form-error">Choose a valid date range. Showing this month instead.</div><?php endif;?>
<section class="panel report-filter"><form method="get" class="report-filter-form"><input type="hidden" name="page" value="reports"><label class="field">From<input type="date" name="start" value="<?=e($start)?>" required></label><label class="field">To<input type="date" name="end" value="<?=e($end)?>" required></label><button class="btn primary" type="submit">Apply dates</button></form></section>
<section class="stats-grid dashboard-stats">
  <?php statCard('user-plus',number_format((int)$admissionTotals['total']),'Admissions','blue',number_format((int)$admissionTotals['approved']).' approved'); ?>
  <?php statCard('clock-3',number_format((int)$admissionTotals['pending']),'Pending Admissions','amber',number_format((int)$admissionTotals['rejected']).' rejected'); ?>
  <?php statCard('wallet-cards','₹'.number_format((float)$paymentTotals['collected'],2),'Fee Collected','green',number_format((int)$paymentTotals['receipts']).' receipts'); ?>
  <?php statCard('receipt-text','₹'.number_format((float)$admissionTotals['fees'],2),'Admission Fees','purple','Recorded in selected period'); ?>
</section>
<section class="panel table-panel"><div class="panel-head"><div><h2>Admissions by Center</h2><p><?=e(date('d M Y',strtotime($start)))?> – <?=e(date('d M Y',strtotime($end)))?></p></div><a class="btn outline" href="exports/report.php?type=admissions&amp;start=<?=e($start)?>&amp;end=<?=e($end)?>"><i data-lucide="download"></i> Export CSV</a></div><div class="table-wrap"><table><thead><tr><th>Center</th><th>Total</th><th>Approved</th><th>Pending</th><th>Rejected</th></tr></thead><tbody><?php if(!$admissionCenters):?><tr><td colspan="5">No admissions in this date range.</td></tr><?php else:foreach($admissionCenters as $row):?><tr><td><?=e($row['center_name']?:'Unassigned Center')?></td><td><?=number_format((int)$row['total'])?></td><td><?=number_format((int)$row['approved'])?></td><td><?=number_format((int)$row['pending'])?></td><td><?=number_format((int)$row['rejected'])?></td></tr><?php endforeach;endif;?></tbody></table></div></section>
<section class="panel table-panel"><div class="panel-head"><div><h2>Fee Collections by Center</h2><p>Paid receipts in selected period</p></div><a class="btn outline" href="exports/report.php?type=fees&amp;start=<?=e($start)?>&amp;end=<?=e($end)?>"><i data-lucide="download"></i> Export CSV</a></div><div class="table-wrap"><table><thead><tr><th>Center</th><th>Receipts</th><th>Net Collected</th></tr></thead><tbody><?php if(!$paymentCenters):?><tr><td colspan="3">No fee collections in this date range.</td></tr><?php else:foreach($paymentCenters as $row):?><tr><td><?=e($row['center_name']?:'Unassigned Center')?></td><td><?=number_format((int)$row['receipts'])?></td><td>₹<?=number_format((float)$row['collected'],2)?></td></tr><?php endforeach;endif;?></tbody></table></div></section>
