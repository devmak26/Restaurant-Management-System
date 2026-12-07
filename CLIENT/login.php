<?php
ini_set('session.cookie_lifetime', 0);
session_start();
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

if (isset($_SESSION['userdata'])) {
    header('Location: home.php');
    exit();
}

$emailError = '';
$passwordError = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $emailError = 'Please enter a valid email address.';
    } elseif ($password === '') {
        $passwordError = 'Please enter your password.';
    } else {
        include('connection.php');
        $stmt = mysqli_prepare($con, 'SELECT * FROM registration WHERE email = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $userdata = $result ? mysqli_fetch_assoc($result) : null;
            mysqli_stmt_close($stmt);

            if (!$userdata) {
                $emailError = 'No user found with this email!';
            } elseif (!password_verify($password, $userdata['password'])) {
                $passwordError = 'Invalid password!';
            } else {
                session_regenerate_id(true);
                $_SESSION['userdata'] = $userdata;
                header('Location: home.php');
                exit();
            }
        } else {
            $emailError = 'Login is temporarily unavailable. Please try again.';
            error_log('Login statement error: ' . mysqli_error($con));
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
    <title>Login | Hotel Miramar</title>
    <link rel="stylesheet" href="pagecss/login.css">
</head>
<body class="miramar-login">
    <main class="login-page">
        <section class="login-visual" aria-label="Hotel Miramar welcome">
            <div class="login-visual-content">
                <a class="login-brand" href="home.php"><span class="login-brand-mark">M</span><span>HOTEL<br>MIRAMAR</span></a>
                <span class="login-eyebrow">WELCOME TO HOTEL MIRAMAR</span>
                <h1>Good Food.<br><em>Great Memories.</em></h1>
                <p>Sign in to manage your reservations and enjoy a seamless dining experience.</p>
                <div class="login-visual-line"></div>
                <span class="login-visual-caption">A WARM WELCOME AWAITS YOU</span>
            </div>
        </section>

        <section class="login-form-side">
            <div class="login-card">
                <div class="login-mobile-brand"><span class="login-brand-mark">M</span><span>HOTEL MIRAMAR</span></div>
                <span class="login-kicker">YOUR ACCOUNT</span>
                <h2>Welcome <em>Back</em></h2>
                <p class="login-subtitle">Enter your details to sign in to your account.</p>

                <form method="post" action="" class="login-form">
                    <div class="login-field">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" placeholder="Enter your email address" autocomplete="username" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
                        <?php if ($emailError !== ''): ?>
                            <p class="error-msg" role="alert"><?= htmlspecialchars($emailError, ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="login-field">
                        <div class="login-label-row"><label for="password">Password</label><a href="forgot.php">Forgot Password?</a></div>
                        <div class="password-wrap">
                            <input type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
                            <button type="button" class="toggle-password" id="togglePassword" aria-label="Show password" aria-pressed="false">Show</button>
                        </div>
                        <?php if ($passwordError !== ''): ?>
                            <p class="error-msg" role="alert"><?= htmlspecialchars($passwordError, ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </div>

                    <button class="login-submit" type="submit" name="submit">Sign In <span aria-hidden="true">→</span></button>
                </form>

                <p class="login-register">Don't have an account? <a href="registration.php">Create an Account</a></p>
                <div class="login-divider"><span></span><span>HOTEL MIRAMAR</span><span></span></div>
            </div>
        </section>
    </main>
    <script>
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        togglePassword.addEventListener('click', function () {
            const visible = passwordInput.type === 'password';
            passwordInput.type = visible ? 'text' : 'password';
            this.textContent = visible ? 'Hide' : 'Show';
            this.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
            this.setAttribute('aria-pressed', String(visible));
        });
    </script>
</body>
</html>
