<?php
ini_set('session.cookie_lifetime', 0);
session_start();

// Login check
if (!isset($_SESSION['userdata'])) {
    header("Location: login.php");
    exit();
}

// Disable cache
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

include("connection.php");

// IMAGE PATH FUNCTION
function getImagePath($image)
{
    $image = trim((string)$image);

    if ($image === '') {
        return "../image/default.jpg";
    }

    if (strpos($image, 'image/') === 0 || strpos($image, 'images/') === 0) {
        return "../" . $image;
    }

    return "../image/" . $image;
}

// CONTACT MESSAGE
$messageStatus = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['submit'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && $message !== '') {
        $stmt = mysqli_prepare($con, "INSERT INTO message (name, email, message) VALUES (?, ?, ?)");

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sss", $name, $email, $message);

            if (mysqli_stmt_execute($stmt)) {
                $messageStatus = "Message sent successfully!";
            } else {
                $messageStatus = "Message could not be sent. Please try again.";
            }

            mysqli_stmt_close($stmt);
        } else {
            $messageStatus = "Message could not be sent. Please try again.";
        }
    } else {
        $messageStatus = "Please enter valid details in all fields.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotel Miramar | Home</title>

    <link rel="shortcut icon" href="../images/loho.jpg" type="image/x-icon">
    <link rel="stylesheet" href="css/all.min.css">
    <link rel="stylesheet" href="pagecss/home.css">
</head>

<body>

<?php include("header.php"); ?>

<main>

    <!-- HERO / MAIN SLIDE -->
    <section class="home" id="home">
        <?php
        $result = mysqli_query($con, "SELECT * FROM main_slide");

        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
        ?>
            <div class="main_slide">
                <div class="main_slide_content">
                    <span class="eyebrow">WELCOME TO HOTEL MIRAMAR</span>

                    <h1>
                        <?php echo htmlspecialchars($row['tital']); ?>
                        <span><?php echo htmlspecialchars($row['subtital']); ?></span>
                        in Your Healthy Life.
                    </h1>

                    <p><?php echo htmlspecialchars($row['subtext']); ?></p>

                    <div class="hero-actions">
                        <a href="foodmenu.php" class="red_btn">Explore Our Menu</a>
                        <a href="booking.php" class="outline_btn">Book a Table</a>
                    </div>
                </div>

                <div class="main_slide_image">
                    <img class="ho"
                         src="<?php echo htmlspecialchars(getImagePath($row['image'])); ?>"
                         alt="Hotel Miramar featured food">
                </div>
            </div>
        <?php
            }
        }
        ?>
    </section>

    <!-- FOOD ITEMS -->
    <section class="food-items-section">
        <div class="section-heading">
            <span class="eyebrow">TASTE THE DIFFERENCE</span>
            <h2>Discover Our <span>Delicious Food</span></h2>
            <p>Fresh ingredients, delightful flavours and memorable dining moments.</p>
        </div>

        <div class="food-items">
            <?php
            $query = "SELECT * FROM food_items";
            $result = mysqli_query($con, $query);

            if ($result && mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
            ?>
                <article class="item">
                    <div class="food-item-image">
                        <img src="<?php echo htmlspecialchars(getImagePath($row['image'])); ?>"
                             alt="<?php echo htmlspecialchars($row['name']); ?>">
                    </div>

                    <div class="food-item-content">
                        <h3><?php echo htmlspecialchars($row['name']); ?></h3>
                        <p><?php echo htmlspecialchars($row['description']); ?></p>
                        <a href="foodmenu.php" class="red_btn">See Menu <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </article>
            <?php
                }
            } else {
                echo '<p class="empty-message">Food items will be available soon.</p>';
            }
            ?>
        </div>
    </section>

    <!-- WHY CHOOSE US -->
    <section class="main_slide2">
        <div class="fooding">
            <img class="ho" src="../images/x0plan.png" alt="Fresh food at Hotel Miramar">
        </div>

        <div class="question">
            <div class="section-heading section-heading-left">
                <span class="eyebrow">WHY HOTEL MIRAMAR</span>
                <h2>Why People <span>Choose Us?</span></h2>
                <p>We make every visit special with great food and warm hospitality.</p>
            </div>

            <?php
            $query = "SELECT * FROM why_choose_us";
            $result = mysqli_query($con, $query);

            if ($result) {
                while ($row = mysqli_fetch_assoc($result)) {
            ?>
                <article class="q-ans">
                    <div class="why-image">
                        <img class="ho"
                             src="<?php echo htmlspecialchars(getImagePath($row['image'])); ?>"
                             alt="<?php echo htmlspecialchars($row['title']); ?>">
                    </div>

                    <div class="why-content">
                        <h4><?php echo htmlspecialchars($row['title']); ?></h4>
                        <p><?php echo htmlspecialchars($row['description']); ?></p>
                    </div>
                </article>
            <?php
                }
            }
            ?>
        </div>
    </section>

    <!-- POPULAR FOOD -->
    <section class="main_slide3">
        <div class="fav-head section-heading">
            <span class="eyebrow">CUSTOMER FAVOURITES</span>
            <h2>Our <span>Popular Food Items</span></h2>
            <p>
                Discover some of our most-loved dishes, prepared with fresh ingredients
                and served with care. Every plate brings colour, flavour and delight
                to your dining experience.
            </p>
        </div>

        <div class="fav-food">
            <?php
            $query = "SELECT * FROM popular_food";
            $result = mysqli_query($con, $query);

            if ($result && mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
            ?>
                <article class="item-1">
                    <div class="food-img">
                        <img class="ho"
                             src="<?php echo htmlspecialchars(getImagePath($row['image'])); ?>"
                             alt="<?php echo htmlspecialchars($row['name']); ?>">
                    </div>

                    <div class="food-info">
                        <h3><?php echo htmlspecialchars($row['name']); ?></h3>
                        <p><?php echo htmlspecialchars($row['description']); ?></p>
                        <p class="fav-price">₹ <?php echo htmlspecialchars($row['price']); ?></p>
                    </div>
                </article>
            <?php
                }
            } else {
                echo '<p class="empty-message">Popular dishes will be available soon.</p>';
            }
            ?>
        </div>
    </section>

    <!-- CONTACT MESSAGE FORM -->
    <section class="contact-section" id="contact-section">
        <div class="contact-intro">
            <span class="eyebrow">WE WOULD LOVE TO HEAR FROM YOU</span>
            <h2>Get In <span>Touch</span></h2>
            <p>Have a question or special request? Send us a message and our team will get back to you.</p>
        </div>

        <div class="contact-card">
            <div class="contact-card-info">
                <h3>Let's Talk</h3>
                <p>We are happy to help with your dining and reservation enquiries.</p>

                <div class="contact-detail">
                    <i class="fa-solid fa-location-dot"></i>
                    <span>Hotel Miramar, Daman, India</span>
                </div>

                <div class="contact-detail">
                    <i class="fa-solid fa-phone"></i>
                    <a href="tel:1234567890">1234567890</a>
                </div>

                <div class="contact-detail">
                    <i class="fa-solid fa-envelope"></i>
                    <a href="mailto:hotelmiramar.official@gmail.com">hotelmiramar.official@gmail.com</a>
                </div>
            </div>

            <div class="contact-form-wrap">
                <h3>Send Message</h3>

                <?php if ($messageStatus !== '') { ?>
                    <div class="form-status"><?php echo htmlspecialchars($messageStatus); ?></div>
                <?php } ?>

                <form method="post" class="contact-form">
                    <input type="text" name="name" placeholder="Your Name" required>
                    <input type="email" name="email" placeholder="Your Email" required>
                    <textarea name="message" placeholder="Write your message..." rows="5" required></textarea>
                    <button class="red_btn" type="submit" name="submit">Send Message <i class="fa-solid fa-paper-plane"></i></button>
                </form>
            </div>
        </div>
    </section>

</main>

<?php include("footer.php"); ?>

<script src="restaurants.js"></script>

<script>
    history.pushState(null, null, location.href);
    window.onpopstate = function () {
        history.go(1);
    };
</script>

</body>
</html>
