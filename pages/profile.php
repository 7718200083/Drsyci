<?php
$pdo=database();$studentId=(int)($_SESSION['student_id']??0);$student=null;
$stmt=$pdo?$pdo->prepare("SELECT s.*,u.email AS account_email,c.name AS course_name,ce.name AS center_name FROM students s JOIN users u ON u.id=s.user_id LEFT JOIN courses c ON c.id=s.course_id LEFT JOIN centers ce ON ce.id=s.center_id WHERE s.id=?"):null;
if($stmt&&$studentId>0){$stmt->execute([$studentId]);$student=$stmt->fetch()?:null;}
pageHead('My Profile','Profile');
?>
<?php if(!$student):?><section class="panel empty-state"><i data-lucide="user-round-x"></i><h2>Profile unavailable</h2><p>No student record is linked to this account.</p></section><?php else:?>
<?php if(($_GET['notice']??'')==='profile-updated'):?><div class="form-success">Profile updated successfully.</div><?php endif;?>
<section class="dashboard-grid profile-grid">
  <article class="panel profile-card"><div class="profile-avatar"><?=e(strtoupper(substr($student['name'],0,2)))?></div><h2><?=e($student['name'])?></h2><p><?=e($student['reg_no'])?></p><span class="status approved"><?=e(ucfirst($student['status']))?></span><div class="profile-meta"><p><span>Course</span><b><?=e($student['course_name']??'-')?></b></p><p><span>Center</span><b><?=e($student['center_name']??'-')?></b></p><p><span>Email</span><b><?=e($student['account_email']??'-')?></b></p></div></article>
  <article class="panel"><div class="panel-head"><div><h2>Contact Information</h2><p>Update fields allowed for students</p></div></div><form method="post" class="compact-form"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>"><label class="field">Mobile<input name="profile_mobile" value="<?=e($student['mobile'])?>" placeholder="+91 00000 00000"></label><label class="field">Address<textarea name="profile_address" rows="4"><?=e($student['address'])?></textarea></label><button class="btn primary" type="submit">Save Changes <i data-lucide="save"></i></button></form></article>
</section>
<?php endif;?>
