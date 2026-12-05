<?php
pageHead('Activity Log','System');
$pdo=database();
$filters=[];
$params=[];
$modules=[];
$rows=[];
$total=0;
$pageSize=50;
$currentPage=filter_var($_GET['p']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$invalidPage=$currentPage===false;
if($invalidPage)$currentPage=1;
$query=is_string($_GET['q']??null)?mb_substr(trim($_GET['q']),0,100,'UTF-8'):'';
$module=is_string($_GET['module']??null)?trim($_GET['module']):'';
$invalidModule=false;
$parseDate=static function($value){
    if(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value))return false;
    $date=DateTime::createFromFormat('!Y-m-d',$value);
    return $date&&$date->format('Y-m-d')===$value?$value:false;
};
$startValue=is_string($_GET['start']??null)?trim($_GET['start']):'';
$endValue=is_string($_GET['end']??null)?trim($_GET['end']):'';
$start=$startValue===''?null:$parseDate($startValue);
$end=$endValue===''?null:$parseDate($endValue);
$invalidDates=($startValue!==''&&!$start)||($endValue!==''&&!$end)||($start&&$end&&$start>$end);
if($invalidDates){$start=null;$end=null;}
$databaseUnavailable=!$pdo;
if($pdo){
    $modules=$pdo->query("SELECT DISTINCT module FROM activity_logs WHERE module IS NOT NULL AND module<>'' ORDER BY module")->fetchAll(PDO::FETCH_COLUMN);
    if($module!==''&&!in_array($module,$modules,true)){$module='';$invalidModule=true;}
    if($start){$filters[]='al.created_at>=?';$params[]=$start.' 00:00:00';}
    if($end){$filters[]='al.created_at<DATE_ADD(?,INTERVAL 1 DAY)';$params[]=$end;}
    if($module!==''){$filters[]='al.module=?';$params[]=$module;}
    if($query!==''){
        $filters[]="(al.action LIKE ? OR COALESCE(u.name,'') LIKE ? OR CAST(al.user_id AS CHAR) LIKE ?)";
        $search='%'.$query.'%';
        array_push($params,$search,$search,$search);
    }
    $where=$filters?' WHERE '.implode(' AND ',$filters):'';
    $countStmt=$pdo->prepare("SELECT COUNT(*) FROM activity_logs al LEFT JOIN users u ON u.id=al.user_id".$where);
    $countStmt->execute($params);
    $total=(int)$countStmt->fetchColumn();
    $totalPages=max(1,(int)ceil($total/$pageSize));
    if($currentPage>$totalPages)$currentPage=$totalPages;
    $offset=($currentPage-1)*$pageSize;
    $stmt=$pdo->prepare(
        "SELECT al.id,al.action,al.module,al.ip,al.device,al.created_at,al.user_id,
                COALESCE(u.name,CONCAT('User #',al.user_id),'System') AS actor,
                u.role AS actor_role
         FROM activity_logs al LEFT JOIN users u ON u.id=al.user_id".$where."
         ORDER BY al.created_at DESC,al.id DESC LIMIT ? OFFSET ?"
    );
    foreach($params as $index=>$param)$stmt->bindValue($index+1,$param,PDO::PARAM_STR);
    $stmt->bindValue(count($params)+1,$pageSize,PDO::PARAM_INT);
    $stmt->bindValue(count($params)+2,$offset,PDO::PARAM_INT);
    $stmt->execute();
    $rows=$stmt->fetchAll();
}
$queryParams=['page'=>'activity'];
if($query!=='')$queryParams['q']=$query;
if($module!=='')$queryParams['module']=$module;
if($start)$queryParams['start']=$start;
if($end)$queryParams['end']=$end;
$pageUrl=static function($pageNumber)use($queryParams){
    $params=$queryParams;
    $params['p']=$pageNumber;
    return '?'.http_build_query($params);
};
?>
<?php if($databaseUnavailable):?><div class="form-error">The activity log is temporarily unavailable. Please try again later.</div><?php endif;?>
<?php if($invalidDates):?><div class="form-error">The date range is invalid. Date filters were cleared.</div><?php endif;?>
<?php if($invalidPage):?><div class="form-error">The page number was invalid. Showing the first page.</div><?php endif;?>
<?php if($invalidModule):?><div class="form-error">The selected module was invalid. Showing all modules.</div><?php endif;?>
<?php if($pdo):?>
<section class="panel activity-filter-panel">
  <form method="get" class="activity-filters">
    <input type="hidden" name="page" value="activity">
    <label class="field activity-search">Search action or user<input type="search" name="q" value="<?=e($query)?>" maxlength="100" placeholder="Action, name, or user ID"></label>
    <label class="field">Module<select name="module"><option value="">All modules</option><?php foreach($modules as $moduleOption):?><option value="<?=e($moduleOption)?>" <?=$module===$moduleOption?'selected':''?>><?=e(ucwords(str_replace(['-','_'],' ',$moduleOption)))?></option><?php endforeach;?></select></label>
    <label class="field">From<input type="date" name="start" value="<?=e($start??'')?>"></label>
    <label class="field">To<input type="date" name="end" value="<?=e($end??'')?>"></label>
    <div class="activity-filter-actions"><button class="btn primary" type="submit"><i data-lucide="filter"></i> Apply</button><a class="btn outline" href="?page=activity">Reset</a></div>
  </form>
</section>
<section class="panel table-panel activity-table-panel">
  <div class="panel-head"><div><h2>Recorded actions</h2><p><?=number_format($total)?> event<?=($total===1?'':'s')?><?=($total?' · Page '.number_format($currentPage).' of '.number_format(max(1,(int)ceil($total/$pageSize))):'')?></p></div></div>
  <div class="table-wrap"><table class="activity-table"><thead><tr><th>Date & time</th><th>Actor</th><th>Action</th><th>Module</th><th>IP address</th><th>Device</th></tr></thead><tbody>
    <?php if(!$rows):?><tr><td colspan="6">No activity matches these filters.</td></tr><?php else:foreach($rows as $row):?>
    <tr>
      <td><time datetime="<?=e(date('c',strtotime($row['created_at'])))?>"><?=e(date('d M Y, h:i A',strtotime($row['created_at'])))?></time></td>
      <td><b><?=e($row['actor'])?></b><small><?=e($row['actor_role']?ucfirst($row['actor_role']):'Account unavailable')?></small></td>
      <td><?=e($row['action'])?></td>
      <td><span class="activity-module"><?=e(ucwords(str_replace(['-','_'],' ',$row['module']?:'general')))?></span></td>
      <td><?=e($row['ip']?:'—')?></td>
      <td title="<?=e($row['device']??'')?>"><?=e(mb_strimwidth((string)($row['device']??''),0,42,'…','UTF-8')?:'—')?></td>
    </tr>
    <?php endforeach;endif;?>
  </tbody></table></div>
  <?php $totalPages=max(1,(int)ceil($total/$pageSize));if($totalPages>1):?>
  <div class="activity-pagination"><span>Showing <?=number_format(($currentPage-1)*$pageSize+1)?>–<?=number_format(min($currentPage*$pageSize,$total))?> of <?=number_format($total)?></span><div><?php if($currentPage>1):?><a class="btn outline compact" href="<?=e($pageUrl($currentPage-1))?>">Previous</a><?php endif;?><?php if($currentPage<$totalPages):?><a class="btn outline compact" href="<?=e($pageUrl($currentPage+1))?>">Next</a><?php endif;?></div></div>
  <?php endif;?>
</section>
<?php endif;?>
