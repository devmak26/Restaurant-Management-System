<?php
session_start();
if (empty($_SESSION['admin'])) { header('Location: adminlogin.php'); exit; }
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
require_once __DIR__ . '/connection.php';
mysqli_set_charset($con, 'utf8mb4');
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function sendWaiterCredentials($email, $name, $waiterId, $password) {
    // Reuse your existing PHPMailer installation (Composer or manual PHPMailer/src).
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (is_file($autoload)) require_once $autoload;
    if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
        foreach ([__DIR__ . '/../PHPMailer/src/', __DIR__ . '/PHPMailer/src/', __DIR__ . '/../CLIENT/PHPMailer/src/'] as $path) {
            if (is_file($path . 'PHPMailer.php')) {
                require_once $path . 'Exception.php';
                require_once $path . 'PHPMailer.php';
                require_once $path . 'SMTP.php';
                break;
            }
        }
    }
    if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) throw new RuntimeException('PHPMailer not found. Install PHPMailer first.');
    // SMTP settings are kept in this file as requested.
    // IMPORTANT: Never commit this file with a real App Password to GitHub.
    $config = [
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'encryption' => 'tls',
        'username' => 'devmailsend26@gmail.com',
        'password' => 'dngy gfcl zbes lfoh',
        'from_email' => 'devmailsend26@gmail.com',
        'from_name' => 'Hotel Miramar',
    ];
    if ($config['password'] === 'PASTE_NEW_GMAIL_APP_PASSWORD_HERE') {
        throw new RuntimeException('Enter your NEW Gmail App Password in waiter.php before sending email.');
    }
    foreach (['host','username','password','from_email'] as $key) {
        if (empty($config[$key])) throw new RuntimeException('Missing SMTP setting: ' . $key);
    }
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $config['host'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['username'];
    $mail->Password = $config['password'];
    $mail->SMTPSecure = ($config['encryption'] ?? 'tls') === 'ssl'
        ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
        : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = (int)($config['port'] ?? 587);
    $mail->CharSet = 'UTF-8';
    $mail->setFrom($config['from_email'], $config['from_name'] ?? 'Hotel Miramar');
    $mail->addAddress($email, $name);
    $mail->isHTML(true);
    $mail->Subject = 'Hotel Miramar - Your Waiter Login Details';
    $mail->Body = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;padding:28px;background:#17181b;color:#fff;border-radius:14px">'
        . '<h2 style="color:#f06419">HOTEL MIRAMAR</h2><h3>Waiter Account Created</h3>'
        . '<p>Hello ' . h($name) . ',</p><p>Your waiter account has been created. Your temporary login details are:</p>'
        . '<p><b>Waiter ID:</b> ' . h($waiterId) . '</p><p><b>Email:</b> ' . h($email) . '</p>'
        . '<p><b>Temporary Password:</b> ' . h($password) . '</p>'
        . '<p>Please change your password immediately after your first login. Do not share these details.</p></div>';
    $mail->AltBody = "Hello $name,\nWaiter ID: $waiterId\nEmail: $email\nTemporary Password: $password\nChange your password after first login.";
    $mail->send();
}

if (empty($_SESSION['waiter_csrf'])) $_SESSION['waiter_csrf'] = bin2hex(random_bytes(32));
$error = '';
$success = $_SESSION['waiter_flash'] ?? '';
$mailWarning = $_SESSION['waiter_mail_warning'] ?? '';
unset($_SESSION['waiter_mail_warning']);
unset($_SESSION['waiter_flash']);
$showAdd = isset($_GET['add']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['waiter_csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403); exit('Invalid request token.');
    }
    try {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'add') {
            $showAdd = true;
            $name = trim((string)($_POST['name'] ?? ''));
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $password = (string)($_POST['password'] ?? '');
            $confirmPassword = (string)($_POST['confirm_password'] ?? '');
            if ($name === '' || mb_strlen($name) > 120) throw new RuntimeException('Enter a valid waiter name.');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) throw new RuntimeException('Enter a valid email address.');
            if (strlen($password) < 8 || strlen($password) > 72) throw new RuntimeException('Password must be 8 to 72 characters.');
            if ($password !== $confirmPassword) throw new RuntimeException('Passwords do not match.');
            $stmt = $con->prepare('SELECT id FROM waiters WHERE email=? LIMIT 1');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $duplicate = (bool)$stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($duplicate) throw new RuntimeException('This email is already registered.');
            $waiterId = 'WTR-' . strtoupper(bin2hex(random_bytes(5)));
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $con->prepare('INSERT INTO waiters (waiter_id, name, email, password_hash, must_change_password, email_sent) VALUES (?, ?, ?, ?, 0, 0)');
            $stmt->bind_param('ssss', $waiterId, $name, $email, $hash);
            $stmt->execute();
            $newId = $con->insert_id;
            $stmt->close();
            try {
                sendWaiterCredentials($email, $name, $waiterId, $password);
                $sent = $con->prepare('UPDATE waiters SET email_sent=1 WHERE id=?');
                $sent->bind_param('i', $newId);
                $sent->execute();
                $sent->close();
                $_SESSION['waiter_flash'] = 'Waiter ' . $waiterId . ' created. Login details emailed successfully.';
            } catch (Throwable $mailError) {
                error_log('Waiter email error: ' . $mailError->getMessage());
                // Keep the account but clearly mark it as not emailed.
                $_SESSION['waiter_mail_warning'] = 'Waiter ' . $waiterId . ' created, but email could not be sent. Check the PHP error log for details.';
            }
            header('Location: waiter.php'); exit;
        }
        if ($action === 'delete') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id || $id < 1) throw new RuntimeException('Invalid waiter.');
            $stmt = $con->prepare('DELETE FROM waiters WHERE id=?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            $_SESSION['waiter_flash'] = 'Waiter deleted successfully.';
            header('Location: waiter.php'); exit;
        }
        throw new RuntimeException('Invalid action.');
    } catch (Throwable $ex) { $error = $ex->getMessage(); }
}
$waiters = [];
$dbError = '';
try {
    $res = $con->query('SELECT id, waiter_id, name, email, email_sent, created_at FROM waiters ORDER BY id DESC');
    while ($row = $res->fetch_assoc()) $waiters[] = $row;
} catch (mysqli_sql_exception $ex) {
    $dbError = 'Waiters table or columns are missing. Import the supplied waiters.sql file into the rms database.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Waiter Management | Hotel Miramar</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="pagecss/waiter.css">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main class="main-content">
<div class="page-heading"><div><span class="eyebrow">HOTEL MIRAMAR / STAFF MANAGEMENT</span><h1>Waiter Management</h1><p>Create waiter accounts and email their login details.</p></div><a href="waiter.php?add=1" class="add-btn"><i class="fa-solid fa-plus"></i> Add Waiter</a></div>
<?php if ($success): ?><div class="alert success"><?= h($success) ?></div><?php endif; ?>
<?php if ($mailWarning): ?><div class="alert error"><?= h($mailWarning) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert error"><?= h($error) ?></div><?php endif; ?>
<?php if ($dbError): ?><div class="alert error"><?= h($dbError) ?></div><?php endif; ?>
<section class="table-card"><div class="table-head"><h2><i class="fa-solid fa-users"></i> Waiter Accounts</h2><span class="count"><?= count($waiters) ?> Waiters</span></div>
<div class="table-scroll"><table class="food-table"><thead><tr><th>Waiter ID</th><th>Name</th><th>Email</th><th>Email Status</th><th>Created</th><th>Action</th></tr></thead><tbody>
<?php if (!$waiters): ?><tr><td colspan="6" class="empty-state">No waiters found. Add your first waiter.</td></tr><?php endif; ?>
<?php foreach ($waiters as $row): ?><tr><td><span class="id-pill"><?= h($row['waiter_id']) ?></span></td><td class="item-title"><?= h($row['name']) ?></td><td><a class="email-link" href="mailto:<?= h($row['email']) ?>"><?= h($row['email']) ?></a></td><td><span class="status <?= $row['email_sent'] ? 'sent' : 'pending' ?>"><?= $row['email_sent'] ? 'Sent' : 'Not sent' ?></span></td><td><?= h(date('d M Y', strtotime($row['created_at']))) ?></td><td><form method="post" onsubmit="return confirm('Delete this waiter?');"><input type="hidden" name="csrf" value="<?= h($_SESSION['waiter_csrf']) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button type="submit" class="delete-btn"><i class="fa-solid fa-trash"></i> Delete</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></section>
</main>
<?php if ($showAdd): ?>
<div class="popup"><div class="popup-box">
<div class="modal-heading"><div><span class="eyebrow">STAFF ACCOUNT</span><h3>Add New Waiter</h3></div><a class="close-btn" href="waiter.php" aria-label="Close"><i class="fa-solid fa-xmark"></i></a></div>
<p class="modal-desc">Enter the waiter's details and choose a password. A unique Waiter ID will be generated automatically. The Waiter ID and the password you enter will be emailed to this address.</p>
<?php if ($error): ?><div class="alert error"><?= h($error) ?></div><?php endif; ?>
<form method="post" action="waiter.php" autocomplete="off">
<input type="hidden" name="csrf" value="<?= h($_SESSION['waiter_csrf']) ?>"><input type="hidden" name="action" value="add">
<label for="waiter-name">Waiter Name</label><input id="waiter-name" type="text" name="name" maxlength="120" placeholder="e.g. Rahul Patel" value="<?= h($_POST['name'] ?? '') ?>" required>
<label for="waiter-email">Waiter Email</label><input id="waiter-email" type="email" name="email" maxlength="190" placeholder="waiter@example.com" value="<?= h($_POST['email'] ?? '') ?>" required>
<label for="waiter-password">Password</label><div class="password-field"><input id="waiter-password" type="password" name="password" minlength="8" maxlength="72" placeholder="Minimum 8 characters" autocomplete="new-password" required><button type="button" class="password-toggle" onclick="togglePassword('waiter-password',this)" aria-label="Show password"><i class="fa-solid fa-eye"></i></button></div>
<label for="waiter-confirm">Confirm Password</label><div class="password-field"><input id="waiter-confirm" type="password" name="confirm_password" minlength="8" maxlength="72" placeholder="Enter password again" autocomplete="new-password" required><button type="button" class="password-toggle" onclick="togglePassword('waiter-confirm',this)" aria-label="Show password"><i class="fa-solid fa-eye"></i></button></div>
<div class="popup-actions"><a href="waiter.php" class="cancel-btn">Cancel</a><button type="submit" class="save-btn"><i class="fa-solid fa-user-plus"></i> Create & Email Login</button></div>
</form></div></div>
<?php endif; ?>
<script>
function togglePassword(id,button){const input=document.getElementById(id);const show=input.type==='password';input.type=show?'text':'password';button.setAttribute('aria-label',show?'Hide password':'Show password');button.querySelector('i').className=show?'fa-solid fa-eye-slash':'fa-solid fa-eye';}
window.addEventListener('pageshow',function(event){if(event.persisted)window.location.reload();});
</script>
</body></html>
