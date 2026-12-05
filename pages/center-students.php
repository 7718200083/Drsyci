<?php
pageHead('My Students','Center Students');
$pdo = database();
$centerId = (int)($_SESSION['center_id'] ?? 0);
$search = trim($_GET['q'] ?? '');
$sql = "SELECT s.*,c.name AS course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id WHERE s.center_id=?";
$params = [$centerId];
if ($search !== '') {
  $sql .= " AND (s.name LIKE ? OR s.reg_no LIKE ? OR s.mobile LIKE ?)";
  $params[]="%$search%"; $params[]="%$search%"; $params[]="%$search%";
}
$sql .= " ORDER BY s.id DESC";
$stmt = $pdo ? $pdo->prepare($sql) : null;
if ($stmt) $stmt->execute($params);
$students = $stmt ? $stmt->fetchAll() : [];
?>
<section class="module-toolbar"><form class="search-box" method="get"><input type="hidden" name="page" value="center-students"><i data-lucide="search"></i><input name="q" value="<?=e($search)?>" placeholder="Search my students"></form><a class="btn primary" href="?page=admissions"><i data-lucide="user-plus"></i> New Admission</a></section>
<section class="panel module-panel"><div class="module-heading"><div class="module-icon"><i data-lucide="users"></i></div><div><h2>Center Students</h2><p><?=count($students)?> students</p></div></div><div class="module-table table-wrap"><table><thead><tr><th>Student</th><th>Registration</th><th>Course</th><th>Mobile</th><th>Status</th></tr></thead><tbody>
<?php if (!$students): ?><tr><td colspan="5">No students found.</td></tr><?php else: foreach($students as $student): ?><tr><td><div class="student-cell"><span><?=e(strtoupper(substr($student['name'],0,2)))?></span><div><b><?=e($student['name'])?></b><small><?=e($student['email'] ?? '-')?></small></div></div></td><td><?=e($student['reg_no'])?></td><td><?=e($student['course_name'] ?? '-')?></td><td><?=e($student['mobile'])?></td><td><span class="status <?=e($student['status']==='active'?'approved':'pending')?>"><?=e(ucfirst($student['status']))?></span></td></tr><?php endforeach; endif;?>
</tbody></table></div></section>
