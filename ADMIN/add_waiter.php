<?php
include("connection.php");

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// ✅ FIXED PATH (same folder ke andar)
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

if(isset($_POST['add'])){

    $name  = $_POST['name'];
    $email = $_POST['email'];

    // AUTO PASSWORD
    $password = rand(100000,999999);

    // HASH PASSWORD
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    // INSERT
    mysqli_query($con, "INSERT INTO waiters(name,email,password) 
                         VALUES('$name','$email','$hashed')");

    // EMAIL SEND
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'devmailsend26@gmail.com';
        $mail->Password   = 'hvoo xccc dikc uufj'; // ⚠️ App password use karo
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        $mail->setFrom('devmailsend26@gmail.com', 'Restaurant Admin');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = 'Waiter Login Details';
        $mail->Body    = "
            Hello $name,<br><br>
            Your Waiter Login Details:<br>
            Email: $email <br>
            Password: $password <br><br>
            Login here: http://localhost/RMSYSTEM/waiter/login.php
        ";

        $mail->send();

        echo "<script>alert('Waiter Added & Email Sent');window.location='waiter.php';</script>";

    } catch (Exception $e) {
        echo "Email Error: {$mail->ErrorInfo}";
    }
}
?>