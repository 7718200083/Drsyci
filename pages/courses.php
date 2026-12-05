<?php
pageHead('Academic Courses','Courses');
$pdo = database();
$courses = $pdo ? $pdo->query(
    "SELECT co.*, d.name AS department_name
     FROM courses co LEFT JOIN departments d ON d.id=co.department_id
     ORDER BY co.id DESC"
)->fetchAll() : [];
$departments=$pdo?$pdo->query("SELECT * FROM departments ORDER BY status='active' DESC,name")->fetchAll():[];
$sessions=$pdo?$pdo->query("SELECT * FROM sessions_batches ORDER BY is_active DESC,start_date DESC")->fetchAll():[];
$subjects=$pdo?$pdo->query(
    "SELECT sub.*,co.name AS course_name,co.code AS course_code
     FROM subjects sub JOIN courses co ON co.id=sub.course_id
     ORDER BY co.name,sub.semester_no,sub.name"
)->fetchAll():[];
$notice = $_GET['notice'] ?? '';
?>
<?php if ($notice === 'course-added'): ?><div class="form-success">Course added successfully.</div><?php endif; ?>
<?php if ($notice === 'department-added'): ?><div class="form-success">Department added successfully.</div><?php elseif ($notice === 'department-exists'): ?><div class="form-error">A department with this code already exists.</div><?php elseif ($notice === 'department-required'): ?><div class="form-error">Add an active department before creating a course.</div><?php endif; ?>
<?php if ($notice === 'session-added'): ?><div class="form-success">Academic session added successfully.</div><?php elseif ($notice === 'session-invalid'): ?><div class="form-error">Enter a valid session name and date range.</div><?php endif; ?>
<?php if ($notice === 'subject-added'): ?><div class="form-success">Subject added successfully.</div><?php elseif ($notice === 'subject-exists'): ?><div class="form-error">This subject or subject code already exists for the course and semester.</div><?php elseif ($notice === 'subject-invalid'): ?><div class="form-error">Enter valid subject details and select a semester within the course duration.</div><?php endif; ?>
<section class="dashboard-grid course-admin-grid">
  <article class="panel module-panel">
    <div class="module-heading"><div class="module-icon"><i data-lucide="library"></i></div><div><h2>Courses</h2><p><?=count($courses)?> active programs</p></div></div>
    <div class="module-table table-wrap"><table><thead><tr><th>Course</th><th>Code</th><th>Department</th><th>Duration</th><th>Fee</th></tr></thead><tbody>
    <?php foreach ($courses as $course): ?><tr><td><b><?=e($course['name'])?></b></td><td><?=e($course['code'])?></td><td><?=e($course['department_name'] ?? '-')?></td><td><?=e($course['duration'])?> · <?=e($course['total_semesters'])?> semesters</td><td>₹<?=number_format((float)$course['total_fee'],2)?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  </article>
  <article class="panel course-add-form">
    <div class="panel-head"><div><h2>Add Course</h2><p>Create a new academic program</p></div></div>
    <form method="post" class="compact-form">
      <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
      <label class="field">Course name<input name="course_name" required placeholder="Course name"></label>
      <label class="field">Course code<input name="course_code" required placeholder="BCA"></label>
      <label class="field">Department<select name="course_department" required><option value="">Select department</option><?php foreach($departments as $department):?><?php if($department['status']==='active'):?><option value="<?=e($department['id'])?>"><?=e($department['name'])?> (<?=e($department['code'])?>)</option><?php endif;?><?php endforeach;?></select></label>
      <div class="form-grid"><label class="field">Duration<input name="course_duration" placeholder="3 Years"></label><label class="field">Semesters<input name="course_semesters" type="number" min="1" max="12" value="6"></label></div>
      <label class="field">Total fee<input name="course_fee" type="number" min="0" step="0.01" placeholder="25000"></label>
      <button class="btn primary full" type="submit">Add Course <i data-lucide="plus"></i></button>
    </form>
  </article>
</section>

<section class="dashboard-grid course-admin-grid">
  <article class="panel module-panel">
    <div class="module-heading"><div class="module-icon"><i data-lucide="building-2"></i></div><div><h2>Departments</h2><p><?=count($departments)?> departments</p></div></div>
    <div class="module-table table-wrap"><table><thead><tr><th>Name</th><th>Code</th><th>Status</th></tr></thead><tbody>
    <?php if(!$departments):?><tr><td colspan="3">No departments created.</td></tr><?php else:foreach($departments as $department):?><tr><td><b><?=e($department['name'])?></b></td><td><?=e($department['code'])?></td><td><span class="status <?=$department['status']==='active'?'approved':'pending'?>"><?=e(ucfirst($department['status']))?></span></td></tr><?php endforeach;endif;?>
    </tbody></table></div>
  </article>
  <article class="panel course-add-form">
    <div class="panel-head"><div><h2>Add Department</h2><p>Create an academic department</p></div></div>
    <form method="post" class="compact-form">
      <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
      <label class="field">Department name<input name="department_name" required placeholder="Computer Science"></label>
      <label class="field">Department code<input name="department_code" required maxlength="30" placeholder="CS"></label>
      <button class="btn primary full" type="submit">Add Department <i data-lucide="plus"></i></button>
    </form>
  </article>
</section>

<section class="dashboard-grid course-admin-grid">
  <article class="panel module-panel">
    <div class="module-heading"><div class="module-icon"><i data-lucide="calendar-days"></i></div><div><h2>Academic Sessions</h2><p><?=count($sessions)?> sessions</p></div></div>
    <div class="module-table table-wrap"><table><thead><tr><th>Session</th><th>Period</th><th>Status</th></tr></thead><tbody>
    <?php if(!$sessions):?><tr><td colspan="3">No academic sessions created.</td></tr><?php else:foreach($sessions as $session):?><tr><td><b><?=e($session['session_name'])?></b></td><td><?=e(date('d M Y',strtotime($session['start_date'])))?> - <?=e(date('d M Y',strtotime($session['end_date'])))?></td><td><span class="status <?=$session['is_active']?'approved':'pending'?>"><?=e($session['is_active']?'Active':'Inactive')?></span></td></tr><?php endforeach;endif;?>
    </tbody></table></div>
  </article>
  <article class="panel course-add-form">
    <div class="panel-head"><div><h2>Add Academic Session</h2><p>Set the active enrollment and exam year</p></div></div>
    <form method="post" class="compact-form">
      <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
      <label class="field">Session name<input name="session_name" required maxlength="100" placeholder="2027-28"></label>
      <div class="form-grid"><label class="field">Start date<input name="session_start" type="date" required></label><label class="field">End date<input name="session_end" type="date" required></label></div>
      <label class="check"><input type="checkbox" name="session_active" value="1"> Make this the active session</label>
      <button class="btn primary full" type="submit">Add Session <i data-lucide="plus"></i></button>
    </form>
  </article>
</section>

<section class="dashboard-grid course-admin-grid">
  <article class="panel module-panel">
    <div class="module-heading"><div class="module-icon"><i data-lucide="book-open"></i></div><div><h2>Course Subjects</h2><p><?=count($subjects)?> subjects</p></div></div>
    <div class="module-table table-wrap"><table><thead><tr><th>Course</th><th>Semester</th><th>Subject</th><th>Marks / Pass</th></tr></thead><tbody>
    <?php if(!$subjects):?><tr><td colspan="4">No subjects created.</td></tr><?php else:foreach($subjects as $subject):?><tr><td><b><?=e($subject['course_name'])?></b><br><small><?=e($subject['course_code'])?></small></td><td><?=e($subject['semester_no'])?></td><td><?=e($subject['name'])?><br><small><?=e($subject['code']?:'-')?> · <?=e($subject['credit'])?> credits</small></td><td><?=e($subject['theory_marks'])?> theory · <?=e($subject['practical_marks'])?> practical<br><small>Pass <?=e($subject['pass_marks'])?></small></td></tr><?php endforeach;endif;?>
    </tbody></table></div>
  </article>
  <article class="panel course-add-form">
    <div class="panel-head"><div><h2>Add Subject</h2><p>Create subject and exam marks rules</p></div></div>
    <form method="post" class="compact-form">
      <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
      <label class="field">Course<select name="subject_course" required><option value="">Select course</option><?php foreach($courses as $course):?><option value="<?=e($course['id'])?>"><?=e($course['name'])?> (<?=e($course['code'])?>)</option><?php endforeach;?></select></label>
      <div class="form-grid"><label class="field">Subject name<input name="subject_name" required placeholder="Programming Fundamentals"></label><label class="field">Subject code<input name="subject_code" maxlength="30" placeholder="BCA101"></label></div>
      <div class="form-grid"><label class="field">Semester<input name="subject_semester" type="number" min="1" max="12" value="1" required></label><label class="field">Credits<input name="subject_credit" type="number" min="0" max="255" value="4"></label></div>
      <div class="form-grid"><label class="field">Theory marks<input name="subject_theory" type="number" min="0" value="70"></label><label class="field">Practical marks<input name="subject_practical" type="number" min="0" value="30"></label></div>
      <label class="field">Passing marks<input name="subject_pass" type="number" min="0" value="40"></label>
      <button class="btn primary full" type="submit">Add Subject <i data-lucide="plus"></i></button>
    </form>
  </article>
</section>
