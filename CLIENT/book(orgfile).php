<?php
include("connection.php");

if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error);
}

$today = date('Y-m-d'); // correct year format

$date   = $_POST['date'] ?? $_GET['date'] ?? '';
$time   = $_POST['time'] ?? $_GET['time'] ?? '';
$guests = $_POST['guests'] ?? $_GET['guests'] ?? '';
$table_selected = $_GET['table'] ?? '';

$hotelOpen  = "11:00";
$hotelClose = "23:00";

/* Correct Capacity Mapping */
function requiredCapacity($guests){
    if($guests <= 2) return 2;
    elseif($guests <= 4) return 4;
    elseif($guests <= 6) return 6;
    elseif($guests <= 8) return 8;
    elseif($guests <= 10) return 10;
    elseif($guests <= 12) return 12;
    elseif($guests <= 14) return 14;
    elseif($guests <= 16) return 16;
    elseif($guests <= 18) return 18;
    else return 20;
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Hotel Miramar - Table Booking</title>
<link rel="stylesheet" href="booking.css">
<link rel="stylesheet" href="h.css">
</head>
<body>
    <!-- HEADER BAR -->
            <?php
               include 'header.php'; 
            ?>

<div class="main-box">

<?php if($table_selected): ?>

    <?php
    $formatted_date = date("d-m-Y", strtotime($date));
    $formatted_time = date("h:i A", strtotime($time));
    ?>

    <h1>HOTEL MIRAMAR</h1>
    <p>Complete Your Reservation</p>

    <div class="booking-form">
        <form action="confirm.php" method="POST">
            <input type="hidden" name="table_id" value="<?php echo $table_selected; ?>">
            <input type="hidden" name="date" value="<?php echo $date; ?>">
            <input type="hidden" name="time" value="<?php echo $time; ?>">
            <input type="hidden" name="guests" value="<?php echo $guests; ?>">

            <p><strong>Date:</strong> <?php echo $formatted_date; ?></p>
            <p><strong>Time:</strong> <?php echo $formatted_time; ?></p>
            <p><strong>Guests:</strong> <?php echo $guests; ?></p>

            <input type="text" name="name" placeholder="Full Name" required>
            <input type="email" name="email" placeholder="Email Address" required>
            <input type="text" name="phone" placeholder="Mobile Number" required>

            <button type="button" id="payBtn">Pay ₹500 Advance</button>
        </form>
    </div>

<?php else: ?>

    <h1>HOTEL MIRAMAR</h1>
    <p>Luxury Dining Experience</p>

    <form method="POST">
        <div class="form-row">
            <input type="date" name="date"
                   min="<?php echo $today; ?>"
                   value="<?php echo $date; ?>" required>

            <input type="time" name="time"
                   value="<?php echo $time; ?>" required>

            <input type="number" name="guests"
                   min="1" 
                   placeholder="Guests"
                   value="<?php echo $guests; ?>" required>
        </div>

        <button type="submit">Check Availability</button>
    </form>

<?php
if($date && $time && $guests){

    if($guests > 20){
        echo "<div class='message'>
              Maximum capacity is 20 guests only.
              </div>";
    }
    elseif($guests < 1){
        echo "<div class='message'>
              Please enter valid number of guests.
              </div>";
    }
    else {

        $selectedTime = strtotime($time);
        $openTime     = strtotime($hotelOpen);
        $closeTime    = strtotime($hotelClose);

        if($selectedTime < $openTime || $selectedTime > $closeTime){
            echo "<div class='message'>
                  Hotel is open from 11:00 AM to 11:00 PM only.
                  </div>";
        }
        else {

            echo "<div class='tables-area'>";

            $capacity = requiredCapacity($guests);

            $tables = $con->query("
                SELECT * FROM tables_list
                WHERE capacity = $capacity
            ");

            if($tables->num_rows == 0){
                echo "<div class='message'>
                      No tables available for selected capacity.
                      </div>";
            }

            $selectedStart = strtotime($date." ".$time);
            $selectedEnd   = strtotime("+2 hours",$selectedStart);

            while($table = $tables->fetch_assoc()){

                $booked = false;

                $result = $con->query("
                    SELECT booking_time FROM booking
                    WHERE table_id={$table['id']}
                    AND booking_date='$date'
                ");

                while($row = $result->fetch_assoc()){
                    $existStart = strtotime($date." ".$row['booking_time']);
                    $existEnd   = strtotime("+2 hours",$existStart);

                    if($selectedStart < $existEnd &&
                       $selectedEnd > $existStart){
                        $booked = true;
                        break;
                    }
                }

                if($booked){
                    echo "<div class='table-circle booked'>
                          {$table['table_number']}
                          </div>";
                } else {
                    echo "<a href='booking.php?table={$table['id']}&date=$date&time=$time&guests=$guests'
                          class='table-circle available'>
                          {$table['table_number']}
                          </a>";
                }
            }

            echo "</div>";
        }
    }
}
?>

<?php endif; ?>

</div>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>

<script>
document.getElementById("payBtn").onclick = function(){

    var options = {
        "key": "rzp_test_SbP3yH0rqNRDo4", // MY RAZORPAY key

        "amount": 50000,
        "currency": "INR",
        "name": "DEV MAKWANA",
        "description": "Table Booking",

        "method": {
            "upi": true,
            "card": false,
            "netbanking": false,
            "wallet": false,
            "emi": false,
            "paylater": false
        },

        "config": {
            "display": {
                "blocks": {
                    "upi": {
                        "name": "Pay using UPI",
                        "instruments": [
                            {
                                "method": "upi"
                            }
                        ]
                    }
                },
                "sequence": ["block.upi"],
                "preferences": {
                    "show_default_blocks": false
                }
            }
        },

        "handler": function (response){

            var form = document.forms[0];

            var input = document.createElement("input");
            input.type = "hidden";
            input.name = "payment_id";
            input.value = response.razorpay_payment_id;

            form.appendChild(input);
            form.submit();
        }
    };

    var rzp = new Razorpay(options);
    rzp.open();
}
</script>
</body>
</html>