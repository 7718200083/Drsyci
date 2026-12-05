<?php
pageHead('Student Admission','Admissions');
$pdo = database();
$centerId = (int)($_SESSION['center_id'] ?? 0);
$courses = $pdo ? $pdo->query("SELECT id,name,code FROM courses WHERE status='active' ORDER BY name")->fetchAll() : [];
$notice = $_GET['notice'] ?? '';
?>
<?php if ($notice==='admission-created'): ?><div class="form-success">Admission created. Registration No: <b><?=e($_GET['reg'] ?? '')?></b></div><?php endif; ?>
<section class="admission-layout">
  <article class="panel admission-form-panel">
    <div class="panel-head"><div><h2>New Student Admission</h2><p>Enter student personal and course details</p></div><span class="step-badge">1 of 1</span></div>
    <form method="post" class="admission-form">
      <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
      <div class="form-grid">
        <label class="field">Student name<input name="admission_name" required placeholder="Full name"></label>
        <label class="field">Mobile number<input name="admission_mobile" required placeholder="+91 00000 00000"></label>
        <label class="field">Email<input name="admission_email" type="email" placeholder="student@email.com"></label>
        <label class="field">Date of birth<input name="admission_dob" type="date"></label>
        <label class="field span2">Select course<select name="course_id" required><option value="">Choose course</option><?php foreach($courses as $course): ?><option value="<?=e($course['id'])?>"><?=e($course['name'])?> (<?=e($course['code'])?>)</option><?php endforeach; ?></select></label>
      </div>
      <button class="btn primary" type="submit"><i data-lucide="user-plus"></i> Create Admission</button>
    </form>
  </article>
  <article class="panel admission-help"><div class="module-icon"><i data-lucide="shield-check"></i></div><h2>Admission checklist</h2><ul><li>Personal details verified</li><li>Mobile number duplicate checked</li><li>Temporary password: password123; students must change it at first sign-in</li><li>Admin approval may be required</li></ul></article>
</section>
