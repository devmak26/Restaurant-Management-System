<?php

session_start();

require_once __DIR__ . '/PHPMailer/src/Exception.php';

require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';

require_once __DIR__ . '/PHPMailer/src/SMTP.php';

require_once __DIR__ . '/connection.php';

use PHPMailer\PHPMailer\PHPMailer;

use PHPMailer\PHPMailer\Exception;

$emailError = $passwordError = $formError = '';

$email = $phoneno = $gender = '';

function sendWelcome($toEmail) {

    // LOCAL XAMPP TESTING: Put your Gmail App Password below.
    // Never commit this file with credentials or deploy it publicly.
    $gmailAddress = 'devmailsend26@gmail.com';
    $gmailAppPassword = 'dngy gfcl zbes lfoh';

    if (!filter_var($gmailAddress, FILTER_VALIDATE_EMAIL) || trim($gmailAppPassword) === '' || $gmailAppPassword === 'YOUR_PASSWORD') {
        error_log('Miramar welcome email: Gmail App Password has not been set.');
        return false;
    }

    try {

        $mail = new PHPMailer(true);

        $mail->isSMTP();

        $mail->SMTPDebug = 0;

        // Detailed SMTP transcript disabled to protect credentials.

        $mail->Host = 'smtp.gmail.com';

        $mail->SMTPAuth = true;

        $mail->Username = trim($gmailAddress);

        $mail->Password = preg_replace('/\s+/', '', $gmailAppPassword);

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

        $mail->Port = 587;

        $mail->CharSet = 'UTF-8';

        $mail->Timeout = 20;

        $mail->setFrom(trim($gmailAddress), 'Hotel Miramar');

        $mail->addAddress($toEmail);

        $mail->isHTML(true);

$year = date('Y');

$mail->isHTML(true);

$mail->CharSet = 'UTF-8';

$mail->Subject = 'Welcome to Hotel Miramar | Your Account Is Ready';

$heroPath = __DIR__ . '/../image/restaurant-email.jpg';

$heroHtml = '';

if (is_file($heroPath)) {

    $mail->addEmbeddedImage($heroPath, 'miramar_hero', 'restaurant-email.jpg');

    $heroHtml = '<tr><td style="padding:0;background:#211b18;"><img src="cid:miramar_hero" alt="A warm welcome to Hotel Miramar" width="600" style="display:block;width:100%;max-width:600px;height:auto;border:0;"></td></tr>';

}

$mail->Body = <<<HTML

<!doctype html>

<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>

<body style="margin:0;padding:0;background:#eee9e2;font-family:Arial,Helvetica,sans-serif;color:#30231d;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#eee9e2;"><tr><td align="center" style="padding:25px 10px;">

<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background:#fffaf1;">

<tr><td align="center" style="background:#211b18;padding:30px 22px 25px;border-top:4px solid #c69a45;">

<p style="font-size:30px;line-height:1;margin:0 0 10px;color:#d9b35f;">&#9825;</p>

<h1 style="font:normal 34px Georgia,'Times New Roman',serif;letter-spacing:3px;color:#f4d592;margin:0;">HOTEL MIRAMAR</h1>

<p style="margin:9px 0 20px;color:#dfcda9;font-size:11px;letter-spacing:3px;">RESTAURANT &amp; HOSPITALITY</p>

<div style="width:80px;height:1px;background:#c69a45;margin:0 auto 20px;"></div>

<p style="margin:0 0 7px;color:#edcd8c;font-size:11px;letter-spacing:4px;">A SPECIAL WELCOME</p>

<h2 style="font:italic normal 32px Georgia,'Times New Roman',serif;color:#f7e0ae;line-height:1.2;margin:0 0 10px;">Welcome to Our Family!</h2>

<p style="margin:0;color:#e8d8c2;font-size:13px;">Great food. Warm hospitality. Beautiful memories.</p>

</td></tr>

{$heroHtml}

<tr><td style="background:#fffaf1;padding:30px 28px 12px;">

<h2 style="font:normal bold 24px Georgia,'Times New Roman',serif;margin:0 0 14px;color:#30231d;">Dear Valued Guest,</h2>

<p style="font-size:14px;line-height:1.85;margin:0 0 13px;">It is our pleasure to welcome you to the <strong style="color:#a76b20;">Hotel Miramar</strong> family. Thank you for choosing to be part of our dining community.</p>

<p style="font-size:14px;line-height:1.85;margin:0 0 24px;">Your account has been successfully created. From delicious flavours to heartfelt hospitality, we look forward to making every visit a truly memorable experience.</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f8ecd4;border:1px solid #d9ad59;border-radius:12px;"><tr>

<td width="90" align="center" style="padding:20px 8px 20px 16px;font-size:38px;color:#b88422;">&#10004;</td>

<td style="padding:19px 15px 19px 0;"><p style="margin:0 0 6px;font:bold 22px Georgia,'Times New Roman',serif;color:#392719;">Your Account Is Ready</p><p style="margin:0;font-size:13px;line-height:1.6;color:#5d4d3c;">You can now sign in and begin your Miramar experience.</p></td>

</tr></table>

<h2 style="text-align:center;font:italic normal 26px Georgia,'Times New Roman',serif;margin:30px 0 23px;color:#35231b;">The Miramar Experience</h2>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>

<td width="33%" valign="top" align="center" style="padding:15px 7px;background:#fff4df;border:1px solid #ebc992;"><p style="font-size:27px;color:#b9872f;margin:0 0 9px;">&#128197;</p><p style="font:bold 16px Georgia,serif;margin:0 0 8px;">Effortless<br>Reservations</p><p style="font-size:12px;line-height:1.6;margin:0;">Reserve your favourite table with ease.</p></td>

<td width="1%" style="font-size:1px;">&nbsp;</td>

<td width="33%" valign="top" align="center" style="padding:15px 7px;background:#fff4df;border:1px solid #ebc992;"><p style="font-size:27px;color:#b9872f;margin:0 0 9px;">&#127869;</p><p style="font:bold 16px Georgia,serif;margin:0 0 8px;">Exceptional<br>Dining</p><p style="font-size:12px;line-height:1.6;margin:0;">Discover delightful flavours prepared with care.</p></td>

<td width="1%" style="font-size:1px;">&nbsp;</td>

<td width="33%" valign="top" align="center" style="padding:15px 7px;background:#fff4df;border:1px solid #ebc992;"><p style="font-size:27px;color:#b9872f;margin:0 0 9px;">&#9734;</p><p style="font:bold 16px Georgia,serif;margin:0 0 8px;">Moments Worth<br>Remembering</p><p style="font-size:12px;line-height:1.6;margin:0;">Celebrate life's special moments.</p></td>

</tr></table>

<p style="text-align:center;font-size:14px;margin:28px 0 7px;">With Warm Regards,</p>

<p style="text-align:center;font:bold 20px Georgia,serif;color:#aa711f;margin:0 0 25px;">The Hotel Miramar Team</p>

</td></tr>

<tr><td align="center" style="background:#211b18;border-top:5px solid #c69a45;padding:27px 15px 30px;">

<h2 style="font:normal 26px Georgia,'Times New Roman',serif;letter-spacing:3px;color:#f4d592;margin:0 0 9px;">HOTEL MIRAMAR</h2>

<p style="font:italic 15px Georgia,serif;color:#e6d7c0;margin:0 0 16px;">Where Every Meal Becomes a Memory</p>

<p style="font-size:11px;color:#cbbca9;margin:0;">&copy; {$year} Hotel Miramar. All Rights Reserved.</p>

</td></tr></table></td></tr></table></body></html>

HTML;

$mail->AltBody = "Welcome to Hotel Miramar!\n\nDear Valued Guest,\n\nYour account has been successfully created. Welcome to the Hotel Miramar family.\n\nEnjoy effortless reservations, exceptional dining and memorable moments.\n\nWith Warm Regards,\nThe Hotel Miramar Team";

$mail->send();

        return true;

    } catch (Exception $e) {

        error_log('Miramar welcome email failed: ' . $mail->ErrorInfo);

        return false;

    }

}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {

    $email = trim($_POST['email'] ?? '');

    $phoneno = trim($_POST['phoneno'] ?? '');

    $gender = trim($_POST['gender'] ?? '');

    $password = $_POST['password'] ?? '';

    $cpassword = $_POST['cpassword'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $emailError = 'Please enter a valid email address.';

    } elseif (!preg_match('/^[0-9]{10}$/', $phoneno)) {

        $formError = 'Enter a valid 10-digit phone number.';

    } elseif (!in_array($gender, ['Male', 'Female'], true)) {

        $formError = 'Please select a gender.';

    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=(?:.*\d){2,})(?=.*[!@#$%^&*()]).{8,}$/', $password)) {

        $passwordError = 'Password must meet all the requirements below.';

    } elseif ($password !== $cpassword) {

        $passwordError = 'Passwords do not match.';

    } else {

        $check = $con->prepare('SELECT email FROM registration WHERE email = ? LIMIT 1');

        $check->bind_param('s', $email);

        $check->execute();

        $check->store_result();

        $exists = $check->num_rows > 0;

        $check->close();

        if ($exists) {

            $emailError = 'You are already registered! Please log in.';

        } else {

            $hash = password_hash($password, PASSWORD_BCRYPT);

            $stmt = $con->prepare('INSERT INTO registration (email, phoneno, gender, password) VALUES (?, ?, ?, ?)');

            $stmt->bind_param('ssss', $email, $phoneno, $gender, $hash);

            if ($stmt->execute()) {

                $stmt->close();

                if (!sendWelcome($email)) {
                    error_log('Miramar registration: Account created, but welcome email was not sent.');
                }

                header('Location: login.php');

                exit();

            }

            $formError = ($stmt->errno === 1062) ? 'This email is already registered.' : 'Registration failed. Please try again.';

            $stmt->close();

        }

    }

}

function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account | Hotel Miramar</title>

    <link rel="stylesheet" href="pagecss/registration.css">

</head>

<body class="miramar-login miramar-register">

<main class="login-page">

    <!-- LEFT: REGISTRATION FORM -->

    <section class="login-form-side">

        <div class="login-card">

            <div class="login-mobile-brand"><span class="login-brand-mark">M</span> HOTEL MIRAMAR</div>

            <span class="login-kicker">JOIN THE MIRAMAR FAMILY</span>

            <h2>Create Your <em>Account</em></h2>

            <p class="login-subtitle">Register to enjoy easy reservations and delightful dining experiences.</p>

            <?php if ($formError): ?><p class="error-msg" role="alert"><?= e($formError) ?></p><?php endif; ?>

            <form method="post" class="login-form" id="registrationForm" novalidate>

                <div class="login-field">

                    <label for="email">Email Address</label>

                    <input type="email" id="email" name="email" placeholder="Enter your email" value="<?= e($email) ?>" autocomplete="email" required>

                    <?php if ($emailError): ?><p class="error-msg" role="alert"><?= e($emailError) ?></p><?php endif; ?>

                </div>

                <div class="login-field">

                    <label for="phoneno">Phone Number</label>

                    <input type="tel" id="phoneno" name="phoneno" placeholder="10-digit mobile number" maxlength="10" pattern="[0-9]{10}" value="<?= e($phoneno) ?>" autocomplete="tel" required>

                </div>

                <div class="login-field">

                    <label for="gender">Gender</label>

                    <select name="gender" id="gender" required>

                        <option value="">Select gender</option>

                        <option value="Male" <?= $gender === 'Male' ? 'selected' : '' ?>>Male</option>

                        <option value="Female" <?= $gender === 'Female' ? 'selected' : '' ?>>Female</option>

                    </select>

                </div>

                <div class="login-field">

                    <label for="password">Password</label>

                    <div class="password-wrap">

                        <input type="password" id="password" name="password" placeholder="Create a strong password" autocomplete="new-password" required>

                        <button class="toggle-password" type="button" data-target="password" aria-label="Show password">Show</button>

                    </div>

                    <div class="password-rules" id="rules" aria-live="polite">

                        <span data-rule="length">8+ characters</span>

                        <span data-rule="upper">1 uppercase</span>

                        <span data-rule="lower">1 lowercase</span>

                        <span data-rule="numbers">2 numbers</span>

                        <span data-rule="special">1 special character (!@#$%^&amp;*())</span>

                    </div>

                </div>

                <div class="login-field">

                    <label for="cpassword">Confirm Password</label>

                    <div class="password-wrap">

                        <input type="password" id="cpassword" name="cpassword" placeholder="Re-enter your password" autocomplete="new-password" required>

                        <button class="toggle-password" type="button" data-target="cpassword" aria-label="Show confirm password">Show</button>

                    </div>

                    <?php if ($passwordError): ?><p class="error-msg" role="alert"><?= e($passwordError) ?></p><?php endif; ?>

                </div>

                <p class="error-msg" id="clientError" role="alert" hidden></p>

                <button class="login-submit" type="submit" name="submit" value="1">Create Account <span aria-hidden="true">→</span></button>

            </form>

            <p class="login-register">Already have an account? <a href="login.php">Login here</a></p>

            <div class="login-divider"><span></span><span>HOTEL MIRAMAR</span><span></span></div>

        </div>

    </section>

    <!-- RIGHT: RESTAURANT PHOTO (opposite of Login page) -->

    <aside class="login-visual">

        <div class="login-visual-content">

            <div class="login-brand"><span class="login-brand-mark">M</span><span>HOTEL<br>MIRAMAR</span></div>

            <span class="login-eyebrow">A TABLE FULL OF MEMORIES</span>

            <h1>Good Food.<br><em>Great Moments.</em></h1>

            <p>Join us for exceptional flavors, warm hospitality and beautiful moments worth remembering.</p>

            <div class="login-visual-line"></div>

            <span class="login-visual-caption">WELCOME TO HOTEL MIRAMAR</span>

        </div>

    </aside>

</main>

<script>

(function () {

    const password = document.getElementById('password');

    const confirmPassword = document.getElementById('cpassword');

    const error = document.getElementById('clientError');

    const checks = {

        length: v => v.length >= 8,

        upper: v => /[A-Z]/.test(v),

        lower: v => /[a-z]/.test(v),

        numbers: v => (v.match(/\d/g) || []).length >= 2,

        special: v => /[!@#$%^&*()]/.test(v)

    };

    function updateRules() {

        for (const [rule, test] of Object.entries(checks)) {

            document.querySelector('[data-rule="' + rule + '"]').classList.toggle('valid', test(password.value));

        }

    }

    password.addEventListener('input', updateRules);

    document.querySelectorAll('.toggle-password').forEach(button => {

        button.addEventListener('click', () => {

            const field = document.getElementById(button.dataset.target);

            const showing = field.type === 'password';

            field.type = showing ? 'text' : 'password';

            button.textContent = showing ? 'Hide' : 'Show';

            button.setAttribute('aria-label', (showing ? 'Hide' : 'Show') + ' password');

        });

    });

    document.getElementById('registrationForm').addEventListener('submit', event => {

        const form = event.currentTarget;

        error.hidden = true;

        if (!form.checkValidity()) {

            event.preventDefault();

            form.reportValidity();

        } else if (!Object.values(checks).every(test => test(password.value))) {

            event.preventDefault();

            error.textContent = 'Please complete all password requirements.';

            error.hidden = false;

            password.focus();

        } else if (password.value !== confirmPassword.value) {

            event.preventDefault();

            error.textContent = 'Confirm password does not match.';

            error.hidden = false;

            confirmPassword.focus();

        }

    });

})();

</script>

</body>

</html>
