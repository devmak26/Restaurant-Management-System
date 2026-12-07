
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

function sendOTP($toEmail, $otp)
{
    // SMTP configuration outside htdocs
    $configPath = 'C:/xampp/miramar_smtp.php';

    if (!is_file($configPath)) {
        error_log('Miramar OTP: SMTP config file missing.');
        return false;
    }

    $smtp = require $configPath;

    if (
        !is_array($smtp) ||
        empty($smtp['username']) ||
        empty($smtp['app_password'])
    ) {
        error_log('Miramar OTP: SMTP credentials missing.');
        return false;
    }

    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        error_log('Miramar OTP: Invalid recipient email.');
        return false;
    }

    $mail = new PHPMailer(true);

    try {

        // ===================================
        // GMAIL SMTP CONFIGURATION
        // ===================================

        $mail->isSMTP();

        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;

        $mail->Username = trim($smtp['username']);
        $mail->Password = str_replace(
            ' ',
            '',
            trim($smtp['app_password'])
        );

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->CharSet = 'UTF-8';
        $mail->Timeout = 20;

        // ===================================
        // SMTP ERROR DEBUGGING
        // ===================================

        $mail->SMTPDebug = 2;

        $mail->Debugoutput = function ($message, $level) {

            // Only record Gmail authentication
            // error responses, not credentials.

            if (
                preg_match(
                    '/^(?:SERVER -> CLIENT:\s*)?(?:535|534|454|530)(?:[\s-]|$)/i',
                    trim($message)
                )
            ) {
                error_log(
                    'Miramar Gmail SMTP: ' . $message
                );
            }
        };

        // ===================================
        // SENDER AND RECEIVER
        // ===================================

        $mail->setFrom(
            $mail->Username,
            'Hotel Miramar'
        );

        $mail->addAddress($toEmail);

        // ===================================
        // EMAIL DETAILS
        // ===================================

        $mail->isHTML(true);

        $mail->Subject =
            'Hotel Miramar | Password Reset Verification';

        $year = date('Y');

        $safeOtp = htmlspecialchars(
            (string)$otp,
            ENT_QUOTES,
            'UTF-8'
        );

        // ===================================
        // ROYAL BLACK + GOLD EMAIL TEMPLATE
        // ===================================

        $mail->Body = <<<HTML
<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
</head>

<body style="margin:0;padding:0;background:#eee9e2;font-family:Arial,Helvetica,sans-serif;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#eee9e2;">

<tr>
<td align="center" style="padding:35px 12px;">

<table role="presentation" width="560" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:560px;background:#fffaf1;">

<!-- HEADER -->

<tr>
<td align="center" style="background:#211b18;padding:38px 20px;border-top:4px solid #c69a45;">

<h1 style="font:normal 32px Georgia,serif;color:#f4d592;letter-spacing:3px;margin:0;">
HOTEL MIRAMAR
</h1>

<p style="color:#dfcda9;font-size:11px;letter-spacing:3px;margin:12px 0 0;">
RESTAURANT &amp; HOSPITALITY
</p>

</td>
</tr>

<!-- MAIN CONTENT -->

<tr>
<td align="center" style="padding:38px 30px;">

<p style="font-size:12px;letter-spacing:3px;color:#a77b32;margin:0 0 12px;">
ACCOUNT SECURITY
</p>

<h2 style="font:normal 29px Georgia,serif;color:#30231d;margin:0 0 18px;">
Reset Your Password
</h2>

<p style="font-size:14px;line-height:1.8;color:#675747;margin:0 0 25px;">
We received a request to reset your Hotel Miramar
account password.
Please use the verification code below to continue.
</p>

<!-- OTP BOX -->

<table role="presentation" cellpadding="0" cellspacing="0" border="0">

<tr>
<td align="center" style="background:#211b18;border:2px solid #c69a45;padding:20px 35px;">

<p style="margin:0 0 10px;font-size:11px;letter-spacing:3px;color:#d6b577;">
YOUR VERIFICATION CODE
</p>

<p style="margin:0;font-size:38px;font-weight:bold;letter-spacing:9px;color:#f4d592;">
{$safeOtp}
</p>

</td>
</tr>

</table>

<!-- EXPIRY -->

<p style="font-size:13px;line-height:1.8;color:#675747;margin:25px 0 0;">
This verification code is valid for
<strong>5 minutes</strong>.
</p>

<p style="font-size:13px;line-height:1.8;color:#675747;margin:12px 0 0;">
For your security, please do not share
this code with anyone.
</p>

<p style="font-size:13px;line-height:1.8;color:#675747;margin:12px 0 0;">
If you did not request a password reset,
you can safely ignore this email.
</p>

<p style="font:italic 19px Georgia,serif;color:#aa711f;margin:30px 0 0;">
The Hotel Miramar Team
</p>

</td>
</tr>

<!-- FOOTER -->

<tr>
<td align="center" style="background:#211b18;border-top:4px solid #c69a45;padding:26px 15px;">

<p style="font:normal 23px Georgia,serif;letter-spacing:2px;color:#f4d592;margin:0 0 10px;">
HOTEL MIRAMAR
</p>

<p style="font:italic 14px Georgia,serif;color:#e6d7c0;margin:0 0 14px;">
Where Every Meal Becomes a Memory
</p>

<p style="font-size:11px;color:#cbbca9;margin:0;">
&copy; {$year} Hotel Miramar.
All Rights Reserved.
</p>

</td>
</tr>

</table>

</td>
</tr>

</table>

</body>
</html>
HTML;

        // Plain text email fallback
        $mail->AltBody =
            "HOTEL MIRAMAR\n\n" .
            "Password Reset Verification\n\n" .
            "Your OTP is: {$otp}\n\n" .
            "This OTP expires in 5 minutes.\n\n" .
            "Do not share this code with anyone.\n\n" .
            "The Hotel Miramar Team";

        // ===================================
        // SEND EMAIL
        // ===================================

        $mail->send();

        error_log(
            'Miramar OTP: Email accepted by SMTP server.'
        );

        return true;

    } catch (Exception $e) {

        error_log(
            'Miramar OTP failed: ' . $mail->ErrorInfo
        );

        return false;
    }
}
