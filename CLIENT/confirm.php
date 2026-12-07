<?php
session_start();
date_default_timezone_set("Asia/Kolkata");

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once "connection.php";
require_once "razorpay_config.php";

require "PHPMailer/src/Exception.php";
require "PHPMailer/src/PHPMailer.php";
require "PHPMailer/src/SMTP.php";


/* STOP REQUEST */
function stopRequest($message)
{
    echo "<script>
        alert(" . json_encode($message) . ");
        window.location.href = 'booking.php';
    </script>";
    exit;
}


/* ONLY POST REQUEST */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    stopRequest("Invalid Request.");
}


/* PAYMENT DETAILS */
$payment_id = trim($_POST['razorpay_payment_id'] ?? '');
$order_id = trim($_POST['razorpay_order_id'] ?? '');
$signature = trim($_POST['razorpay_signature'] ?? '');

if ($payment_id === '' || $order_id === '' || $signature === '') {
    stopRequest("Payment verification details missing.");
}


/* VERIFY SESSION ORDER */
$sessionOrder = $_SESSION['razorpay_order_id'] ?? '';

if (
    $sessionOrder === '' ||
    !hash_equals($sessionOrder, $order_id)
) {
    stopRequest("Invalid or expired payment order.");
}


/* BOOKING DETAILS */
$table_id = (int)($_POST['table_id'] ?? 0);

$date = trim($_POST['date'] ?? '');
$time = trim($_POST['time'] ?? '');

$guests = (int)($_POST['guests'] ?? 0);

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
if (empty($_SESSION['userdata']['email']) || strcasecmp($email, $_SESSION['userdata']['email']) !== 0 || empty($_POST['accept_policy'])) stopRequest("Sign in and accept the booking policy.");
$phone = trim($_POST['phone'] ?? '');


/* VERIFY SESSION BOOKING DETAILS */
if (
    (int)($_SESSION['booking_table_id'] ?? 0) !== $table_id ||
    ($_SESSION['booking_date'] ?? '') !== $date ||
    ($_SESSION['booking_time'] ?? '') !== $time ||
    (int)($_SESSION['booking_guests'] ?? 0) !== $guests
) {
    stopRequest("Booking details do not match. Please try again.");
}


/* VALIDATE BOOKING DETAILS */
if (
    $table_id <= 0 ||
    $guests < 1 ||
    $guests > 20 ||
    $name === '' ||
    strlen($name) > 100 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 100 ||
    !preg_match('/^[0-9]{10}$/', $phone) ||
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ||
    !preg_match('/^\d{2}:\d{2}$/', $time)
) {
    stopRequest("Invalid Booking Details.");
}


/* VALIDATE DATE */
$dateObject = DateTime::createFromFormat('!Y-m-d', $date);

if (
    !$dateObject ||
    $dateObject->format('Y-m-d') !== $date ||
    $date < date('Y-m-d')
) {
    stopRequest("Please select a valid booking date.");
}


/* VALIDATE TIME: 10 AM TO 10 PM */
$timeObject = DateTime::createFromFormat('!H:i', $time);

if (
    !$timeObject ||
    $timeObject->format('H:i') !== $time
) {
    stopRequest("Invalid booking time.");
}

$hour = (int)$timeObject->format('H');
$minute = (int)$timeObject->format('i');

if (
    $hour < 10 ||
    $hour > 22 ||
    ($hour === 22 && $minute !== 0) ||
    !in_array($minute, [0, 30], true)
) {
    stopRequest("Booking time must be between 10 AM and 10 PM.");
}


/* BOOKING DURATION: 90 MINUTES */
$bookingStart = strtotime($date . " " . $time);
$bookingEnd = $bookingStart + (90 * 60);
if ($bookingStart <= time()) stopRequest("Invalid reservation window.");


/* 1. VERIFY RAZORPAY SIGNATURE */
$expectedSignature = hash_hmac(
    'sha256',
    $order_id . '|' . $payment_id,
    RAZORPAY_KEY_SECRET
);

if (!hash_equals($expectedSignature, $signature)) {
    stopRequest("Payment signature verification failed.");
}


/* 2. VERIFY PAYMENT DIRECTLY WITH RAZORPAY */
if (!function_exists('curl_init')) {
    stopRequest("PHP cURL extension is not enabled.");
}

$ch = curl_init(
    "https://api.razorpay.com/v1/payments/" .
    urlencode($payment_id)
);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_USERPWD => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
    CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 30
]);

$response = curl_exec($ch);
$curlError = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

if ($response === false || $httpCode !== 200) {
    error_log("Razorpay verification error: " . $curlError);
    stopRequest("Unable to verify payment. Please contact the hotel.");
}

$payment = json_decode($response, true);

if (
    !is_array($payment) ||
    ($payment['id'] ?? '') !== $payment_id ||
    ($payment['order_id'] ?? '') !== $order_id ||
    (int)($payment['amount'] ?? 0) !== 50000 ||
    ($payment['currency'] ?? '') !== 'INR' ||
    ($payment['status'] ?? '') !== 'captured'
) {
    stopRequest("Payment is not successfully captured. Booking not confirmed.");
}


/* 3. SAVE BOOKING IN DATABASE */
if ($con->connect_error) {
    stopRequest("Database Connection Failed.");
}

$table_no = '';

try {

    $con->begin_transaction();


    /* LOCK SELECTED TABLE */
    $tableStmt = $con->prepare("
        SELECT table_number, capacity
        FROM tables_list
        WHERE id = ?
        FOR UPDATE
    ");

    if (!$tableStmt) {
        throw new Exception("Unable to check selected table.");
    }

    $tableStmt->bind_param("i", $table_id);
    $tableStmt->execute();

    $tableResult = $tableStmt->get_result();

    if ($tableResult->num_rows === 0) {
        throw new Exception("Selected table does not exist.");
    }

    $tableRow = $tableResult->fetch_assoc();

    $table_no = $tableRow['table_number'];

    $tableStmt->close();


    /* CHECK TABLE CAPACITY */
    if ($guests > (int)$tableRow['capacity']) {
        throw new Exception("Selected table capacity is insufficient.");
    }


    /* CHECK EXISTING ACTIVE BOOKINGS */
    $check = $con->prepare("
        SELECT bookingtime
        FROM booking
        WHERE table_id = ?
        AND bookingdate = ?
        AND status = 'Booked'
        FOR UPDATE
    ");

    if (!$check) {
        throw new Exception("Unable to check existing bookings.");
    }

    $check->bind_param("is", $table_id, $date);
    $check->execute();

    $existingBookings = $check->get_result();

    while ($row = $existingBookings->fetch_assoc()) {

        $existingStart = strtotime(
            $date . " " . $row['bookingtime']
        );

        $existingEnd = $existingStart + (90 * 60);

        /* 90 MINUTE OVERLAP CHECK */
        if (
            $bookingStart < $existingEnd &&
            $bookingEnd > $existingStart
        ) {
            throw new Exception(
                "Sorry! This table has already been booked for this time."
            );
        }
    }

    $check->close();


    /* INSERT CONFIRMED BOOKING */
    $stmt = $con->prepare("
        INSERT INTO booking
        (
            table_id,
            name,
            email,
            phone,
            guests,
            bookingdate,
            bookingtime,
            status, message, advance_amount, razorpay_payment_id, razorpay_order_id, advance_paid_at
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, 'Booked', '', 500, ?, ?, NOW())
    ");

    if (!$stmt) {
        throw new Exception("Unable to prepare booking.");
    }

    $stmt->bind_param(
        "isssissss",
        $table_id,
        $name,
        $email,
        $phone,
        $guests,
        $date,
        $time, $payment_id, $order_id
    );

    $stmt->execute();
    $reservationId = $con->insert_id;
    $stmt->close();


    /* COMMIT DATABASE */
    $con->commit();


    /* CLEAR SESSION AFTER SUCCESS */
    unset(
        $_SESSION['razorpay_order_id'],
        $_SESSION['booking_order_id'],
        $_SESSION['booking_table_id'],
        $_SESSION['booking_date'],
        $_SESSION['booking_time'],
        $_SESSION['booking_guests']
    );

} catch (Throwable $e) {

    try {
        $con->rollback();
    } catch (Throwable $rollbackError) {
        error_log("Booking rollback error: " . $rollbackError->getMessage());
    }

    error_log("Booking save error: " . $e->getMessage());

    stopRequest($e->getMessage());
}


/* 4. SEND CONFIRMATION EMAIL */
$mailSent = false;

try {

    $mail = new PHPMailer(true);

    $mail->isSMTP();

    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;

    $mail->Username = 'devmailsend26@gmail.com';

    // Enter your NEW App Password here without spaces.
    $mail->Password = getenv('MIRAMAR_SMTP_PASSWORD') ?: 'dngy gfcl zbes lfoh';

    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    $mail->CharSet = 'UTF-8';

    $mail->setFrom(
        'devmailsend26@gmail.com',
        'Hotel Miramar'
    );

    $mail->addAddress($email, $name);


    /* SAFE HTML VALUES */
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

    $safeTable = htmlspecialchars($table_no, ENT_QUOTES, 'UTF-8');

    $safeDate = htmlspecialchars(
        date('d-m-Y', strtotime($date)),
        ENT_QUOTES,
        'UTF-8'
    );

    $safeTime = htmlspecialchars(
        date('h:i A', strtotime($time)),
        ENT_QUOTES,
        'UTF-8'
    );

    $safePaymentId = htmlspecialchars(
        $payment_id,
        ENT_QUOTES,
        'UTF-8'
    );

    $endTime = date('h:i A', $bookingEnd);

    $currentYear = date('Y');


    /* EMAIL SUBJECT */
    $mail->Subject = "Hotel Miramar - Reservation Confirmation";

    $mail->isHTML(true);


    /* EMAIL HTML DESIGN */
    $mail->Body = <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
</head>

<body style="margin:0;padding:25px 10px;background:#f2f2f2;font-family:Arial,sans-serif;">

<table width="100%" cellpadding="0" cellspacing="0" border="0">
<tr>
<td align="center">

<table width="600" cellpadding="0" cellspacing="0" border="0"
style="max-width:600px;background:#ffffff;border-radius:10px;overflow:hidden;">

    <!-- HEADER -->
    <tr>
        <td align="center"
        style="background:#171717;padding:35px 20px;color:#ffffff;">

            <p style="margin:0 0 12px;color:#e7c77b;font-size:12px;
            letter-spacing:2px;font-weight:bold;">
                TABLE RESERVED
            </p>

            <h1 style="margin:0;color:#e7c77b;font-size:30px;
            letter-spacing:2px;">
                HOTEL MIRAMAR
            </h1>

            <div style="width:80px;height:2px;background:#9a7940;
            margin:22px auto;"></div>

            <h2 style="margin:0;color:#ffffff;font-size:25px;">
                Your Table is Confirmed!
            </h2>

            <p style="margin:12px 0 0;color:#dddddd;font-size:14px;">
                We are delighted to welcome you.
            </p>

        </td>
    </tr>

    <!-- CONTENT -->
    <tr>
        <td style="padding:30px 25px;color:#333333;">

            <p style="font-size:16px;">
                Dear <b>{$safeName}</b>,
            </p>

            <p style="font-size:14px;line-height:24px;color:#666666;">
                Your reservation has been successfully confirmed.
                Here are your booking details.
            </p>

            <!-- BOOKING DETAILS -->
            <table width="100%" cellpadding="12" cellspacing="0"
            style="background:#f7f0e2;border-radius:8px;border-collapse:separate;">

                <tr>
                    <td colspan="2" align="center">
                        <p style="margin:5px 0;color:#987333;
                        font-size:12px;font-weight:bold;letter-spacing:1px;">
                            YOUR RESERVATION DETAILS
                        </p>

                        <h2 style="margin:8px 0;color:#332719;font-size:27px;">
                            {$safeTable}
                        </h2>
                    </td>
                </tr>

                <tr>
                    <td colspan="2" style="padding:0 12px;">
                        <div style="border-top:1px solid #d9c7a5;"></div>
                    </td>
                </tr>

                <tr>
                    <td style="color:#777777;font-size:14px;">Date</td>
                    <td align="right" style="font-weight:bold;font-size:14px;">
                        {$safeDate}
                    </td>
                </tr>

                <tr>
                    <td style="color:#777777;font-size:14px;">Start Time</td>
                    <td align="right" style="font-weight:bold;font-size:14px;">
                        {$safeTime}
                    </td>
                </tr>

                <tr>
                    <td style="color:#777777;font-size:14px;">End Time</td>
                    <td align="right" style="font-weight:bold;font-size:14px;">
                        {$endTime}
                    </td>
                </tr>

                <tr>
                    <td style="color:#777777;font-size:14px;">Duration</td>
                    <td align="right" style="font-weight:bold;font-size:14px;">
                        1 Hour 30 Minutes
                    </td>
                </tr>

                <tr>
                    <td style="color:#777777;font-size:14px;">Guests</td>
                    <td align="right" style="font-weight:bold;font-size:14px;">
                        {$guests} Persons
                    </td>
                </tr>

            </table>

            <!-- PAYMENT DETAILS -->
            <table width="100%" cellpadding="15" cellspacing="0"
            style="margin-top:20px;border:1px solid #d9c7a5;border-radius:8px;">

                <tr>
                    <td style="font-size:15px;font-weight:bold;">
                        Advance Paid
                    </td>

                    <td align="right" style="font-size:23px;
                    font-weight:bold;color:#987333;">
                        ₹500
                    </td>
                </tr>

                <tr>
                    <td colspan="2" style="font-size:12px;color:#777777;">
                        Payment ID: {$safePaymentId}
                    </td>
                </tr>

                <tr>
                    <td colspan="2">
                        <span style="background:#e2f5e9;color:#168344;
                        padding:7px 12px;border-radius:20px;
                        font-size:12px;font-weight:bold;">
                            PAYMENT SUCCESSFUL
                        </span>
                    </td>
                </tr>

            </table>

            <!-- IMPORTANT NOTES -->
            <h3 style="color:#987333;margin-top:28px;">Booking &amp; Refund Policy</h3>
            <p style="font-size:14px;line-height:23px;color:#555555;">Reservation ID: <b>{$reservationId}</b>. Please arrive on time. Your ₹500 advance will be adjusted against your final food bill. Any unused advance is non-refundable.</p>
            <table width="100%" cellpadding="10" cellspacing="0" style="border:1px solid #d9c7a5;border-collapse:collapse;font-size:13px;">
            <tr style="background:#171717;color:#e7c77b;"><th align="left">Cancellation before reservation</th><th align="right">Refund</th></tr>
            <tr><td style="border-bottom:1px solid #eadfca;background:#faf6ed;">24 hours or more</td><td align="right" style="border-bottom:1px solid #eadfca;color:#75551f;font-weight:bold;">100% (₹500)</td></tr>
            <tr><td style="border-bottom:1px solid #eadfca;background:#faf6ed;">18 to under 24 hours</td><td align="right" style="border-bottom:1px solid #eadfca;color:#75551f;font-weight:bold;">70% (₹350)</td></tr>
            <tr><td style="border-bottom:1px solid #eadfca;background:#faf6ed;">12 to under 18 hours</td><td align="right" style="border-bottom:1px solid #eadfca;color:#75551f;font-weight:bold;">50% (₹250)</td></tr>
            <tr><td style="border-bottom:1px solid #eadfca;background:#faf6ed;">6 to under 12 hours</td><td align="right" style="border-bottom:1px solid #eadfca;color:#75551f;font-weight:bold;">30% (₹150)</td></tr>
            <tr><td style="border-bottom:1px solid #eadfca;background:#faf6ed;">Under 6 hours / No show</td><td align="right" style="border-bottom:1px solid #eadfca;color:#75551f;font-weight:bold;">0% (₹0)</td></tr>
            </table>
            <p style="font-size:13px;line-height:21px;color:#666666;">Refunds are credited to the original payment method. To cancel, visit My Profile on the Hotel Miramar website before your reservation starts.</p>

            <p style="font-size:14px;line-height:24px;color:#444444;">
                We look forward to making your dining experience special!
            </p>

        </td>
    </tr>

    <!-- FOOTER -->
    <tr>
        <td align="center"
        style="background:#171717;padding:25px 15px;">

            <h2 style="margin:0;color:#e7c77b;
            font-size:22px;letter-spacing:2px;">
                HOTEL MIRAMAR
            </h2>

            <p style="margin:12px 0;color:#dddddd;font-size:13px;">
                Thank you for choosing us.
            </p>

            <div style="border-top:1px solid #555555;margin:15px 0;"></div>

            <p style="margin:0;color:#aaaaaa;font-size:11px;">
                © {$currentYear} Hotel Miramar. All rights reserved.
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


    /* PLAIN TEXT EMAIL */
    $mail->AltBody =
        "Dear {$name}, your Hotel Miramar table reservation is confirmed. " .
        "Table: {$table_no}, Date: {$date}, Time: {$time}, " .
        "End Time: {$endTime}, Guests: {$guests}, Advance: Rs.500. " .
        "Reservation ID: {$reservationId}. Advance adjusted against food bill; unused advance non-refundable. " .
        "Cancellation before reservation: 24h or more 100% (Rs.500); 18 to under 24h 70% (Rs.350); 12 to under 18h 50% (Rs.250); 6 to under 12h 30% (Rs.150); under 6h or no show 0%. Refunds to original payment method.";


    $mail->send();

    $mailSent = true;

} catch (Throwable $e) {

    error_log("Booking email error: " . $e->getMessage());
}


/* 5. SUCCESS MESSAGE */
if ($mailSent) {

    $message =
        "Payment Successful! Booking Confirmed. Confirmation email sent.";

} else {

    $message =
        "Booking saved successfully, but confirmation email could not be sent.";
}


echo "<script>
    alert(" . json_encode($message) . ");
    window.location.href = 'booking.php';
</script>";

exit;

?>
