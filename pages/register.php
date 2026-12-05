<main class="auth-page register-page">
  <section class="auth-showcase">
    <a class="auth-brand" href="?page=home"><img class="brand-mark" src="assets/images/logo.png" alt=""><strong><?=e(strtoupper(appSetting('university_name','University')))?></strong></a>
    <div class="register-art"><i data-lucide="building-2"></i><h2>Join our education network</h2><p>Expand your reach and deliver quality education with simple center management.</p></div>
  </section>
  <section class="auth-form-wrap">
    <a class="back-home" href="?page=home"><i data-lucide="arrow-left"></i> Back</a>
    <form class="auth-form wide" method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
      <div class="auth-heading"><span class="eyebrow">Center application</span><h1>Register a study center</h1><p>Admin approval is required before your account can sign in.</p></div>
      <?php if(!empty($registrationError)):?><div class="form-error"><?=e($registrationError)?></div><?php endif;?>
      <?php if(($_GET['notice']??'')==='application-submitted'):?><div class="form-success">Application submitted. You can sign in after an administrator approves the center.</div><?php endif;?>
      <div class="form-grid">
        <label class="field">Center name<input name="center_name" value="<?=e($_POST['center_name']??'')?>" required placeholder="Enter center name"></label>
        <label class="field">Owner name<input name="owner_name" value="<?=e($_POST['owner_name']??'')?>" required placeholder="Full name"></label>
        <label class="field">Email<input name="email" type="email" value="<?=e($_POST['email']??'')?>" required placeholder="center@example.com"></label>
        <label class="field">Mobile<input name="mobile" type="tel" value="<?=e($_POST['mobile']??'')?>" required placeholder="+91 00000 00000"></label>
        <label class="field span2">Address<textarea name="address" required placeholder="Full address"><?=e($_POST['address']??'')?></textarea></label>
        <label class="field">District<input name="district" value="<?=e($_POST['district']??'')?>" required placeholder="District"></label>
        <label class="field">State<input name="state" value="<?=e($_POST['state']??'')?>" required placeholder="State"></label>
        <label class="field span2">Verification document (optional)<input name="verification_document" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"><small>PDF, JPG, or PNG · maximum 5 MB</small></label>
        <label class="field">Password<input name="password" type="password" minlength="8" required autocomplete="new-password" placeholder="At least 8 characters"></label>
        <label class="field">Confirm password<input name="password_confirm" type="password" minlength="8" required autocomplete="new-password" placeholder="Re-enter password"></label>
      </div>
      <button class="btn primary login-submit" type="submit">Submit application <i data-lucide="send"></i></button>
    </form>
  </section>
</main>
