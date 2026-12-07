<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (!empty($_SESSION['waiter'])) {
    header('Location: dashboard.php');
    exit;
}

require_once __DIR__ . '/connection.php';
$error = '';
$errorType = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $identifier = trim((string)($_POST['identifier'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($identifier === '' || $password === '') {
        $error = ($identifier === '' && $password === '')
            ? 'Please enter your Waiter ID/Email and Password.'
            : ($identifier === '' ? 'Please enter your Waiter ID or Email.' : 'Please enter your Password.');
        $errorType = ($identifier === '' && $password === '') ? 'both' : ($identifier === '' ? 'identifier' : 'password');
    } else {
        try {
            // Match the actual database schema: waiter_id, email, password_hash.
            $stmt = $con->prepare(
                'SELECT `id`, `waiter_id`, `name`, `email`, `password_hash`, `must_change_password` '
                . 'FROM `waiters` WHERE `waiter_id` = ? OR `email` = ? LIMIT 1'
            );
            $stmt->bind_param('ss', $identifier, $identifier);

            $stmt->execute();
            $waiter = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$waiter) {
                $error = 'Invalid Waiter ID or Email.';
                $errorType = 'identifier';
            } elseif (!password_verify($password, (string)$waiter['password_hash'])) {
                $error = 'Incorrect Password. Please try again.';
                $errorType = 'password';
            } else {
                session_regenerate_id(true);
                $_SESSION['waiter'] = (string)$waiter['email'];
                if (isset($waiter['id'])) {
                    $_SESSION['waiter_db_id'] = (int)$waiter['id'];
                }
                $_SESSION['waiter_id'] = (string)$waiter['waiter_id'];
                $_SESSION['waiter_name'] = (string)$waiter['name'];
                header('Location: dashboard.php');
                exit;
            }
        } catch (Throwable $e) {
            error_log('Waiter login error: ' . $e->getMessage());
            $error = 'Login is temporarily unavailable. Please try again.';
            $errorType = 'system';
        }
    }
}
function waiterEscape($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Waiter Sign In | Hotel Miramar</title>
    <link rel="stylesheet" href="pagecss/login.css?v=3">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
<main class="waiter-login-page">
    <section class="login-shell" aria-label="Waiter login">
        <div class="brand-panel">
            <div class="brand-mark"><i class="fa-solid fa-utensils"></i></div>
            <span class="brand-name">HOTEL MIRAMAR</span>
            <span class="brand-line"></span>
            <p class="brand-eyebrow">RESTAURANT SERVICE PORTAL</p>
            <h1>Great service<br>starts here.</h1>
            <p class="brand-description">Your dedicated workspace for a smoother dining experience.</p>
            <div class="brand-bottom"><i class="fa-solid fa-circle-check"></i> Staff access only</div>
        </div>
        <div class="form-panel">
            <div class="mobile-brand"><i class="fa-solid fa-utensils"></i> HOTEL MIRAMAR</div>
            <div class="form-content">
                <div class="form-icon"><i class="fa-solid fa-user-tie"></i></div>
                <p class="form-eyebrow">WAITER PORTAL</p>
                <h2>Welcome back</h2>
                <p class="form-subtitle">Sign in with your waiter credentials.</p>

                <?php if ($error !== ''): ?>
                    <div class="login-error" role="alert">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <?= waiterEscape($error) ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="" autocomplete="on">
                    <label for="identifier">Waiter ID or Email</label>
                    <div class="field <?= in_array($errorType, ['identifier', 'both'], true) ? 'input-error' : '' ?>">
                        <i class="fa-regular fa-id-badge"></i>
                        <input id="identifier" name="identifier" type="text"
                               placeholder="Enter your ID or email"
                               value="<?= waiterEscape($identifier) ?>"
                               autocomplete="username" required>
                    </div>

                    <label for="password">Password</label>
                    <div class="field <?= in_array($errorType, ['password', 'both'], true) ? 'input-error' : '' ?>">
                        <i class="fa-solid fa-lock"></i>
                        <input id="password" name="password" type="password"
                               placeholder="Enter your password"
                               autocomplete="current-password" required>
                        <button class="password-toggle" type="button"
                                onclick="toggleWaiterPassword()" aria-label="Show password">
                            <i id="eyeIcon" class="fa-regular fa-eye"></i>
                        </button>
                    </div>

                    <button type="submit" class="login-button" name="login" value="1">
                        Sign In <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </form>
                <p class="support-note"><i class="fa-solid fa-shield-halved"></i> Authorized restaurant staff only</p>
            </div>
        </div>
    </section>
</main>
<script>
function toggleWaiterPassword() {
    const input = document.getElementById('password');
    const icon = document.getElementById('eyeIcon');
    const button = icon.closest('button');
    const visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    icon.className = visible ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
    button.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
}
</script>
</body>
</html>
