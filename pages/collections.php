<?php
pageHead('Fee Collection','Fee Collection');
$pdo = database();
$centerId = (int)($_SESSION['center_id'] ?? 0);
$students = $pdo ? $pdo->prepare("SELECT id,name,reg_no FROM students WHERE center_id=? AND status='active' ORDER BY name") : null;
if ($students) $students->execute([$centerId]);
$studentRows = $students ? $students->fetchAll() : [];
$payments = $pdo ? $pdo->prepare("SELECT f.*,s.name,s.reg_no FROM fee_payments f JOIN students s ON s.id=f.student_id WHERE f.center_id=? ORDER BY f.id DESC LIMIT 20") : null;
if ($payments) $payments->execute([$centerId]);
$paymentRows = $payments ? $payments->fetchAll() : [];
$notice = $_GET['notice'] ?? '';
?>
<?php if($notice==='fee-collected'): ?><div class="form-success">Fee collected. Receipt: <b><?=e($_GET['receipt'] ?? '')?></b></div><?php endif;?>
<section class="dashboard-grid fee-admin-grid">
  <article class="panel"><div class="panel-head"><div><h2>Collect Fee</h2><p>Record a student payment</p></div></div><form method="post" class="compact-form">
    <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
    <label class="field">Student<select name="fee_student_id" required><option value="">Select student</option><?php foreach($studentRows as $student): ?><option value="<?=e($student['id'])?>"><?=e($student['name'])?> — <?=e($student['reg_no'])?></option><?php endforeach;?></select></label>
    <label class="field">Amount<input name="fee_amount" type="number" min="1" step="0.01" required placeholder="Enter amount"></label>
    <label class="field">Payment mode<select name="fee_mode"><option>Cash</option><option>UPI</option><option>Online</option><option>Cheque</option></select></label>
    <button class="btn primary full" type="submit"><i data-lucide="receipt-text"></i> Save & Generate Receipt</button>
  </form></article>
  <article class="panel module-panel"><div class="module-heading"><div class="module-icon"><i data-lucide="history"></i></div><div><h2>Recent Collections</h2><p>Latest center payments</p></div></div><div class="module-table table-wrap"><table><thead><tr><th>Student</th><th>Receipt</th><th>Amount</th><th>Mode</th><th>Receipt</th></tr></thead><tbody>
  <?php if(!$paymentRows): ?><tr><td colspan="5">No payments found.</td></tr><?php else: foreach($paymentRows as $payment): ?><tr><td><b><?=e($payment['name'])?></b><br><small><?=e($payment['reg_no'])?></small></td><td><?=e($payment['receipt_no'])?></td><td>₹<?=number_format((float)$payment['amount'],2)?></td><td><?=e($payment['mode'])?></td><td><?php if($payment['status']==='paid'):?><a class="icon-btn small" title="Open receipt" href="?page=receipt&amp;receipt_no=<?=e(rawurlencode($payment['receipt_no']))?>"><i data-lucide="receipt-text"></i></a><?php else:?>—<?php endif;?></td></tr><?php endforeach; endif;?>
  </tbody></table></div></article>
</section>
