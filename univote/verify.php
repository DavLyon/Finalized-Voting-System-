<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
startSecureSession();
if (isLoggedIn()) redirect(APP_URL.'/dashboard.php');
if (empty($_SESSION['pending_user_id'])) redirect(APP_URL.'/register.php');

$userId=$_SESSION['pending_user_id']; $name=$_SESSION['pending_user_name']??'User'; $devOtp=$_SESSION['otp_dev']??''; $error='';

if (isset($_GET['resend'])) {
    $otp=generateOTP((int)$userId); $_SESSION['otp_dev']=$otp; $devOtp=$otp;
    setFlash('info','New OTP generated.'); redirect(APP_URL.'/verify.php');
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!validateCsrf()) { $error='Invalid request.'; }
    else {
        $otp=trim($_POST['otp_combined']??'');
        if (strlen($otp)!==6||!ctype_digit($otp)) { $error='Enter the 6-digit OTP.'; }
        elseif (!verifyOTP((int)$userId,$otp)) { $error='Invalid or expired OTP.'; logAudit((int)$userId,'OTP_FAILED',''); }
        else {
            getDB()->prepare('UPDATE users SET is_verified=1 WHERE id=?')->execute([$userId]);
            logAudit((int)$userId,'ACCOUNT_VERIFIED','');
            unset($_SESSION['pending_user_id'],$_SESSION['pending_user_name'],$_SESSION['otp_dev']);
            setFlash('success','Account verified! Please sign in.');
            redirect(APP_URL.'/index.php');
        }
    }
}
?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Verify – <?=APP_NAME?></title><link rel="stylesheet" href="assets/css/style.css"></head>
<body><div class="auth-wrap"><div class="auth-sidebar"><div class="auth-sidebar-content"><div class="auth-logo">📧</div><h2>Verify Email</h2><p>Enter the 6-digit OTP sent to your registered email address.</p><div class="auth-features" style="margin-top:2rem;"><div class="auth-feature"><div class="feat-icon">⏱️</div><div><strong>OTP Expires</strong><p>Valid for <?=OTP_EXPIRY_MINUTES?> minutes only.</p></div></div><div class="auth-feature"><div class="feat-icon">🔁</div><div><strong>Resend</strong><p>Didn't get the code? Click resend.</p></div></div></div></div></div>
<div class="auth-main"><div class="auth-card" style="text-align:center;"><div style="font-size:3rem;margin-bottom:.75rem;">📬</div><h2>Check your email</h2><p class="sub">Hi <?=clean($name)?>, enter the 6-digit code.</p>
<?php if($error):?><div class="alert alert-danger"><span class="alert-icon">✕</span><?=htmlspecialchars($error)?></div><?php endif;?>
<?php renderFlash();?>
<?php if($devOtp):?><div class="alert alert-info" style="justify-content:center;"><span class="alert-icon">🔧</span><span><strong>Dev Mode OTP:</strong> <strong style="font-size:1.2rem;letter-spacing:3px;"><?=$devOtp?></strong><br><small>(Replace with real email sending in production)</small></span></div><?php endif;?>
<form method="POST" action="verify.php"><?=csrfField()?><input type="hidden" id="otp_combined" name="otp_combined" value="">
<div class="otp-inputs"><?php for($i=0;$i<6;$i++):?><input type="text" maxlength="1" inputmode="numeric" pattern="[0-9]" autocomplete="off"><?php endfor;?></div>
<button type="submit" class="btn btn-primary btn-block btn-lg">Verify Account</button></form>
<hr class="divider"><p style="font-size:.88rem;color:var(--slate);">Didn't receive it? <a href="verify.php?resend=1">Resend OTP</a></p>
<p style="font-size:.88rem;margin-top:.5rem;"><a href="index.php">← Back to login</a></p></div></div></div>
<script src="assets/js/main.js"></script></body></html>
