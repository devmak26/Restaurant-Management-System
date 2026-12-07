<?php
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");
?>

<?php
session_start();
if (empty($_SESSION['admin'])) {
    header('Location: adminlogin.php');
    exit;
}
require_once __DIR__ . '/connection.php';
mysqli_set_charset($con, 'utf8mb4');

function escapeHtml($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$error = '';
$messages = null;
try {
    $stmt = $con->prepare('SELECT id, name, email, message FROM message ORDER BY id DESC');
    $stmt->execute();
    $messages = $stmt->get_result();
} catch (Throwable $exception) {
    error_log('Messages page database error: ' . $exception->getMessage());
    $error = 'Unable to load messages. Please check the database connection and table columns.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages | Hotel Miramar Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="pagecss/contact.css">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main class="main-content">
    <div class="page-heading">
        <div>
            <span class="eyebrow">HOTEL MIRAMAR / CONTACT MANAGEMENT</span>
            <h1>Messages</h1>
            <p>View enquiries and messages submitted through your website.</p>
        </div>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert error" role="alert"><?= escapeHtml($error) ?></div>
    <?php endif; ?>

    <section class="table-card">
        <div class="table-head">
            <h2><i class="fa-solid fa-envelope-open-text" aria-hidden="true"></i> All Messages</h2>
            <span class="count"><?= $messages ? (int)$messages->num_rows : 0 ?> messages</span>
        </div>
        <div class="table-scroll">
            <table class="food-table">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Message</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($messages && $messages->num_rows > 0): ?>
                        <?php while ($row = $messages->fetch_assoc()): ?>
                            <tr>
                                <td class="item-title"><?= escapeHtml($row['name']) ?></td>
                                <td class="email-cell">
                                    <a href="mailto:<?= escapeHtml($row['email']) ?>"><?= escapeHtml($row['email']) ?></a>
                                </td>
                                <td class="message-cell"><?= escapeHtml($row['message']) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="empty-state">
                                <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                                <span><?= $error !== '' ? 'Messages are currently unavailable.' : 'No messages found.' ?></span>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
