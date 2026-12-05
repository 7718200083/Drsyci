<?php
pageHead('Wallet Recharge Requests','Wallet Requests');
$pdo=database();
$stmt=$pdo?$pdo->query(
    "SELECT wr.*,c.name AS center_name,c.center_code
     FROM wallet_requests wr
     JOIN centers c ON c.id=wr.center_id
     ORDER BY CASE wr.status WHEN 'pending' THEN 0 ELSE 1 END,wr.id DESC"
):null;
$requests=$stmt?$stmt->fetchAll():[];
$ledger=$pdo?$pdo->query(
    "SELECT wt.*,c.name AS center_name
     FROM wallet_transactions wt JOIN centers c ON c.id=wt.center_id
     ORDER BY wt.id DESC LIMIT 10"
)->fetchAll():[];
$notice=$_GET['notice']??'';
?>
<?php if($notice==='wallet-approved'):?><div class="form-success">Recharge approved and wallet balance credited.</div><?php elseif($notice==='wallet-rejected'):?><div class="form-success">Recharge request rejected.</div><?php endif;?>
<section class="panel module-panel">
  <div class="module-heading"><div class="module-icon"><i data-lucide="wallet"></i></div><div><h2>Recharge Requests</h2><p><?=count(array_filter($requests,function($request){return $request['status']==='pending';}))?> pending requests</p></div></div>
  <div class="module-table table-wrap"><table><thead><tr><th>Center</th><th>Amount</th><th>Transaction ID</th><th>Status</th><th>Action</th></tr></thead><tbody>
  <?php if(!$requests):?><tr><td colspan="5">No wallet requests found.</td></tr><?php else:foreach($requests as $request):?><tr><td><b><?=e($request['center_name'])?></b><br><small><?=e($request['center_code'])?></small></td><td>₹<?=number_format((float)$request['amount'],2)?></td><td><?=e($request['txn_id']?:'-')?></td><td><span class="status <?=e($request['status']==='approved'?'approved':'pending')?>"><?=e(ucfirst($request['status']))?></span></td><td><?php if($request['status']==='pending'):?><div class="decision-actions"><form method="post"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>"><input type="hidden" name="wallet_request_id" value="<?=e($request['id'])?>"><button class="btn primary compact" name="wallet_decision" value="approve">Approve</button></form><form method="post"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>"><input type="hidden" name="wallet_request_id" value="<?=e($request['id'])?>"><button class="btn reject compact" name="wallet_decision" value="reject">Reject</button></form></div><?php else:?>—<?php endif;?></td></tr><?php endforeach;endif;?>
  </tbody></table></div>
</section>
<section class="panel table-panel"><div class="panel-head"><div><h2>Recent Wallet Ledger</h2><p>Latest credited / debited transactions</p></div></div><div class="table-wrap"><table><thead><tr><th>Center</th><th>Type</th><th>Amount</th><th>Before</th><th>After</th><th>Reference</th><th>Date</th></tr></thead><tbody><?php if(!$ledger):?><tr><td colspan="7">No wallet transactions.</td></tr><?php else:foreach($ledger as $entry):?><tr><td><?=e($entry['center_name'])?></td><td><?=e(ucfirst($entry['type']))?></td><td>₹<?=number_format((float)$entry['amount'],2)?></td><td>₹<?=number_format((float)$entry['balance_before'],2)?></td><td>₹<?=number_format((float)$entry['balance_after'],2)?></td><td><?=e($entry['reference'])?></td><td><?=e(date('d M Y',strtotime($entry['created_at'])))?></td></tr><?php endforeach;endif;?></tbody></table></div></section>
