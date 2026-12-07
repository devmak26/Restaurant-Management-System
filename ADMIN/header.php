
<?php

// Get current page name
$currentPage = basename($_SERVER['SCRIPT_NAME']);

// Submenu pages
$homePages = [
    'dish.php',
    'peoplechoose.php',
    'popularfood.php'
];

$foodPages = [
    'thali.php',
    'salad.php',
    'starter.php',
    'fastfood.php',
    'rice.php',
    'juice.php',
    'shake.php',
    'desert.php'
];

$aboutPages = [
    'chef.php',
    'm&t.php'
];

// Check current active submenu
$homeOpen = in_array($currentPage, $homePages);
$foodOpen = in_array($currentPage, $foodPages);
$aboutOpen = in_array($currentPage, $aboutPages);

?>

<link rel="stylesheet" href="pagecss/header.css"/>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<aside class="sidebar">

    <h2 class="logo">HOTEL MIRAMAR</h2>

    <ul class="nav-links">

        <!-- Dashboard -->
        <li>
            <a href="dashboard.php"
               class="menu-item no-sub <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <!-- Home -->
        <li class="<?= $homeOpen ? 'open' : '' ?>">

            <div class="menu-item <?= $homeOpen ? 'parent-active' : '' ?>"
                 onclick="toggleSubmenu(this)">

                <i class="fa-solid fa-house"></i>
                <span>Home</span>
                <i class="fa-solid fa-chevron-right arrow"></i>

            </div>

            <ul class="submenu">

                <li>
                    <a href="dish.php"
                       class="<?= $currentPage === 'dish.php' ? 'active' : '' ?>">
                        Dish
                    </a>
                </li>

                <li>
                    <a href="peoplechoose.php"
                       class="<?= $currentPage === 'peoplechoose.php' ? 'active' : '' ?>">
                        People Choose
                    </a>
                </li>

                <li>
                    <a href="popularfood.php"
                       class="<?= $currentPage === 'popularfood.php' ? 'active' : '' ?>">
                        Popular Food
                    </a>
                </li>

            </ul>
        </li>

        <!-- Food Menu -->
        <li class="<?= $foodOpen ? 'open' : '' ?>">

            <div class="menu-item <?= $foodOpen ? 'parent-active' : '' ?>"
                 onclick="toggleSubmenu(this)">

                <i class="fa-solid fa-bars"></i>
                <span>Food Menu</span>
                <i class="fa-solid fa-chevron-right arrow"></i>

            </div>

            <ul class="submenu">

                <li>
                    <a href="thali.php"
                       class="<?= $currentPage === 'thali.php' ? 'active' : '' ?>">
                        Thali
                    </a>
                </li>

                <li>
                    <a href="salad.php"
                       class="<?= $currentPage === 'salad.php' ? 'active' : '' ?>">
                        Salad
                    </a>
                </li>

                <li>
                    <a href="starter.php"
                       class="<?= $currentPage === 'starter.php' ? 'active' : '' ?>">
                        Starter
                    </a>
                </li>

                <li>
                    <a href="fastfood.php"
                       class="<?= $currentPage === 'fastfood.php' ? 'active' : '' ?>">
                        Fastfood
                    </a>
                </li>

                <li>
                    <a href="rice.php"
                       class="<?= $currentPage === 'rice.php' ? 'active' : '' ?>">
                        Rice
                    </a>
                </li>

                <li>
                    <a href="juice.php"
                       class="<?= $currentPage === 'juice.php' ? 'active' : '' ?>">
                        Juice
                    </a>
                </li>

                <li>
                    <a href="shake.php"
                       class="<?= $currentPage === 'shake.php' ? 'active' : '' ?>">
                        Shake
                    </a>
                </li>

                <li>
                    <a href="desert.php"
                       class="<?= $currentPage === 'desert.php' ? 'active' : '' ?>">
                        Desert
                    </a>
                </li>

            </ul>
        </li>

        <!-- Bookings -->
        <li>
            <a href="booking.php"
               class="menu-item no-sub <?= $currentPage === 'booking.php' ? 'active' : '' ?>">

                <i class="fa-solid fa-bookmark"></i>
                <span>Bookings</span>

            </a>
        </li>

        <!-- Gallery -->
        <li>
            <a href="gallery.php"
               class="menu-item no-sub <?= $currentPage === 'gallery.php' ? 'active' : '' ?>">

                <i class="fa-solid fa-images"></i>
                <span>Gallery</span>

            </a>
        </li>

        <!-- About -->
        <li class="<?= $aboutOpen ? 'open' : '' ?>">

            <div class="menu-item <?= $aboutOpen ? 'parent-active' : '' ?>"
                 onclick="toggleSubmenu(this)">

                <i class="fa-solid fa-address-card"></i>
                <span>About</span>
                <i class="fa-solid fa-chevron-right arrow"></i>

            </div>

            <ul class="submenu">

                <li>
                    <a href="chef.php"
                       class="<?= $currentPage === 'chef.php' ? 'active' : '' ?>">
                        Chef
                    </a>
                </li>

                <li>
                    <a href="m&amp;t.php"
                       class="<?= $currentPage === 'm&t.php' ? 'active' : '' ?>">
                        Milestones &amp; Testimonials
                    </a>
                </li>

            </ul>
        </li>

        <!-- Contact Us -->
        <li>
            <a href="contact.php"
               class="menu-item no-sub <?= $currentPage === 'contact.php' ? 'active' : '' ?>">

                <i class="fa-solid fa-location-dot"></i>
                <span>Contact Us</span>

            </a>
        </li>

        <!-- Waiter -->
        <li>
            <a href="waiter.php"
               class="menu-item no-sub <?= $currentPage === 'waiter.php' ? 'active' : '' ?>">

                <i class="fa-solid fa-user-tie"></i>
                <span>Waiter</span>

            </a>
        </li>

        <!-- Orders -->
        <li>
            <a href="order.php"
               class="menu-item no-sub <?= $currentPage === 'order.php' ? 'active' : '' ?>">

                <i class="fa-solid fa-receipt"></i>
                <span>Orders</span>

            </a>
        </li>

        <!-- Income Report -->
        <li>
            <a href="income.php"
               class="menu-item no-sub <?= $currentPage === 'income.php' ? 'active' : '' ?>">

                <i class="fa-solid fa-chart-line"></i>
                <span>Income Report</span>

            </a>
        </li>

        <!-- Logout -->
        <li>
            <a href="logout.php" class="menu-item no-sub">

                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>

            </a>
        </li>

    </ul>

</aside>

<script>

function toggleSubmenu(element) {

    const parentLi = element.parentElement;

    // Close other opened submenus
    document.querySelectorAll(".nav-links > li.open")
        .forEach(item => {

            if (item !== parentLi) {
                item.classList.remove("open");
            }

        });

    // Open or close selected submenu
    parentLi.classList.toggle("open");
}

</script>
