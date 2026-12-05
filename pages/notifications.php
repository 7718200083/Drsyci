<?php
pageHead('Notifications','Notifications');
$pdo=database();
$userId=(int)($_SESSION['user_id']??0);
$notifications=[];
$unread=0;
if($pdo&&$userId>0){
    $countStmt=$pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
    $countStmt->execute([$userId]);
    $unread=(int)$countStmt->fetchColumn();
    $stmt=$pdo->prepare("SELECT id,title,message,is_read,created_at FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 100");
    $stmt->execute([$userId]);
    $notifications=$stmt->fetchAll();
}
$notice=$_GET['notice']??'';
?>
<?php if($notice==='all-read'):?><div class="form-success">All notifications marked as read.</div><?php elseif($notice==='read'):?><div class="form-success">Notification marked as read.</div><?php elseif($notice==='invalid-request'):?><div class="form-error">The request was invalid or expired. Refresh the page and try again.</div><?php elseif($notice==='notifications-unavailable'):?><div class="form-error">Notifications could not be updated. Please try again later.</div><?php elseif($notice==='notification-not-found'):?><div class="form-error">That unread notification could not be found.</div><?php endif;?>
<section class="panel notification-panel">
  <div class="panel-head">
    <div><h2>Your notifications</h2><p><?=e($unread)?> unread · Showing the latest <?=e(count($notifications))?></p></div>
    <?php if($unread):?>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
      <button class="btn outline compact" type="submit" name="mark_all_notifications_read" value="1">Mark all as read</button>
    </form>
    <?php endif;?>
  </div>
  <?php if(!$pdo):?>
    <div class="form-error">The notification service is temporarily unavailable. Please try again later.</div>
  <?php elseif(!$notifications):?>
    <div class="empty-state notification-empty"><i data-lucide="bell"></i><h2>You're all caught up</h2><p>Important account and service updates will appear here.</p></div>
  <?php else:?>
    <div class="notification-list">
      <?php foreach($notifications as $notification):?>
      <article class="notification-item <?=$notification['is_read']?'is-read':'is-unread'?>">
        <div class="notification-icon"><i data-lucide="<?=$notification['is_read']?'bell':'bell-ring'?>"></i></div>
        <div class="notification-copy">
          <div class="notification-heading"><h3><?=e($notification['title'])?></h3><?php if(!$notification['is_read']):?><span class="notification-unread-label">New</span><?php endif;?></div>
          <p><?=nl2br(e($notification['message']))?></p>
          <time datetime="<?=e(date('c',strtotime($notification['created_at'])))?>"><?=e(date('d M Y, h:i A',strtotime($notification['created_at'])))?></time>
        </div>
        <?php if(!$notification['is_read']):?>
        <form method="post" class="notification-action">
          <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
          <input type="hidden" name="notification_read_id" value="<?=e($notification['id'])?>">
          <button class="btn outline compact" type="submit">Mark read</button>
        </form>
        <?php endif;?>
      </article>
      <?php endforeach;?>
    </div>
  <?php endif;?>
</section>
