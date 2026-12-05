<?php
pageHead('Student Management','Students');
$pdo = database();
$search = trim($_GET['q'] ?? '');
$params = [];
$where = '';
if ($search !== '') {
    $where = "WHERE s.name LIKE ? OR s.reg_no LIKE ? OR s.email LIKE ?";
    $params = ["%$search%","%$search%","%$search%"];
}
$stmt = $pdo ? $pdo->prepare(
    "SELECT s.id,s.reg_no,s.name,s.email,s.mobile,s.status,c.name AS center_name,co.name AS course_name
     FROM students s
     LEFT JOIN centers c ON c.id=s.center_id
     LEFT JOIN courses co ON co.id=s.course_id
     $where
     ORDER BY s.id DESC"
) : null;
if ($stmt) $stmt->execute($params);
$students = $stmt ? $stmt->fetchAll() : [];
?>
<section class="module-toolbar">
  <form class="search-box" method="get">
    <input type="hidden" name="page" value="students">
    <i data-lucide="search"></i>
    <input name="q" value="<?=e($search)?>" placeholder="Search name, registration or email">
  </form>
  <a class="btn primary" href="?page=admissions"><i data-lucide="user-plus"></i> Add Student</a>
</section>
<section class="panel module-panel">
  <div class="module-heading">
    <div class="module-icon"><i data-lucide="graduation-cap"></i></div>
    <div><h2>All Students</h2><p><?=count($students)?> record<?=count($students)===1?'':'s'?> found</p></div>
  </div>
  <div class="module-table table-wrap">
    <table>
      <thead><tr><th>Student</th><th>Registration No.</th><th>Center</th><th>Course</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
      <?php if (!$students): ?>
        <tr><td colspan="6">No students found.</td></tr>
      <?php else: foreach ($students as $student): ?>
        <tr>
          <td><div class="student-cell"><span><?=e(strtoupper(substr($student['name'],0,2)))?></span><div><b><?=e($student['name'])?></b><small><?=e($student['email'])?></small></div></div></td>
          <td><?=e($student['reg_no'])?></td>
          <td><?=e($student['center_name'] ?? '-')?></td>
          <td><?=e($student['course_name'] ?? '-')?></td>
          <td><span class="status <?=e($student['status']==='active'?'approved':'pending')?>"><?=e(ucfirst($student['status']))?></span></td>
          <td>
            <form method="post" class="inline-action">
              <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
              <input type="hidden" name="student_id" value="<?=e($student['id'])?>">
              <?php if ($student['status'] === 'pending'): ?>
              <button name="student_status" value="active" class="icon-btn small" title="Approve student"><i data-lucide="badge-check"></i></button>
              <?php elseif ($student['status'] === 'blocked'): ?>
              <button name="student_status" value="active" class="icon-btn small" title="Activate student"><i data-lucide="circle-check-big"></i></button>
              <?php else: ?>
              <button name="student_status" value="blocked" class="icon-btn small" title="Block student"><i data-lucide="ban"></i></button>
              <?php endif; ?>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
