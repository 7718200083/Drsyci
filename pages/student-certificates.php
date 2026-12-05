<?php
$pdo=database();
$studentId=(int)($_SESSION['student_id']??0);
$eligibility=null;
$certificates=[];
if($pdo){
    $eligibilityStmt=$pdo->prepare(
        "SELECT co.total_semesters,co.total_fee,
                COALESCE((SELECT MAX(e.semester_no) FROM result_summary rs
                          JOIN exams e ON e.id=rs.exam_id
                          WHERE rs.student_id=s.id AND rs.result_status='pass'),0) AS passed_semester,
                COALESCE((SELECT SUM(fp.amount-fp.discount+fp.fine) FROM fee_payments fp
                          WHERE fp.student_id=s.id AND fp.status='paid'),0) AS paid_amount
         FROM students s JOIN courses co ON co.id=s.course_id
         WHERE s.id=? AND s.user_id=?"
    );
    $eligibilityStmt->execute([$studentId,(int)($_SESSION['user_id']??0)]);
    $eligibility=$eligibilityStmt->fetch()?:null;
    $certificateStmt=$pdo->prepare("SELECT * FROM certificates WHERE student_id=? ORDER BY id DESC");
    $certificateStmt->execute([$studentId]);
    $certificates=$certificateStmt->fetchAll();
}
$eligible=$eligibility&&(int)$eligibility['passed_semester']>=(int)$eligibility['total_semesters']&&
    (float)$eligibility['paid_amount']>=(float)$eligibility['total_fee'];
$hasActiveCertificate=false;
foreach($certificates as $certificate){
    if(in_array($certificate['status'],['pending','issued'],true)){
        $hasActiveCertificate=true;
        break;
    }
}
$canRequest=$eligible&&!$hasActiveCertificate;
pageHead('My Certificates','Certificates');
?>
<?php if(($_GET['notice']??'')==='certificate-requested'):?><div class="form-success">Certificate request submitted for review.</div><?php elseif(($_GET['notice']??'')==='certificate-already-requested'):?><div class="form-error">A certificate request is already pending or a certificate has already been issued.</div><?php elseif(($_GET['notice']??'')==='certificate-ineligible'):?><div class="form-error">Pass all course semesters and pay the full course fee before requesting a certificate.</div><?php elseif(($_GET['notice']??'')==='certificate-request-unavailable'):?><div class="form-error">The request could not be verified. Reload the page and try again.</div><?php endif;?>
<section class="panel module-panel">
  <div class="module-heading"><div class="module-icon"><i data-lucide="award"></i></div><div><h2>Certificates</h2><p>Issued and pending documents</p></div><?php if($canRequest):?><form method="post"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>"><button class="btn primary" name="request_certificate" value="1"><i data-lucide="send"></i> Request Certificate</button></form><?php endif;?></div>
  <div class="module-content certificate-eligibility">
    <?php if($eligibility):?><p><b><?=$eligible?'Eligible to request':'Not yet eligible'?></b> · Passed <?=e($eligibility['passed_semester'])?>/<?=e($eligibility['total_semesters'])?> semesters · Paid ₹<?=number_format((float)$eligibility['paid_amount'],2)?> of ₹<?=number_format((float)$eligibility['total_fee'],2)?></p><?php else:?><p>Certificate eligibility is unavailable.</p><?php endif;?>
    <?php if(!$eligible):?><small>All course semesters must be passed and the full course fee paid.</small><?php endif;?>
  </div>
  <div class="module-table table-wrap"><table><thead><tr><th>Certificate</th><th>Certificate No.</th><th>Issue Date</th><th>Status</th><th>Action</th></tr></thead><tbody>
  <?php if(!$certificates):?><tr><td colspan="5">No certificate request yet.</td></tr><?php else:foreach($certificates as $certificate):?>
  <tr><td><?=e($certificate['type'])?></td><td><?=e($certificate['certificate_no']?:'-')?></td><td><?=e($certificate['issue_date']?date('d M Y',strtotime($certificate['issue_date'])):'-')?></td><td><span class="status <?=e($certificate['status']==='issued'?'approved':'pending')?>"><?=e(ucfirst($certificate['status']))?></span></td><td><?php if($certificate['status']==='issued'):?><a class="icon-btn small" title="Print certificate" href="?page=certificate-document&amp;id=<?=e($certificate['id'])?>"><i data-lucide="printer"></i></a> <a class="icon-btn small" title="Verify certificate" href="?page=verify"><i data-lucide="badge-check"></i></a><?php else:?>—<?php endif;?></td></tr>
  <?php endforeach;endif;?>
  </tbody></table></div>
</section>
