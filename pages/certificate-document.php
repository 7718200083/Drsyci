<?php
$pdo=database();
$certificate=null;
$certificateId=filter_var($_GET['id']??null,FILTER_VALIDATE_INT);
if($pdo&&$certificateId&&$certificateId>0){
    $where='ce.id=? AND ce.status=\'issued\'';
    $params=[(int)$certificateId];
    if($role==='student'){
        $where.=' AND ce.student_id=?';
        $params[]=(int)($_SESSION['student_id']??0);
    }
    $stmt=$pdo->prepare(
        "SELECT ce.certificate_no,ce.type,ce.issue_date,s.name AS student_name,s.reg_no,
         s.dob,co.name AS course_name,co.duration,ce.id
         FROM certificates ce JOIN students s ON s.id=ce.student_id
         LEFT JOIN courses co ON co.id=s.course_id
         WHERE $where LIMIT 1"
    );
    $stmt->execute($params);$certificate=$stmt->fetch()?:null;
}
pageHead('Certificate Document','Certificates');
?>
<?php if(!$certificate):?><section class="panel empty-state"><i data-lucide="award"></i><h2>Certificate unavailable</h2><p>This certificate has not been issued, has been revoked, or is not available to your account.</p><a class="btn outline" href="?page=certificates">Back to certificates</a></section><?php else:?>
<section class="certificate-document-wrap">
  <article class="certificate-document">
    <div class="certificate-border"><div class="certificate-inner">
      <header><img class="certificate-mark" src="assets/images/logo.png" alt=""><p><?=e(appSetting('university_name','University'))?></p><span>Academic Credential</span></header>
      <div class="certificate-title"><span>Certificate of Achievement</span><h2><?=e($certificate['type'])?></h2></div>
      <p class="certificate-copy">This is to certify that</p>
      <h1><?=e($certificate['student_name'])?></h1>
      <p class="certificate-copy">Registration No. <?=e($certificate['reg_no'])?></p>
      <p class="certificate-copy">has successfully fulfilled the academic requirements for</p>
      <h2 class="certificate-course"><?=e($certificate['course_name']??'Academic Program')?></h2>
      <p class="certificate-copy"><?=e($certificate['duration']??'')?></p>
      <div class="certificate-meta"><div><span>Certificate No.</span><b><?=e($certificate['certificate_no'])?></b></div><div><span>Date of Issue</span><b><?=e(date('d F Y',strtotime($certificate['issue_date'])))?></b></div></div>
      <div class="certificate-seals" aria-label="Certificate marks">
        <img src="assets/images/ISO+badge.png" alt="ISO 9001:2015 certification mark">
        <img src="assets/images/msme%20%20.JPG.jpeg" alt="MSME mark">
        <img src="assets/images/NHRC_logo.png" alt="National Human Rights Commission mark">
        <img src="assets/images/CVC_%20logo.png" alt="Central Vigilance Commission mark">
        <img src="assets/images/R%20copyright-symbol.png" alt="Copyright symbol">
      </div>
      <footer><span>Digitally issued by <?=e(appSetting('university_name','University'))?></span><span>Verify this certificate at the University portal.</span></footer>
    </div></div>
  </article>
  <div class="certificate-actions print-hide"><button class="btn primary" onclick="window.print()"><i data-lucide="printer"></i> Print / Save as PDF</button><a class="btn outline" href="?page=verify">Verify certificate</a><a class="btn outline" href="?page=<?=e($role==='admin'?'certificates':'student-certificates')?>">Back</a></div>
</section>
<?php endif;?>
