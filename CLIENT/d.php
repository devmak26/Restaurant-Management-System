<?php
session_start();
include("connection.php");

// ---------------------------------------------------
// CHECK USER LOGIN
// ---------------------------------------------------
if (!isset($_SESSION['userdata']) || empty($_SESSION['userdata'])) {
    header("Location: registration.php");
    exit();
}

// USER DATA
$userdata = $_SESSION['userdata'];
$email = $userdata['email'];   // email exists for sure

$message = "";


// ---------------------------------------------------
// UPDATE PROFILE
// ---------------------------------------------------
if (isset($_POST['save'])) {

    $phone  = trim($_POST['phoneno']);
    $gender = trim($_POST['gender']);

    if ($phone == "" || $gender == "") {
        $message = "<p class='error'>All fields are required.</p>";
    } else {
        $stmt = mysqli_prepare($con, "UPDATE registration SET phoneno=?, gender=? WHERE email=?");
        mysqli_stmt_bind_param($stmt, "sss", $phone, $gender, $email);

        if (mysqli_stmt_execute($stmt)) {
            // Update session
            $userdata['phoneno'] = $phone;
            $userdata['gender']  = $gender;
            $_SESSION['userdata'] = $userdata;

            $message = "<p class='success'>Profile updated successfully!</p>";
        } else {
            $message = "<p class='error'>Something went wrong.</p>";
        }
    }
}


// ---------------------------------------------------
// FETCH LATEST BOOKING
// ---------------------------------------------------
$booking = null;

$stmt2 = mysqli_prepare($con, "SELECT id, name, phone, bdate, btime, guests, status 
                               FROM booking 
                               WHERE email=? 
                               ORDER BY id DESC LIMIT 1");

mysqli_stmt_bind_param($stmt2, "s", $email);
mysqli_stmt_execute($stmt2);
$res = mysqli_stmt_get_result($stmt2);

if ($res && mysqli_num_rows($res) > 0) {
    $booking = mysqli_fetch_assoc($res);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>User & Booking Details</title>

<style>
body {
    margin:0;
    padding:0;
    background: rgb(255,219,185);
    font-family: Arial;
}

.wrapper {
    width: 90%;
    margin: 30px auto;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
}

/* CARD */
.card {
    background: #fff;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.2);
}

h2 { margin-top:0; }

/* Inputs */
input, select {
    width: 100%;
    padding: 10px;
    border:1px solid #ccc;
    border-radius:6px;
    margin-bottom:15px;
}

/* Buttons */
.btn {
    width:100%;
    padding:12px;
    background:#e67e22;
    color:white;
    border:none;
    border-radius:8px;
    font-size:16px;
    cursor:pointer;
    margin-bottom:10px;
}

/* Alerts */
.success { background:green; padding:10px; color:white; border-radius:6px; }
.error { background:red; padding:10px; color:white; border-radius:6px; }

/* Booking details */
.detail-row {
    margin: 10px 0;
    padding: 10px;
    background:#f0f0f0;
    border-left:4px solid #e67e22;
    border-radius:6px;
}

.label {
    font-weight:bold;
    margin-right:10px;
}

.back-btn {
    display:block;
    margin-top:20px;
    padding:10px;
    text-align:center;
    background:#e67e22;
    color:white;
    border-radius:8px;
    text-decoration:none;
}

@media (max-width:768px){
    .wrapper { grid-template-columns: 1fr; }
}

</style>

</head>
<body>

<div class="wrapper">

    <!-- USER PROFILE -->
    <div class="card">
        <h2>User Profile</h2>

        <?php if ($message) echo $message; ?>

        <form method="post">
            <label>Email:</label>
            <input type="text" value="<?= $userdata['email'] ?>" readonly>

            <label>Phone Number:</label>
            <input type="text" name="phoneno" value="<?= $userdata['phoneno'] ?>">

            <label>Gender:</label>
            <select name="gender">
                <option value="Male" <?= ($userdata['gender']=="Male") ? "selected" : "" ?>>Male</option>
                <option value="Female" <?= ($userdata['gender']=="Female") ? "selected" : "" ?>>Female</option>
            </select>

            <button type="submit" name="save" class="btn">Save Profile</button>
        </form>

        <form method="get" action="changepass.php">
            <button class="btn">Change Password</button>
        </form>

        <form method="post" action="logout.php">
            <button class="btn">Logout</button>
        </form>
    </div>


    <!-- BOOKING DETAILS -->
    <div class="card">
        <h2>Your Booking Details</h2>

        <?php if ($booking): ?>
            <div class="detail-row"><span class="label">Name:</span> <?= $booking['name'] ?></div>
            <div class="detail-row"><span class="label">Phone:</span> <?= $booking['phone'] ?></div>
            <div class="detail-row"><span class="label">Date:</span> <?= $booking['bdate'] ?></div>
            <div class="detail-row"><span class="label">Time:</span> <?= $booking['btime'] ?></div>
            <div class="detail-row"><span class="label">Guests:</span> <?= $booking['guests'] ?></div>
            <div class="detail-row"><span class="label">Status:</span> <?= $booking['status'] ?></div>

            <a href="home.php" class="back-btn">Back to Home</a>

        <?php else: ?>
            <div class="detail-row" style="text-align:center;">
                You have not booked any table yet.
            </div>
            <a href="booktable.php" class="back-btn">Book a Table</a>
        <?php endif; ?>

    </div>

</div>

<script>
// Auto hide messages
setTimeout(() => {
    let msg = document.querySelector('.success, .error');
    if (msg) {
        msg.style.opacity = "0";
        msg.style.transition = "0.8s";
        setTimeout(() => msg.remove(), 900);
    }
}, 3000);
</script>

</body>
</html>
