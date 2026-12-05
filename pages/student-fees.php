<?php
pageHead('Fee & Payments','Fees');
$pdo=database(); $studentId=(int)($_SESSION['student_id']??0);
$paid=$pdo?$pdo->prepare("SELECT COALESCE(SUM(amount-discount+fine),0) FROM fee_payments WHERE student_id=? AND status='paid'"):null;
if($paid){$paid->execute([$studentId]);$paid=(float)$paid->fetchColumn();}
$stmt=$pdo?$pdo->prepare("SELECT f.*,c.total_fee FROM fee_payments f JOIN students s ON s.id=f.student_id JOIN courses c ON c.id=s.course_id WHERE f.student_id=? ORDER BY f.id DESC"):null;
if($stmt){$stmt->execute([$studentId]);$rows=$stmt->fetchAll();}
$total=(float)($rows[0]['total_fee']??25000); $due=max(0,$total-$paid);
?>
<section class="stats-grid dashboard-stats"><?php statCard('receipt-text','₹'.number_format($total,0),'Total Fee','blue'); statCard('circle-check-big','₹'.number_format($paid,0),'Paid Amount','green'); statCard('circle-alert','₹'.number_format($due,0),'Due Amount','amber'); ?></section>
<section class="panel table-panel"><div class="panel-head"><h2>Payment History</h2></div><div class="table-wrap"><table><thead><tr><th>Receipt</th><th>Date</th><th>Amount</th><th>Mode</th><th>Status</th><th>Action</th></tr></thead><tbody><?php if(!$rows):?><tr><td colspan="6">No payments found.</td></tr><?php else:foreach($rows as $row):?><tr><td><?=e($row['receipt_no'])?></td><td><?=e(date('d M Y',strtotime($row['paid_at'])))?></td><td>₹<?=number_format((float)$row['amount'],2)?></td><td><?=e($row['mode'])?></td><td><span class="status <?=$row['status']==='paid'?'approved':'pending'?>"><?=e(ucfirst($row['status']))?></span></td><td><?php if($row['status']==='paid'):?><a class="icon-btn small" title="Open receipt" href="?page=receipt&amp;receipt_no=<?=e(rawurlencode($row['receipt_no']))?>"><i data-lucide="receipt-text"></i></a><?php else:?>—<?php endif;?></td></tr><?php endforeach;endif;?></tbody></table></div></section>
