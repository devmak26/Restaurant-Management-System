<?php
session_start();
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

if (empty($_SESSION['userdata']) || empty($_SESSION['userdata']['email'])) {
    header('Location: login.php');
    exit;
}
require_once 'connection.php';

$email = (string) $_SESSION['userdata']['email'];
if (empty($_SESSION['change_password_csrf'])) {
    $_SESSION['change_password_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = 'error';
$success = false;
$verified = !empty($_SESSION['password_verified_email'])
    && hash_equals((string) $_SESSION['password_verified_email'], $email)
    && (time() - (int) ($_SESSION['password_verified_at'] ?? 0) <= 300);

if (!$verified) {
    unset($_SESSION['password_verified_email'], $_SESSION['password_verified_at']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['change_password_csrf'], $csrf)) {
        $message = 'Session expired. Please refresh the page and try again.';
    } elseif (isset($_POST['check_password'])) {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $stmt = $con->prepare('SELECT password FROM registration WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->bind_result($storedHash);
        $found = $stmt->fetch();
        $stmt->close();

        if ($found && is_string($storedHash) && password_verify($currentPassword, $storedHash)) {
            $_SESSION['password_verified_email'] = $email;
            $_SESSION['password_verified_at'] = time();
            $verified = true;
            $message = 'Current password verified. Set your new password below.';
            $messageType = 'success';
        } else {
            $message = 'Current password is incorrect.';
        }
    } elseif (isset($_POST['update_password'])) {
        if (!$verified) {
            $message = 'Please verify your current password first.';
        } else {
            $newPassword = (string) ($_POST['new_password'] ?? '');
            $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

            if (strlen($newPassword) < 8) {
                $message = 'New password must be at least 8 characters.';
            } elseif (strlen($newPassword) > 72) {
                $message = 'New password must be 72 bytes or fewer.';
            } elseif (!hash_equals($newPassword, $confirmPassword)) {
                $message = 'New password and confirmation do not match.';
            } else {
                $hash = password_hash($newPassword, PASSWORD_BCRYPT);
                $stmt = $con->prepare('UPDATE registration SET password = ? WHERE email = ?');
                $stmt->bind_param('ss', $hash, $email);
                $updated = $stmt->execute();
                $stmt->close();

                if ($updated) {
                    unset($_SESSION['password_verified_email'], $_SESSION['password_verified_at']);
                    $_SESSION['change_password_csrf'] = bin2hex(random_bytes(32));
                    $verified = false;
                    $success = true;
                    $message = 'Password changed successfully! Redirecting to your profile…';
                    $messageType = 'success';
                } else {
                    $message = 'Unable to update your password. Please try again.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#fff8ef">
    <title>Change Password | Hotel Miramar</title>
    <link rel="shortcut icon" href="../images/loho.jpg" type="image/x-icon">
    <link rel="stylesheet" href="css/all.min.css">
    <link rel="stylesheet" href="h.css">
    <link rel="stylesheet" href="pagecss/changepass.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="miramar-password">
        <section class="password-hero">
            <div class="password-hero-inner">
                <span class="password-eyebrow">HOTEL MIRAMAR · ACCOUNT SECURITY</span>
                <h1>Secure Your <em>Account</em></h1>
                <p>Keep your account protected with a strong, private password.</p>
            </div>
        </section>

        <section class="password-intro">
            <span class="password-kicker">YOUR PRIVACY MATTERS</span>
            <h2>Change Your <em>Password</em></h2>
            <p>Verify your identity and update your login credentials securely.</p>
            <div class="password-divider"><span></span><i class="fas fa-lock" aria-hidden="true"></i><span></span></div>
        </section>

        <section class="password-layout">
            <div class="password-panel">
                <div class="password-panel-heading">
                    <div class="password-panel-icon"><i class="fas fa-shield-alt" aria-hidden="true"></i></div>
                    <div>
                        <span>SECURE PASSWORD UPDATE</span>
                        <h3><?php echo $verified && !$success ? 'Create New Password' : 'Verify Your Identity'; ?></h3>
                    </div>
                </div>

                <div class="password-steps" aria-label="Password update progress">
                    <div class="password-step <?php echo ($verified || $success) ? 'done' : 'current'; ?>"><span>1</span> Verify Password</div>
                    <div class="password-step <?php echo $success ? 'done' : ($verified ? 'current' : ''); ?>"><span>2</span> Set New Password</div>
                </div>

                <?php if ($message !== ''): ?>
                    <div class="password-alert <?php echo $messageType; ?>" role="status">
                        <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!$success && !$verified): ?>
                    <form method="post" class="password-form">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['change_password_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="password-field">
                            <label for="current_password">Current Password</label>
                            <div class="password-input-wrap">
                                <input id="current_password" type="password" name="current_password" placeholder="Enter your current password" autocomplete="current-password" required autofocus>
                                <button class="password-toggle" type="button" data-target="current_password" aria-label="Show password"><i class="fas fa-eye" aria-hidden="true"></i></button>
                            </div>
                        </div>
                        <button type="submit" name="check_password" class="password-submit"><i class="fas fa-lock" aria-hidden="true"></i> Verify Password</button>
                    </form>
                <?php elseif (!$success): ?>
                    <form method="post" class="password-form">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['change_password_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="password-field">
                            <label for="new_password">New Password</label>
                            <div class="password-input-wrap">
                                <input id="new_password" type="password" name="new_password" placeholder="Enter a strong new password" minlength="8" maxlength="72" autocomplete="new-password" required autofocus>
                                <button class="password-toggle" type="button" data-target="new_password" aria-label="Show password"><i class="fas fa-eye" aria-hidden="true"></i></button>
                            </div>
                        </div>
                        <div class="password-field">
                            <label for="confirm_password">Confirm New Password</label>
                            <div class="password-input-wrap">
                                <input id="confirm_password" type="password" name="confirm_password" placeholder="Re-enter your new password" minlength="8" maxlength="72" autocomplete="new-password" required>
                                <button class="password-toggle" type="button" data-target="confirm_password" aria-label="Show password"><i class="fas fa-eye" aria-hidden="true"></i></button>
                            </div>
                        </div>
                        <p class="password-hint"><i class="fas fa-info-circle" aria-hidden="true"></i> Use at least 8 characters. A unique passphrase is recommended.</p>
                        <button type="submit" name="update_password" class="password-submit"><i class="fas fa-check-circle" aria-hidden="true"></i> Update Password</button>
                    </form>
                <?php endif; ?>

                <a href="user.php" class="password-back"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to My Profile</a>
            </div>
        </section>

        <section class="password-bottom-banner">
            <span>YOUR SECURITY IS OUR PRIORITY</span>
            <h2>A Safer Miramar Experience</h2>
            <p>Protect your account and enjoy your next dining experience with confidence.</p>
        </section>
    </main>

    <?php include 'footer.php'; ?>
    <script>
        document.querySelectorAll('.password-toggle').forEach(function (button) {
            button.addEventListener('click', function () {
                const input = document.getElementById(button.dataset.target);
                const showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                button.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
                button.querySelector('i').className = showing ? 'fas fa-eye' : 'fas fa-eye-slash';
            });
        });
        <?php if ($success): ?>
        setTimeout(function () { window.location.replace('user.php'); }, 1800);
        <?php endif; ?>
    </script>
</body>
</html>
