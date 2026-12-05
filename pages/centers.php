<?php
pageHead('Center Management','Centers');
$pdo = database();
$search = trim($_GET['q'] ?? '');
$params = [];
$where = '';
if ($search !== '') {
    $where = "WHERE c.name LIKE ? OR c.center_code LIKE ? OR c.owner LIKE ?";
    $params = ["%$search%","%$search%","%$search%"];
}
$stmt = $pdo ? $pdo->prepare(
    "SELECT c.*,d.id AS document_id,d.original_name
     FROM centers c LEFT JOIN center_documents d ON d.center_id=c.id $where ORDER BY c.id DESC"
) : null;
if ($stmt) $stmt->execute($params);
$centers = $stmt ? $stmt->fetchAll() : [];
?>
<section class="module-toolbar">
  <form class="search-box" method="get"><input type="hidden" name="page" value="centers"><i data-lucide="search"></i><input name="q" value="<?=e($search)?>" placeholder="Search center, code or owner"></form>
</section>
<section class="panel module-panel">
  <div class="module-heading"><div class="module-icon"><i data-lucide="building-2"></i></div><div><h2>Study Centers</h2><p><?=count($centers)?> center<?=count($centers)===1?'':'s'?> found</p></div></div>
  <div class="module-table table-wrap"><table><thead><tr><th>Center</th><th>Center Code</th><th>Owner</th><th>Document</th><th>Wallet</th><th>Status</th><th>Action</th></tr></thead><tbody>
  <?php if (!$centers): ?><tr><td colspan="7">No centers found.</td></tr><?php else: foreach ($centers as $center): ?>
    <tr><td><b><?=e($center['name'])?></b><br><small><?=e($center['district'])?>, <?=e($center['state'])?></small></td><td><?=e($center['center_code'])?></td><td><?=e($center['owner'])?></td><td><?php if($center['document_id']):?><a class="document-link" href="document-download.php?id=<?=e($center['document_id'])?>"><i data-lucide="file-down"></i> <?=e($center['original_name'])?></a><?php else:?>Not supplied<?php endif;?></td><td>₹<?=number_format((float)$center['wallet_balance'],2)?></td><td><span class="status <?=e($center['status']==='active'?'approved':'pending')?>"><?=e(ucfirst($center['status']))?></span></td><td><form method="post" class="inline-action"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>"><input type="hidden" name="center_id" value="<?=e($center['id'])?>"><?php if ($center['status'] === 'active'): ?><button name="center_status" value="blocked" class="icon-btn small" title="Block center"><i data-lucide="ban"></i></button><?php elseif ($center['status'] === 'blocked'): ?><button name="center_status" value="active" class="icon-btn small" title="Activate center"><i data-lucide="circle-check-big"></i></button><?php else: ?><button name="center_status" value="active" class="icon-btn small" title="Approve center"><i data-lucide="badge-check"></i></button><?php endif; ?></form></td></tr>
  <?php endforeach; endif; ?></tbody></table></div>
</section>
