<?php
$pdo=database();
$receipt=null;
$receiptNo=is_string($_GET['receipt_no']??null)?trim($_GET['receipt_no']):'';
if($pdo&&$receiptNo!==''){
    $where="f.receipt_no=? AND f.status='paid'";
    $params=[$receiptNo];
    if($role==='center'){
        $where.=' AND f.center_id=?';
        $params[]=(int)($_SESSION['center_id']??0);
    }elseif($role==='student'){
        $where.=' AND f.student_id=?';
        $params[]=(int)($_SESSION['student_id']??0);
    }
    $stmt=$pdo->prepare(
        "SELECT f.*,s.name AS student_name,s.reg_no,s.course_id,c.name AS center_name,
         c.address AS center_address,c.district,c.state,co.name AS course_name
         FROM fee_payments f JOIN students s ON s.id=f.student_id
         LEFT JOIN centers c ON c.id=f.center_id
         LEFT JOIN courses co ON co.id=s.course_id
         WHERE $where LIMIT 1"
    );
    $stmt->execute($params);$receipt=$stmt->fetch()?:null;
}
pageHead('Fee Receipt','Fees');
?>
<?php if(!$receipt):?><section class="panel empty-state"><i data-lucide="receipt-text"></i><h2>Receipt not available</h2><p>This receipt does not exist or is not available to your account.</p><a class="btn outline" href="?page=<?=e($role==='admin'?'fees':($role==='center'?'collections':'student-fees'))?>">Back to fees</a></section><?php else:$net=(float)$receipt['amount']-(float)$receipt['discount']+(float)$receipt['fine'];?>
<section class="receipt-wrap"><article class="fee-receipt">
  <header><img class="brand-mark" src="assets/images/logo.png" alt=""><div><h2><?=e(appSetting('university_name','University'))?></h2><span>Official Fee Receipt</span></div><b class="receipt-paid">PAID</b></header>
  <div class="receipt-reference"><span>Receipt No.</span><strong><?=e($receipt['receipt_no'])?></strong><span>Payment date</span><strong><?=e(date('d M Y, h:i A',strtotime($receipt['paid_at'])))?></strong></div>
  <h3>Student details</h3><div class="receipt-details"><p><span>Student</span><b><?=e($receipt['student_name'])?></b></p><p><span>Registration No.</span><b><?=e($receipt['reg_no'])?></b></p><p><span>Course</span><b><?=e($receipt['course_name']??'—')?></b></p><p><span>Study Center</span><b><?=e($receipt['center_name']??'—')?></b></p></div>
  <h3>Payment details</h3><div class="receipt-details"><p><span>Payment mode</span><b><?=e($receipt['mode'])?></b></p><p><span>Transaction reference</span><b><?=e($receipt['txn_id']?:'—')?></b></p></div>
  <table class="receipt-amounts"><tbody><tr><td>Amount</td><td>₹<?=number_format((float)$receipt['amount'],2)?></td></tr><tr><td>Discount</td><td>− ₹<?=number_format((float)$receipt['discount'],2)?></td></tr><tr><td>Fine</td><td>₹<?=number_format((float)$receipt['fine'],2)?></td></tr><tr class="receipt-total"><th>Total paid</th><th>₹<?=number_format($net,2)?></th></tr></tbody></table>
  <footer><span><?=e(appSetting('support_email',''))?><?=appSetting('support_phone','')?' · '.e(appSetting('support_phone')):''?></span><span>This is a computer-generated receipt.</span></footer>
</article><div class="receipt-actions print-hide"><button class="btn primary" onclick="window.print()"><i data-lucide="printer"></i> Print / Save as PDF</button><a class="btn outline" href="?page=<?=e($role==='admin'?'fees':($role==='center'?'collections':'student-fees'))?>">Back to fees</a></div></section>
<?php endif;?>
