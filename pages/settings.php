<?php
pageHead('System Settings','Settings');
$defaults=[
    'university_name'=>'University',
    'academic_year'=>'2026-27',
    'support_email'=>'info@university.edu',
    'support_phone'=>'+91 98765 43210',
    'institution_address'=>'',
    'site_url'=>'',
    'smtp_host'=>'',
    'smtp_port'=>'587',
    'smtp_username'=>'',
    'smtp_password'=>'',
    'smtp_encryption'=>'tls',
    'twilio_account_sid'=>'',
    'twilio_auth_token'=>'',
    'twilio_from_sms'=>'',
    'twilio_from_whatsapp'=>'',
    'sms_enabled'=>'0',
    'whatsapp_enabled'=>'0',
];
$settings=$defaults;
$pdo=database();
if($pdo){
    $rows=$pdo->query("SELECT key_name,`value` FROM settings")->fetchAll();
    foreach($rows as $row){
        if(array_key_exists($row['key_name'],$settings))$settings[$row['key_name']]=$row['value'];
    }
}
?>
<?php if(($_GET['notice']??'')==='settings-saved'):?><div class="form-success">University settings saved.</div><?php elseif(($_GET['notice']??'')==='settings-invalid'):?><div class="form-error">Check the required name and valid contact details, then try again.</div><?php endif;?>
<section class="panel settings-panel"><div class="panel-head"><div><h2>University Profile</h2><p>These details appear in the portal and public contact section.</p></div></div>
<form method="post" class="settings-form"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>"><input type="hidden" name="settings_save" value="1">
  <div class="settings-grid">
    <label class="field">University name<input name="institution_name" value="<?=e($settings['university_name'])?>" maxlength="150" required></label>
    <label class="field">Academic year<input name="academic_year" value="<?=e($settings['academic_year'])?>" maxlength="20" placeholder="2026-27"></label>
    <label class="field">Support email<input name="support_email" type="email" value="<?=e($settings['support_email'])?>" maxlength="150" placeholder="support@example.edu"></label>
    <label class="field">Support phone<input name="support_phone" type="tel" value="<?=e($settings['support_phone'])?>" maxlength="30" pattern="[0-9+().\-\s]{6,30}" placeholder="+91 98765 43210"></label>
    <label class="field settings-address">Address<textarea name="institution_address" maxlength="500" rows="3" placeholder="University address"><?=e($settings['institution_address'])?></textarea></label>
    <label class="field settings-address">Public portal URL<input name="site_url" type="url" value="<?=e($settings['site_url'])?>" maxlength="255" placeholder="https://portal.example.edu/university"><small>Used in reset links. Use HTTPS publicly; PHP mail/SMTP must also be configured on the server.</small></label>
  </div>
  <button class="btn primary" type="submit"><i data-lucide="save"></i> Save settings</button>
</form></section>

<section class="panel settings-panel"><div class="panel-head"><div><h2>SMS &amp; WhatsApp Notifications</h2><p>Optional Twilio delivery. Credentials should be kept private and the sender numbers must be approved.</p></div></div>
<form method="post" class="settings-form"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>"><input type="hidden" name="messaging_settings_save" value="1">
  <div class="settings-grid">
    <label class="field">Twilio Account SID<input name="twilio_account_sid" value="<?=e($settings['twilio_account_sid'])?>" maxlength="255"></label>
    <label class="field">Twilio Auth Token<input name="twilio_auth_token" type="password" value="<?=e($settings['twilio_auth_token'])?>" maxlength="255" autocomplete="new-password"></label>
    <label class="field">SMS sender number<input name="twilio_from_sms" value="<?=e($settings['twilio_from_sms'])?>" maxlength="30" placeholder="+919876543210"></label>
    <label class="field">WhatsApp sender<input name="twilio_from_whatsapp" value="<?=e($settings['twilio_from_whatsapp'])?>" maxlength="40" placeholder="whatsapp:+919876543210"></label>
  </div>
  <div class="settings-grid">
    <label class="check"><input type="checkbox" name="sms_enabled" value="1" <?=$settings['sms_enabled']==='1'?'checked':''?>> Enable SMS notifications</label>
    <label class="check"><input type="checkbox" name="whatsapp_enabled" value="1" <?=$settings['whatsapp_enabled']==='1'?'checked':''?>> Enable WhatsApp notifications</label>
  </div>
  <button class="btn primary" type="submit"><i data-lucide="save"></i> Save messaging settings</button>
</form></section>
<section class="panel settings-panel"><div class="panel-head"><div><h2>Password Reset Email</h2><p>Configure SMTP delivery for password reset links.</p></div></div>
<form method="post" class="settings-form"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>"><input type="hidden" name="smtp_settings_save" value="1">
  <div class="settings-grid">
    <label class="field">SMTP host<input name="smtp_host" value="<?=e($settings['smtp_host'])?>" maxlength="255" placeholder="smtp.example.com"></label>
    <label class="field">SMTP port<input name="smtp_port" type="number" min="1" max="65535" value="<?=e($settings['smtp_port'])?>"></label>
    <label class="field">SMTP username<input name="smtp_username" value="<?=e($settings['smtp_username'])?>" maxlength="255" autocomplete="username"></label>
    <label class="field">SMTP password<input name="smtp_password" type="password" value="<?=e($settings['smtp_password'])?>" maxlength="255" autocomplete="new-password"></label>
    <label class="field">Encryption<select name="smtp_encryption"><option value="none" <?=$settings['smtp_encryption']==='none'?'selected':''?>>None</option><option value="tls" <?=$settings['smtp_encryption']==='tls'?'selected':''?>>STARTTLS</option><option value="ssl" <?=$settings['smtp_encryption']==='ssl'?'selected':''?>>SSL/TLS</option></select></label>
  </div>
  <button class="btn primary" type="submit"><i data-lucide="save"></i> Save email settings</button>
</form></section>
