<?php
$pdo=database();
$publicNotices=$pdo?$pdo->query("SELECT title,body FROM notices WHERE target='all' AND publish_at<=NOW() ORDER BY publish_at DESC LIMIT 2")->fetchAll():[];
$publicStats=['centers'=>0,'students'=>0,'courses'=>0,'pass_rate'=>null];
$publicCourses=[];
if($pdo){
    $publicStats=$pdo->query(
        "SELECT
         (SELECT COUNT(*) FROM centers WHERE status='active' AND deleted_at IS NULL) AS centers,
         (SELECT COUNT(*) FROM students WHERE status='active' AND deleted_at IS NULL) AS students,
         (SELECT COUNT(*) FROM courses WHERE status='active') AS courses"
    )->fetch()+$publicStats;
    $resultStats=$pdo->query(
        "SELECT COUNT(*) AS total,SUM(rs.result_status='pass') AS passed
         FROM result_summary rs WHERE rs.result_status IN ('pass','fail')
         AND EXISTS (SELECT 1 FROM results r WHERE r.student_id=rs.student_id AND r.exam_id=rs.exam_id AND r.status='published')"
    )->fetch();
    if((int)($resultStats['total']??0)>0){
        $publicStats['pass_rate']=(int)round(100*(int)$resultStats['passed']/(int)$resultStats['total']);
    }
    $publicCourses=$pdo->query(
        "SELECT c.name,c.duration,c.total_semesters,d.name AS department_name
         FROM courses c LEFT JOIN departments d ON d.id=c.department_id
         WHERE c.status='active' ORDER BY c.id LIMIT 4"
    )->fetchAll();
}
$compactCount=static function($count){
    $count=(int)$count;
    if($count>=1000000)return number_format($count/1000000,1).'M+';
    if($count>=1000)return number_format($count/1000,1).'K+';
    return number_format($count);
};
$courseStyles=[['blue','monitor-cog'],['amber','briefcase-business'],['purple','scale'],['green','landmark']];
?>
<header class="public-nav">
  <a class="public-brand" href="?page=home"><img class="brand-mark" src="assets/images/logo.png" alt=""><div><strong><?=e(strtoupper(appSetting('university_name','University')))?></strong><span>Management System</span></div></a>
  <button class="mobile-nav" id="mobileNav" aria-label="Toggle navigation" aria-expanded="false" aria-controls="publicNavMenu"><i data-lucide="menu"></i></button>
  <nav id="publicNavMenu"><a href="#about">About</a><a href="#courses">Courses</a><a href="#admissions">Admissions</a><a href="#centers">Centers</a><a href="#notices">Notices</a><a href="#contact">Contact</a></nav>
  <div class="public-actions"><a class="verify-link" href="?page=verify"><i data-lucide="badge-check"></i> Verify</a><a class="btn primary" href="?page=login">Portal Login <i data-lucide="arrow-right"></i></a></div>
</header>
<main>
  <section class="hero">
    <div class="hero-slideshow" aria-hidden="true">
      <img class="hero-slide hero-slide-one" src="assets/images/bg1.jpg" alt="" fetchpriority="high">
      <img class="hero-slide hero-slide-two" src="assets/images/bg2.jpg" alt="">
      <img class="hero-slide hero-slide-three" src="assets/images/bg3.jpg" alt="">
      <img class="hero-slide hero-slide-four" src="assets/images/bg4.jpg" alt="">
    </div>
    <div class="hero-copy"><span class="eyebrow"><i data-lucide="sparkles"></i> University admissions &amp; learning network</span><h1>Education that builds <em>your future.</em></h1><p>Learn, grow and achieve with a modern university network built for students and study centers.</p><div class="hero-actions"><a class="btn primary large" href="?page=register">Apply for Center <i data-lucide="arrow-up-right"></i></a><a class="btn ghost large" href="?page=login">Student Login <i data-lucide="log-in"></i></a></div><div class="hero-trust"><span><b><?=e($compactCount($publicStats['centers']))?></b> Active Centers</span><span><b><?=e($compactCount($publicStats['students']))?></b> Active Students</span><span><b><?=e($compactCount($publicStats['courses']))?></b> Courses</span></div></div>
    <div class="hero-visual"><div class="campus-card"><div class="floating-card fc-one"><div class="mini-icon green"><i data-lucide="graduation-cap"></i></div><div><small>Active Students</small><b><?=e($compactCount($publicStats['students']))?></b></div></div><div class="floating-card fc-two"><div class="mini-icon blue"><i data-lucide="library"></i></div><div><small>Active Courses</small><b><?=number_format((int)$publicStats['courses'])?></b></div></div></div></div>
  </section>
  <section class="notice-strip" id="notices"><div class="notice-label"><i data-lucide="radio"></i> Latest</div><div class="ticker"><?php if(!$publicNotices):?><span>No new announcements</span><?php else:foreach($publicNotices as $index=>$notice):?><?php if($index):?><i></i><?php endif;?><b><?=e($notice['title'])?></b><span><?=e($notice['body'])?></span><?php endforeach;endif;?></div><a href="?page=login">View all <i data-lucide="arrow-right"></i></a></section>
  <section class="admissions-section" id="admissions">
    <div class="admissions-intro"><span class="eyebrow"><i data-lucide="door-open"></i> Your next step</span><h2>Make your ambition <em>official.</em></h2><p>Whether you want to study or partner with us, find the right admissions path and get started.</p></div>
    <div class="admissions-grid">
      <article class="admission-card"><span class="admission-number">01</span><div class="admission-icon"><i data-lucide="graduation-cap"></i></div><span class="admission-kicker">For prospective students</span><h3>Apply through a study center</h3><p>Student applications are handled by authorized study centers, who can guide you through available programs and next steps.</p><a class="admission-link" href="#centers">Explore our centers <i data-lucide="arrow-right"></i></a></article>
      <article class="admission-card admission-card-featured"><span class="admission-number">02</span><div class="admission-icon"><i data-lucide="building-2"></i></div><span class="admission-kicker">For education partners</span><h3>Register a study center</h3><p>Partner with the university network. Submit your center details for review and follow your request through the portal.</p><a class="btn primary" href="?page=register">Apply for center <i data-lucide="arrow-up-right"></i></a></article>
      <article class="admission-card"><span class="admission-number">03</span><div class="admission-icon"><i data-lucide="clipboard-check"></i></div><span class="admission-kicker">Already registered?</span><h3>Continue in your portal</h3><p>Sign in securely to check your application, access student services, or manage your center account.</p><a class="admission-link" href="?page=login">Go to portal login <i data-lucide="arrow-right"></i></a></article>
    </div>
    <p class="admissions-note"><i data-lucide="shield-check"></i> Student admission is completed through authorized study centers. Center registration requests are reviewed before access is granted.</p>
  </section>
  <section class="section" id="about">
    <div class="section-head"><div><span class="eyebrow">About us</span><h2>Empowering education through <em>innovation</em></h2></div><p>A connected university ecosystem that makes academic administration simple, transparent and accessible.</p></div>
    <div class="stats-grid">
      <article id="centers"><i data-lucide="building-2"></i><strong data-count="<?=e($publicStats['centers'])?>"><?=e(number_format((int)$publicStats['centers']))?></strong><span>Active Study Centers</span></article>
      <article><i data-lucide="users"></i><strong data-count="<?=e($publicStats['students'])?>"><?=e(number_format((int)$publicStats['students']))?></strong><span>Active Students</span></article>
      <article><i data-lucide="library"></i><strong data-count="<?=e($publicStats['courses'])?>"><?=e(number_format((int)$publicStats['courses']))?></strong><span>Active Courses</span></article>
      <article><i data-lucide="trophy"></i><?php if($publicStats['pass_rate']===null):?><strong>—</strong><?php else:?><strong><?=e($publicStats['pass_rate'])?>%</strong><?php endif;?><span>Published Pass Percentage</span></article>
    </div>
    <div class="about-credentials">
      <div class="credentials-heading"><div><span class="eyebrow"><i data-lucide="badge-check"></i> Recognition</span><h3>Certifications &amp; institutional marks</h3></div><p>Our certifications and organizational marks, presented together in one place.</p></div>
      <div class="credentials-grid">
        <article class="credential-card"><img src="assets/images/ISO+badge.png" alt="" loading="lazy"><h4>ISO 9001:2015</h4><span>Quality certification</span></article>
        <article class="credential-card"><img src="assets/images/msme%20%20.JPG.jpeg" alt="" loading="lazy"><h4>MSME</h4><span>Micro, Small &amp; Medium Enterprises</span></article>
        <article class="credential-card"><img src="assets/images/NHRC_logo.png" alt="" loading="lazy"><h4>NHRC</h4><span>National Human Rights Commission</span></article>
        <article class="credential-card"><img src="assets/images/CVC_%20logo.png" alt="" loading="lazy"><h4>CVC</h4><span>Central Vigilance Commission</span></article>
        <article class="credential-card"><img src="assets/images/R%20copyright-symbol.png" alt="" loading="lazy"><h4>Copyright</h4><span>Copyright mark</span></article>
      </div>
    </div>
  </section>
  <section class="section courses-section" id="courses"><div class="section-head"><div><span class="eyebrow">Our courses</span><h2>Choose your <em>learning path</em></h2></div><a class="text-link" href="?page=login">Explore all courses <i data-lucide="arrow-right"></i></a></div><div class="course-grid"><?php if(!$publicCourses):?><article class="public-empty-course"><h3>No active courses yet</h3><p>Check back soon for available programs.</p></article><?php else:foreach($publicCourses as $index=>$course):[$tone,$icon]=$courseStyles[$index%count($courseStyles)];?><article><div class="course-icon <?=e($tone)?>"><i data-lucide="<?=e($icon)?>"></i></div><span><?=e($course['department_name']?:'Academic Program')?></span><h3><?=e($course['name'])?></h3><p><?=e($course['duration']?:'Duration not listed')?><?php if($course['total_semesters']):?> · <?=e($course['total_semesters'])?> semesters<?php endif;?></p><a href="?page=login">View details <i data-lucide="arrow-right"></i></a></article><?php endforeach;endif;?></div></section>
</main>
<footer id="contact">
  <div class="footer-brand"><img class="brand-mark" src="assets/images/logo.png" alt=""><p><?=e(appSetting('university_name','University'))?> · Building a smarter, transparent and inclusive education system.</p></div>
  <div><h4>Quick links</h4><a href="#about">About University</a><a href="#courses">Courses</a><a href="#admissions">Admissions</a><a href="?page=register">Study Centers</a></div>
  <div><h4>Student services</h4><a href="?page=login">Student Login</a><a href="?page=verify">Verify Certificate</a><a href="?page=verify">Check Result</a></div>
  <div><h4>Contact</h4><?php if(appSetting('institution_address','')):?><p><i data-lucide="map-pin"></i> <?=nl2br(e(appSetting('institution_address')))?></p><?php endif;?><p><i data-lucide="phone"></i> <?=e(appSetting('support_phone','+91 98765 43210'))?></p><p><i data-lucide="mail"></i> <?=e(appSetting('support_email','info@university.edu'))?></p></div>
  <div class="footer-meta">
    <small>© <?=e(date('Y'))?> <?=e(appSetting('university_name','University'))?> · <?=e(appSetting('academic_year','2026-27'))?></small>
    <div class="footer-developer">
      <span class="footer-developer-icon"><i data-lucide="code-2"></i></span>
      <div class="footer-developer-copy">
        <span class="footer-developer-label">Designed &amp; developed by</span>
        <a class="footer-developer-link" href="https://wa.me/917718200083" target="_blank" rel="noopener noreferrer" aria-label="Chat with developer MD Abukalam SK on WhatsApp" title="Message on WhatsApp">
          MD Abukalam SK <i data-lucide="message-circle"></i>
        </a>
      </div>
    </div>
  </div>
</footer>
