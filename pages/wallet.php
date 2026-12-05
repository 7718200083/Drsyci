<?php
pageHead('Center Wallet','Wallet');
$pdo = database();
$centerId=(int)($_SESSION['center_id']??0);
$center=$pdo?$pdo->prepare("SELECT center_code,name,wallet_balance FROM centers WHERE id=?"):null;
if($center){$center->execute([$centerId]);$center=$center->fetch();}
$requests=$pdo?$pdo->prepare("SELECT * FROM wallet_requests WHERE center_id=? ORDER BY id DESC"):null;
if($requests){$requests->execute([$centerId]);$requests=$requests->fetchAll();}
?>
<?php if(($_GET['notice']??'')==='wallet-requested'):?><div class="form-success">Wallet recharge request submitted for approval.</div><?php endif;?>
<section class="stats-grid dashboard-stats"><article class="stat-card"><div class="stat-icon amber"><i data-lucide="wallet"></i></div><div><strong>₹<?=number_format((float)($center['wallet_balance']??0),2)?></strong><span>Available Balance</span></div></article></section>
<section class="dashboard-grid wallet-grid"><article class="panel"><div class="panel-head"><div><h2>Recharge Request</h2><p>Submit funds for Admin approval</p></div></div><form method="post" class="compact-form"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>"><label class="field">Amount<input name="wallet_amount" type="number" min="1" step="0.01" required></label><label class="field">Transaction / Reference ID<input name="wallet_txn" placeholder="UTR or transaction ID"></label><button class="btn primary full" type="submit">Submit Request</button></form></article><article class="panel module-panel"><div class="module-heading"><div class="module-icon"><i data-lucide="list"></i></div><div><h2>Recharge History</h2></div></div><div class="module-table table-wrap"><table><thead><tr><th>Amount</th><th>Reference</th><th>Status</th></tr></thead><tbody><?php if(!$requests):?><tr><td colspan="3">No requests found.</td></tr><?php else:foreach($requests as $request):?><tr><td>₹<?=number_format((float)$request['amount'],2)?></td><td><?=e($request['txn_id']?:'-')?></td><td><span class="status <?=e($request['status']==='approved'?'approved':'pending')?>"><?=e(ucfirst($request['status']))?></span></td></tr><?php endforeach;endif;?></tbody></table></div></article></section>
