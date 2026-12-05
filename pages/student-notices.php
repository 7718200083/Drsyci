<?php
pageHead('Notice Board','Notices');
$pdo=database();$studentId=(int)($_SESSION['student_id']??0);
$stmt=$pdo?$pdo->prepare("SELECT n.* FROM notices n WHERE n.publish_at<=NOW() AND (n.target='all' OR (n.target='student' AND n.target_id=? ) OR (n.target='center' AND n.target_id=(SELECT center_id FROM students WHERE id=?))) ORDER BY n.publish_at DESC"):null;
if($stmt){$stmt->execute([$studentId,$studentId]);$notices=$stmt->fetchAll();}
?>
<section class="notice-board"><?php if(!$notices):?><article class="panel"><h2>No new notices</h2></article><?php else:foreach($notices as $notice):?><article class="panel notice-card"><div class="notice-card-icon"><i data-lucide="megaphone"></i></div><div><div class="notice-card-head"><h2><?=e($notice['title'])?></h2><span><?=e(date('d M Y',strtotime($notice['publish_at'])))?></span></div><p><?=e($notice['body'])?></p></div></article><?php endforeach;endif;?></section>
