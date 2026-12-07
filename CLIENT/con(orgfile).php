<?php
if(!isset($_POST['razorpay_payment_id'])){
    die("Payment Failed");
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

include("connection.php");

/* PAYMENT CHECK */
if(!isset($_POST['payment'])){
    die("Payment not completed");
}

$table_id = $_POST['table_id'];
$date     = $_POST['date'];
$time     = $_POST['time'];
$guests   = $_POST['guests'];
$name     = $_POST['name'];
$email    = $_POST['email'];
$phone    = $_POST['phone'];

/* -----------------------------
CHECK IF USER ALREADY BOOKED
----------------------------- */

$check = $con->prepare("
SELECT * FROM booking
WHERE email=? AND booking_date=?
");

$check->bind_param("ss",$email,$date);
$check->execute();
$resultCheck = $check->get_result();

if($resultCheck->num_rows > 0){

echo "<script>
alert('You are already booked a table for this date.');
window.location.href='booking.php';
</script>";

exit();
}


/* -----------------------------
INSERT BOOKING
----------------------------- */

$stmt = $con->prepare("
INSERT INTO booking
(table_id,name,email,phone,guests,booking_date,booking_time)
VALUES (?,?,?,?,?,?,?)
");

$stmt->bind_param("isssiss",$table_id,$name,$email,$phone,$guests,$date,$time);
$stmt->execute();


/* -----------------------------
GET TABLE NUMBER
----------------------------- */

$result = $con->query("SELECT table_number FROM tables_list WHERE id=$table_id");
$row = $result->fetch_assoc();
$table_no = $row['table_number'];


/* -----------------------------
SEND EMAIL
----------------------------- */

$mail = new PHPMailer(true);

$mail->isSMTP();
$mail->Host = 'smtp.gmail.com';
$mail->SMTPAuth = true;
$mail->Username = 'devmailsend26@gmail.com';
$mail->Password = 'hvoo xccc dikc uufj';
$mail->SMTPSecure = 'tls';
$mail->Port = 587;

$mail->setFrom('devmailsend26@gmail.com','Restaurant Booking');
$mail->addAddress($email,$name);

$mail->isHTML(true);
$mail->Subject = "Reservation Confirmation";

/* CANCEL LINK */
$cancel_link = "http://localhost/restaurant/cancel.php?email=$email&date=$date&time=$time";

$mail->Body = "
<!DOCTYPE html>
<html>
<body style='font-family:Arial;'>

<h2>Booking Confirmed</h2>

<p>Dear <b>$name</b>,</p>

<p>Your table has been successfully booked.</p>

<p><b>Table:</b> $table_no</p>
<p><b>Date:</b> $date</p>
<p><b>Time:</b> $time</p>
<p><b>Guests:</b> $guests</p>

<hr>

<h3>Important Notes:</h3>

<ul>
<li>₹500 advance will be adjusted in your final bill.</li>
<li>Cancel before 24 hours → 100% refund</li>
<li>Before 24 hours → 70% refund</li>
<li>Before 12 hours → 50% refund</li>
<li>Before 6 hours → 30% refund</li>
<li>Within 6 hours → No refund</li>
</ul>

<br>

<p>Thank you for choosing us ❤️</p>

</body>
</html>
";

$mail->send();


/* -----------------------------
SUCCESS MESSAGE
----------------------------- */

echo "<script>
alert('Payment Successful! Booking Confirmed.');
window.location.href='booking.php';
</script>";

?>