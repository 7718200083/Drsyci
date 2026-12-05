<main class="auth-page">
  <section class="auth-showcase"><a class="auth-brand" href="?page=home"><img class="brand-mark" src="assets/images/logo.png" alt=""><strong><?=e(strtoupper(appSetting('university_name','University')))?></strong></a><div class="auth-art"><div class="orbit o1"></div><div class="orbit o2"></div><div class="auth-card-main"><i data-lucide="key-round"></i><span>Account recovery</span><b>Reset password</b></div></div><blockquote>Recover access securely using the email address linked to your account.</blockquote></section>
  <section class="auth-form-wrap"><a class="back-home" href="?page=login"><i data-lucide="arrow-left"></i> Back to sign in</a><form class="auth-form" method="post" action="?page=forgot-password">
    <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
    <div class="auth-heading"><span class="eyebrow">Account recovery</span><h1>Forgot your password?</h1><p>Enter your account email and we’ll send a reset link if it matches an account.</p></div>
    <?php if(($_GET['notice']??'')==='request-submitted'):?><div class="form-success">If an account exists for that email, a password-reset link will be sent. If it doesn’t arrive, contact support.</div><?php elseif(($_GET['notice']??'')==='invalid-request'):?><div class="form-error">The request could not be verified. Reload the page and try again.</div><?php elseif(($_GET['notice']??'')==='service-unavailable'):?><div class="form-error">Password recovery is temporarily unavailable. Please try again later.</div><?php endif;?>
    <label class="field">Account email<input type="email" name="email" maxlength="150" required autocomplete="email" placeholder="you@example.edu"></label>
    <button class="btn primary login-submit" type="submit">Send reset link <i data-lucide="send"></i></button>
  </form></section>
</main>
