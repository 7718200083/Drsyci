<?php
pageHead('Notice Management','Notices');
$pdo=database();
$notices=$pdo?$pdo->query(
    "SELECT n.*,c.name AS center_name,s.name AS student_name
     FROM notices n
     LEFT JOIN centers c ON n.target='center' AND c.id=n.target_id
     LEFT JOIN students s ON n.target='student' AND s.id=n.target_id
     ORDER BY n.publish_at DESC,n.id DESC"
)->fetchAll():[];
$centers=$pdo?$pdo->query("SELECT id,name FROM centers WHERE status='active' ORDER BY name")->fetchAll():[];
$students=$pdo?$pdo->query("SELECT id,name,reg_no FROM students WHERE status='active' ORDER BY name")->fetchAll():[];
?>
<?php if(($_GET['notice']??'')==='notice-published'):?><div class="form-success">Notice saved and published/scheduled.</div><?php elseif(($_GET['notice']??'')==='invalid-notice'):?><div class="form-error">Provide a valid title, message, audience and publish date.</div><?php endif;?>
<section class="dashboard-grid notice-admin-grid">
  <article class="panel module-panel"><div class="module-heading"><div class="module-icon"><i data-lucide="megaphone"></i></div><div><h2>Published &amp; Scheduled Notices</h2><p><?=count($notices)?> notices</p></div></div><div class="module-table table-wrap"><table><thead><tr><th>Notice</th><th>Audience</th><th>Publish time</th></tr></thead><tbody><?php if(!$notices):?><tr><td colspan="3">No notices yet.</td></tr><?php else:foreach($notices as $notice):$audience=$notice['target']==='all'?'Everyone':($notice['target']==='center'?($notice['center_name']??'Center'):($notice['student_name']??'Student'));?><tr><td><b><?=e($notice['title'])?></b><br><small><?=e($notice['body'])?></small></td><td><?=e(ucfirst($notice['target']))?> · <?=e($audience)?></td><td><?=e(date('d M Y, h:i A',strtotime($notice['publish_at'])))?><br><span class="status <?=strtotime($notice['publish_at'])<=time()?'approved':'pending'?>"><?=strtotime($notice['publish_at'])<=time()?'Published':'Scheduled'?></span></td></tr><?php endforeach;endif;?></tbody></table></div></article>
  <article class="panel course-add-form"><div class="panel-head"><div><h2>Create Notice</h2><p>Choose an audience and publish time</p></div></div><form method="post" class="compact-form"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
    <label class="field">Title<input name="notice_title" maxlength="200" required></label>
    <label class="field">Message<textarea name="notice_body" required rows="4"></textarea></label>
    <label class="field">Audience<select name="notice_target" id="noticeTarget"><option value="all">Everyone</option><option value="center">One center</option><option value="student">One student</option></select></label>
    <label class="field notice-target-select" data-audience="center">Center<select name="notice_target_id"><?php foreach($centers as $center):?><option value="<?=e($center['id'])?>"><?=e($center['name'])?></option><?php endforeach;?></select></label>
    <label class="field notice-target-select" data-audience="student">Student<select name="notice_target_id"><?php foreach($students as $student):?><option value="<?=e($student['id'])?>"><?=e($student['name'])?> · <?=e($student['reg_no'])?></option><?php endforeach;?></select></label>
    <label class="field">Publish at<input type="datetime-local" name="notice_publish_at"></label>
    <button class="btn primary full" type="submit">Save Notice <i data-lucide="send"></i></button>
  </form></article>
</section>
