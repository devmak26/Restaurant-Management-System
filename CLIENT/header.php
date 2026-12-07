
<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!-- FONT AWESOME -->
<link rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<!-- HEADER CSS -->
<link rel="stylesheet" href="pagecss/header.css">

<header class="site-header">

    <div class="header-container">

        <!-- LOGO -->
        <a href="home.php" class="hotel-logo">
            <div class="logo-circle">M</div>

            <span class="logo-text">
                HOTEL<br>
                MIRAMAR
            </span>
        </a>

        <!-- MOBILE MENU BUTTON -->
        <button class="mobile-menu-btn"
                id="menuToggle"
                type="button"
                aria-label="Open navigation menu"
                aria-expanded="false">

            <i class="fa-solid fa-bars" id="menuIcon"></i>
            <i class="fa-solid fa-xmark" id="closeIcon"></i>

        </button>

        <!-- NAVIGATION -->
        <nav class="main-navigation" id="mainNavigation">

            <ul>

                <li>
                    <a href="home.php"
                       class="<?php echo ($currentPage == 'home.php') ? 'active' : ''; ?>">
                        Home
                    </a>
                </li>

                <li>
                    <a href="foodmenu.php"
                       class="<?php echo ($currentPage == 'foodmenu.php') ? 'active' : ''; ?>">
                        Food Menu
                    </a>
                </li>

                <li>
                    <a href="booking.php"
                       class="<?php echo ($currentPage == 'booking.php') ? 'active' : ''; ?>">
                        Book Table
                    </a>
                </li>

                <li>
                    <a href="gallery.php"
                       class="<?php echo ($currentPage == 'gallery.php') ? 'active' : ''; ?>">
                        Gallery
                    </a>
                </li>

                <li>
                    <a href="about.php"
                       class="<?php echo ($currentPage == 'about.php') ? 'active' : ''; ?>">
                        About Us
                    </a>
                </li>

                <li>
                    <a href="home.php#contact-section">
                        Contact Us
                    </a>
                </li>

            </ul>

        </nav>

        <!-- USER ACCOUNT -->
        <div class="header-account">

            <a href="user.php" aria-label="My Account">
                <i class="fa-solid fa-user"></i>
            </a>

        </div>

    </div>

</header>

<!-- MOBILE MENU JAVASCRIPT -->
<script>
document.addEventListener("DOMContentLoaded", function () {

    const menuToggle = document.getElementById("menuToggle");
    const navigation = document.getElementById("mainNavigation");
    const menuIcon = document.getElementById("menuIcon");
    const closeIcon = document.getElementById("closeIcon");

    if (!menuToggle || !navigation) {
        return;
    }

    menuToggle.addEventListener("click", function () {

        const isOpen = navigation.classList.toggle("show");

        menuIcon.style.display = isOpen ? "none" : "block";
        closeIcon.style.display = isOpen ? "block" : "none";

        menuToggle.setAttribute("aria-expanded", isOpen);

    });

    // Close menu after clicking any navigation link
    navigation.querySelectorAll("a").forEach(function (link) {

        link.addEventListener("click", function () {

            navigation.classList.remove("show");

            menuIcon.style.display = "block";
            closeIcon.style.display = "none";

            menuToggle.setAttribute("aria-expanded", "false");

        });

    });

    // Close menu when screen becomes desktop size
    window.addEventListener("resize", function () {

        if (window.innerWidth > 768) {

            navigation.classList.remove("show");

            menuIcon.style.display = "block";
            closeIcon.style.display = "none";

            menuToggle.setAttribute("aria-expanded", "false");

        }

    });

});
</script>





























