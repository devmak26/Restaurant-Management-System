<?php
if (session_status() === PHP_SESSION_NONE) session_start();
include('connection.php');

if (!isset($_SESSION['userdata']) || empty($_SESSION['userdata'])) {
    header('Location: login.php');
    exit();
}

$userdata = $_SESSION['userdata'];
$email = $userdata['email'] ?? '';
if ($email === '') { header('Location: login.php'); exit(); }
$message = '';

if (empty($_SESSION['profile_csrf'])) {
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['profile_csrf'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['save']) || isset($_POST['cancel_booking']))) {
    if (!hash_equals($csrf, (string)($_POST['csrf_token'] ?? ''))) {
        $message = '<div class="profile-alert error">Invalid request. Please refresh and try again.</div>';
    } elseif (isset($_POST['save'])) {
        $phone = trim((string)($_POST['phoneno'] ?? ''));
        $gender = trim((string)($_POST['gender'] ?? ''));
        if ($phone === '' || !in_array($gender, ['Male', 'Female'], true)) {
            $message = '<div class="profile-alert error">Please enter your phone number and select a gender.</div>';
        } elseif (!preg_match('/^[0-9+()\-\s]{7,20}$/', $phone)) {
            $message = '<div class="profile-alert error">Please enter a valid phone number.</div>';
        } else {
            $stmt = mysqli_prepare($con, 'UPDATE registration SET phoneno=?, gender=? WHERE email=?');
            mysqli_stmt_bind_param($stmt, 'sss', $phone, $gender, $email);
            if (mysqli_stmt_execute($stmt)) {
                $userdata['phoneno'] = $phone;
                $userdata['gender'] = $gender;
                $_SESSION['userdata'] = $userdata;
                $message = '<div class="profile-alert success">Profile updated successfully.</div>';
            } else {
                $message = '<div class="profile-alert error">Profile update failed.</div>';
            }
            mysqli_stmt_close($stmt);
        }
    } elseif (isset($_POST['cancel_booking'])) {
        $bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
        if (!$bookingId || $bookingId < 1) {
            $message = '<div class="profile-alert error">Invalid booking selected.</div>';
        } else {
            require_once __DIR__.'/booking_refunds.php';
            try { $result = cancelReservation($con, $bookingId, $email); $message = '<div class="profile-alert success">'.profileEscape($result).'</div>'; }
            catch (Throwable $e) { $message = '<div class="profile-alert error">'.profileEscape($e->getMessage()).'</div>'; }

        }
    }
}

require_once __DIR__.'/booking_refunds.php';
refreshCustomerRefunds($con,$email);
$booking = null;
$sql = "SELECT id, name, email, guests, bookingdate, bookingtime, advance_amount FROM booking WHERE email=? AND status='Booked' AND TIMESTAMP(bookingdate,bookingtime)>NOW() ORDER BY id DESC LIMIT 1";
$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, 's', $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if ($result && mysqli_num_rows($result) > 0) $booking = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

function profileEscape($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#fff8ef">
    <title>My Profile | Hotel Miramar</title>
    <link rel="shortcut icon" href="../images/loho.jpg" type="image/x-icon">
    <link rel="stylesheet" href="css/all.min.css">
    <link rel="stylesheet" href="h.css">
    <link rel="stylesheet" href="pagecss/user.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="miramar-profile">
        <section class="profile-hero">
            <div class="profile-hero-inner">
                <span class="profile-eyebrow">WELCOME BACK TO HOTEL MIRAMAR</span>
                <h1>Your Personal <em>Space</em></h1>
                <p>Manage your details and keep track of your dining reservations, all in one place.</p>
            </div>
        </section>

        <section class="profile-intro">
            <span class="profile-kicker">YOUR MIRAMAR ACCOUNT</span>
            <h2>My <em>Profile</em></h2>
            <p>Update your information and view your latest active reservation.</p>
            <div class="profile-divider"><span></span><i class="fas fa-user-circle" aria-hidden="true"></i><span></span></div>
        </section>

        <div class="profile-layout">
            <?php echo $message; ?>
            <section class="profile-panel" aria-labelledby="profile-heading">
                <div class="profile-panel-heading">
                    <div class="profile-panel-icon"><i class="fas fa-user-edit" aria-hidden="true"></i></div>
                    <div><span>ACCOUNT SETTINGS</span><h3 id="profile-heading">Personal Information</h3></div>
                </div>
                <form method="post" class="profile-form">
                    <input type="hidden" name="csrf_token" value="<?= profileEscape($csrf) ?>">
                    <div class="profile-field">
                        <label for="profile-email">Email Address</label>
                        <input id="profile-email" type="email" value="<?= profileEscape($userdata['email'] ?? '') ?>" readonly>
                    </div>
                    <div class="profile-field">
                        <label for="profile-phone">Phone Number</label>
                        <input id="profile-phone" type="tel" name="phoneno" maxlength="20" value="<?= profileEscape($userdata['phoneno'] ?? '') ?>" required>
                    </div>
                    <div class="profile-field">
                        <label for="profile-gender">Gender</label>
                        <select id="profile-gender" name="gender" required>
                            <option value="">Select Gender</option>
                            <option value="Male" <?= (($userdata['gender'] ?? '') === 'Male') ? 'selected' : '' ?>>Male</option>
                            <option value="Female" <?= (($userdata['gender'] ?? '') === 'Female') ? 'selected' : '' ?>>Female</option>
                        </select>
                    </div>
                    <button type="submit" name="save" class="profile-btn primary"><i class="fas fa-check-circle" aria-hidden="true"></i> Save Profile</button>
                </form>
                <div class="profile-account-actions">
                    <a class="profile-btn outline" href="changepass.php"><i class="fas fa-lock" aria-hidden="true"></i> Change Password</a>
                    <form action="logout.php" method="post">
                        <button type="submit" class="profile-btn subtle"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Logout</button>
                    </form>
                </div>
            </section>

            <section class="profile-panel" aria-labelledby="reservation-heading">
                <div class="profile-panel-heading">
                    <div class="profile-panel-icon"><i class="fas fa-calendar-check" aria-hidden="true"></i></div>
                    <div><span>YOUR DINING EXPERIENCE</span><h3 id="reservation-heading">Reservation Details</h3></div>
                </div>
                <?php if ($booking): ?>
                    <div class="profile-reservation-status"><i class="fas fa-circle-check" aria-hidden="true"></i> Confirmed Reservation</div>
                    <div class="profile-details">
                        <div><span>Reservation ID</span><strong><?= (int)$booking['id'] ?></strong></div><div><span>Guest Name</span><strong><?= profileEscape($booking['name']) ?></strong></div>
                        <div><span>Email Address</span><strong><?= profileEscape($booking['email']) ?></strong></div>
                        <div><span>Number of Guests</span><strong><?= profileEscape($booking['guests']) ?> Persons</strong></div>
                        <div><span>Booking Date</span><strong><?= profileEscape(date('d M Y', strtotime($booking['bookingdate']))) ?></strong></div>
                        <div><span>Booking Time</span><strong><?= profileEscape(date('h:i A', strtotime($booking['bookingtime']))) ?></strong></div>
                    </div>
                    <div class="profile-refund-estimate"><span>Estimated Refund  </span><strong>₹<?= number_format((float)$booking['advance_amount'] * refundPercent($booking) / 100, 2) ?></strong><small>  Calculated according to the cancellation policy at the time of cancellation.</small></div>
                    <form method="post" onsubmit="return confirm('Cancel this booking? Refund is calculated at the time of cancellation.');">
                        <input type="hidden" name="csrf_token" value="<?= profileEscape($csrf) ?>">
                        <input type="hidden" name="booking_id" value="<?= (int)$booking['id'] ?>">
                        <button type="submit" name="cancel_booking" class="profile-btn cancel"><i class="fas fa-times-circle" aria-hidden="true"></i> Cancel Booking</button>
                    </form>
                <?php else: ?>
                    <div class="profile-no-booking">
                        <i class="far fa-calendar-alt" aria-hidden="true"></i>
                        <h4>No Active Reservation</h4>
                        <p>You don't have an active table booking right now. We would love to welcome you soon!</p>
                        <a href="booking.php" class="profile-btn primary">Book a Table <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                    </div>
                <?php endif; ?>
<a href="home.php" class="profile-back"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to Home</a>
            </section>
        </div>

        <section class="profile-bottom-banner">
            <span>GOOD FOOD. GREAT MEMORIES.</span>
            <h2>We're Always Happy to See You</h2>
            <p>Thank you for being part of the Hotel Miramar family.</p>
        </section>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>
