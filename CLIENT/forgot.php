<?php
ini_set('session.cookie_lifetime', 0);
session_start();
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
require_once __DIR__ . '/connection.php';

$emailError = '';
$otpError = '';
$notice = '';
function forgotEscape($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function clearForgotOtp() {
    unset($_SESSION['forgot_email'], $_SESSION['forgot_otp_hash'], $_SESSION['forgot_otp_expires'], $_SESSION['forgot_otp_attempts'], $_SESSION['forgot_last_sent']);
}
function otpPending() {
    return !empty($_SESSION['forgot_email']) && !empty($_SESSION['forgot_otp_hash'])
        && !empty($_SESSION['forgot_otp_expires']) && time() < (int)$_SESSION['forgot_otp_expires'];
}
if (empty($_SESSION['forgot_csrf'])) $_SESSION['forgot_csrf'] = bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['forgot_csrf'], (string)($_POST['csrf_token'] ?? ''))) {
        $otpError = 'Session expired. Refresh the page and try again.';
    } elseif (isset($_POST['send_otp'])) {
        $email = trim((string)($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $emailError = 'Please enter a valid email address.';
        } elseif (!empty($_SESSION['forgot_last_sent']) && time() - (int)$_SESSION['forgot_last_sent'] < 60) {
            $otpError = 'Please wait 60 seconds before requesting another OTP.';
        } else {
            $stmt = $con->prepare('SELECT email FROM registration WHERE email = ? LIMIT 1');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $account = $result->fetch_assoc();
            $stmt->close();
            if (!$account) {
                $emailError = 'No account was found with this email address.';
            } else {
                $otp = (string)random_int(100000, 999999);
                $sendOk = false;
                try {
                    require_once __DIR__ . '/mailer.php';
                    if (!function_exists('sendOTP')) throw new RuntimeException('sendOTP function not found in mailer.php');
                    $sendOk = (bool)sendOTP($account['email'], $otp);
                } catch (Throwable $e) {
                    error_log('Miramar password reset email error: ' . $e->getMessage());
                }
                if ($sendOk) {
                    clearForgotOtp();
                    unset($_SESSION['password_reset_verified_email'], $_SESSION['password_reset_verified_at'], $_SESSION['forgot_verified_email'], $_SESSION['forgot_verified_at']);
                    $_SESSION['forgot_email'] = $account['email'];
                    $_SESSION['forgot_otp_hash'] = password_hash($otp, PASSWORD_DEFAULT);
                    $_SESSION['forgot_otp_expires'] = time() + 300;
                    $_SESSION['forgot_otp_attempts'] = 0;
                    $_SESSION['forgot_last_sent'] = time();
                    $notice = 'A 6-digit verification code has been sent to your email.';
                } else {
                    $otpError = 'We could not send the OTP. Check the SMTP settings in mailer.php.';
                }
            }
        }
    } elseif (isset($_POST['verify_otp'])) {
        $entered = trim((string)($_POST['otp'] ?? ''));
        if (!otpPending()) {
            clearForgotOtp();
            $otpError = 'Your OTP has expired. Please request a new one.';
        } elseif ((int)($_SESSION['forgot_otp_attempts'] ?? 0) >= 5) {
            clearForgotOtp();
            $otpError = 'Too many incorrect attempts. Request a new OTP.';
        } elseif (!preg_match('/^\d{6}$/', $entered)) {
            $otpError = 'Enter the 6-digit OTP from your email.';
        } elseif (password_verify($entered, $_SESSION['forgot_otp_hash'])) {
            $verifiedEmail = $_SESSION['forgot_email'];
            clearForgotOtp();
            session_regenerate_id(true);
            $_SESSION['password_reset_verified_email'] = $verifiedEmail;
            $_SESSION['password_reset_verified_at'] = time();
            header('Location: setpassword.php');
            exit;
        } else {
            $_SESSION['forgot_otp_attempts'] = (int)($_SESSION['forgot_otp_attempts'] ?? 0) + 1;
            $remaining = 5 - $_SESSION['forgot_otp_attempts'];
            if ($remaining <= 0) {
                clearForgotOtp();
                $otpError = 'Too many incorrect attempts. Request a new OTP.';
            } else {
                $otpError = 'Incorrect OTP. ' . $remaining . ' attempt(s) remaining.';
            }
        }
    }
}
if (!empty($_SESSION['forgot_otp_hash']) && !otpPending()) {
    clearForgotOtp();
    if (!$otpError) $otpError = 'Your OTP has expired. Please request a new one.';
}
$showOtp = otpPending();
$currentEmail = $showOtp ? $_SESSION['forgot_email'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password | Hotel Miramar</title>
<link rel="stylesheet" href="pagecss/forgot.css">
</head>
<body>
<main class="auth-shell">
<section class="auth-form-side"><div class="auth-form-wrap">
<a class="brand" href="home.php"><span class="brand-mark">M</span><span>HOTEL MIRAMAR<small>RESTAURANT &amp; HOSPITALITY</small></span></a>
<div class="eyebrow">ACCOUNT RECOVERY <span></span></div>
<h1><?= $showOtp ? 'Verify Your <em>Code.</em>' : 'Forgot Your <em>Password?</em>' ?></h1>
<p class="intro"><?= $showOtp ? 'We have sent a one-time verification code to your registered email address.' : 'Enter your registered email address and we will send you a secure verification code.' ?></p>
<?php if ($notice): ?><div class="alert success" role="status"><?= forgotEscape($notice) ?></div><?php endif; ?>
<?php if ($otpError): ?><div class="alert error" role="alert"><?= forgotEscape($otpError) ?></div><?php endif; ?>
<?php if (!$showOtp): ?>
<form method="post" autocomplete="on">
<input type="hidden" name="csrf_token" value="<?= forgotEscape($_SESSION['forgot_csrf']) ?>">
<label for="email">Email Address</label>
<div class="input-wrap"><span class="input-icon">@</span><input type="email" id="email" name="email" placeholder="Enter your registered email" value="<?= forgotEscape($_POST['email'] ?? '') ?>" maxlength="254" required autofocus></div>
<?php if ($emailError): ?><p class="field-error"><?= forgotEscape($emailError) ?></p><?php endif; ?>
<button class="primary-btn" type="submit" name="send_otp" value="1">Send Verification Code <span aria-hidden="true">→</span></button>
</form>
<?php else: ?>
<div class="email-notice"><span class="email-symbol">✉</span><span>Verification code sent to <strong><?= forgotEscape($currentEmail) ?></strong></span></div>
<form method="post" autocomplete="off">
<input type="hidden" name="csrf_token" value="<?= forgotEscape($_SESSION['forgot_csrf']) ?>">
<label for="otp">6-Digit Verification Code</label>
<div class="input-wrap"><span class="input-icon">#</span><input type="text" id="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="Enter 6-digit OTP" required autofocus></div>
<p class="helper">Code expires 5 minutes after it is sent.</p>
<button class="primary-btn" type="submit" name="verify_otp" value="1">Verify &amp; Continue <span aria-hidden="true">→</span></button>
</form>
<form method="post" class="resend-form">
<input type="hidden" name="csrf_token" value="<?= forgotEscape($_SESSION['forgot_csrf']) ?>">
<input type="hidden" name="email" value="<?= forgotEscape($currentEmail) ?>">
<button type="submit" name="send_otp" value="1" class="text-btn">Resend verification code</button>
</form>
<?php endif; ?>
<a class="back-link" href="login.php"><span aria-hidden="true">←</span> Back to Login</a>
<p class="form-footer">© <?= date('Y') ?> Hotel Miramar. All rights reserved.</p>
</div></section>
<aside class="auth-image-side" aria-label="Hotel Miramar restaurant dining experience"><div class="image-overlay"><span class="image-eyebrow">HOTEL MIRAMAR</span><h2>Where Every Meal<br><em>Becomes a Memory.</em></h2><p>Exceptional flavours. Warm hospitality. Unforgettable moments.</p><div class="gold-rule"></div></div></aside>
</main>
</body>
</html>
