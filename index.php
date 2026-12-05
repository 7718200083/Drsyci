<?php
session_start();
require_once __DIR__.'/config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$page = $_GET['page'] ?? 'home';
if(in_array($page,['forgot-password','reset-password'],true)){
    header('Cache-Control: no-store, private');
    header('Referrer-Policy: no-referrer');
}
$allowedRolePages = [
    'admin' => ['admin','students','centers','courses','fees','wallet-requests','exams','results','certificates','notices','admin-support','reports','activity','settings','account','receipt','certificate-document','result-document','notifications'],
    'center' => ['center','admissions','center-students','collections','wallet','attendance','center-exams','center-results','center-certificates','center-notices','support','account','receipt','result-document','notifications'],
    'student' => ['student','profile','course','student-attendance','student-fees','student-exams','admit-card','student-results','student-certificates','student-notices','student-support','id-card','account','receipt','certificate-document','result-document','notifications'],
];

function rememberCookieIsSecure(): bool {
    return !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
}
function clearRememberCookie(): void {
    setcookie('ums_remember','',['expires'=>time()-3600,'path'=>'/','secure'=>rememberCookieIsSecure(),'httponly'=>true,'samesite'=>'Lax']);
    unset($_COOKIE['ums_remember']);
}
function forgetCurrentRememberToken(PDO $pdo): void {
    $cookie=$_COOKIE['ums_remember']??'';
    if(is_string($cookie)&&preg_match('/\A([a-f0-9]{24}):[a-f0-9]{64}\z/',$cookie,$matches)){
        $pdo->prepare("DELETE FROM remember_tokens WHERE selector=?")->execute([$matches[1]]);
    }
    clearRememberCookie();
}
function issueRememberToken(PDO $pdo,int $userId,string $passwordHash): void {
    forgetCurrentRememberToken($pdo);
    $pdo->exec("DELETE FROM remember_tokens WHERE expires_at<=NOW()");
    $selector=bin2hex(random_bytes(12));
    $validator=bin2hex(random_bytes(32));
    $pdo->prepare(
        "INSERT INTO remember_tokens (user_id,selector,validator_hash,password_fingerprint,expires_at)
         VALUES (?,?,?,?,DATE_ADD(NOW(),INTERVAL 30 DAY))"
    )->execute([$userId,$selector,hash('sha256',$validator),hash('sha256',$passwordHash)]);
    $cookieOptions=['expires'=>time()+30*24*60*60,'path'=>'/','secure'=>rememberCookieIsSecure(),'httponly'=>true,'samesite'=>'Lax'];
    if(!setcookie('ums_remember',$selector.':'.$validator,$cookieOptions)){
        $pdo->prepare("DELETE FROM remember_tokens WHERE selector=?")->execute([$selector]);
        throw new RuntimeException('Unable to set the persistent login cookie.');
    }
}
function restoreRememberedSession(): void {
    if(isset($_SESSION['role'])||($_GET['page']??'')==='logout'||
        (($_GET['page']??'')==='login'&&($_SERVER['REQUEST_METHOD']??'GET')==='POST'))return;
    $cookie=$_COOKIE['ums_remember']??null;
    if(!is_string($cookie))return;
    if(!preg_match('/\A([a-f0-9]{24}):([a-f0-9]{64})\z/',$cookie,$matches)){
        clearRememberCookie();
        return;
    }
    $pdo=database();
    if(!$pdo){
        http_response_code(503);
        exit('Authentication could not be verified. Please try again later.');
    }
    $selector=$matches[1];
    $validator=$matches[2];
    $stmt=$pdo->prepare(
        "SELECT rt.validator_hash,rt.password_fingerprint,u.id,u.name,u.role,u.status,u.password_hash,
                u.password_change_required,
                c.id AS center_id,s.id AS student_id
         FROM remember_tokens rt
         JOIN users u ON u.id=rt.user_id
         LEFT JOIN centers c ON c.user_id=u.id
         LEFT JOIN students s ON s.user_id=u.id
         WHERE rt.selector=? AND rt.expires_at>NOW()
         LIMIT 1"
    );
    $stmt->execute([$selector]);
    $rememberedUser=$stmt->fetch();
    if(!$rememberedUser||$rememberedUser['status']!=='active'||
        !hash_equals($rememberedUser['validator_hash'],hash('sha256',$validator))||
        !hash_equals($rememberedUser['password_fingerprint'],hash('sha256',$rememberedUser['password_hash']))){
        $pdo->prepare("DELETE FROM remember_tokens WHERE selector=?")->execute([$selector]);
        clearRememberCookie();
        return;
    }
    session_regenerate_id(true);
    $_SESSION['user_id']=(int)$rememberedUser['id'];
    $_SESSION['role']=$rememberedUser['role'];
    $_SESSION['name']=$rememberedUser['name'];
    $_SESSION['password_change_required']=(bool)$rememberedUser['password_change_required'];
    $_SESSION['password_fingerprint']=hash('sha256',$rememberedUser['password_hash']);
    $_SESSION['center_id']=$rememberedUser['center_id']?(int)$rememberedUser['center_id']:null;
    $_SESSION['student_id']=$rememberedUser['student_id']?(int)$rememberedUser['student_id']:null;
    $_SESSION['csrf_token']=bin2hex(random_bytes(32));
    $pdo->prepare("UPDATE users SET last_login=NOW() WHERE id=?")->execute([$rememberedUser['id']]);
}

restoreRememberedSession();
$role = $_SESSION['role'] ?? null;
$name = $_SESSION['name'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($page === 'login')) {
    $loginRole = $_POST['role'] ?? 'student';
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrfValid = isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
    $failedAttempts = 0;
    $validRole = in_array($loginRole, ['admin','center','student'], true);
    $pdo = database();
    $user = null;

    if ($csrfValid && $validRole && $email !== '' && $password !== '' && $pdo) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE identifier = ? AND ip = ? AND success = 0 AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
        $stmt->execute([$email, $ip]);
        $failedAttempts = (int)$stmt->fetchColumn();

        if ($failedAttempts < 5) {
            $stmt = $pdo->prepare(
                "SELECT u.*, c.id AS center_id, s.id AS student_id
                 FROM users u
                 LEFT JOIN centers c ON c.user_id = u.id
                 LEFT JOIN students s ON s.user_id = u.id
                 WHERE u.role = ? AND (u.email = ? OR u.mobile = ? OR s.reg_no = ?)
                 LIMIT 1"
            );
            $stmt->execute([$loginRole, $email, $email, $email]);
            $user = $stmt->fetch();

            if ($user && $user['status'] === 'active' && password_verify($password, $user['password_hash'])) {
                $passwordChangeRequired=(bool)$user['password_change_required'];
                if($user['role']==='student'&&!$passwordChangeRequired&&password_verify('password123',$user['password_hash'])){
                    $pdo->prepare("UPDATE users SET password_change_required=1 WHERE id=?")->execute([$user['id']]);
                    $passwordChangeRequired=true;
                }
                if(($_POST['remember_me']??'')==='1'){
                    issueRememberToken($pdo,(int)$user['id'],$user['password_hash']);
                }else{
                    forgetCurrentRememberToken($pdo);
                }
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['password_change_required'] = $passwordChangeRequired;
                $_SESSION['password_fingerprint'] = hash('sha256',$user['password_hash']);
                $_SESSION['center_id'] = $user['center_id'] ? (int)$user['center_id'] : null;
                $_SESSION['student_id'] = $user['student_id'] ? (int)$user['student_id'] : null;
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
                $pdo->prepare("INSERT INTO login_attempts (identifier, ip, success) VALUES (?, ?, 1)")
                    ->execute([$email, $ip]);

                $redirect = $user['role'] === 'admin' ? 'admin' : ($user['role'] === 'center' ? 'center' : 'student');
                header('Location: ?page=' . $redirect);
                exit;
            }
        }

        $pdo->prepare("INSERT INTO login_attempts (identifier, ip, success) VALUES (?, ?, 0)")
            ->execute([$email, $ip]);
    }
    if (!$csrfValid) {
        $loginError = 'Invalid security token. Refresh and try again.';
    } elseif ($pdo === null) {
        $loginError = 'Database connection unavailable.';
    } elseif ($failedAttempts >= 5) {
        $loginError = 'Too many failed attempts. Try again in 15 minutes.';
    } elseif ($user && $user['status'] !== 'active') {
        $loginError = 'This account is not active.';
    } else {
        $loginError = 'Invalid credentials.';
    }
}

if($role&&$page!=='logout'){
    $sessionUserId=(int)($_SESSION['user_id']??0);
    $sessionFingerprint=$_SESSION['password_fingerprint']??null;
    $authPdo=database();
    if(!$authPdo){
        http_response_code(503);
        exit('Authentication could not be verified. Please try again later.');
    }
    $authStmt=$authPdo->prepare("SELECT role,status,password_hash,password_change_required FROM users WHERE id=? LIMIT 1");
    $authStmt->execute([$sessionUserId]);
    $authUser=$authStmt->fetch();
    if($sessionUserId<1||!$authUser||$authUser['role']!==$role||$authUser['status']!=='active'||
        !is_string($sessionFingerprint)||!hash_equals($sessionFingerprint,hash('sha256',$authUser['password_hash']))){
        session_unset();
        session_destroy();
        header('Location: ?page=login&notice=session-expired');
        exit;
    }
    $_SESSION['password_change_required']=(bool)$authUser['password_change_required'];
}

if($role&&!empty($_SESSION['password_change_required'])&&!in_array($page,['account','logout'],true)){
    header('Location: ?page=account&notice=password-change-required');
    exit;
}

if ($role && in_array($page,['forgot-password','reset-password'],true)) {
    header('Location: ?page=account');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $page === 'forgot-password') {
    $csrfValid=is_string($_POST['csrf_token']??null)&&hash_equals($_SESSION['csrf_token'],$_POST['csrf_token']);
    if(!$csrfValid){
        header('Location: ?page=forgot-password&notice=invalid-request');
        exit;
    }
    $pdo=database();
    if(!$pdo){
        header('Location: ?page=forgot-password&notice=service-unavailable');
        exit;
    }
    $pdo->exec("DELETE FROM password_reset_tokens WHERE expires_at<NOW()");
    $email=is_string($_POST['email']??null)?mb_strtolower(trim($_POST['email']),'UTF-8'):'';
    $ip=$_SERVER['REMOTE_ADDR']??'127.0.0.1';
    $attempts=$pdo->prepare(
        "SELECT COUNT(*) FROM login_attempts
         WHERE identifier='password-reset' AND ip=? AND success=0
         AND created_at>DATE_SUB(NOW(),INTERVAL 15 MINUTE)"
    );
    $attempts->execute([$ip]);
    if((int)$attempts->fetchColumn()<5){
        $pdo->prepare("INSERT INTO login_attempts (identifier,ip,success) VALUES ('password-reset',?,0)")
            ->execute([$ip]);
        if(filter_var($email,FILTER_VALIDATE_EMAIL)&&mb_strlen($email,'UTF-8')<=150){
            $userStmt=$pdo->prepare("SELECT id,email FROM users WHERE email=? LIMIT 1");
            $userStmt->execute([$email]);
            $user=$userStmt->fetch();
            if($user&&filter_var($user['email'],FILTER_VALIDATE_EMAIL)){
                $recent=$pdo->prepare(
                    "SELECT COUNT(*) FROM password_reset_tokens
                     WHERE user_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 MINUTE)"
                );
                $recent->execute([$user['id']]);
                if((int)$recent->fetchColumn()===0){
                    $token=bin2hex(random_bytes(32));
                    $tokenHash=hash('sha256',$token);
                    $pdo->beginTransaction();
                    $pdo->prepare(
                        "UPDATE password_reset_tokens SET used_at=NOW()
                         WHERE user_id=? AND used_at IS NULL"
                    )->execute([$user['id']]);
                    $pdo->prepare(
                        "INSERT INTO password_reset_tokens (user_id,token_hash,expires_at)
                         VALUES (?,?,DATE_ADD(NOW(),INTERVAL 1 HOUR))"
                    )->execute([$user['id'],$tokenHash]);
                    $pdo->commit();
                    if(!sendPasswordResetEmail($user['email'],$token)){
                        $pdo->prepare("UPDATE password_reset_tokens SET used_at=NOW() WHERE token_hash=? AND used_at IS NULL")
                            ->execute([$tokenHash]);
                    }
                }
            }
        }
    }
    header('Location: ?page=forgot-password&notice=request-submitted');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $page === 'reset-password') {
    $resetError=null;
    $csrfValid=is_string($_POST['csrf_token']??null)&&hash_equals($_SESSION['csrf_token'],$_POST['csrf_token']);
    $resetToken=is_string($_POST['token']??null)?$_POST['token']:'';
    $newPassword=is_string($_POST['new_password']??null)?$_POST['new_password']:'';
    $confirmPassword=is_string($_POST['confirm_password']??null)?$_POST['confirm_password']:'';
    if(!$csrfValid){
        $resetError='invalid-request';
    }elseif(!preg_match('/\A[a-f0-9]{64}\z/i',$resetToken)){
        $resetError='invalid-link';
    }elseif(mb_strlen($newPassword,'UTF-8')<8||mb_strlen($newPassword,'UTF-8')>72||strlen($newPassword)>72||$newPassword!==$confirmPassword){
        $resetError='invalid-password';
    }else{
        $pdo=database();
        if(!$pdo){
            $resetError='service-unavailable';
        }else{
            $pdo->beginTransaction();
            $tokenStmt=$pdo->prepare(
                "SELECT id,user_id FROM password_reset_tokens
                 WHERE token_hash=? AND used_at IS NULL AND expires_at>NOW() FOR UPDATE"
            );
            $tokenStmt->execute([hash('sha256',$resetToken)]);
            $tokenRow=$tokenStmt->fetch();
            if(!$tokenRow){
                $pdo->rollBack();
                $resetError='invalid-link';
            }else{
                $passwordHash=password_hash($newPassword,PASSWORD_DEFAULT);
                if(!is_string($passwordHash)){
                    $pdo->rollBack();
                    $resetError='service-unavailable';
                }else{
                    $update=$pdo->prepare("UPDATE users SET password_hash=?,password_change_required=0 WHERE id=?");
                    $update->execute([$passwordHash,$tokenRow['user_id']]);
                    if($update->rowCount()!==1){
                        $pdo->rollBack();
                        $resetError='service-unavailable';
                    }else{
                        $pdo->prepare(
                            "UPDATE password_reset_tokens SET used_at=NOW()
                             WHERE user_id=? AND used_at IS NULL"
                        )->execute([$tokenRow['user_id']]);
                        $pdo->prepare("DELETE FROM remember_tokens WHERE user_id=?")->execute([$tokenRow['user_id']]);
                        sendNotification($pdo,(int)$tokenRow['user_id'],'Password changed','Your account password was reset successfully.');
                        logActivity($pdo,(int)$tokenRow['user_id'],'Completed password reset','account');
                        $pdo->commit();
                        clearRememberCookie();
                        session_regenerate_id(true);
                        $_SESSION['password_fingerprint']=hash('sha256',$passwordHash);
                        $_SESSION['password_change_required']=false;
                        $_SESSION['csrf_token']=bin2hex(random_bytes(32));
                        header('Location: ?page=login&notice=password-reset');
                        exit;
                    }
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $page === 'register') {
    $csrfValid=isset($_POST['csrf_token'])&&hash_equals($_SESSION['csrf_token'],$_POST['csrf_token']);
    $pdo=database();
    $centerName=trim($_POST['center_name']??'');
    $owner=trim($_POST['owner_name']??'');
    $email=trim($_POST['email']??'');
    $mobile=trim($_POST['mobile']??'');
    $address=trim($_POST['address']??'');
    $district=trim($_POST['district']??'');
    $state=trim($_POST['state']??'');
    $password=$_POST['password']??'';
    $passwordConfirm=$_POST['password_confirm']??'';
    $registrationError=null;
    $documentFile=$_FILES['verification_document']??null;
    $documentUpload=null;
    $documentError=null;
    if($documentFile!==null){
        if(!is_array($documentFile)||!is_int($documentFile['error']??null)){
            $documentError='The selected document could not be uploaded.';
        }elseif($documentFile['error']!==UPLOAD_ERR_NO_FILE){
            if($documentFile['error']!==UPLOAD_ERR_OK){
                $documentError='Document upload failed. Please try again.';
            }elseif(!is_string($documentFile['tmp_name']??null)||!is_uploaded_file($documentFile['tmp_name'])){
                $documentError='The selected document is invalid.';
            }elseif(!is_numeric($documentFile['size']??null)||(int)$documentFile['size']<1||(int)$documentFile['size']>5*1024*1024){
                $documentError='The document must be smaller than 5 MB.';
            }else{
                $finfo=new finfo(FILEINFO_MIME_TYPE);
                $mimeType=$finfo->file($documentFile['tmp_name']);
                $extensions=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'];
                if(!is_string($mimeType)||!isset($extensions[$mimeType])){
                    $documentError='Upload a PDF, JPG, or PNG document.';
                }else{
                    $originalName=is_string($documentFile['name']??null)?basename($documentFile['name']):'verification-document';
                    $originalName=mb_substr(trim($originalName),0,255,'UTF-8');
                    $documentUpload=[
                        'tmp_path'=>$documentFile['tmp_name'],
                        'original_name'=>$originalName!==''?$originalName:'verification-document',
                        'mime_type'=>$mimeType,
                        'extension'=>$extensions[$mimeType],
                        'file_size'=>(int)$documentFile['size'],
                    ];
                }
            }
        }
    }
    if(!$csrfValid){
        $registrationError='Security token expired. Refresh the page and submit again.';
    }elseif(!$pdo){
        $registrationError='Database connection unavailable.';
    }elseif($documentError!==null){
        $registrationError=$documentError;
    }elseif($centerName===''||$owner===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||$mobile===''||$address===''||$district===''||$state===''){
        $registrationError='Complete all required fields with a valid email address.';
    }elseif(strlen($password)<8){
        $registrationError='Password must be at least 8 characters long.';
    }elseif($password!==$passwordConfirm){
        $registrationError='Password confirmation does not match.';
    }else{
        $duplicate=$pdo->prepare("SELECT id FROM users WHERE email=? OR mobile=? LIMIT 1");
        $duplicate->execute([$email,$mobile]);
        if($duplicate->fetch()){
            $registrationError='An account already uses this email or mobile number.';
        }else{
            $documentDirectory=dirname(__DIR__,2).DIRECTORY_SEPARATOR.'university_private'.DIRECTORY_SEPARATOR.'center-documents';
            if($documentUpload&&!is_dir($documentDirectory)&&!@mkdir($documentDirectory,0700,true)&&!is_dir($documentDirectory)){
                $registrationError='Private document storage is unavailable. Please try again later.';
            }elseif($documentUpload&&!is_writable($documentDirectory)){
                $registrationError='Private document storage is not writable. Please contact support.';
            }else{
                $storedPath=null;
                $pdo->beginTransaction();
                try{
                    $userStmt=$pdo->prepare("INSERT INTO users (name,email,mobile,password_hash,role,status) VALUES (?,?,?,?,'center','pending')");
                    $userStmt->execute([$owner,$email,$mobile,password_hash($password,PASSWORD_DEFAULT)]);
                    $userId=(int)$pdo->lastInsertId();
                    $centerCode='UNI-CEN-'.strtoupper(bin2hex(random_bytes(3)));
                    $centerStmt=$pdo->prepare(
                        "INSERT INTO centers (user_id,center_code,name,owner,address,district,state,status)
                         VALUES (?,?,?,?,?,?,?,'pending')"
                    );
                    $centerStmt->execute([$userId,$centerCode,$centerName,$owner,$address,$district,$state]);
                    $centerId=(int)$pdo->lastInsertId();
                    if($documentUpload){
                        $storedName=bin2hex(random_bytes(16)).'.'.$documentUpload['extension'];
                        $storedPath=$documentDirectory.DIRECTORY_SEPARATOR.$storedName;
                        if(!move_uploaded_file($documentUpload['tmp_path'],$storedPath)){
                            $pdo->rollBack();
                            $storedPath=null;
                            $registrationError='The document could not be saved. Please try again.';
                        }else{
                            $documentStmt=$pdo->prepare(
                                "INSERT INTO center_documents (center_id,stored_name,original_name,mime_type,file_size)
                                 VALUES (?,?,?,?,?)"
                            );
                            $documentStmt->execute([
                                $centerId,$storedName,$documentUpload['original_name'],
                                $documentUpload['mime_type'],$documentUpload['file_size']
                            ]);
                        }
                    }
                    if($registrationError===null){
                        $pdo->commit();
                        header('Location: ?page=register&notice=application-submitted');
                        exit;
                    }
                }catch(PDOException $exception){
                    if($pdo->inTransaction())$pdo->rollBack();
                    if($storedPath&&is_file($storedPath))unlink($storedPath);
                    throw $exception;
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $page === 'account' && in_array($role,['admin','center','student'],true)) {
    $accountRedirect='?page=account';
    $csrfValid=is_string($_POST['csrf_token']??null)&&hash_equals($_SESSION['csrf_token'],$_POST['csrf_token']);
    if(!$csrfValid){
        header('Location: '.$accountRedirect.'&notice=invalid-request');
        exit;
    }
    $currentPassword=is_string($_POST['current_password']??null)?$_POST['current_password']:'';
    $newPassword=is_string($_POST['new_password']??null)?$_POST['new_password']:'';
    $confirmPassword=is_string($_POST['confirm_password']??null)?$_POST['confirm_password']:'';
    if(mb_strlen($newPassword,'UTF-8')<8||mb_strlen($newPassword,'UTF-8')>72||strlen($newPassword)>72||$newPassword!==$confirmPassword){
        header('Location: '.$accountRedirect.'&notice=invalid-password');
        exit;
    }
    $pdo=database();
    if(!$pdo){
        header('Location: '.$accountRedirect.'&notice=account-unavailable');
        exit;
    }
    $userId=(int)($_SESSION['user_id']??0);
    $stmt=$pdo->prepare("SELECT password_hash FROM users WHERE id=? AND role=? LIMIT 1");
    $stmt->execute([$userId,$role]);
    $passwordHash=$stmt->fetchColumn();
    if(!is_string($passwordHash)||!password_verify($currentPassword,$passwordHash)){
        header('Location: '.$accountRedirect.'&notice=current-password-invalid');
        exit;
    }
    if(password_verify($newPassword,$passwordHash)){
        header('Location: '.$accountRedirect.'&notice=password-unchanged');
        exit;
    }
    $newHash=password_hash($newPassword,PASSWORD_DEFAULT);
    if(!is_string($newHash)){
        header('Location: '.$accountRedirect.'&notice=account-unavailable');
        exit;
    }
    $pdo->beginTransaction();
    $stmt=$pdo->prepare("UPDATE users SET password_hash=?,password_change_required=0 WHERE id=? AND role=?");
    $stmt->execute([$newHash,$userId,$role]);
    if($stmt->rowCount()!==1){
        $pdo->rollBack();
        header('Location: '.$accountRedirect.'&notice=account-unavailable');
        exit;
    }
    $pdo->prepare("UPDATE password_reset_tokens SET used_at=NOW() WHERE user_id=? AND used_at IS NULL")
        ->execute([$userId]);
    $pdo->prepare("DELETE FROM remember_tokens WHERE user_id=?")->execute([$userId]);
    $pdo->commit();
    clearRememberCookie();
    session_regenerate_id(true);
    $_SESSION['password_fingerprint']=hash('sha256',$newHash);
    $_SESSION['password_change_required']=false;
    $_SESSION['csrf_token']=bin2hex(random_bytes(32));
    header('Location: '.$accountRedirect.'&notice=password-updated');
    exit;
}

if ($page === 'logout') {
    $logoutPdo=database();
    if(!$logoutPdo&&isset($_COOKIE['ums_remember'])){
        clearRememberCookie();
        session_unset();
        session_destroy();
        http_response_code(503);
        exit('The session ended, but persistent login could not be revoked. Please try again when the service is available.');
    }
    if($logoutPdo){
        forgetCurrentRememberToken($logoutPdo);
    }
    session_destroy();
    header('Location: ?page=home');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $page === 'notifications' && in_array($role,['admin','center','student'],true)) {
    $csrfValid=is_string($_POST['csrf_token']??null)&&hash_equals($_SESSION['csrf_token'],$_POST['csrf_token']);
    $pdo=database();
    $userId=(int)($_SESSION['user_id']??0);
    if(!$csrfValid){
        header('Location: ?page=notifications&notice=invalid-request');
        exit;
    }
    if(!$pdo||$userId<1){
        header('Location: ?page=notifications&notice=notifications-unavailable');
        exit;
    }
    if(isset($_POST['mark_all_notifications_read'])){
        $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND is_read=0")->execute([$userId]);
        header('Location: ?page=notifications&notice=all-read');
        exit;
    }
    $rawNotificationId=$_POST['notification_read_id']??null;
    if((is_string($rawNotificationId)||is_int($rawNotificationId))&&ctype_digit((string)$rawNotificationId)){
        $notificationId=(int)$rawNotificationId;
        $stmt=$pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=? AND is_read=0");
        $stmt->execute([$notificationId,$userId]);
        header('Location: ?page=notifications&notice='.($stmt->rowCount()?'read':'notification-not-found'));
        exit;
    }
    header('Location: ?page=notifications&notice=invalid-request');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'admin') {
    $csrfValid = isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
    $pdo = database();
    if ($csrfValid && $pdo) {
        if (isset($_POST['settings_save'])) {
            $settingInput = static function($key) {
                return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
            };
            $institutionName = $settingInput('institution_name');
            $academicYear = $settingInput('academic_year');
            $supportEmail = $settingInput('support_email');
            $supportPhone = $settingInput('support_phone');
            $address = $settingInput('institution_address');
            $siteUrl = $settingInput('site_url');
            $validPhone = $supportPhone === '' || preg_match('/^[0-9+().\-\s]{6,30}$/', $supportPhone);
            $validEmail = $supportEmail === '' || filter_var($supportEmail, FILTER_VALIDATE_EMAIL);
            $validSiteUrl = $siteUrl === '' || isValidSiteUrl($siteUrl);
            if ($institutionName !== '' && mb_strlen($institutionName,'UTF-8') <= 150 &&
                mb_strlen($academicYear,'UTF-8') <= 20 && $validPhone && $validEmail &&
                $validSiteUrl &&
                mb_strlen($supportEmail,'UTF-8') <= 150 && mb_strlen($supportPhone,'UTF-8') <= 30 &&
                mb_strlen($address,'UTF-8') <= 500) {
                $settings = [
                    'university_name' => $institutionName,
                    'academic_year' => $academicYear,
                    'support_email' => $supportEmail,
                    'support_phone' => $supportPhone,
                    'institution_address' => $address,
                    'site_url' => $siteUrl,
                ];
                $pdo->beginTransaction();
                $saveSetting = $pdo->prepare(
                    "INSERT INTO settings (key_name,`value`) VALUES (?,?)
                     ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)"
                );
                foreach ($settings as $key => $value) {
                    $saveSetting->execute([$key,$value]);
                }
                $pdo->commit();
                header('Location: ?page=settings&notice=settings-saved');
                exit;
            }
            header('Location: ?page=settings&notice=settings-invalid');
            exit;
        }
        if(isset($_POST['messaging_settings_save'])){
            $accountSid=trim($_POST['twilio_account_sid']??'');
            $authToken=is_string($_POST['twilio_auth_token']??null)?$_POST['twilio_auth_token']:'';
            $smsFrom=trim($_POST['twilio_from_sms']??'');
            $whatsappFrom=trim($_POST['twilio_from_whatsapp']??'');
            $validPhoneFrom=$smsFrom===''||preg_match('/\A\+[1-9][0-9]{7,14}\z/',$smsFrom);
            $validWhatsAppFrom=$whatsappFrom===''||preg_match('/\Awhatsapp:\+[1-9][0-9]{7,14}\z/',$whatsappFrom);
            if(mb_strlen($accountSid,'UTF-8')<=255&&mb_strlen($authToken,'UTF-8')<=255&&
                mb_strlen($smsFrom,'UTF-8')<=30&&mb_strlen($whatsappFrom,'UTF-8')<=40&&
                $validPhoneFrom&&$validWhatsAppFrom){
                $messagingSettings=[
                    'twilio_account_sid'=>$accountSid,
                    'twilio_auth_token'=>$authToken,
                    'twilio_from_sms'=>$smsFrom,
                    'twilio_from_whatsapp'=>$whatsappFrom,
                    'sms_enabled'=>isset($_POST['sms_enabled'])?'1':'0',
                    'whatsapp_enabled'=>isset($_POST['whatsapp_enabled'])?'1':'0',
                ];
                $saveSetting=$pdo->prepare(
                    "INSERT INTO settings (key_name,`value`) VALUES (?,?)
                     ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)"
                );
                $pdo->beginTransaction();
                foreach($messagingSettings as $key=>$value)$saveSetting->execute([$key,$value]);
                $pdo->commit();
                header('Location: ?page=settings&notice=settings-saved');
                exit;
            }
            header('Location: ?page=settings&notice=settings-invalid');
            exit;
        }
        if(isset($_POST['smtp_settings_save'])){
            $smtpHost=trim($_POST['smtp_host']??'');
            $smtpPort=(int)($_POST['smtp_port']??587);
            $smtpUsername=trim($_POST['smtp_username']??'');
            $smtpPassword=is_string($_POST['smtp_password']??null)?$_POST['smtp_password']:'';
            $smtpEncryption=$_POST['smtp_encryption']??'tls';
            if(mb_strlen($smtpHost,'UTF-8')<=255&&$smtpPort>=1&&$smtpPort<=65535&&
                mb_strlen($smtpUsername,'UTF-8')<=255&&mb_strlen($smtpPassword,'UTF-8')<=255&&
                in_array($smtpEncryption,['none','tls','ssl'],true)){
                $smtpSettings=[
                    'smtp_host'=>$smtpHost,
                    'smtp_port'=>(string)$smtpPort,
                    'smtp_username'=>$smtpUsername,
                    'smtp_password'=>$smtpPassword,
                    'smtp_encryption'=>$smtpEncryption,
                ];
                $saveSetting=$pdo->prepare(
                    "INSERT INTO settings (key_name,`value`) VALUES (?,?)
                     ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)"
                );
                $pdo->beginTransaction();
                foreach($smtpSettings as $key=>$value)$saveSetting->execute([$key,$value]);
                $pdo->commit();
                header('Location: ?page=settings&notice=settings-saved');
                exit;
            }
            header('Location: ?page=settings&notice=settings-invalid');
            exit;
        }
        if(isset($_POST['admin_ticket_reply_id'],$_POST['ticket_message'])){
            $ticketId=(int)$_POST['admin_ticket_reply_id'];
            $message=trim($_POST['ticket_message']);
            $ticket=$pdo->prepare("SELECT id,user_id,subject FROM tickets WHERE id=?");
            $ticket->execute([$ticketId]);
            $ticketRow=$ticket->fetch();
            if($ticketRow&&$message!==''){
                $pdo->prepare("INSERT INTO ticket_replies (ticket_id,user_id,message) VALUES (?,?,?)")
                    ->execute([$ticketId,$_SESSION['user_id'],$message]);
                $pdo->prepare("UPDATE tickets SET status='in_progress' WHERE id=? AND status='open'")->execute([$ticketId]);
                sendNotification($pdo,(int)$ticketRow['user_id'],'Support replied','A reply was added to ticket #'.$ticketId.': '.$ticketRow['subject']);
                header('Location: ?page=admin-support&notice=ticket-replied');
                exit;
            }
        }
        if(isset($_POST['admin_ticket_status'],$_POST['admin_ticket_id'])){
            $status=$_POST['admin_ticket_status'];
            if(in_array($status,['open','in_progress','closed'],true)){
                $pdo->prepare("UPDATE tickets SET status=? WHERE id=?")->execute([$status,(int)$_POST['admin_ticket_id']]);
                header('Location: ?page=admin-support&notice=ticket-status-updated');
                exit;
            }
        }
        if (isset($_POST['exam_form_action'], $_POST['exam_form_id'])) {
            $formId=(int)$_POST['exam_form_id'];
            $action=$_POST['exam_form_action'];
            if($formId>0&&in_array($action,['approve','reject','release'],true)){
                $pdo->beginTransaction();
                if($action==='release'){
                    $release=$pdo->prepare(
                        "UPDATE admit_cards ac JOIN exam_forms ef ON ef.id=ac.exam_form_id
                         SET ac.released=1 WHERE ef.id=? AND ef.status='approved' AND ac.roll_no IS NOT NULL"
                    );
                    $release->execute([$formId]);
                    $notice=$release->rowCount()?'admit-card-released':'admit-card-not-ready';
                }else{
                    $formStmt=$pdo->prepare("SELECT id,center_id,fee_charged,status FROM exam_forms WHERE id=? FOR UPDATE");
                    $formStmt->execute([$formId]);$form=$formStmt->fetch();
                    if($form&&$form['status']==='pending'&&$action==='approve'){
                        $pdo->prepare("UPDATE exam_forms SET status='approved' WHERE id=?")->execute([$formId]);
                        $card=$pdo->prepare("SELECT id FROM admit_cards WHERE exam_form_id=?");
                        $card->execute([$formId]);
                        if(!$card->fetchColumn()){
                            $rollNo='EX'.date('Y').'-'.str_pad((string)$formId,6,'0',STR_PAD_LEFT);
                            $pdo->prepare("INSERT INTO admit_cards (exam_form_id,roll_no,released,generated_at) VALUES (?,?,0,NOW())")
                                ->execute([$formId,$rollNo]);
                        }
                        $notice='exam-form-approved';
                    }elseif($form&&$form['status']==='pending'&&$action==='reject'){
                        $centerStmt=$pdo->prepare("SELECT wallet_balance FROM centers WHERE id=? FOR UPDATE");
                        $centerStmt->execute([$form['center_id']]);$before=$centerStmt->fetchColumn();
                        $amount=(float)$form['fee_charged'];
                        if($before!==false){
                            $before=(float)$before;$after=$before+$amount;
                            $pdo->prepare("UPDATE centers SET wallet_balance=? WHERE id=?")->execute([$after,$form['center_id']]);
                            $pdo->prepare("INSERT INTO wallet_transactions (center_id,type,amount,balance_before,balance_after,reference,status) VALUES (?,'credit',?,?,?,?, 'completed')")
                                ->execute([$form['center_id'],$amount,$before,$after,'Rejected exam form #'.$formId.' refund']);
                            $pdo->prepare("UPDATE exam_forms SET status='rejected' WHERE id=?")->execute([$formId]);
                        }
                        $notice='exam-form-rejected';
                    }else{
                        $notice='exam-form-unchanged';
                    }
                }
                $pdo->commit();
                header('Location: ?page=exams&notice='.$notice);
                exit;
            }
        }
        if (isset($_POST['notice_title'], $_POST['notice_body'], $_POST['notice_target'])) {
            $title=trim($_POST['notice_title']);
            $body=trim($_POST['notice_body']);
            $target=$_POST['notice_target'];
            $targetId=null;
            if($target==='center') $targetId=(int)($_POST['notice_target_id']??0);
            elseif($target==='student') $targetId=(int)($_POST['notice_target_id']??0);
            $publishInput=trim($_POST['notice_publish_at']??'');
            $dateIsValid=true;
            if($publishInput!==''){
                $parsedDate=DateTime::createFromFormat('Y-m-d\TH:i',$publishInput);
                $dateErrors=DateTime::getLastErrors();
                $dateIsValid=$parsedDate!==false&&($dateErrors===false||($dateErrors['warning_count']===0&&$dateErrors['error_count']===0));
                if($dateIsValid)$publishAt=$parsedDate->format('Y-m-d H:i:s');
            }else{
                $publishAt=date('Y-m-d H:i:s');
            }
            if($title!==''&&$body!==''&&$dateIsValid&&in_array($target,['all','center','student'],true)){
                $targetExists=true;
                if($target==='center'){
                    $check=$pdo->prepare("SELECT id FROM centers WHERE id=?");
                    $check->execute([$targetId]);$targetExists=(bool)$check->fetchColumn();
                }elseif($target==='student'){
                    $check=$pdo->prepare("SELECT id FROM students WHERE id=?");
                    $check->execute([$targetId]);$targetExists=(bool)$check->fetchColumn();
                }
                if($targetExists){
                    $pdo->prepare("INSERT INTO notices (title,body,target,target_id,publish_at,created_by) VALUES (?,?,?,?,?,?)")
                        ->execute([$title,$body,$target,$targetId,$publishAt,$_SESSION['user_id']]);
                    header('Location: ?page=notices&notice=notice-published');
                    exit;
                }
            }
            header('Location: ?page=notices&notice=invalid-notice');
            exit;
        }
        if (isset($_POST['certificate_action'], $_POST['certificate_id'])) {
            $certificateId=(int)$_POST['certificate_id'];
            $action=$_POST['certificate_action'];
            if($certificateId>0&&in_array($action,['issue','revoke'],true)){
                $certificateNotice=$action==='issue'?'certificate-ineligible':'certificate-revoked';
                $pdo->beginTransaction();
                $certificateStmt=$pdo->prepare("SELECT id,student_id,status FROM certificates WHERE id=? FOR UPDATE");
                $certificateStmt->execute([$certificateId]);
                $certificate=$certificateStmt->fetch();
                if($certificate&&$action==='issue'&&$certificate['status']==='pending'){
                    $eligibility=$pdo->prepare(
                        "SELECT s.name,s.user_id,co.total_semesters,
                         COALESCE((SELECT MAX(e.semester_no) FROM result_summary rs JOIN exams e ON e.id=rs.exam_id WHERE rs.student_id=s.id AND rs.result_status='pass'),0) AS passed_semester,
                         co.total_fee,
                         COALESCE((SELECT SUM(fp.amount-fp.discount+fp.fine) FROM fee_payments fp WHERE fp.student_id=s.id AND fp.status='paid'),0) AS paid_amount
                         FROM students s JOIN courses co ON co.id=s.course_id WHERE s.id=?"
                    );
                    $eligibility->execute([$certificate['student_id']]);
                    $eligible=$eligibility->fetch();
                    if($eligible&&(int)$eligible['passed_semester']>=(int)$eligible['total_semesters']&&(float)$eligible['paid_amount']>=(float)$eligible['total_fee']){
                        $certificateNo='UNI-CERT-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(4)));
                        $pdo->prepare("UPDATE certificates SET certificate_no=?,issue_date=CURDATE(),qr_code=?,status='issued' WHERE id=?")
                            ->execute([$certificateNo,'?page=verify&certificate='.urlencode($certificateNo),$certificateId]);
                        sendNotification($pdo,(int)$eligible['user_id'],'Certificate issued','Your certificate has been issued. Certificate number: '.$certificateNo.'.');
                        logActivity($pdo,(int)$_SESSION['user_id'],'Issued certificate '.$certificateNo,'certificates');
                        $certificateNotice='certificate-issued';
                    }
                }elseif($certificate&&$action==='revoke'&&$certificate['status']==='issued'){
                    $pdo->prepare("UPDATE certificates SET status='revoked' WHERE id=?")->execute([$certificateId]);
                    logActivity($pdo,(int)$_SESSION['user_id'],'Revoked certificate #'.$certificateId,'certificates');
                    $certificateNotice='certificate-revoked';
                }
                $pdo->commit();
                header('Location: ?page=certificates&notice='.$certificateNotice);
                exit;
            }
        }
        if (isset($_POST['result_exam_id'], $_POST['result_student_id'], $_POST['result_subject_id'])) {
            $examId=(int)$_POST['result_exam_id'];
            $studentId=(int)$_POST['result_student_id'];
            $subjectId=(int)$_POST['result_subject_id'];
            $theory=max(0,(float)($_POST['theory_marks']??0));
            $practical=max(0,(float)($_POST['practical_marks']??0));
            $check=$pdo->prepare(
                "SELECT e.id,s.id AS student_id,sub.id AS subject_id,
                        sub.theory_marks,sub.practical_marks,sub.pass_marks,sub.credit
                 FROM exams e JOIN students s ON s.course_id=e.course_id AND s.session_id=e.session_id
                 JOIN subjects sub ON sub.course_id=e.course_id AND sub.semester_no=e.semester_no
                 WHERE e.id=? AND s.id=? AND sub.id=?"
            );
            $check->execute([$examId,$studentId,$subjectId]);
            $valid=$check->fetch();
            if ($valid && $theory <= (float)$valid['theory_marks'] && $practical <= (float)$valid['practical_marks']) {
                $total=$theory+$practical;
                $maximum=(float)$valid['theory_marks']+(float)$valid['practical_marks'];
                $percentage=$maximum>0?($total*100/$maximum):0;
                $gradePoint=$percentage>=90?4.00:($percentage>=80?3.70:($percentage>=70?3.00:($percentage>=60?2.00:($total>=(float)$valid['pass_marks']?1.00:0.00))));
                $grade=$gradePoint>=4?'A+':($gradePoint>=3.7?'A':($gradePoint>=3?'B':($gradePoint>=2?'C':($gradePoint>0?'D':'F'))));
                $existing=$pdo->prepare("SELECT id,status FROM results WHERE exam_id=? AND student_id=? AND subject_id=? ORDER BY id DESC LIMIT 1");
                $existing->execute([$examId,$studentId,$subjectId]);
                $oldResult=$existing->fetch();
                if (!$oldResult || $oldResult['status'] !== 'published') {
                    if ($oldResult) {
                        $pdo->prepare("UPDATE results SET theory=?,practical=?,total=?,grade=?,grade_point=?,status='draft' WHERE id=?")
                            ->execute([$theory,$practical,$total,$grade,$gradePoint,$oldResult['id']]);
                    } else {
                        $pdo->prepare("INSERT INTO results (exam_id,student_id,subject_id,theory,practical,total,grade,grade_point,status) VALUES (?,?,?,?,?,?,?,?,'draft')")
                            ->execute([$examId,$studentId,$subjectId,$theory,$practical,$total,$grade,$gradePoint]);
                    }
                    header('Location: ?page=results&notice=marks-saved');
                    exit;
                }
                header('Location: ?page=results&notice=result-locked');
                exit;
            }
        }
        if (isset($_POST['publish_exam_id'], $_POST['publish_student_id'])) {
            $examId=(int)$_POST['publish_exam_id'];
            $studentId=(int)$_POST['publish_student_id'];
            $pdo->beginTransaction();
            $publishCheck=$pdo->prepare(
                "SELECT e.course_id,e.semester_no,s.id AS student_id
                 FROM exams e JOIN students s ON s.course_id=e.course_id AND s.session_id=e.session_id
                 WHERE e.id=? AND s.id=?"
            );
            $publishCheck->execute([$examId,$studentId]);
            $examStudent=$publishCheck->fetch();
            if ($examStudent) {
                $gradeRows=$pdo->prepare(
                    "SELECT r.total,r.grade_point,r.status,sub.pass_marks,sub.theory_marks,sub.practical_marks,sub.credit
                     FROM results r JOIN subjects sub ON sub.id=r.subject_id
                     WHERE r.exam_id=? AND r.student_id=?"
                );
                $gradeRows->execute([$examId,$studentId]);
                $marks=$gradeRows->fetchAll();
                $subjectCountStmt=$pdo->prepare("SELECT COUNT(*) FROM subjects WHERE course_id=? AND semester_no=?");
                $subjectCountStmt->execute([$examStudent['course_id'],$examStudent['semester_no']]);
                $expectedSubjects=(int)$subjectCountStmt->fetchColumn();
                if ($expectedSubjects>0 && count($marks)===$expectedSubjects) {
                    $total=0;$maximum=0;$weightedPoints=0;$totalCredits=0;$passed=true;
                    foreach($marks as $mark){
                        if((float)$mark['total']<(float)$mark['pass_marks']) $passed=false;
                        $total+=(float)$mark['total'];
                        $maximum+=(float)$mark['theory_marks']+(float)$mark['practical_marks'];
                        $credit=max(1,(int)$mark['credit']);
                        $weightedPoints+=(float)$mark['grade_point']*$credit;
                        $totalCredits+=$credit;
                    }
                    $percentage=$maximum>0?round($total*100/$maximum,2):0;
                    $gpa=$totalCredits>0?round($weightedPoints/$totalCredits,2):0;
                    $resultStatus=$passed?'pass':'fail';
                    $pdo->prepare("UPDATE results SET status='published' WHERE exam_id=? AND student_id=?")
                        ->execute([$examId,$studentId]);
                    $summaryStmt=$pdo->prepare("SELECT id FROM result_summary WHERE exam_id=? AND student_id=? LIMIT 1");
                    $summaryStmt->execute([$examId,$studentId]);
                    $summaryId=$summaryStmt->fetchColumn();
                    if($summaryId){
                        $pdo->prepare("UPDATE result_summary SET total=?,percentage=?,gpa=?,cgpa=?,result_status=? WHERE id=?")
                            ->execute([$total,$percentage,$gpa,$gpa,$resultStatus,$summaryId]);
                    }else{
                        $pdo->prepare("INSERT INTO result_summary (exam_id,student_id,total,percentage,gpa,cgpa,result_status) VALUES (?,?,?,?,?,?,?)")
                            ->execute([$examId,$studentId,$total,$percentage,$gpa,$gpa,$resultStatus]);
                    }
                    logActivity($pdo,(int)$_SESSION['user_id'],'Published result for student #'.$studentId,'results');
                    $pdo->commit();
                    header('Location: ?page=results&notice=result-published');
                    exit;
                }
            }
            $pdo->rollBack();
            header('Location: ?page=results&notice=marks-incomplete');
            exit;
        }
        if (isset($_POST['exam_schedule_save'])) {
            $examId=(int)($_POST['schedule_exam_id']??0);
            $subjectId=(int)($_POST['schedule_subject_id']??0);
            $examDate=is_string($_POST['schedule_exam_date']??null)?$_POST['schedule_exam_date']:'';
            $startTime=is_string($_POST['schedule_start_time']??null)?$_POST['schedule_start_time']:'';
            $endTime=is_string($_POST['schedule_end_time']??null)?$_POST['schedule_end_time']:'';
            $parsedDate=DateTimeImmutable::createFromFormat('!Y-m-d',$examDate);
            $validDate=$parsedDate&&$parsedDate->format('Y-m-d')===$examDate;
            $validTimes=preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/',$startTime)&&
                preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/',$endTime)&&$endTime>$startTime;
            if($examId<1||$subjectId<1||!$validDate||!$validTimes){
                header('Location: ?page=exams&notice=exam-schedule-invalid');
                exit;
            }
            $pdo->beginTransaction();
            $examStmt=$pdo->prepare(
                "SELECT e.start_date,e.end_date
                 FROM exams e JOIN subjects s
                   ON s.id=? AND s.course_id=e.course_id AND s.semester_no=e.semester_no
                 WHERE e.id=? FOR UPDATE"
            );
            $examStmt->execute([$subjectId,$examId]);
            $examSchedule=$examStmt->fetch();
            if(!$examSchedule||$examDate<$examSchedule['start_date']||$examDate>$examSchedule['end_date']){
                $pdo->rollBack();
                header('Location: ?page=exams&notice=exam-schedule-invalid');
                exit;
            }
            $overlap=$pdo->prepare(
                "SELECT id FROM exam_schedules
                 WHERE exam_id=? AND subject_id<>? AND exam_date=?
                   AND start_time<? AND end_time>? LIMIT 1"
            );
            $overlap->execute([$examId,$subjectId,$examDate,$endTime,$startTime]);
            if($overlap->fetchColumn()){
                $pdo->rollBack();
                header('Location: ?page=exams&notice=exam-schedule-conflict');
                exit;
            }
            $pdo->prepare(
                "INSERT INTO exam_schedules (exam_id,subject_id,exam_date,start_time,end_time)
                 VALUES (?,?,?,?,?)
                 ON DUPLICATE KEY UPDATE exam_date=VALUES(exam_date),
                   start_time=VALUES(start_time),end_time=VALUES(end_time)"
            )->execute([$examId,$subjectId,$examDate,$startTime,$endTime]);
            logActivity($pdo,(int)$_SESSION['user_id'],'Saved exam timetable for exam #'.$examId,'exams');
            $pdo->commit();
            header('Location: ?page=exams&notice=exam-schedule-saved');
            exit;
        }
        if (isset($_POST['exam_name'], $_POST['exam_course'], $_POST['exam_start'], $_POST['exam_end'])) {
            $examName = trim($_POST['exam_name']);
            $courseId = (int)$_POST['exam_course'];
            $startDate = $_POST['exam_start'];
            $endDate = $_POST['exam_end'];
            $deadline = $_POST['exam_deadline'] ?? '';
            $fee = max(0,(float)($_POST['exam_fee'] ?? 0));
            $sessionStmt = $pdo->query("SELECT id FROM sessions_batches WHERE is_active=1 ORDER BY id DESC LIMIT 1");
            $sessionId = (int)$sessionStmt->fetchColumn();
            if ($examName !== '' && $courseId > 0 && $sessionId && $startDate <= $endDate && (!$deadline || $deadline <= $startDate)) {
                $pdo->prepare(
                    "INSERT INTO exams (name,session_id,course_id,semester_no,start_date,end_date,form_deadline,exam_fee)
                     VALUES (?,?,?,?,?,?,?,?)"
                )->execute([$examName,$sessionId,$courseId,max(1,min(12,(int)($_POST['exam_semester']??1))),$startDate,$endDate,$deadline?:null,$fee]);
                header('Location: ?page=exams&notice=exam-created');
                exit;
            }
        }
        if (isset($_POST['wallet_request_id'], $_POST['wallet_decision'])) {
            $requestId = (int)$_POST['wallet_request_id'];
            $decision = $_POST['wallet_decision'];
            if ($requestId > 0 && in_array($decision, ['approve','reject'], true)) {
                $pdo->beginTransaction();
                $requestStmt = $pdo->prepare("SELECT wr.id,wr.center_id,wr.amount,wr.status,c.user_id FROM wallet_requests wr JOIN centers c ON c.id=wr.center_id WHERE wr.id=? FOR UPDATE");
                $requestStmt->execute([$requestId]);
                $request = $requestStmt->fetch();
                if ($request && $request['status'] === 'pending') {
                    if ($decision === 'approve') {
                        $centerStmt = $pdo->prepare("SELECT wallet_balance FROM centers WHERE id=? FOR UPDATE");
                        $centerStmt->execute([$request['center_id']]);
                        $balanceBefore = $centerStmt->fetchColumn();
                        if ($balanceBefore !== false) {
                            $balanceBefore = (float)$balanceBefore;
                            $amount = (float)$request['amount'];
                            $balanceAfter = $balanceBefore + $amount;
                            $pdo->prepare("UPDATE centers SET wallet_balance=? WHERE id=?")
                                ->execute([$balanceAfter,$request['center_id']]);
                            $pdo->prepare(
                                "INSERT INTO wallet_transactions (center_id,type,amount,balance_before,balance_after,reference,status)
                                 VALUES (?,'credit',?,?,?,?, 'completed')"
                            )->execute([$request['center_id'],$amount,$balanceBefore,$balanceAfter,'Recharge request #'.$requestId]);
                            $pdo->prepare("UPDATE wallet_requests SET status='approved',approved_by=? WHERE id=?")
                                ->execute([$_SESSION['user_id'],$requestId]);
                        }
                    } else {
                        $pdo->prepare("UPDATE wallet_requests SET status='rejected',approved_by=? WHERE id=?")
                            ->execute([$_SESSION['user_id'],$requestId]);
                    }
                }
                if($request&&$request['status']==='pending'&&isset($request['user_id'])){
                    logActivity(
                        $pdo,
                        (int)$_SESSION['user_id'],
                        ucfirst($decision).' wallet recharge request #'.$requestId,
                        'wallet'
                    );
                    $decisionMessage=$decision==='approve'
                        ?'Your wallet recharge of ₹'.number_format((float)$request['amount'],2).' was approved.'
                        :'Your wallet recharge request was rejected.';
                    sendNotification($pdo,(int)$request['user_id'],'Wallet request '.($decision==='approve'?'approved':'rejected'),$decisionMessage);
                }
                $pdo->commit();
                $notice = $decision === 'approve' ? 'wallet-approved' : 'wallet-rejected';
                header('Location: ?page=wallet-requests&notice='.$notice);
                exit;
            }
        }
        if (isset($_POST['student_status'], $_POST['student_id'])) {
            $allowedStatus = ['active','blocked','pending'];
            $status = in_array($_POST['student_status'], $allowedStatus, true) ? $_POST['student_status'] : 'pending';
            $stmt = $pdo->prepare("SELECT user_id FROM students WHERE id = ?");
            $stmt->execute([(int)$_POST['student_id']]);
            $studentUserId = $stmt->fetchColumn();
            if ($studentUserId) {
                $pdo->beginTransaction();
                $pdo->prepare("UPDATE students SET status = ? WHERE id = ?")->execute([$status, (int)$_POST['student_id']]);
                $pdo->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$status, $studentUserId]);
                sendNotification($pdo,(int)$studentUserId,'Student account status updated','Your account status is now '.ucfirst($status).'.');
                logActivity($pdo,(int)$_SESSION['user_id'],'Set student #'.(int)$_POST['student_id'].' status to '.$status,'students');
                $pdo->commit();
            }
            header('Location: ?page=students&notice=student-status-updated');
            exit;
        }

        if (isset($_POST['center_status'], $_POST['center_id'])) {
            $allowedStatus = ['active','blocked','pending'];
            $status = in_array($_POST['center_status'], $allowedStatus, true) ? $_POST['center_status'] : 'pending';
            $stmt = $pdo->prepare("SELECT user_id FROM centers WHERE id = ?");
            $stmt->execute([(int)$_POST['center_id']]);
            $centerUserId=$stmt->fetchColumn();
            if($centerUserId){
                $pdo->beginTransaction();
                $pdo->prepare("UPDATE centers SET status=? WHERE id=?")->execute([$status,(int)$_POST['center_id']]);
                $pdo->prepare("UPDATE users SET status=? WHERE id=?")->execute([$status,$centerUserId]);
                sendNotification($pdo,(int)$centerUserId,'Center account status updated','Your account status is now '.ucfirst($status).'.');
                logActivity($pdo,(int)$_SESSION['user_id'],'Set center #'.(int)$_POST['center_id'].' status to '.$status,'centers');
                $pdo->commit();
            }
            header('Location: ?page=centers&notice=center-status-updated');
            exit;
        }
        if (isset($_POST['course_name'], $_POST['course_code'])) {
            $name = trim($_POST['course_name']);
            $code = trim($_POST['course_code']);
            $duration = trim($_POST['course_duration'] ?? '');
            $semesters = max(1, min(12, (int)($_POST['course_semesters'] ?? 1)));
            $fee = max(0, (float)($_POST['course_fee'] ?? 0));
            $departmentId=(int)($_POST['course_department']??0);
            if ($name !== '' && $code !== '') {
                $department=$pdo->prepare("SELECT id FROM departments WHERE id=? AND status='active'");
                $department->execute([$departmentId]);
                if(!$department->fetchColumn()&&$departmentId>0){
                    header('Location: ?page=courses&notice=invalid-course');
                    exit;
                }
                if(!$departmentId){
                    $departmentId=(int)$pdo->query("SELECT id FROM departments WHERE status='active' ORDER BY id LIMIT 1")->fetchColumn();
                }
                if($departmentId){
                    $pdo->prepare(
                        "INSERT INTO courses (department_id,name,code,duration,total_semesters,total_fee,status)
                         VALUES (?,?,?,?,?,?,'active')"
                    )->execute([$departmentId,$name,$code,$duration,$semesters,$fee]);
                    logActivity($pdo,(int)$_SESSION['user_id'],'Added course '.$name,'courses');
                    header('Location: ?page=courses&notice=course-added');
                    exit;
                }
                header('Location: ?page=courses&notice=department-required');
                exit;
            }
        }
        if(isset($_POST['department_name'],$_POST['department_code'])){
            $name=trim($_POST['department_name']);
            $code=strtoupper(trim($_POST['department_code']));
            if($name!==''&&$code!==''&&mb_strlen($code,'UTF-8')<=30){
                $exists=$pdo->prepare("SELECT id FROM departments WHERE code=? LIMIT 1");
                $exists->execute([$code]);
                if(!$exists->fetchColumn()){
                    $pdo->prepare("INSERT INTO departments (name,code,status) VALUES (?,?,'active')")
                        ->execute([$name,$code]);
                    logActivity($pdo,(int)$_SESSION['user_id'],'Added department '.$name,'courses');
                    header('Location: ?page=courses&notice=department-added');
                    exit;
                }
                header('Location: ?page=courses&notice=department-exists');
                exit;
            }
        }
        if(isset($_POST['session_name'],$_POST['session_start'],$_POST['session_end'])){
            $name=trim($_POST['session_name']);
            $start=$_POST['session_start'];
            $end=$_POST['session_end'];
            $parsedStart=DateTimeImmutable::createFromFormat('!Y-m-d',$start);
            $parsedEnd=DateTimeImmutable::createFromFormat('!Y-m-d',$end);
            if($name!==''&&$parsedStart&&$parsedEnd&&$parsedStart->format('Y-m-d')==$start&&$parsedEnd->format('Y-m-d')==$end&&$start<$end){
                $isActive=isset($_POST['session_active'])?'1':'0';
                $pdo->beginTransaction();
                if($isActive==='1')$pdo->exec("UPDATE sessions_batches SET is_active=0");
                $pdo->prepare("INSERT INTO sessions_batches (session_name,start_date,end_date,is_active) VALUES (?,?,?,?)")
                    ->execute([$name,$start,$end,(int)$isActive]);
                logActivity($pdo,(int)$_SESSION['user_id'],'Added academic session '.$name,'courses');
                $pdo->commit();
                header('Location: ?page=courses&notice=session-added');
                exit;
            }
            header('Location: ?page=courses&notice=session-invalid');
            exit;
        }
        if(isset($_POST['subject_name'],$_POST['subject_course'],$_POST['subject_semester'])){
            $name=trim($_POST['subject_name']);
            $code=strtoupper(trim($_POST['subject_code']??''));
            $courseId=(int)$_POST['subject_course'];
            $semester=max(1,min(12,(int)$_POST['subject_semester']));
            $credit=max(0,min(255,(int)($_POST['subject_credit']??0)));
            $theory=max(0,(int)($_POST['subject_theory']??0));
            $practical=max(0,(int)($_POST['subject_practical']??0));
            $pass=max(0,(int)($_POST['subject_pass']??0));
            $course=$pdo->prepare("SELECT id,total_semesters FROM courses WHERE id=? AND status='active'");
            $course->execute([$courseId]);
            $courseRow=$course->fetch();
            if($name!==''&&$courseRow&&$semester<= (int)$courseRow['total_semesters']){
                $exists=$pdo->prepare("SELECT id FROM subjects WHERE course_id=? AND (code=? AND code<>'' OR name=? AND semester_no=?) LIMIT 1");
                $exists->execute([$courseId,$code,$name,$semester]);
                if(!$exists->fetchColumn()){
                    $pdo->prepare(
                        "INSERT INTO subjects (course_id,semester_no,name,code,credit,theory_marks,practical_marks,pass_marks)
                         VALUES (?,?,?,?,?,?,?,?)"
                    )->execute([$courseId,$semester,$name,$code!==''?$code:null,$credit,$theory,$practical,$pass]);
                    logActivity($pdo,(int)$_SESSION['user_id'],'Added subject '.$name,'courses');
                    header('Location: ?page=courses&notice=subject-added');
                    exit;
                }
                header('Location: ?page=courses&notice=subject-exists');
                exit;
            }
            header('Location: ?page=courses&notice=subject-invalid');
            exit;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'center') {
    $csrfValid = isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
    $pdo = database();
    $centerId = (int)($_SESSION['center_id'] ?? 0);
    if(isset($_POST['request_student_certificate'])){
        if(!$csrfValid||!$pdo||!$centerId){
            header('Location: ?page=center-certificates&notice=certificate-request-unavailable');
            exit;
        }
        $rawStudentId=$_POST['certificate_student_id']??null;
        if(!(is_string($rawStudentId)||is_int($rawStudentId))||!ctype_digit((string)$rawStudentId)||(int)$rawStudentId<1){
            header('Location: ?page=center-certificates&notice=certificate-student-unavailable');
            exit;
        }
        $requestedStudentId=(int)$rawStudentId;
        $pdo->beginTransaction();
        $studentStmt=$pdo->prepare(
            "SELECT s.id,s.user_id,s.name,s.reg_no,co.total_semesters,co.total_fee,
                    COALESCE((SELECT MAX(e.semester_no) FROM result_summary rs
                              JOIN exams e ON e.id=rs.exam_id
                              WHERE rs.student_id=s.id AND rs.result_status='pass'),0) AS passed_semester,
                    COALESCE((SELECT SUM(fp.amount-fp.discount+fp.fine) FROM fee_payments fp
                              WHERE fp.student_id=s.id AND fp.status='paid'),0) AS paid_amount
             FROM students s JOIN courses co ON co.id=s.course_id
             WHERE s.id=? AND s.center_id=? AND s.status='active' FOR UPDATE"
        );
        $studentStmt->execute([$requestedStudentId,$centerId]);
        $student=$studentStmt->fetch();
        if(!$student){
            $pdo->rollBack();
            header('Location: ?page=center-certificates&notice=certificate-student-unavailable');
            exit;
        }
        $existing=$pdo->prepare("SELECT id FROM certificates WHERE student_id=? AND status IN ('pending','issued') LIMIT 1");
        $existing->execute([$requestedStudentId]);
        if($existing->fetchColumn()){
            $pdo->rollBack();
            header('Location: ?page=center-certificates&notice=certificate-already-requested');
            exit;
        }
        $eligible=(int)$student['passed_semester']>=(int)$student['total_semesters']&&
            (float)$student['paid_amount']>=(float)$student['total_fee'];
        if(!$eligible){
            $pdo->rollBack();
            header('Location: ?page=center-certificates&notice=certificate-ineligible');
            exit;
        }
        $pdo->prepare("INSERT INTO certificates (student_id,type,status) VALUES (?,'Degree Certificate','pending')")
            ->execute([$requestedStudentId]);
        sendNotification($pdo,(int)$student['user_id'],'Certificate request submitted','Your center submitted a degree certificate request for review.');
        notifyRoleUsers($pdo,'admin','New certificate request',$student['name'].' ('.$student['reg_no'].') is eligible for a degree certificate.');
        logActivity($pdo,(int)$_SESSION['user_id'],'Requested certificate for student #'.$requestedStudentId,'certificates');
        $pdo->commit();
        header('Location: ?page=center-certificates&notice=certificate-requested');
        exit;
    }
    if ($csrfValid && $pdo && $centerId) {
        if(isset($_POST['ticket_subject'],$_POST['ticket_message'])){
            $subject=trim($_POST['ticket_subject']);
            $message=trim($_POST['ticket_message']);
            if($subject!==''&&$message!==''){
                $pdo->prepare("INSERT INTO tickets (user_id,subject,status) VALUES (?,?,'open')")
                    ->execute([$_SESSION['user_id'],$subject]);
                $ticketId=(int)$pdo->lastInsertId();
                $pdo->prepare("INSERT INTO ticket_replies (ticket_id,user_id,message) VALUES (?,?,?)")
                    ->execute([$ticketId,$_SESSION['user_id'],$message]);
                notifyRoleUsers($pdo,'admin','New support ticket','A new support ticket was submitted: '.$subject);
                header('Location: ?page=support&notice=ticket-created');
                exit;
            }
        }
        if(isset($_POST['ticket_reply_id'],$_POST['ticket_message'])){
            $ticketId=(int)$_POST['ticket_reply_id'];
            $message=trim($_POST['ticket_message']);
            $ticket=$pdo->prepare("SELECT id FROM tickets WHERE id=? AND user_id=? AND status!='closed'");
            $ticket->execute([$ticketId,$_SESSION['user_id']]);
            if($ticket->fetchColumn()&&$message!==''){
                $pdo->prepare("INSERT INTO ticket_replies (ticket_id,user_id,message) VALUES (?,?,?)")
                    ->execute([$ticketId,$_SESSION['user_id'],$message]);
                notifyRoleUsers($pdo,'admin','Support ticket updated','A requester added a reply to ticket #'.$ticketId.'.');
                header('Location: ?page=support&notice=ticket-replied');
                exit;
            }
        }
        if(isset($_POST['exam_form_exam_id'],$_POST['exam_form_student_id'])){
            $examId=(int)$_POST['exam_form_exam_id'];
            $studentId=(int)$_POST['exam_form_student_id'];
            $pdo->beginTransaction();
            $eligibility=$pdo->prepare(
                "SELECT e.id,e.exam_fee,e.form_deadline,e.course_id,e.session_id,s.id AS student_id,
                        co.total_fee,
                        COALESCE((SELECT SUM(fp.amount-fp.discount+fp.fine) FROM fee_payments fp WHERE fp.student_id=s.id AND fp.status='paid'),0) AS paid_amount,
                        (SELECT COUNT(*) FROM attendance a WHERE a.student_id=s.id AND a.subject_id IS NULL) AS attendance_count,
                        (SELECT COALESCE(SUM(a.status='present')+SUM(a.status='late')*0.5,0) FROM attendance a WHERE a.student_id=s.id AND a.subject_id IS NULL) AS attendance_credits
                 FROM exams e JOIN students s ON s.course_id=e.course_id AND s.session_id=e.session_id
                 JOIN courses co ON co.id=s.course_id
                 WHERE e.id=? AND s.id=? AND s.center_id=? AND s.status='active'"
            );
            $eligibility->execute([$examId,$studentId,$centerId]);$candidate=$eligibility->fetch();
            $already=$pdo->prepare("SELECT id FROM exam_forms WHERE exam_id=? AND student_id=? LIMIT 1");
            $already->execute([$examId,$studentId]);$duplicate=$already->fetchColumn();
            if($candidate&&!$duplicate&&(!$candidate['form_deadline']||$candidate['form_deadline']>=date('Y-m-d'))&&(int)$candidate['attendance_count']>0){
                $attendanceRate=((float)$candidate['attendance_credits']*100/(int)$candidate['attendance_count']);
                $due=max(0,(float)$candidate['total_fee']-(float)$candidate['paid_amount']);
                $amount=(float)$candidate['exam_fee'];
                if($attendanceRate>=75&&$due<=0){
                    $wallet=$pdo->prepare("SELECT wallet_balance FROM centers WHERE id=? FOR UPDATE");
                    $wallet->execute([$centerId]);$before=$wallet->fetchColumn();
                    if($before!==false&&(float)$before>=$amount){
                        $before=(float)$before;$after=$before-$amount;
                        $pdo->prepare("UPDATE centers SET wallet_balance=? WHERE id=?")->execute([$after,$centerId]);
                        $pdo->prepare("INSERT INTO exam_forms (exam_id,student_id,center_id,status,fee_charged) VALUES (?,?,?,'pending',?)")
                            ->execute([$examId,$studentId,$centerId,$amount]);
                        $formId=(int)$pdo->lastInsertId();
                        $pdo->prepare("INSERT INTO wallet_transactions (center_id,type,amount,balance_before,balance_after,reference,status) VALUES (?,'debit',?,?,?,?, 'completed')")
                            ->execute([$centerId,$amount,$before,$after,'Exam form #'.$formId]);
                        $pdo->commit();
                        header('Location: ?page=center-exams&notice=exam-form-submitted');
                        exit;
                    }
                }
            }
            $pdo->rollBack();
            header('Location: ?page=center-exams&notice=exam-form-ineligible');
            exit;
        }
        if(isset($_POST['center_notice_title'],$_POST['center_notice_body'])){
            $title=trim($_POST['center_notice_title']);
            $body=trim($_POST['center_notice_body']);
            if($title!==''&&$body!==''){
                $pdo->prepare("INSERT INTO notices (title,body,target,target_id,publish_at,created_by) VALUES (?,?,'center',?,NOW(),?)")
                    ->execute([$title,$body,$centerId,$_SESSION['user_id']]);
                header('Location: ?page=center-notices&notice=notice-published');
                exit;
            }
        }
        if (isset($_POST['attendance_date'], $_POST['attendance_records']) && is_array($_POST['attendance_records'])) {
            $date = $_POST['attendance_date'];
            $courseId = (int)($_POST['attendance_course'] ?? 0);
            $allowedAttendance = ['present','absent','late'];
            $studentsStmt = $pdo->prepare("SELECT id FROM students WHERE center_id=? AND course_id=? AND status='active'");
            $studentsStmt->execute([$centerId,$courseId]);
            $validStudentIds = array_fill_keys(array_map('intval',$studentsStmt->fetchAll(PDO::FETCH_COLUMN)),true);
            $pdo->beginTransaction();
            foreach ($_POST['attendance_records'] as $rawStudentId => $rawStatus) {
                $studentId=(int)$rawStudentId;
                if (!isset($validStudentIds[$studentId]) || !in_array($rawStatus,$allowedAttendance,true)) continue;
                $existing=$pdo->prepare("SELECT id FROM attendance WHERE student_id=? AND course_id=? AND subject_id IS NULL AND date=? LIMIT 1");
                $existing->execute([$studentId,$courseId,$date]);
                $attendanceId=$existing->fetchColumn();
                if ($attendanceId) {
                    $pdo->prepare("UPDATE attendance SET status=?,marked_by=? WHERE id=?")->execute([$rawStatus,$_SESSION['user_id'],$attendanceId]);
                } else {
                    $pdo->prepare("INSERT INTO attendance (student_id,course_id,subject_id,date,status,marked_by) VALUES (?,?,NULL,?,?,?)")
                        ->execute([$studentId,$courseId,$date,$rawStatus,$_SESSION['user_id']]);
                }
            }
            $pdo->commit();
            header('Location: ?page=attendance&notice=attendance-saved&date='.urlencode($date).'&course='.$courseId);
            exit;
        }
        if (isset($_POST['admission_name'], $_POST['course_id'])) {
            $name = trim($_POST['admission_name']);
            $mobile = trim($_POST['admission_mobile']);
            $email = trim($_POST['admission_email'] ?? '');
            $dob = trim($_POST['admission_dob'] ?? '');
            $courseId = (int)$_POST['course_id'];
            if ($name !== '' && $mobile !== '' && $courseId) {
                $pdo->beginTransaction();
                $session = $pdo->query("SELECT id FROM sessions_batches WHERE is_active=1 ORDER BY id DESC LIMIT 1")->fetch();
                $sessionId = (int)($session['id'] ?? 1);
                $year = date('Y');
                $centerCode = $pdo->prepare("SELECT center_code FROM centers WHERE id=?");
                $centerCode->execute([$centerId]);
                $code = $centerCode->fetchColumn() ?: 'CENTER';
                $count = $pdo->prepare("SELECT COUNT(*) FROM students WHERE center_id=?");
                $count->execute([$centerId]);
                $regNo = 'UNI-'.$year.'-'.$code.'-'.str_pad((string)((int)$count->fetchColumn()+1),4,'0',STR_PAD_LEFT);
                $passwordHash = password_hash('password123', PASSWORD_BCRYPT);
                $userStmt = $pdo->prepare("INSERT INTO users (name,email,mobile,password_hash,role,status,password_change_required) VALUES (?,?,?,?,'student','pending',1)");
                $userStmt->execute([$name, $email ?: null, $mobile, $passwordHash]);
                $userId = (int)$pdo->lastInsertId();
                $studentStmt = $pdo->prepare(
                    "INSERT INTO students (user_id,reg_no,center_id,course_id,session_id,name,dob,mobile,email,status)
                     VALUES (?,?,?,?,?,?,?, ?,?, 'pending')"
                );
                $studentStmt->execute([$userId,$regNo,$centerId,$courseId,$sessionId,$name,$dob ?: null,$mobile,$email ?: null]);
                $studentId = (int)$pdo->lastInsertId();
                $pdo->prepare("INSERT INTO admissions (student_id,center_id,admission_date,fee_paid,approval_status) VALUES (?, ?,CURDATE(),0,'pending')")
                    ->execute([$studentId,$centerId]);
                $pdo->commit();
                header('Location: ?page=admissions&notice=admission-created&reg='.$regNo);
                exit;
            }
        }
        if (isset($_POST['fee_student_id'], $_POST['fee_amount'])) {
            $studentId = (int)$_POST['fee_student_id'];
            $amount = max(0,(float)$_POST['fee_amount']);
            $mode = in_array($_POST['fee_mode'] ?? 'Cash',['Cash','UPI','Online','Cheque'],true) ? $_POST['fee_mode'] : 'Cash';
            $studentCheck = $pdo->prepare("SELECT id FROM students WHERE id=? AND center_id=?");
            $studentCheck->execute([$studentId,$centerId]);
            if ($amount > 0 && $studentCheck->fetch()) {
                $receipt = 'RCPT-'.$centerId.'-'.date('Ymd').'-'.str_pad((string)random_int(1,9999),4,'0',STR_PAD_LEFT);
                $pdo->prepare(
                    "INSERT INTO fee_payments (student_id,center_id,receipt_no,amount,discount,fine,mode,txn_id,status)
                     VALUES (?,?,?, ?,0,0,?,'', 'paid')"
                )->execute([$studentId,$centerId,$receipt,$amount,$mode]);
                $studentUser=$pdo->prepare("SELECT user_id FROM students WHERE id=? AND center_id=?");
                $studentUser->execute([$studentId,$centerId]);
                $studentUserId=$studentUser->fetchColumn();
                if($studentUserId){
                    sendNotification($pdo,(int)$studentUserId,'Fee payment received','A fee payment of ₹'.number_format($amount,2).' was recorded. Receipt: '.$receipt.'.');
                }
                logActivity($pdo,(int)$_SESSION['user_id'],'Collected ₹'.number_format($amount,2).' fee for student #'.$studentId.' ('.$receipt.')','fees');
                header('Location: ?page=collections&notice=fee-collected&receipt='.$receipt);
                exit;
            }
        }
        if (isset($_POST['wallet_amount'])) {
            $amount = max(0,(float)$_POST['wallet_amount']);
            $txnId = trim($_POST['wallet_txn'] ?? '');
            if ($amount > 0) {
                $pdo->prepare("INSERT INTO wallet_requests (center_id,amount,proof_file,txn_id,status) VALUES (?, ?, '', ?, 'pending')")
                    ->execute([$centerId,$amount,$txnId]);
                header('Location: ?page=wallet&notice=wallet-requested');
                exit;
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'student') {
    $csrfValid = isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
    $pdo = database();
    $studentId = (int)($_SESSION['student_id'] ?? 0);
    if(isset($_POST['request_certificate'])){
        if(!$csrfValid||!$pdo||!$studentId){
            header('Location: ?page=student-certificates&notice=certificate-request-unavailable');
            exit;
        }
        $pdo->beginTransaction();
        $studentStmt=$pdo->prepare(
            "SELECT s.id,s.user_id,s.name,s.reg_no,co.total_semesters,co.total_fee,
                    COALESCE((SELECT MAX(e.semester_no) FROM result_summary rs
                              JOIN exams e ON e.id=rs.exam_id
                              WHERE rs.student_id=s.id AND rs.result_status='pass'),0) AS passed_semester,
                    COALESCE((SELECT SUM(fp.amount-fp.discount+fp.fine) FROM fee_payments fp
                              WHERE fp.student_id=s.id AND fp.status='paid'),0) AS paid_amount
             FROM students s JOIN courses co ON co.id=s.course_id
             WHERE s.id=? AND s.user_id=? AND s.status='active' FOR UPDATE"
        );
        $studentStmt->execute([$studentId,(int)($_SESSION['user_id']??0)]);
        $student=$studentStmt->fetch();
        if(!$student){
            $pdo->rollBack();
            header('Location: ?page=student-certificates&notice=certificate-request-unavailable');
            exit;
        }
        $existing=$pdo->prepare("SELECT id FROM certificates WHERE student_id=? AND status IN ('pending','issued') LIMIT 1");
        $existing->execute([$studentId]);
        if($existing->fetchColumn()){
            $pdo->rollBack();
            header('Location: ?page=student-certificates&notice=certificate-already-requested');
            exit;
        }
        $eligible=(int)$student['passed_semester']>=(int)$student['total_semesters']&&
            (float)$student['paid_amount']>=(float)$student['total_fee'];
        if(!$eligible){
            $pdo->rollBack();
            header('Location: ?page=student-certificates&notice=certificate-ineligible');
            exit;
        }
        $pdo->prepare("INSERT INTO certificates (student_id,type,status) VALUES (?,'Degree Certificate','pending')")
            ->execute([$studentId]);
        notifyRoleUsers($pdo,'admin','New certificate request',$student['name'].' ('.$student['reg_no'].') requested a degree certificate.');
        logActivity($pdo,(int)$_SESSION['user_id'],'Requested degree certificate','certificates');
        $pdo->commit();
        header('Location: ?page=student-certificates&notice=certificate-requested');
        exit;
    }
    if ($csrfValid && $pdo && $studentId) {
        if (isset($_POST['profile_mobile'], $_POST['profile_address'])) {
            $mobile = trim($_POST['profile_mobile']);
            $address = trim($_POST['profile_address']);
            $studentStmt = $pdo->prepare("UPDATE students SET mobile=?, address=? WHERE id=?");
            $studentStmt->execute([$mobile,$address,$studentId]);
            $student = $pdo->prepare("SELECT user_id FROM students WHERE id=?");
            $student->execute([$studentId]);
            $userId = (int)$student->fetchColumn();
            if ($userId) {
                $pdo->prepare("UPDATE users SET mobile=? WHERE id=?")->execute([$mobile,$userId]);
            }
            header('Location: ?page=profile&notice=profile-updated');
            exit;
        }
        if (isset($_POST['ticket_subject'], $_POST['ticket_message'])) {
            $subject = trim($_POST['ticket_subject']);
            $message = trim($_POST['ticket_message']);
            if ($subject !== '' && $message !== '') {
                $pdo->prepare("INSERT INTO tickets (user_id,subject,status) VALUES (?,?, 'open')")
                    ->execute([$_SESSION['user_id'],$subject]);
                $ticketId=(int)$pdo->lastInsertId();
                $pdo->prepare("INSERT INTO ticket_replies (ticket_id,user_id,message) VALUES (?,?,?)")
                    ->execute([$ticketId,$_SESSION['user_id'],$message]);
                notifyRoleUsers($pdo,'admin','New support ticket','A new support ticket was submitted: '.$subject);
                header('Location: ?page=student-support&notice=ticket-created');
                exit;
            }
        }
        if(isset($_POST['ticket_reply_id'],$_POST['ticket_message'])){
            $ticketId=(int)$_POST['ticket_reply_id'];
            $message=trim($_POST['ticket_message']);
            $ticket=$pdo->prepare("SELECT id FROM tickets WHERE id=? AND user_id=? AND status!='closed'");
            $ticket->execute([$ticketId,$_SESSION['user_id']]);
            if($ticket->fetchColumn()&&$message!==''){
                $pdo->prepare("INSERT INTO ticket_replies (ticket_id,user_id,message) VALUES (?,?,?)")
                    ->execute([$ticketId,$_SESSION['user_id'],$message]);
                notifyRoleUsers($pdo,'admin','Support ticket updated','A requester added a reply to ticket #'.$ticketId.'.');
                header('Location: ?page=student-support&notice=ticket-replied');
                exit;
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $page === 'verify' && isset($_POST['certificate_no'], $_POST['certificate_dob'])) {
    $pdo=database();
    $certificateNo=trim($_POST['certificate_no']);
    $dob=trim($_POST['certificate_dob']);
    if($pdo&&$certificateNo!==''&&$dob!==''){
        $stmt=$pdo->prepare(
            "SELECT c.certificate_no,c.type,c.issue_date,c.status,s.name,s.dob,co.name AS course_name
             FROM certificates c JOIN students s ON s.id=c.student_id
             LEFT JOIN courses co ON co.id=s.course_id
             WHERE c.certificate_no=? LIMIT 1"
        );
        $stmt->execute([$certificateNo]);
        $record=$stmt->fetch();
        $verification=$record&&$record['status']==='issued'&&$record['dob']===$dob?$record:false;
    }else{
        $verification=false;
    }
}

if($page==='reset-password'){
    $candidateToken=$_SERVER['REQUEST_METHOD']==='POST'?($_POST['token']??''):($_GET['token']??'');
    $resetToken=is_string($candidateToken)&&preg_match('/\A[a-f0-9]{64}\z/i',$candidateToken)?$candidateToken:'';
    $resetTokenValid=false;
    if($resetToken!==''){
        $resetPdo=database();
        if(!$resetPdo){
            $resetError=$resetError??'service-unavailable';
        }else{
            $resetCheck=$resetPdo->prepare(
                "SELECT id FROM password_reset_tokens
                 WHERE token_hash=? AND used_at IS NULL AND expires_at>NOW() LIMIT 1"
            );
            $resetCheck->execute([hash('sha256',$resetToken)]);
            $resetTokenValid=(bool)$resetCheck->fetchColumn();
        }
    }
    if(!$resetTokenValid&&empty($resetError))$resetError='invalid-link';
}

if ($role && in_array($page, ['home','login','register'], true)) {
    $page = $role === 'admin' ? 'admin' : ($role === 'center' ? 'center' : 'student');
}

$allRolePages = array_merge(...array_values($allowedRolePages));
if (in_array($page, $allRolePages, true)) {
    $authorized = false;
    foreach ($allowedRolePages as $roleName => $pages) {
        if ($role === $roleName && in_array($page, $pages, true)) $authorized = true;
    }
    if (!$authorized) {
        $page = '403';
        http_response_code(403);
    }
}

$publicPages = ['home','login','register','verify','forgot-password','reset-password','403','404'];
if (!in_array($page, $publicPages, true) && !in_array($page, $allRolePages, true)) {
    $page = '404';
    http_response_code(404);
} elseif ($role && in_array($page, $allRolePages, true) && !is_file(__DIR__.'/pages/'.$page.'.php')) {
    $page = '404';
    http_response_code(404);
}

$titleMap = [
    'home'=>'University Management System','login'=>'Portal Login','register'=>'Center Registration','verify'=>'Verify Records',
    'forgot-password'=>'Forgot Password','reset-password'=>'Reset Password',
    'admin'=>'Admin Dashboard','center'=>'Center Dashboard','student'=>'Student Dashboard','students'=>'Student Management',
];
$title = $titleMap[$page] ?? ucwords(str_replace('-', ' ', $page));

function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function sendNotification(PDO $pdo, int $userId, string $title, string $message) {
    $stmt=$pdo->prepare("INSERT INTO notifications (user_id,title,message) VALUES (?,?,?)");
    $stmt->execute([$userId,mb_substr($title,0,200,'UTF-8'),$message]);
    $user=$pdo->prepare("SELECT mobile FROM users WHERE id=? LIMIT 1");
    $user->execute([$userId]);
    $mobile=$user->fetchColumn();
    if(is_string($mobile)&&preg_match('/\A\+[1-9][0-9]{7,14}\z/',$mobile)){
        $accountSid=trim(appSetting('twilio_account_sid',''));
        $authToken=appSetting('twilio_auth_token','');
        $text=mb_substr($title.'. '.$message,0,1600,'UTF-8');
        if($accountSid!==''&&$authToken!==''&&appSetting('sms_enabled','0')==='1'){
            $from=trim(appSetting('twilio_from_sms',''));
            if($from!=='' ) sendTwilioMessage($accountSid,$authToken,$from,$mobile,$text,false);
        }
        if($accountSid!==''&&$authToken!==''&&appSetting('whatsapp_enabled','0')==='1'){
            $from=trim(appSetting('twilio_from_whatsapp',''));
            if(preg_match('/\Awhatsapp:\+/',$from)) sendTwilioMessage($accountSid,$authToken,$from,'whatsapp:'.$mobile,$text,true);
        }
    }
}
function notifyRoleUsers(PDO $pdo, string $role, string $title, string $message) {
    $users=$pdo->prepare("SELECT id FROM users WHERE role=? AND status='active'");
    $users->execute([$role]);
    foreach($users->fetchAll(PDO::FETCH_COLUMN) as $userId){
        sendNotification($pdo,(int)$userId,$title,$message);
    }
}
function logActivity(PDO $pdo, int $userId, string $action, string $module) {
    $stmt=$pdo->prepare("INSERT INTO activity_logs (user_id,action,module,ip,device) VALUES (?,?,?,?,?)");
    $stmt->execute([
        $userId,
        mb_substr($action,0,255,'UTF-8'),
        mb_substr($module,0,100,'UTF-8'),
        $_SERVER['REMOTE_ADDR']??null,
        mb_substr(is_string($_SERVER['HTTP_USER_AGENT']??null)?$_SERVER['HTTP_USER_AGENT']:'',0,255,'UTF-8'),
    ]);
}
function unreadNotificationCount() {
    static $count=null;
    if($count===null){
        $pdo=database();
        if(!$pdo||empty($_SESSION['user_id']))return 0;
        $stmt=$pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
        $stmt->execute([(int)$_SESSION['user_id']]);
        $count=(int)$stmt->fetchColumn();
    }
    return $count;
}
function appSetting($key, $default = '') {
    static $settings = null;
    if ($settings === null) {
        $settings = [];
        $pdo = database();
        if ($pdo) {
            $rows = $pdo->query("SELECT key_name,`value` FROM settings")->fetchAll();
            foreach ($rows as $row) $settings[$row['key_name']] = $row['value'];
        }
    }
    return $settings[$key] ?? $default;
}
function sendTwilioMessage(string $accountSid,string $authToken,string $from,string $to,string $body,bool $whatsapp): bool {
    $url='https://api.twilio.com/2010-04-01/Accounts/'.rawurlencode($accountSid).'/Messages.json';
    $payload=http_build_query(['From'=>$from,'To'=>$to,'Body'=>$body],'','&');
    $context=stream_context_create([
        'http'=>[
            'method'=>'POST',
            'header'=>"Authorization: Basic ".base64_encode($accountSid.':'.$authToken)."\r\n".
                "Content-Type: application/x-www-form-urlencoded\r\n".
                "Content-Length: ".strlen($payload)."\r\n",
            'content'=>$payload,
            'timeout'=>10,
            'ignore_errors'=>true,
        ],
    ]);
    $response=@file_get_contents($url,false,$context);
    if($response===false){
        error_log('Twilio '.($whatsapp?'WhatsApp':'SMS').' delivery failed.');
        return false;
    }
    $statusHeaders=$http_response_header??[];
    $status=isset($statusHeaders[0])?$statusHeaders[0]:'';
    if(!preg_match('/\s2\d\d\s/',$status)){
        error_log('Twilio '.($whatsapp?'WhatsApp':'SMS').' delivery rejected.');
        return false;
    }
    return true;
}
function isValidSiteUrl(string $url): bool {
    if(strlen($url)>255||filter_var($url,FILTER_VALIDATE_URL)===false)return false;
    $parts=parse_url($url);
    if(!is_array($parts)||!isset($parts['scheme'],$parts['host'])||
        isset($parts['user'])||isset($parts['pass'])||isset($parts['query'])||isset($parts['fragment'])){
        return false;
    }
    $scheme=strtolower($parts['scheme']);
    if($scheme==='https')return true;
    if($scheme!=='http')return false;
    $host=strtolower(trim($parts['host'],'[]'));
    return in_array($host,['localhost','127.0.0.1','::1'],true);
}
function sendPasswordResetEmail(string $recipient,string $token): bool {
    $siteUrl=trim(appSetting('site_url',''));
    $sender=trim(appSetting('support_email',''));
    if(!filter_var($recipient,FILTER_VALIDATE_EMAIL)||!filter_var($sender,FILTER_VALIDATE_EMAIL)||!isValidSiteUrl($siteUrl)){
        error_log('Password reset email not sent: configure a valid portal URL and support email.');
        return false;
    }
    $resetUrl=rtrim($siteUrl,'/').'/?page=reset-password&token='.rawurlencode($token);
    $institution=preg_replace('/[\r\n]+/',' ',appSetting('university_name','University'));
    $subject='Reset your '.($institution?:'University').' account password';
    $body="A password reset was requested for your account.\n\n";
    $body.="Use the link below within one hour to choose a new password:\n".$resetUrl."\n\n";
    $body.="If you did not request this change, you can ignore this email.";
    $headers="From: ".$sender."\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8";
    $smtpHost=trim(appSetting('smtp_host',''));
    if($smtpHost===''){
        if(!function_exists('mail')){
        error_log('Password reset email not sent: PHP mail() is unavailable.');
        return false;
        }
        $sent=false;
        $warning=null;
        set_error_handler(static function($severity,$message)use(&$warning){
            if($severity===E_WARNING){$warning=$message;return true;}
            return false;
        },E_WARNING);
        try{
            $sent=mail($recipient,$subject,$body,$headers);
        }finally{
            restore_error_handler();
        }
        if(!$sent||$warning!==null){
            error_log('Password reset email delivery failed. Verify the PHP mail configuration.');
            return false;
        }
        return true;
    }

    $smtpPort=max(1,min(65535,(int)appSetting('smtp_port','587')));
    $smtpUsername=trim(appSetting('smtp_username',''));
    $smtpPassword=appSetting('smtp_password','');
    $smtpEncryption=appSetting('smtp_encryption','tls');
    $transport=$smtpEncryption==='ssl'?'ssl://'.$smtpHost:'tcp://'.$smtpHost;
    $socket=@stream_socket_client($transport.':'.$smtpPort,$errno,$errstr,10,STREAM_CLIENT_CONNECT);
    if(!is_resource($socket)){
        error_log('SMTP connection failed: '.$errstr);
        return false;
    }
    stream_set_timeout($socket,10);
    $readResponse=static function($stream): string {
        $response='';
        while(!feof($stream)){
            $line=fgets($stream,4096);
            if($line===false)break;
            $response.=$line;
            if(preg_match('/^\d{3} /',(string)$line))break;
        }
        return $response;
    };
    $command=static function($stream,string $line,$readResponse): string {
        fwrite($stream,$line."\r\n");
        return $readResponse($stream);
    };
    try{
        $readResponse($socket);
        $command($socket,'EHLO localhost',$readResponse);
        if($smtpEncryption==='tls'){
            $tlsResponse=$command($socket,'STARTTLS',$readResponse);
            if(!preg_match('/^220/',$tlsResponse)||!stream_socket_enable_crypto($socket,true,STREAM_CRYPTO_METHOD_TLS_CLIENT)){
                fclose($socket);
                error_log('SMTP STARTTLS negotiation failed.');
                return false;
            }
            $command($socket,'EHLO localhost',$readResponse);
        }
        if($smtpUsername!==''||$smtpPassword!==''){
            $auth=$command($socket,'AUTH LOGIN',$readResponse);
            if(!preg_match('/^334/',$auth)){
                fclose($socket);
                error_log('SMTP authentication was rejected.');
                return false;
            }
            $command($socket,base64_encode($smtpUsername),$readResponse);
            $passwordResponse=$command($socket,base64_encode($smtpPassword),$readResponse);
            if(!preg_match('/^235/',$passwordResponse)){
                fclose($socket);
                error_log('SMTP username or password was rejected.');
                return false;
            }
        }
        $command($socket,'MAIL FROM:<'.$sender.'>',$readResponse);
        $command($socket,'RCPT TO:<'.$recipient.'>',$readResponse);
        $command($socket,'DATA',$readResponse);
        $normalized=str_replace("\r\n","\n",$body);
        $normalized=str_replace("\n","\r\n",$normalized);
        $normalized=preg_replace('/^\./m','..',$normalized);
        $institution=preg_replace('/[\r\n]+/',' ',appSetting('university_name','University'));
        $subject='Reset your '.($institution?:'University').' account password';
        $headers="From: ".$sender."\r\nTo: ".$recipient."\r\nSubject: ".$subject."\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n";
        fwrite($socket,$headers."\r\n".$normalized."\r\n.\r\n");
        $dataResponse=$readResponse($socket);
        $command($socket,'QUIT',$readResponse);
        fclose($socket);
        if(!preg_match('/^250/',$dataResponse)){
            error_log('SMTP rejected password reset message.');
            return false;
        }
        return true;
    }catch(Throwable $exception){
        fclose($socket);
        error_log('SMTP delivery failed: '.$exception->getMessage());
        return false;
    }
}
function navItem($icon, $label, $pageName, $active) {
    echo '<a class="nav-item '.($active ? 'active' : '').'" href="?page='.e($pageName).'"><i data-lucide="'.e($icon).'"></i><span>'.e($label).'</span></a>';
}
function statCard($icon, $value, $label, $tone, $note = '') {
    echo '<article class="stat-card"><div class="stat-icon '.$tone.'"><i data-lucide="'.$icon.'"></i></div><div><strong>'.$value.'</strong><span>'.$label.'</span>'.($note ? '<small>'.$note.'</small>' : '').'</div></article>';
}
function pageHead($title, $crumb = 'Overview') {
    $unread=unreadNotificationCount();
    echo '<header class="content-head"><div><div class="breadcrumb">'.e(appSetting('university_name','University')).' <i data-lucide="chevron-right"></i> '.e($crumb).'</div><h1>'.e($title).'</h1></div><div class="head-actions"><a class="icon-btn" href="?page=notifications" title="Notifications" aria-label="Notifications"><i data-lucide="bell"></i>'.($unread?'<b>'.e($unread>99?'99+':$unread).'</b>':'').'</a><button class="icon-btn theme-toggle" title="Toggle theme"><i data-lucide="moon"></i></button><button class="avatar" title="Profile">'.e(substr($GLOBALS['name'],0,1)).'</button></div></header>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#163878">
    <title><?=e($title)?> | UMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/notifications.css">
    <link rel="stylesheet" href="assets/css/activity.css">
    <link rel="stylesheet" href="assets/css/premium.css">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js" defer></script>
</head>
<body data-page="<?=e($page)?>">
<?php if (!in_array($page, ['home','login','register','verify','forgot-password','reset-password','403','404'], true)): ?>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="?page=<?=e($role)?>"><img class="brand-mark" src="assets/images/logo.png" alt=""><div><strong><?=e(appSetting('university_name','University'))?></strong><span>Management System</span></div></a>
        <nav>
            <?php if ($role === 'admin'): ?>
                <?php navItem('layout-dashboard','Dashboard','admin',$page==='admin'); navItem('bell','Notifications','notifications',$page==='notifications'); navItem('building-2','Centers','centers',$page==='centers'); navItem('graduation-cap','Students','students',$page==='students'); navItem('library','Courses','courses',$page==='courses'); navItem('wallet-cards','Fee Management','fees',$page==='fees'); navItem('wallet','Wallet Requests','wallet-requests',$page==='wallet-requests'); navItem('calendar-check','Exams','exams',$page==='exams'); navItem('file-check-2','Results','results',$page==='results'); navItem('award','Certificates','certificates',$page==='certificates'); navItem('megaphone','Notices','notices',$page==='notices'); navItem('messages-square','Support','admin-support',$page==='admin-support'); navItem('chart-no-axes-column','Reports','reports',$page==='reports'); ?>
            <div class="nav-label">SYSTEM</div>
            <?php navItem('scroll-text','Activity Log','activity',$page==='activity'); navItem('settings','Settings','settings',$page==='settings'); navItem('key-round','Account Security','account',$page==='account'); ?>
            <?php elseif ($role === 'center'): ?>
            <?php navItem('layout-dashboard','Dashboard','center',$page==='center'); navItem('bell','Notifications','notifications',$page==='notifications'); navItem('user-plus','Admissions','admissions',$page==='admissions'); navItem('users','My Students','center-students',$page==='center-students'); navItem('badge-dollar-sign','Fee Collection','collections',$page==='collections'); navItem('wallet','Wallet','wallet',$page==='wallet'); navItem('clipboard-check','Attendance','attendance',$page==='attendance'); navItem('calendar-check','Exams','center-exams',$page==='center-exams'); navItem('file-check-2','Results','center-results',$page==='center-results'); navItem('award','Certificates','center-certificates',$page==='center-certificates'); navItem('megaphone','Notices','center-notices',$page==='center-notices'); navItem('messages-square','Support','support',$page==='support'); navItem('key-round','Account Security','account',$page==='account'); ?>
            <?php else: ?>
            <?php navItem('layout-dashboard','Dashboard','student',$page==='student'); navItem('bell','Notifications','notifications',$page==='notifications'); navItem('user','My Profile','profile',$page==='profile'); navItem('book-open','My Course','course',$page==='course'); navItem('clipboard-check','Attendance','student-attendance',$page==='student-attendance'); navItem('credit-card','Fees & Payments','student-fees',$page==='student-fees'); navItem('calendar-check','Exams','student-exams',$page==='student-exams'); navItem('file-check-2','Results','student-results',$page==='student-results'); navItem('award','Certificates','student-certificates',$page==='student-certificates'); navItem('id-card','ID Card','id-card',$page==='id-card'); navItem('megaphone','Notice Board','student-notices',$page==='student-notices'); navItem('messages-square','Support','student-support',$page==='student-support'); navItem('key-round','Account Security','account',$page==='account'); ?>
            <?php endif; ?>
        </nav>
        <a class="nav-item logout" href="?page=logout"><i data-lucide="log-out"></i><span>Logout</span></a>
    </aside>
    <main class="main">
        <button class="menu-btn" id="menuBtn"><i data-lucide="menu"></i></button>
<?php endif; ?>

<?php
if ($page === 'home') {
    include __DIR__.'/pages/home.php';
} elseif ($page === 'login') {
    include __DIR__.'/pages/login.php';
} elseif ($page === 'register') {
    include __DIR__.'/pages/register.php';
} elseif ($page === 'verify') {
    include __DIR__.'/pages/verify.php';
} elseif ($page === 'forgot-password') {
    include __DIR__.'/pages/forgot-password.php';
} elseif ($page === 'reset-password') {
    include __DIR__.'/pages/reset-password.php';
} elseif ($page === '403' || $page === '404') {
    echo '<main class="error-page"><div class="error-code">'.($page==='403'?'403':'404').'</div><h1>'.($page==='403'?'Access denied':'Page not found').'</h1><p>The page may have moved or you do not have permission to view it.</p><a class="btn primary" href="?page=home">Back to home</a></main>';
} elseif ($role) {
    $safePage = preg_replace('/[^a-z-]/','',$page);
    $file = __DIR__.'/pages/'.$safePage.'.php';
    if (is_file($file)) include $file;
    else echo '<main class="error-page"><div class="error-code">404</div><h1>Page not found</h1><p>The page may have moved or you do not have permission to view it.</p><a class="btn primary" href="?page=home">Back to home</a></main>';
} else {
    header('Location: ?page=login');
    exit;
}
?>
<?php if (!in_array($page, ['home','login','register','verify','forgot-password','reset-password','403','404'], true)): ?>
    </main>
</div>
<?php endif; ?>
<script src="assets/js/app.js"></script>
</body>
</html>
