<?php
ini_set('session.cookie_lifetime', 0);
session_start();
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once __DIR__ . '/connection.php';

// Set these session variables ONLY after successfully verifying the 6-digit OTP.
if (empty($_SESSION['password_reset_verified_email']) || empty($_SESSION['password_reset_verified_at'])) {
    header('Location: forgot.php');
    exit;
}

$email = $_SESSION['password_reset_verified_email'];
$verifiedAt = (int) $_SESSION['password_reset_verified_at'];
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || time() - $verifiedAt > 600 || $verifiedAt > time()) {
    unset($_SESSION['password_reset_verified_email'], $_SESSION['password_reset_verified_at']);
    header('Location: forgot.php');
    exit;
}

$passwordError = '';
function validNewPassword(string $value): bool {
    return strlen($value) >= 8
        && preg_match('/[A-Z]/', $value)
        && preg_match('/[a-z]/', $value)
        && preg_match('/\d/', $value)
        && preg_match('/[!@#$%^&*()]/', $value);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['cpassword'] ?? '');

    if (!validNewPassword($password)) {
        $passwordError = 'Password must meet all five requirements.';
    } elseif ($password !== $confirm) {
        $passwordError = 'Passwords do not match.';
    } else {
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $con->prepare('UPDATE registration SET password = ? WHERE email = ?');
        if (!$stmt) {
            error_log('Miramar reset prepare failed: ' . $con->error);
            $passwordError = 'Unable to update password. Please try again.';
        } else {
            $stmt->bind_param('ss', $hashed, $email);
            $updated = $stmt->execute();
            if (!$updated) {
                error_log('Miramar reset update failed: ' . $stmt->error);
            }
            $stmt->close();
            if ($updated) {
                unset($_SESSION['password_reset_verified_email'], $_SESSION['password_reset_verified_at'], $_SESSION['reset_otp'], $_SESSION['reset_otp_email'], $_SESSION['reset_otp_expires'], $_SESSION['otp'], $_SESSION['otp_email']);
                header('Location: login.php?reset=success');
                exit;
            }
            $passwordError = 'Unable to update password. Please try again.';
        }
    }
}
function h(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create New Password | Hotel Miramar</title>
<link rel="stylesheet" href="pagecss/setpassword.css">
</head>
<body>
<main class="reset-layout">
  <section class="form-side">
    <div class="reset-card">
      <div class="mobile-brand"><span class="brand-icon">M</span> HOTEL MIRAMAR</div>
      <span class="eyebrow">SECURE ACCOUNT RECOVERY</span>
      <h1>Create New <em>Password</em></h1>
      <p class="intro">Your email has been verified. Choose a strong new password to secure your account.</p>
      <div class="verified"><span class="verified-icon">✓</span><span>6-digit OTP verified successfully</span></div>
      <?php if ($passwordError !== ''): ?>
        <p class="error-msg" role="alert"><?= h($passwordError) ?></p>
      <?php endif; ?>
      <form method="post" id="resetForm" novalidate>
        <div class="field">
          <label for="password">New Password</label>
          <div class="password-wrap">
            <input type="password" id="password" name="password" placeholder="Enter new password" autocomplete="new-password" required>
            <button type="button" class="toggle" data-target="password" aria-label="Show password">Show</button>
          </div>
        </div>
        <div class="requirements" id="requirements">
          <p class="requirements-title">PASSWORD REQUIREMENTS</p>
          <div class="rule" data-rule="length"><span class="rule-dot"></span>At least 8 characters</div>
          <div class="rule" data-rule="upper"><span class="rule-dot"></span>One uppercase letter</div>
          <div class="rule" data-rule="lower"><span class="rule-dot"></span>One lowercase letter</div>
          <div class="rule" data-rule="number"><span class="rule-dot"></span>One number</div>
          <div class="rule" data-rule="special"><span class="rule-dot"></span>One special character (!@#$%^&amp;*())</div>
        </div>
        <div class="field">
          <label for="cpassword">Confirm New Password</label>
          <div class="password-wrap">
            <input type="password" id="cpassword" name="cpassword" placeholder="Confirm new password" autocomplete="new-password" required>
            <button type="button" class="toggle" data-target="cpassword" aria-label="Show confirm password">Show</button>
          </div>
        </div>
        <p id="clientError" class="error-msg" role="alert" hidden></p>
        <button class="submit-btn" type="submit" name="submit" value="1">Update Password <span>→</span></button>
      </form>
      <p class="back-login">Remember your password? <a href="login.php">Back to Login</a></p>
      <div class="footer-brand"><span></span> HOTEL MIRAMAR <span></span></div>
    </div>
  </section>
  <aside class="visual-side">
    <div class="visual-shade"></div>
    <div class="visual-content">
      <div class="visual-brand"><span class="brand-icon">M</span><span>HOTEL<br>MIRAMAR</span></div>
      <span class="visual-eyebrow">A TABLE FULL OF MEMORIES</span>
      <h2>Good Food.<br><em>Great Moments.</em></h2>
      <p>Exceptional flavors, warm hospitality and beautiful moments worth remembering.</p>
      <div class="gold-line"></div>
      <span class="visual-caption">WELCOME TO HOTEL MIRAMAR</span>
    </div>
  </aside>
</main>
<script>
(() => {
  const password = document.getElementById('password');
  const confirm = document.getElementById('cpassword');
  const error = document.getElementById('clientError');
  const checks = {
    length: v => v.length >= 8,
    upper: v => /[A-Z]/.test(v),
    lower: v => /[a-z]/.test(v),
    number: v => /\d/.test(v),
    special: v => /[!@#$%^&*()]/.test(v)
  };
  function updateRules() {
    for (const [rule, test] of Object.entries(checks)) {
      document.querySelector(`[data-rule="${rule}"]`).classList.toggle('valid', test(password.value));
    }
  }
  password.addEventListener('input', updateRules);
  document.querySelectorAll('.toggle').forEach(button => {
    button.addEventListener('click', () => {
      const input = document.getElementById(button.dataset.target);
      const visible = input.type === 'password';
      input.type = visible ? 'text' : 'password';
      button.textContent = visible ? 'Hide' : 'Show';
      button.setAttribute('aria-label', (visible ? 'Hide' : 'Show') + ' password');
    });
  });
  document.getElementById('resetForm').addEventListener('submit', event => {
    error.hidden = true;
    if (!password.value || !Object.values(checks).every(test => test(password.value))) {
      event.preventDefault();
      error.textContent = 'Please complete all password requirements.';
      error.hidden = false;
      password.focus();
    } else if (password.value !== confirm.value) {
      event.preventDefault();
      error.textContent = 'Passwords do not match.';
      error.hidden = false;
      confirm.focus();
    }
  });
})();
</script>
</body>
</html>
