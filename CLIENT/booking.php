<?php

session_start();
date_default_timezone_set("Asia/Kolkata");
if (empty($_SESSION["userdata"]["email"])) { header("Location: login.php"); exit; }

include("connection.php");

require_once("razorpay_config.php");

if ($con->connect_error) {

    die("Database Connection Failed: " . $con->connect_error);

}

$today = date('Y-m-d');

$date = $_POST['date'] ?? $_GET['date'] ?? '';

$time = $_POST['time'] ?? $_GET['time'] ?? '';

$guests = $_POST['guests'] ?? $_GET['guests'] ?? '';

$table_selected = $_GET['table'] ?? '';

$hotelOpen = "10:00";

$hotelClose = "22:00";

$bookingDuration = 90; // 1 hour 30 minutes

$razorpayOrderId = '';

$razorpayOrderError = '';

/* SHARED MANAGER RESERVATIONS TABLE (same schema as ADMIN/booking.php) */
$con->query("CREATE TABLE IF NOT EXISTS manager_table_reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_key VARCHAR(120) NOT NULL,
    booking_date DATE NOT NULL,
    booking_time TIME NOT NULL,
    duration_minutes INT NOT NULL DEFAULT 90,
    note VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_table_date (table_key, booking_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

/* REQUIRED TABLE CAPACITY */

function requiredCapacity($guests)

{

    if ($guests <= 2) return 2;

    elseif ($guests <= 4) return 4;

    elseif ($guests <= 6) return 6;

    elseif ($guests <= 8) return 8;

    elseif ($guests <= 10) return 10;

    elseif ($guests <= 12) return 12;

    elseif ($guests <= 14) return 14;

    elseif ($guests <= 16) return 16;

    elseif ($guests <= 18) return 18;

    else return 20;

}

/* CHECK TABLE BOOKING OVERLAP */

function isTableAvailable($con, $tableId, $date, $selectedStart)

{

    $selectedEnd = $selectedStart + (90 * 60);

    $stmt = $con->prepare("

        SELECT bookingtime

        FROM booking

        WHERE table_id = ?

        AND bookingdate = ?

        AND status = 'Booked'

    ");

    if (!$stmt) {

        return false;

    }

    $stmt->bind_param("is", $tableId, $date);

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $existingStart = strtotime(

            $date . " " . $row['bookingtime']

        );

        $existingEnd = $existingStart + (90 * 60);

        if (

            $selectedStart < $existingEnd &&

            $selectedEnd > $existingStart

        ) {

            $stmt->close();

            return false;

        }

    }

    $stmt->close();

    /* MANAGER RESERVATIONS: same table/date, overlapping 90-minute slots. */
    $managerStmt = $con->prepare("
        SELECT booking_time, duration_minutes
        FROM manager_table_reservations
        WHERE table_key = ? AND booking_date = ?
    ");
    if (!$managerStmt) {
        error_log('Manager reservation lookup failed: ' . $con->error);
        return false; // Fail closed: do not accidentally sell a reserved table.
    }
    $tableKey = (string)$tableId;
    $managerStmt->bind_param('ss', $tableKey, $date);
    $managerStmt->execute();
    $managerResult = $managerStmt->get_result();
    while ($hold = $managerResult->fetch_assoc()) {
        $holdStart = strtotime($date . ' ' . $hold['booking_time']);
        $holdEnd = $holdStart + ((int)$hold['duration_minutes'] * 60);
        if ($selectedStart < $holdEnd && $selectedEnd > $holdStart) {
            $managerStmt->close();
            return false;
        }
    }
    $managerStmt->close();

    return true;

}

/* VALIDATE SELECTED TIME */

function validBookingTime($time)

{

    $validTime = DateTime::createFromFormat('H:i', $time);

    if (

        !$validTime ||

        $validTime->format('H:i') !== $time

    ) {

        return false;

    }

    $hour = (int)$validTime->format('H');

    $minute = (int)$validTime->format('i');

    if ($hour < 10 || $hour > 22) {

        return false;

    }

    if ($minute !== 0 && $minute !== 30) {

        return false;

    }

    if ($hour === 22 && $minute > 0) {
        return false;
    }

    return true;

}

/* CREATE RAZORPAY ORDER AFTER TABLE SELECTION */

if (!empty($table_selected)) {

    unset(

        $_SESSION['razorpay_order_id'],

        $_SESSION['booking_order_id'],

        $_SESSION['booking_table_id'],

        $_SESSION['booking_date'],

        $_SESSION['booking_time'],

        $_SESSION['booking_guests']

    );

    $tableId = filter_var($table_selected, FILTER_VALIDATE_INT);

    $guestCount = filter_var($guests, FILTER_VALIDATE_INT);

    $validDate = DateTime::createFromFormat('Y-m-d', $date);

    if (

        !$tableId ||

        !$guestCount ||

        $guestCount < 1 ||

        $guestCount > 20 ||

        !$validDate ||

        $validDate->format('Y-m-d') !== $date ||

        !validBookingTime($time) ||

        $date < $today ||
        strtotime($date . ' ' . $time) <= time()

    ) {

        $razorpayOrderError = "Invalid booking details.";

    } else {

        $startTimestamp = strtotime($date . " " . $time);

        /* VERIFY TABLE */

        $verifyTable = $con->prepare("

            SELECT id, capacity

            FROM tables_list

            WHERE id = ?

        ");

        if (!$verifyTable) {

            $razorpayOrderError = "Unable to verify selected table.";

        } else {

            $verifyTable->bind_param("i", $tableId);

            $verifyTable->execute();

            $tableResult = $verifyTable->get_result();

            $tableData = $tableResult->fetch_assoc();

            $verifyTable->close();

            if (!$tableData) {

                $razorpayOrderError = "Selected table does not exist.";

            } elseif ($guestCount > (int)$tableData['capacity']) {

                $razorpayOrderError = "Selected table capacity is insufficient.";

            } elseif (

                !isTableAvailable(

                    $con,

                    $tableId,

                    $date,

                    $startTimestamp

                )

            ) {

                $razorpayOrderError =

                    "Sorry! This table is already booked for the selected time. Please select another table.";

            } elseif (!function_exists('curl_init')) {

                $razorpayOrderError =

                    "PHP cURL extension is not enabled.";

            } else {

                /* CREATE RAZORPAY ORDER */

                $orderData = [

                    'amount' => 50000,

                    'currency' => 'INR',

                    'receipt' => 'booking_' . bin2hex(random_bytes(8))

                ];

                $ch = curl_init(

                    'https://api.razorpay.com/v1/orders'

                );

                curl_setopt_array($ch, [

                    CURLOPT_RETURNTRANSFER => true,

                    CURLOPT_POST => true,

                    CURLOPT_USERPWD =>

                        RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,

                    CURLOPT_HTTPAUTH => CURLAUTH_BASIC,

                    CURLOPT_HTTPHEADER => [

                        'Content-Type: application/json'

                    ],

                    CURLOPT_POSTFIELDS => json_encode($orderData),

                    CURLOPT_CONNECTTIMEOUT => 10,

                    CURLOPT_TIMEOUT => 30

                ]);

                $response = curl_exec($ch);

                $httpCode = curl_getinfo(

                    $ch,

                    CURLINFO_HTTP_CODE

                );

                $curlError = curl_error($ch);

                curl_close($ch);

                $order = json_decode($response ?: '', true);

                if (

                    $response !== false &&

                    in_array($httpCode, [200, 201], true) &&

                    !empty($order['id'])

                ) {

                    $razorpayOrderId = $order['id'];

                    $_SESSION['razorpay_order_id'] = $razorpayOrderId;

                    $_SESSION['booking_order_id'] = $razorpayOrderId;

                    $_SESSION['booking_table_id'] = $tableId;

                    $_SESSION['booking_date'] = $date;

                    $_SESSION['booking_time'] = $time;

                    $_SESSION['booking_guests'] = $guestCount;

                } else {

                    $razorpayOrderError =

                        $order['error']['description']

                        ?? ($curlError ?: "Unable to create Razorpay order.");

                    error_log(

                        "Razorpay Order Error: " . $razorpayOrderError

                    );

                }

            }

        }

    }

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Hotel Miramar - Table Booking</title>

    <link rel="stylesheet" href="pagecss/booking.css">

    <link rel="stylesheet" href="css/all.min.css">

</head>

<body class="booking-page">

<?php include 'header.php'; ?>

<section class="booking-hero">
    <div class="booking-hero-inner">
        <span class="booking-eyebrow">HOTEL MIRAMAR · RESERVATIONS</span>
        <h1>Reserve Your <em>Perfect Table</em></h1>
        <p>Delicious food, warm hospitality and memorable moments. Your special dining experience starts here.</p>
        <a class="booking-hero-link" href="#booking-section">Book a Table <i class="fas fa-arrow-down"></i></a>
    </div>
</section>
<section class="booking-intro" id="booking-section">
    <span class="booking-kicker">A TABLE JUST FOR YOU</span>
    <h2>Make a <em>Reservation</em></h2>
    <p>Select your date, preferred time and number of guests to find your table.</p>
    <div class="booking-divider"><span></span><i class="fas fa-utensils"></i><span></span></div>
</section>

<main class="booking-layout"><div class="main-box">

<?php if (!empty($table_selected)): ?>

    <h1>HOTEL MIRAMAR</h1>

    <p>Complete Your Reservation</p>

    <?php if (!empty($razorpayOrderError)): ?>

        <div class="message">

            <?= htmlspecialchars($razorpayOrderError); ?>

        </div>

        <p>

            <a href="booking.php?<?= htmlspecialchars(http_build_query([

                'date' => $date,

                'time' => $time,

                'guests' => $guests

            ])); ?>">

                Go Back and Check Availability

            </a>

        </p>

    <?php else: ?>

        <?php

        $formatted_date = date("d-m-Y", strtotime($date));

        $formatted_time = date("h:i A", strtotime($time));

        ?>

        <div class="booking-form">

            <form action="confirm.php"

                  method="POST"

                  id="bookingDetailsForm">

                <input type="hidden"

                       name="table_id"

                       value="<?= htmlspecialchars($table_selected); ?>">

                <input type="hidden"

                       name="date"

                       value="<?= htmlspecialchars($date); ?>">

                <input type="hidden"

                       name="time"

                       value="<?= htmlspecialchars($time); ?>">

                <input type="hidden"

                       name="guests"

                       value="<?= htmlspecialchars($guests); ?>">

                <p>

                    <strong>Date:</strong>

                    <?= htmlspecialchars($formatted_date); ?>

                </p>

                <p>

                    <strong>Time:</strong>

                    <?= htmlspecialchars($formatted_time); ?>

                </p>

                <p>

                    <strong>Guests:</strong>

                    <?= htmlspecialchars($guests); ?>

                </p>

                <p>

                    <strong>Duration:</strong>

                    1 Hour 30 Minutes

                </p>

                <input type="text"

                       name="name"

                       placeholder="Full Name"

                       maxlength="100"

                       required>

                <input type="email"

                       name="email" value="<?= htmlspecialchars($_SESSION['userdata']['email'], ENT_QUOTES) ?>" readonly

                       placeholder="Email Address"

                       maxlength="150"

                       required>

                <input type="text"

                       name="phone"

                       placeholder="Mobile Number"

                       pattern="[0-9]{10}"

                       maxlength="10"

                       required>

                <?php if (!empty($razorpayOrderId)): ?>

                    <section class="refund-policy" aria-labelledby="refund-heading">
<div class="refund-heading"><i class="fas fa-shield-alt" aria-hidden="true"></i><div><h2 id="refund-heading">Booking &amp; Refund Policy</h2><p>Please review before confirming your reservation.</p></div></div>
<div class="advance-notice"><span>Reservation Advance</span><strong>₹500.00</strong><p>Adjusted against your final food bill. Any unused advance is non-refundable.</p></div>
<h3>Cancellation Refunds</h3><table class="refund-table"><thead><tr><th scope="col">Time before reservation</th><th scope="col">Refund</th><th scope="col">Amount</th></tr></thead><tbody><tr><td>24 hours or more</td><td>100%</td><td>₹500</td></tr><tr><td>18 to under 24 hours</td><td>70%</td><td>₹350</td></tr><tr><td>12 to under 18 hours</td><td>50%</td><td>₹250</td></tr><tr><td>6 to under 12 hours</td><td>30%</td><td>₹150</td></tr><tr><td>Under 6 hours / No show</td><td>0%</td><td>₹0</td></tr></tbody></table>
<p class="refund-note"><i class="fas fa-info-circle" aria-hidden="true"></i> Refunds are credited to the original payment method. Please cancel through My Profile before your reservation starts.</p></section>
<label class="policy-consent"><input type="checkbox" name="accept_policy" value="1" required><span>I accept the booking and refund policy.</span></label>
<button type="button" id="payBtn">

                        <i class="fas fa-lock" aria-hidden="true"></i> Pay ₹500 Advance

                    </button>

                <?php endif; ?>

            </form>

        </div>

    <?php endif; ?>

<?php else: ?>

    <h1>HOTEL MIRAMAR</h1>

    <p>Luxury Dining Experience</p>

    <form method="POST">

        <div class="form-row">

            <input type="date"

                   name="date"

                   min="<?= $today; ?>"

                   value="<?= htmlspecialchars($date); ?>"

                   required>

            <div class="time-selection">

                <label class="time-heading">Select Booking Time</label>

                <div class="time-slots">

                    <?php

                    for ($hour = 10; $hour <= 22; $hour++) {

                        foreach ([0, 30] as $minute) {
                            if ($hour === 22 && $minute !== 0) continue;

                            $optionTime = sprintf("%02d:%02d", $hour, $minute);

                            $displayTime = date("h:i A", strtotime($optionTime));

                            $checked = ($time === $optionTime) ? "checked" : "";

                    ?>

                        <label class="time-option">

                            <input

                                type="radio"

                                name="time"

                                value="<?= htmlspecialchars($optionTime); ?>"

                                <?= $checked; ?>

                                required

                            >

                            <span><?= htmlspecialchars($displayTime); ?></span>

                        </label>

                    <?php

                        }

                    }

                    ?>

                </div>

            </div>

            <input type="number"

                   name="guests"

                   min="1"

                   max="20"

                   placeholder="Guests"

                   value="<?= htmlspecialchars($guests); ?>"

                   required>

        </div>

        <button type="submit">

            Check Availability

        </button>

    </form>

<?php

/* CHECK AVAILABILITY */

if ($date && $time && $guests !== '') {

    $guestCount = filter_var($guests, FILTER_VALIDATE_INT);

    $validDate = DateTime::createFromFormat('Y-m-d', $date);

    if (!$guestCount || $guestCount < 1 || $guestCount > 20) {

        echo "<div class='message'>

                Please enter guests between 1 and 20.

              </div>";

    } elseif (

        !$validDate ||

        $validDate->format('Y-m-d') !== $date ||

        !validBookingTime($time)

    ) {

        echo "<div class='message'>

                Please select a valid start time between 10 AM and 10 PM.

              </div>";

    } elseif ($date < $today || strtotime($date . ' ' . $time) <= time()) {

        echo "<div class='message'>

                Please select a future booking date and time.

              </div>";

    } else {

        $selectedStart = strtotime($date . " " . $time);

        echo "<div class='tables-area'>";

        $capacity = requiredCapacity($guestCount);

        /* GET TABLES WITH REQUIRED OR HIGHER CAPACITY */

        $tableStmt = $con->prepare("

            SELECT id, table_number, capacity

            FROM tables_list

            WHERE capacity >= ?

            ORDER BY capacity ASC, id ASC

        ");

        $tableStmt->bind_param("i", $capacity);

        $tableStmt->execute();

        $tables = $tableStmt->get_result();

        $availableTables = [];

        $smallestAvailableCapacity = null;

        while ($table = $tables->fetch_assoc()) {

            $available = isTableAvailable(

                $con,

                (int)$table['id'],

                $date,

                $selectedStart

            );

            if ($available) {

                if ($smallestAvailableCapacity === null) {

                    $smallestAvailableCapacity =

                        (int)$table['capacity'];

                }

                /*

                   Show only the smallest capacity

                   that has available tables.

                */

                if (

                    (int)$table['capacity'] ===

                    $smallestAvailableCapacity

                ) {

                    $availableTables[] = $table;

                } elseif (

                    (int)$table['capacity'] >

                    $smallestAvailableCapacity

                ) {

                    break;

                }

            }

        }

        $tableStmt->close();

        if (empty($availableTables)) {

            echo "<div class='message'>

                    Sorry! No tables are available for this date and time.

                  </div>";

        } else {

            echo "<h2>Available Tables</h2>";

            echo "<p>

                    Capacity: " .

                    htmlspecialchars((string)$smallestAvailableCapacity) .

                    " Persons

                  </p>";

            foreach ($availableTables as $table) {

                $bookingUrl = "booking.php?" . http_build_query([

                    "table" => $table['id'],

                    "date" => $date,

                    "time" => $time,

                    "guests" => $guestCount

                ]);

                echo "<a href='" .

                    htmlspecialchars($bookingUrl, ENT_QUOTES) .

                    "' class='table-circle available'>";

                echo htmlspecialchars($table['table_number']);

                echo "</a>";

            }

        }

        echo "</div>";

    }

}

?>

<?php endif; ?>

</div></main>
<section class="booking-bottom-banner">
    <span>THE HOTEL MIRAMAR EXPERIENCE</span>
    <h2>Great Food. Wonderful Memories.</h2>
    <p>We look forward to welcoming you.</p>
</section>
<?php include("footer.php"); ?>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>

<script>

const payBtn = document.getElementById("payBtn");

if (payBtn) {

    payBtn.addEventListener("click", function () {

        const form = document.getElementById("bookingDetailsForm");

        if (!form.checkValidity()) {

            form.reportValidity();

            return;

        }

        const options = {

            key: <?= json_encode(RAZORPAY_KEY_ID); ?>,

            amount: 50000,

            currency: "INR",

            name: "HOTEL MIRAMAR",

            description: "Table Booking Advance",

            order_id: <?= json_encode($razorpayOrderId); ?>,

            config: {

                display: {

                    blocks: {

                        upi: {

                            name: "Pay using UPI",

                            instruments: [

                                {

                                    method: "upi",

                                    flows: ["qr"]

                                }

                            ]

                        }

                    },

                    sequence: ["block.upi"],

                    preferences: {

                        show_default_blocks: true

                    }

                }

            },

            handler: function (response) {

                const fields = [

                    [

                        "razorpay_payment_id",

                        response.razorpay_payment_id

                    ],

                    [

                        "razorpay_order_id",

                        response.razorpay_order_id

                    ],

                    [

                        "razorpay_signature",

                        response.razorpay_signature

                    ]

                ];

                fields.forEach(function (item) {

                    const input = document.createElement("input");

                    input.type = "hidden";

                    input.name = item[0];

                    input.value = item[1];

                    form.appendChild(input);

                });

                form.submit();

            },

            modal: {

                ondismiss: function () {

                    console.log("Payment window closed.");

                }

            },

            theme: {

                color: "#e87532"

            }

        };

        const rzp = new Razorpay(options);

        rzp.on("payment.failed", function (response) {

            alert(

                "Payment Failed: " +

                response.error.description

            );

        });

        rzp.open();

    });

}

</script>

</body>

</html>
