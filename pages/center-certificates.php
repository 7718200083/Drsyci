<?php
pageHead('Certificate Requests','Certificates');
$pdo=database();
$centerId=(int)($_SESSION['center_id']??0);
$students=[];
if($pdo){
    $studentStmt=$pdo->prepare(
        "SELECT s.id,s.name,s.reg_no,co.name AS course_name,co.total_semesters,co.total_fee,
                ce.id AS certificate_id,ce.type,ce.certificate_no,ce.issue_date,ce.status AS certificate_status,
                COALESCE((SELECT MAX(e.semester_no) FROM result_summary rs
                          JOIN exams e ON e.id=rs.exam_id
                          WHERE rs.student_id=s.id AND rs.result_status='pass'),0) AS passed_semester,
                COALESCE((SELECT SUM(fp.amount-fp.discount+fp.fine) FROM fee_payments fp
                          WHERE fp.student_id=s.id AND fp.status='paid'),0) AS paid_amount
         FROM students s JOIN courses co ON co.id=s.course_id
         LEFT JOIN certificates ce ON ce.id=(
             SELECT MAX(latest.id) FROM certificates latest WHERE latest.student_id=s.id
         )
         WHERE s.center_id=? AND s.status='active'
         ORDER BY s.name"
    );
    $studentStmt->execute([$centerId]);
    $students=$studentStmt->fetchAll();
}
$notice=$_GET['notice']??'';
?>
<?php if($notice==='certificate-requested'):?><div class="form-success">Certificate request submitted to Admin for review.</div><?php elseif($notice==='certificate-already-requested'):?><div class="form-error">This student already has a pending request or an issued certificate.</div><?php elseif($notice==='certificate-ineligible'):?><div class="form-error">The student must pass all course semesters and pay the full course fee before requesting a certificate.</div><?php elseif($notice==='certificate-student-unavailable'):?><div class="form-error">The selected student is not active or does not belong to this center.</div><?php elseif($notice==='certificate-request-unavailable'):?><div class="form-error">The request could not be verified. Reload the page and try again.</div><?php endif;?>
<section class="panel module-panel">
  <div class="module-heading"><div class="module-icon"><i data-lucide="award"></i></div><div><h2>Student Certificates</h2><p><?=count($students)?> active students at this center</p></div></div>
  <div class="module-table table-wrap"><table><thead><tr><th>Student</th><th>Course</th><th>Eligibility</th><th>Certificate</th><th>Status</th><th>Action</th></tr></thead><tbody>
  <?php if(!$students):?><tr><td colspan="6">No active students are linked to this center.</td></tr><?php else:foreach($students as $student):
    $eligible=(int)$student['passed_semester']>=(int)$student['total_semesters']&&(float)$student['paid_amount']>=(float)$student['total_fee'];
    $hasActiveCertificate=in_array($student['certificate_status']??'', ['pending','issued'],true);
    $status=$student['certificate_status']?:'not requested';
  ?>
  <tr>
    <td><b><?=e($student['name'])?></b><br><small><?=e($student['reg_no'])?></small></td>
    <td><?=e($student['course_name'])?></td>
    <td><span class="status <?=$eligible?'approved':'pending'?>"><?=$eligible?'Eligible':'Not eligible'?></span><br><small>Passed <?=e($student['passed_semester'])?>/<?=e($student['total_semesters'])?> · Paid ₹<?=number_format((float)$student['paid_amount'],2)?> / ₹<?=number_format((float)$student['total_fee'],2)?></small></td>
    <td><?=e($student['certificate_no']?:'—')?><?=$student['issue_date']?'<br><small>'.e(date('d M Y',strtotime($student['issue_date']))).'</small>':''?></td>
    <td><span class="status <?=e($student['certificate_status']==='issued'?'approved':'pending')?>"><?=e(ucwords($status))?></span></td>
    <td><?php if($eligible&&!$hasActiveCertificate):?><form method="post"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>"><input type="hidden" name="certificate_student_id" value="<?=e($student['id'])?>"><button class="btn primary compact" name="request_student_certificate" value="1">Request</button></form><?php else:?>—<?php endif;?></td>
  </tr>
  <?php endforeach;endif;?>
  </tbody></table></div>
</section>
