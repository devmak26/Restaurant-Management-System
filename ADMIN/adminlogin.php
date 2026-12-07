
<?php
// Start session only if it is not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Prevent browser caching of the login page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Already logged-in admin should go directly to dashboard
if (!empty($_SESSION['admin'])) {
    header("Location: dashboard.php");
    exit();
}

require_once __DIR__ . '/connection.php';

$error = "";
$email = "";

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {

    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === "" || $password === "") {
        $error = "Please enter your email and password.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        try {
            // Prepared statement prevents SQL injection
            $stmt = $con->prepare(
                "SELECT email, password FROM admin_login WHERE email = ? LIMIT 1"
            );

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();
            $admin = $result->fetch_assoc();

            $stmt->close();

            $validPassword = false;

            if ($admin) {
                $storedPassword = (string)$admin['password'];

                // Supports existing plaintext passwords and
                // hashed passwords for future migration
                if (password_get_info($storedPassword)['algo'] !== null) {
                    $validPassword = password_verify($password, $storedPassword);
                } else {
                    $validPassword = hash_equals($storedPassword, $password);
                }
            }

            if ($admin && $validPassword) {

                // Protect against session fixation
                session_regenerate_id(true);

                // Set admin login session
                $_SESSION['admin'] = $admin['email'];
                $_SESSION['admin_logged_in'] = true;

                header("Location: dashboard.php");
                exit();

            } else {
                $error = "Invalid Email or Password";
            }

        } catch (mysqli_sql_exception $e) {
            error_log("Admin login error: " . $e->getMessage());
            $error = "Unable to login right now. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login | Hotel Miramar</title>

    <link rel="stylesheet" href="pagecss/adminlogin.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

</head>

<body>

<div class="login-container">

    <div class="login-box">

        <h2>Admin Login</h2>

        <?php if ($error !== ""): ?>
            <p class="error">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </p>
        <?php endif; ?>

        <form method="POST" action="adminlogin.php">

            <div class="input-box">
                <i class="fa-solid fa-envelope"></i>

                <input
                    type="email"
                    name="email"
                    placeholder="Enter Email"
                    value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="input-box">
                <i class="fa-solid fa-lock"></i>

                <input
                    type="password"
                    name="password"
                    placeholder="Enter Password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" name="login" value="1">
                Login
            </button>

        </form>

    </div>

</div>

</body>
</html>
