<?php
pageHead('Center Notices','Notices');
$pdo=database();$centerId=(int)($_SESSION['center_id']??0);
$stmt=$pdo?$pdo->prepare("SELECT * FROM notices WHERE (target='all' OR (target='center' AND target_id=?)) AND publish_at<=NOW() ORDER BY publish_at DESC"):null;
if($stmt){$stmt->execute([$centerId]);$notices=$stmt->fetchAll();}
?>
<?php if(($_GET['notice']??'')==='notice-published'):?><div class="form-success">Notice sent to students in your center.</div><?php endif;?>
<section class="dashboard-grid notice-admin-grid"><article class="panel"><div class="panel-head"><div><h2>Send Student Notice</h2><p>Visible only to students at your center</p></div></div><form method="post" class="compact-form"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>"><label class="field">Title<input name="center_notice_title" maxlength="200" required></label><label class="field">Message<textarea name="center_notice_body" rows="4" required></textarea></label><button class="btn primary" type="submit">Publish Notice <i data-lucide="send"></i></button></form></article><article class="panel"><div class="panel-head"><h2>Notices for this Center</h2></div><?php if(!$notices):?><div class="empty-state"><p>No published notices.</p></div><?php else:foreach($notices as $notice):?><div class="notice-entry"><div class="notice-card-head"><h2><?=e($notice['title'])?></h2><span><?=e(date('d M Y',strtotime($notice['publish_at'])))?></span></div><p><?=e($notice['body'])?></p></div><?php endforeach;endif;?></article></section>
