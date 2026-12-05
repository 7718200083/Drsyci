<?php
pageHead('Fee Management','Fees');
$pdo=database();
$totals=$pdo?$pdo->query(
    "SELECT COUNT(*) AS payment_count,COALESCE(SUM(amount),0) AS total_collected,
     COALESCE(SUM(CASE WHEN paid_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01') THEN amount ELSE 0 END),0) AS month_total
     FROM fee_payments WHERE status='paid'"
)->fetch():['payment_count'=>0,'total_collected'=>0,'month_total'=>0];
$stmt=$pdo?$pdo->query(
    "SELECT f.*,s.name AS student_name,s.reg_no,c.name AS center_name
     FROM fee_payments f
     JOIN students s ON s.id=f.student_id
     JOIN centers c ON c.id=f.center_id
     WHERE f.status='paid'
     ORDER BY f.id DESC LIMIT 100"
):null;
$payments=$stmt?$stmt->fetchAll():[];
?>
<section class="stats-grid dashboard-stats">
  <?php statCard('wallet-cards','₹'.number_format((float)$totals['total_collected'],0),'Total Collected','green'); statCard('calendar-days','₹'.number_format((float)$totals['month_total'],0),'Collected This Month','blue'); statCard('receipt-text',(string)$totals['payment_count'],'Receipts Issued','purple'); ?>
</section>
<section class="panel table-panel"><div class="panel-head"><div><h2>Recent Fee Payments</h2><p>Latest 100 paid receipts</p></div><button class="btn outline" onclick="window.print()"><i data-lucide="printer"></i> Print</button></div><div class="table-wrap"><table><thead><tr><th>Receipt</th><th>Student</th><th>Registration</th><th>Center</th><th>Amount</th><th>Mode</th><th>Paid At</th><th>Action</th></tr></thead><tbody><?php if(!$payments):?><tr><td colspan="8">No fee payments recorded.</td></tr><?php else:foreach($payments as $payment):?><tr><td><?=e($payment['receipt_no'])?></td><td><?=e($payment['student_name'])?></td><td><?=e($payment['reg_no'])?></td><td><?=e($payment['center_name'])?></td><td>₹<?=number_format((float)$payment['amount'],2)?></td><td><?=e($payment['mode'])?></td><td><?=e(date('d M Y, h:i A',strtotime($payment['paid_at'])))?></td><td><a class="icon-btn small" title="Open receipt" href="?page=receipt&amp;receipt_no=<?=e(rawurlencode($payment['receipt_no']))?>"><i data-lucide="receipt-text"></i></a></td></tr><?php endforeach;endif;?></tbody></table></div></section>
