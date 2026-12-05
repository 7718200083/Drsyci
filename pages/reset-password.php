<?php
$resetMessages=[
    'invalid-request'=>'The request could not be verified. Reload the page and try again.',
    'invalid-link'=>'This password-reset link is invalid or has expired.',
    'invalid-password'=>'Use a matching password of 8–72 characters and no more than 72 bytes.',
    'service-unavailable'=>'The password could not be updated. Please try again later.',
];
?>
<main class="auth-page">
  <section class="auth-showcase"><a class="auth-brand" href="?page=home"><img class="brand-mark" src="assets/images/logo.png" alt=""><strong><?=e(strtoupper(appSetting('university_name','University')))?></strong></a><div class="auth-art"><div class="orbit o1"></div><div class="orbit o2"></div><div class="auth-card-main"><i data-lucide="shield-check"></i><span>Secure account</span><b>Choose a password</b></div></div><blockquote>Reset links expire after one hour and can only be used once.</blockquote></section>
  <section class="auth-form-wrap"><a class="back-home" href="?page=login"><i data-lucide="arrow-left"></i> Back to sign in</a><div class="auth-form">
    <div class="auth-heading"><span class="eyebrow">Account recovery</span><h1>Choose a new password</h1><p>Set a new password for your account.</p></div>
    <?php if(!empty($resetError)&&isset($resetMessages[$resetError])):?><div class="form-error"><?=e($resetMessages[$resetError])?></div><?php endif;?>
    <?php if(!empty($resetTokenValid)):?>
    <form method="post" action="?page=reset-password">
      <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
      <input type="hidden" name="token" value="<?=e($resetToken)?>">
      <label class="field">New password<input type="password" name="new_password" minlength="8" maxlength="72" required autocomplete="new-password"><small>Use 8–72 characters (maximum 72 bytes).</small></label>
      <label class="field">Confirm new password<input type="password" name="confirm_password" minlength="8" maxlength="72" required autocomplete="new-password"></label>
      <button class="btn primary login-submit" type="submit">Update password <i data-lucide="key-round"></i></button>
    </form>
    <?php else:?>
    <a class="btn primary login-submit" href="?page=forgot-password">Request another link</a>
    <?php endif;?>
  </div></section>
</main>
