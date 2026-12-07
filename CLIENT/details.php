<?php
session_start();
include("connection.php");

// --------------------------------------------------
// CHECK USER LOGIN
// --------------------------------------------------
if (!isset($_SESSION['userdata'])) {
    header("Location: registration.php");
    exit();
}

// Logged in user email
$userdata = $_SESSION['userdata'];
$user_email = $userdata['email'];

// --------------------------------------------------
// CHECK IF BOOKING ID PROVIDED
// --------------------------------------------------
if (!isset($_GET['id'])) {
    die("<h2 style='text-align:center;color:red;'>Invalid Booking Request</h2>");
}

$id = $_GET['id'];

// --------------------------------------------------
// FETCH BOOKING AND VALIDATE OWNER
// --------------------------------------------------
$q = mysqli_query($con, "SELECT * FROM booking WHERE id='$id' AND email='$user_email'");

if (mysqli_num_rows($q) == 0) {
    echo "<h2 style='text-align:center;color:red;margin-top:50px;'>❌ Access Denied</h2>";
    echo "<p style='text-align:center;'>This booking does not belong to you or does not exist.</p>";
    exit();
}

$data = mysqli_fetch_assoc($q);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Booking Details | Hotel Miramar</title>

<style>
    body {
        margin: 0;
        padding: 0;
        font-family: Arial, sans-serif;
        background-color: rgb(255,219,185);
    }

    .container {
        width: 50%;
        margin: 60px auto;
        padding: 30px;
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        animation: fadeIn 0.6s ease-in-out;
    }

    h2 {
        text-align: center;
        color: #333;
        margin-bottom: 20px;
    }

    .detail-box {
        margin: 12px 0;
        font-size: 18px;
        padding: 12px;
        background: #f8f8f8;
        border-left: 4px solid #e67e22;
        border-radius: 6px;
    }

    .label {
        font-weight: bold;
        color: #444;
    }

    @keyframes fadeIn {
        from {opacity: 0; transform: translateY(20px);}
        to {opacity: 1; transform: translateY(0);}
    }

    .back-btn {
        display: block;
        width: 180px;
        margin: 25px auto 0;
        padding: 12px;
        text-align: center;
        background: #e67e22;
        color: white;
        border-radius: 8px;
        text-decoration: none;
        font-size: 17px;
    }
</style>

</head>
<body>

<div class="container">
    <h2>Your Table Booking Details</h2>

    <div class="detail-box"><span class="label">Name:</span> <?= $data['name'] ?></div>
    <div class="detail-box"><span class="label">Phone:</span> <?= $data['phone'] ?></div>
    <div class="detail-box"><span class="label">Date:</span> <?= $data['bdate'] ?></div>
    <div class="detail-box"><span class="label">Time:</span> <?= $data['btime'] ?></div>
    <div class="detail-box"><span class="label">Guests:</span> <?= $data['guests'] ?></div>
    <div class="detail-box"><span class="label">Status:</span> <?= $data['status'] ?></div>

    <a href="home.php" class="back-btn">Back to Home</a>
</div>

</body>
</html>
