<?php
pageHead('Account Security','Account');
$notices=[
    'password-updated'=>['success','Password changed successfully.'],
    'password-change-required'=>['error','For your security, change the temporary password before continuing.'],
    'invalid-request'=>['error','The request could not be verified. Reload the page and try again.'],
    'invalid-password'=>['error','Use a matching password of 8–72 characters and no more than 72 bytes.'],
    'current-password-invalid'=>['error','The current password is incorrect.'],
    'password-unchanged'=>['error','Choose a new password different from your current one.'],
    'account-unavailable'=>['error','The account could not be updated. Please try again later.'],
];
$notice=$notices[$_GET['notice']??'']??null;
?>
<?php if($notice):?><div class="<?=$notice[0]==='success'?'form-success':'form-error'?>"><?=e($notice[1])?></div><?php endif;?>
<?php if(!empty($_SESSION['password_change_required'])&&($_GET['notice']??'')!=='password-change-required'):?><div class="form-error">For your security, change the temporary password before continuing.</div><?php endif;?>
<section class="panel account-security"><div class="panel-head"><div><h2>Change password</h2><p>Verify your current password before choosing a new one.</p></div><div class="module-icon"><i data-lucide="shield-check"></i></div></div>
<form method="post" class="account-password-form">
  <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
  <label class="field">Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
  <label class="field">New password<input type="password" name="new_password" minlength="8" maxlength="72" required autocomplete="new-password"><small>Use 8–72 characters (maximum 72 bytes).</small></label>
  <label class="field">Confirm new password<input type="password" name="confirm_password" minlength="8" maxlength="72" required autocomplete="new-password"></label>
  <button class="btn primary" type="submit"><i data-lucide="key-round"></i> Update password</button>
</form></section>
