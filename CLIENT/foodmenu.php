
<?php
include("connection.php");

// IMAGE PATH FUNCTION
function getFoodImagePath($image)
{
    $image = trim((string)$image);

    if (empty($image)) {
        return "../image/default.jpg";
    }

    if (
        strpos($image, 'image/') === 0 ||
        strpos($image, 'images/') === 0
    ) {
        return "../" . $image;
    }

    return "../image/" . $image;
}

// CATEGORY ORDER
$categories = [
    'Thali',
    'Salad',
    'Starter',
    'Fastfood',
    'Rice',
    'Juice',
    'Shake',
    'Desert'
];

$menu = [];

// FETCH FOOD ITEMS CATEGORY WISE
foreach ($categories as $cat) {

    $safeCategory = mysqli_real_escape_string($con, $cat);

    $query = "SELECT * FROM foodmenu
              WHERE category='$safeCategory'";

    $result = mysqli_query($con, $query);

    $items = [];

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $items[] = $row;
        }
    }

    if (!empty($items)) {
        $menu[$cat] = $items;
    }
}

$firstCategory = array_key_first($menu);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Food Menu | Hotel Miramar</title>

    <link rel="shortcut icon"
          href="../images/loho.jpg"
          type="image/x-icon">

    <link rel="stylesheet" href="css/all.min.css">

    <link rel="stylesheet" href="pagecss/foodmenu.css">
</head>

<body>

    <!-- HEADER -->
    <?php include("header.php"); ?>

    <!-- HERO SECTION -->
    <section class="menu-hero">

        <div class="hero-content">

            <span class="hero-label">
                WELCOME TO HOTEL MIRAMAR
            </span>

            <h1>
                Explore Our
                <span>Delicious Menu</span>
            </h1>

            <p>
                Discover delicious flavours, freshly prepared
                dishes and an unforgettable dining experience
                at Hotel Miramar.
            </p>

            <a href="#food-menu" class="hero-btn">
                Explore Our Menu
                <i class="fas fa-arrow-down"></i>
            </a>

        </div>

    </section>

    <!-- MENU INTRO -->
    <section class="menu-intro" id="food-menu">

        <span class="section-label">
            FRESH & DELICIOUS
        </span>

        <h2>
            Our Food <span>Menu</span>
        </h2>

        <p>
            Explore our carefully selected dishes,
            made with fresh ingredients and authentic flavours.
        </p>

        <div class="section-divider">
            <span></span>
            <i class="fas fa-utensils"></i>
            <span></span>
        </div>

    </section>

    <!-- MAIN MENU -->
    <main class="menu-container">

        <?php if (!empty($menu)) { ?>

            <!-- CATEGORY TABS -->
            <div class="menu-tabs">

                <?php foreach ($menu as $category => $items) { ?>

                    <button
                        type="button"
                        class="tab <?php
                            echo ($category === $firstCategory)
                                ? 'active'
                                : '';
                        ?>"
                        onclick="showSection(
                            '<?php echo htmlspecialchars(
                                $category,
                                ENT_QUOTES
                            ); ?>',
                            this
                        )">

                        <?php
                        echo htmlspecialchars($category);
                        ?>

                    </button>

                <?php } ?>

            </div>

            <!-- FOOD CATEGORIES -->
            <?php foreach ($menu as $category => $items) { ?>

                <section
                    id="<?php echo htmlspecialchars($category); ?>"
                    class="main_slide3 <?php
                        echo ($category === $firstCategory)
                            ? 'active'
                            : '';
                    ?>">

                    <div class="category-heading">

                        <div>

                            <h2>
                                <?php
                                echo htmlspecialchars($category);
                                ?>
                            </h2>

                        </div>

                        <div class="dish-count">
                            <?php echo count($items); ?> Dishes
                        </div>

                    </div>

                    <!-- FOOD CARDS -->
                    <div class="fav-food">

                        <?php foreach ($items as $item) { ?>

                            <div class="item">

                                <div class="food-img">

                                    <img
                                        src="<?php
                                            echo htmlspecialchars(
                                                getFoodImagePath(
                                                    $item['image']
                                                )
                                            );
                                        ?>"
                                        alt="<?php
                                            echo htmlspecialchars(
                                                $item['itemname']
                                            );
                                        ?>"
                                        loading="lazy"
                                        onerror="this.onerror=null;this.src='../image/default.jpg';">

                                </div>

                                <div class="food-info">

                                    <h3>
                                        <?php
                                        echo htmlspecialchars(
                                            $item['itemname']
                                        );
                                        ?>
                                    </h3>

                                    <div class="food-bottom">

                                        <p class="fav-price">
                                            ₹ <?php
                                                echo htmlspecialchars(
                                                    $item['price']
                                                );
                                            ?>
                                        </p>

                                        <span class="food-icon">
                                            <i class="fas fa-utensils"></i>
                                        </span>

                                    </div>

                                </div>

                            </div>

                        <?php } ?>

                    </div>

                </section>

            <?php } ?>

        <?php } else { ?>

            <div class="empty-menu">

                <i class="fas fa-utensils"></i>

                <h2>Menu Coming Soon</h2>

                <p>
                    Our delicious food menu will be available soon.
                </p>

            </div>

        <?php } ?>

    </main>

    <!-- BOOK TABLE SECTION -->
    <section class="booking-banner">

        <div class="booking-banner-content">

            <span>
                ENJOY YOUR DINING EXPERIENCE
            </span>

            <h2>
                Delicious Food Awaits You!
            </h2>

            <p>
                Reserve your table today and enjoy a wonderful
                dining experience with family and friends.
            </p>

            <a href="booking.php" class="booking-btn">
                Book Your Table
                <i class="fas fa-arrow-right"></i>
            </a>

        </div>

    </section>

    <!-- FOOTER -->
    <?php include("footer.php"); ?>

    <!-- CATEGORY JAVASCRIPT -->
    <script>

        function showSection(category, clickedButton) {

            document.querySelectorAll('.main_slide3')
                .forEach(function(section) {

                    section.classList.remove('active');

                });

            const selectedSection =
                document.getElementById(category);

            if (selectedSection) {
                selectedSection.classList.add('active');
            }

            document.querySelectorAll('.menu-tabs .tab')
                .forEach(function(tab) {

                    tab.classList.remove('active');

                });

            clickedButton.classList.add('active');

        }

    </script>

</body>
</html>
