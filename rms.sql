-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 07, 2026 at 06:01 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `rms`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_login`
--

CREATE TABLE `admin_login` (
  `email` varchar(30) NOT NULL,
  `password` varchar(15) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_login`
--

INSERT INTO `admin_login` (`email`, `password`) VALUES
('dev@gmail.com', 'dev26');

-- --------------------------------------------------------

--
-- Table structure for table `booking`
--

CREATE TABLE `booking` (
  `id` int(11) NOT NULL,
  `table_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(10) NOT NULL,
  `bookingdate` date NOT NULL,
  `bookingtime` time(6) NOT NULL,
  `guests` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `created _at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(20) NOT NULL DEFAULT 'Booked',
  `advance_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `razorpay_payment_id` varchar(100) DEFAULT NULL,
  `razorpay_order_id` varchar(100) DEFAULT NULL,
  `advance_paid_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `refund_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `refund_percentage` int(11) NOT NULL DEFAULT 0,
  `razorpay_refund_id` varchar(100) DEFAULT NULL,
  `refund_status` varchar(30) NOT NULL DEFAULT 'not_requested',
  `refunded_at` datetime DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking`
--

INSERT INTO `booking` (`id`, `table_id`, `name`, `email`, `phone`, `bookingdate`, `bookingtime`, `guests`, `message`, `created _at`, `status`, `advance_amount`, `razorpay_payment_id`, `razorpay_order_id`, `advance_paid_at`, `cancelled_at`, `refund_amount`, `refund_percentage`, `razorpay_refund_id`, `refund_status`, `refunded_at`) VALUES
(1, 5, 'DEV MAKWANA', 'devmakwana26104@gmail.com', '9328189940', '2026-11-29', '16:00:00.000000', '5', '', '2026-11-28 13:48:01', 'Cancelled', 0.00, NULL, NULL, NULL, NULL, 0.00, 0, NULL, 'not_requested', NULL),
(2, 5, 'DEV MAKWANA', 'devmakwana26104@gmail.com', '9328189940', '2026-11-29', '15:30:00.000000', '5', '', '2026-11-28 13:53:56', 'Booked', 0.00, NULL, NULL, NULL, NULL, 0.00, 0, NULL, 'not_requested', NULL),
(3, 10, 'DEV MAKWANA', 'devmakwana26104@gmail.com', '9328189940', '2026-11-28', '22:00:00.000000', '10', '', '2026-11-28 16:06:57', 'Booked', 500.00, 'pay_U5egtJBLRudIlJ', 'order_U5egIjan7ej8Ua', '2026-11-28 21:36:57', NULL, 0.00, 0, NULL, 'not_requested', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `chefs`
--

CREATE TABLE `chefs` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `role` varchar(255) NOT NULL,
  `experience` varchar(255) NOT NULL,
  `signature_dish` varchar(255) NOT NULL,
  `photo` varchar(255) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chefs`
--

INSERT INTO `chefs` (`id`, `name`, `role`, `experience`, `signature_dish`, `photo`) VALUES
(1, 'Chef Rajiv Patel', 'Head Chef — Regional & Salad Expert', '16+ years experience', 'German salad', 'images/c1.jpg'),
(2, 'Chef Marco Silva', 'Thali Expert', '2', 'Gujarati Thali', 'images/c3.jpg'),
(3, 'Chef Aisha Verma', 'Fast Food Expert', '3', 'Beetroot Galouti', 'images/c4.jpg'),
(4, 'Chef Aisha Verma', 'Juice & Shake Expert', '2', 'Beetroot Galouti', 'images/c5.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `foodmenu`
--

CREATE TABLE `foodmenu` (
  `id` int(11) NOT NULL,
  `category` varchar(100) NOT NULL,
  `itemname` varchar(100) NOT NULL,
  `price` float NOT NULL,
  `image` varchar(1000) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `foodmenu`
--

INSERT INTO `foodmenu` (`id`, `category`, `itemname`, `price`, `image`) VALUES
(4, 'Salad', 'Greek salad', 1200, 'images/x0.jpg'),
(1, 'Thali', 'Gujarati Thali', 200, 'images/gujdish.jpg'),
(2, 'Thali', 'Punjabi Thali', 300, 'images/punjabi.jpg'),
(3, 'Thali', 'South-Indian Thali', 250, 'images/south.jpg'),
(5, 'Salad', 'German salad', 1500, 'images/x1.jpg'),
(6, 'Salad', 'Cucumber Avocado Salad', 2000, 'images/x2.jpg'),
(7, 'Salad', 'Tomato Cucumber Feta Salad', 950, 'images/x3.jpg'),
(8, 'Starter', 'Masala Papad', 100, 'images/s1.jpg'),
(9, 'Starter', 'Mexican Nachos', 600, 'images/s2.jpg'),
(10, 'Starter', 'Veg Manchow Soup', 200, 'images/s3.jpg'),
(11, 'Starter', ' Spicy Schezwan Noodles', 300, 'images/s4.jpg'),
(12, 'Starter', 'Paneer Chilli', 550, 'images/s5.jpg'),
(13, 'Starter', 'Paneer Tikka', 500, 'images/s6.jpg'),
(14, 'Starter', 'Cheese Balls', 800, 'images/s7.jpg'),
(15, 'Starter', 'Hara Bhara Kabab', 600, 'images/s8.jpg'),
(24, 'Rice', 'Curd Rice', 600, 'images/r1.jpg'),
(16, 'FastFood', 'Cheese Fries', 250, 'images/faf1.jpg'),
(17, 'FastFood', 'Sandwich', 300, 'images/faf2.jpg'),
(18, 'FastFood', 'Steamed Momos', 200, 'images/faf3.jpg'),
(19, 'FastFood', 'Veg Franky', 250, 'images/faf4.jpg'),
(20, 'FastFood', 'Piza', 450, 'images/faf5.jpg'),
(21, 'FastFood', 'Pav Bhaji', 250, 'images/faf6.jpg'),
(22, 'FastFood', 'Chole Bhature', 200, 'images/faf7.jpg'),
(23, 'FastFood', 'Dosa', 150, 'images/faf8.jpg'),
(25, 'Rice', ' Dal Fry Jeera Rice', 500, 'images/r2.jpg'),
(26, 'Rice', 'Panner Rice', 650, 'images/r3.jpg'),
(27, 'Rice', 'Veg Biryani', 4500, 'images/r4.jpg'),
(30, 'Juice', 'Sunset Mojito', 300, 'images/j3.jpg'),
(29, 'Juice', 'Blueberry Mint Mist', 500, 'images/j2.jpg'),
(28, 'Juice', 'Mojito', 250, 'images/j1.jpg'),
(31, 'Juice', 'Dragon Star Delight', 600, 'images/j4.jpg'),
(32, 'Shake', 'Strawberry Shake', 800, 'images/sh1.jpg'),
(33, 'Shake', 'Kitkat Shake', 900, 'images/sh2.jpg'),
(34, 'Shake', 'Blueberry Shake', 1000, 'images/sh3.jpg'),
(35, 'Shake', 'Oreo Shake', 1200, 'images/sh4.jpg'),
(36, 'Desert', 'Chocolate Donuts', 600, 'images/d1.jpg'),
(37, 'Desert', 'Strawberry Cheese Cake', 700, 'images/d2.jpg'),
(38, 'Desert', 'Chocolate Cheese Cake', 750, 'images/d3.jpg'),
(39, 'Desert', 'Cheery Waffle', 800, 'images/d4.jpg'),
(40, 'Desert', 'Jalebi', 800, 'images/d5.jpg'),
(41, 'Desert', 'Gulab Jamun', 600, 'images/d6.jpg'),
(42, 'Desert', 'Rasmalai', 900, 'images/d7.jpg'),
(43, 'Desert', 'Basundi', 6000, 'images/d8.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `food_items`
--

CREATE TABLE `food_items` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` varchar(255) NOT NULL,
  `image` varchar(255) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `food_items`
--

INSERT INTO `food_items` (`id`, `name`, `description`, `image`) VALUES
(1, 'Gujarati Thali', 'Every morsel in a Gujarati thali whispers a tale of love, spice, and legacy.', 'images/gujdish.jpg'),
(2, 'Punjabi Thali', 'A thali full of soul, spice, and Punjabi pride.', 'images/punjabi.jpg'),
(3, 'South-Indian Thali', 'Crisp, soft, tangy, sweet—thali bursting with coastal vibrance.', 'images/south.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `gallery`
--

CREATE TABLE `gallery` (
  `id` int(11) NOT NULL,
  `image` varchar(1000) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `gallery`
--

INSERT INTO `gallery` (`id`, `image`) VALUES
(1, 'images/g1.jpg'),
(2, 'images/g2.jpg'),
(3, 'images/g3.jpg'),
(4, 'images/g4.jpg'),
(5, 'images/g5.jpg'),
(6, 'images/g6.jpg'),
(7, 'images/g7.jpg'),
(8, 'images/g8.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `hero_section`
--

CREATE TABLE `hero_section` (
  `id` int(11) NOT NULL,
  `logo_text` varchar(50) NOT NULL,
  `hotel_name` varchar(100) NOT NULL,
  `tagline` text NOT NULL,
  `promise_title` varchar(100) NOT NULL,
  `promish_1` varchar(255) NOT NULL,
  `promish_2` varchar(255) NOT NULL,
  `promish_3` varchar(255) NOT NULL,
  `award_title` varchar(100) NOT NULL,
  `award_name` varchar(150) NOT NULL,
  `award_description` text NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hero_section`
--

INSERT INTO `hero_section` (`id`, `logo_text`, `hotel_name`, `tagline`, `promise_title`, `promish_1`, `promish_2`, `promish_3`, `award_title`, `award_name`, `award_description`) VALUES
(1, 'HM', 'HOTEL MIRAMAR', 'A warm place where traditional flavors meet modern dining — since 2006.', 'Our promise:', 'Locally-sourced produce.', 'Seasonal menus and chef-curated specials.', 'Clean, safe dining experience.', 'Recent Recognition', 'Best Regional Cuisine — 2024', 'Awarded by the City Food Guild for outstanding contribution to regional gastronomy.');

-- --------------------------------------------------------

--
-- Table structure for table `info_section`
--

CREATE TABLE `info_section` (
  `id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `description` text NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `info_section`
--

INSERT INTO `info_section` (`id`, `title`, `description`) VALUES
(1, 'Our Mission', 'To celebrate local culinary heritage while creating memorable dining experiences — sustainably and with heart.'),
(2, 'What We Offer', 'Indoor & outdoor seating, private dining, catering for events, seasonal tasting menus, and live cooking demonstrations.'),
(3, 'Time', 'Opened : 11:00 AM<br>Closed : 11:00 PM');

-- --------------------------------------------------------

--
-- Table structure for table `main_slide`
--

CREATE TABLE `main_slide` (
  `id` int(11) NOT NULL,
  `tital` varchar(500) NOT NULL,
  `subtital` varchar(255) NOT NULL,
  `subtext` varchar(500) NOT NULL,
  `image` varchar(255) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `main_slide`
--

INSERT INTO `main_slide` (`id`, `tital`, `subtital`, `subtext`, `image`) VALUES
(1, 'Enjoy', 'Delicious Food', 'Savor every bite of delicious, wholesome meals that nourish your body and soul. Embrace a healthy lifestyle without giving up taste—discover the joy of eating well and living better every single day.', 'images/hd1.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `manager_table_reservations`
--

CREATE TABLE `manager_table_reservations` (
  `id` int(11) NOT NULL,
  `table_key` varchar(120) NOT NULL,
  `booking_date` date NOT NULL,
  `booking_time` time NOT NULL,
  `duration_minutes` int(11) NOT NULL DEFAULT 90,
  `note` varchar(255) NOT NULL DEFAULT '',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `manager_table_reservations`
--

INSERT INTO `manager_table_reservations` (`id`, `table_key`, `booking_date`, `booking_time`, `duration_minutes`, `note`, `created_at`) VALUES
(4, '14', '2026-11-20', '18:30:00', 90, '', '2026-11-19 18:11:51'),
(5, '10', '2026-11-20', '19:30:00', 90, '', '2026-11-20 05:44:25'),
(6, '12', '2026-11-20', '17:30:00', 90, '', '2026-11-20 06:14:27'),
(7, '9', '2026-11-20', '12:30:00', 90, '', '2026-11-20 06:45:23');

-- --------------------------------------------------------

--
-- Table structure for table `message`
--

CREATE TABLE `message` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `message` text NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `message`
--

INSERT INTO `message` (`id`, `name`, `email`, `message`) VALUES
(2, 'dev', 'devmakwana@gmail.com', 'asfwsrgwefwrg');

-- --------------------------------------------------------

--
-- Table structure for table `our_story`
--

CREATE TABLE `our_story` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `paragraph1` text NOT NULL,
  `image` varchar(255) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `our_story`
--

INSERT INTO `our_story` (`id`, `title`, `paragraph1`, `image`) VALUES
(1, 'Our Story', 'HOTEL MIRAMAR began as a humble family-run bhojanalay, where a single tava glowed like a sacred flame and jars of fragrant spices lined \n                    the shelves like treasures from our ancestors. We started as a place to share a home-style meal soon became a gathering spot where neighbors\n                    lingered, stories were exchanged, and every thali carried the blessings of our kitchen.For over nineteen years, we have honored the timeless\n                    rasoi traditions passed down through generations, blending them with thoughtful modern touches.', 'images/hotellogo.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `popular_food`
--

CREATE TABLE `popular_food` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `price` int(11) NOT NULL,
  `image` varchar(255) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `popular_food`
--

INSERT INTO `popular_food` (`id`, `name`, `description`, `price`, `image`) VALUES
(0, 'Greek Salad', 'A burst of garden freshness, one bite and you’re hooked on health.', 1200, 'images/x0.jpg'),
(1, 'German Salad', 'Fresh-picked perfection tossed in olive oil and love.', 1500, 'images/x1.jpg'),
(2, 'Cucumber Avocado Salad', 'Simplicity, flavor, and health wrapped in green goodness.', 2000, 'images/x2.jpg'),
(3, 'Tomato Cucumber Feta Salad', '	Cool cucumbers and bold tomatoes—freshness that speaks for itself.', 950, '	images/x3.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `registration`
--

CREATE TABLE `registration` (
  `email` varchar(30) NOT NULL,
  `phoneno` varchar(10) NOT NULL,
  `gender` varchar(10) NOT NULL,
  `password` varchar(100) NOT NULL,
  `cpassword` varchar(100) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `registration`
--

INSERT INTO `registration` (`email`, `phoneno`, `gender`, `password`, `cpassword`) VALUES
('dcu3071@gmail.com', '2435647678', 'Male', '$2y$10$OdjcO0qacyyVcczyHQ7iIehDTqlEwyqxBsXzPu3JSQcfYaCOExRry', '$2y$10$iTMtQ0bJ/GdwKy5r.b40BOtT.WvMBrc/.I/aw5/aYGVNVp9txPf3e'),
('devmailsend26@gmail.com', '1234567890', 'Male', '$2y$10$DCX5AiOWRexoKIZrTZ/tT.zDf7WDMJDoa.uEtHQkf/ybyoV3Q7vW2', '$2y$10$FoNP5DQxK/9Svi7t1gHrd.4/0JYE0iSniorAsv6NGATt74XGhJb6S'),
('devmakwana26104@gmail.com', '9328189940', 'Male', '$2y$10$39JO.mrmClmhl8iRpDc4ku.XWYZgfnflhtfzueE4sod8BWVa2nbxG', ''),
('siddhiilad@gmail.com', '7490940059', 'Female', '$2y$10$wfwzTUAHtGt00yCK/2Edxe/ytDcjY4IRy01TPj.DGlmWeyMCg02cy', ''),
('varshamakwana8119@gmail.com', '9328189940', 'Female', '$2y$10$U81..nK/GP0Qo0vKQHX7t.yvio5ZiNZZ38GTX7O5uO2qqvsLbdtDO', '');

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_orders`
--

CREATE TABLE `restaurant_orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `table_id` int(11) NOT NULL,
  `waiter_id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `customer_name` varchar(120) NOT NULL DEFAULT 'Walk-in Guest',
  `guest_count` int(11) NOT NULL DEFAULT 1,
  `order_type` enum('walkin','reservation') NOT NULL DEFAULT 'walkin',
  `status` enum('open','sent_to_manager','paid','cancelled') NOT NULL DEFAULT 'open',
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `sent_at` datetime DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `advance_deduction` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `restaurant_orders`
--

INSERT INTO `restaurant_orders` (`id`, `table_id`, `waiter_id`, `booking_id`, `customer_name`, `guest_count`, `order_type`, `status`, `subtotal`, `created_at`, `updated_at`, `sent_at`, `closed_at`, `advance_deduction`) VALUES
(1, 9, 16, NULL, 'Reserved Guest', 5, 'reservation', 'paid', 4800.00, '2026-11-20 12:37:00', '2026-11-20 12:40:12', '2026-11-20 12:37:29', '2026-11-20 12:40:12', 0.00),
(2, 9, 16, NULL, 'Reserved Guest', 1, 'reservation', 'paid', 900.00, '2026-11-20 12:40:33', '2026-11-28 19:32:46', '2026-11-20 13:01:58', '2026-11-28 19:32:46', 0.00),
(3, 3, 16, NULL, 'Guest', 1, 'walkin', 'paid', 6000.00, '2026-11-20 13:02:21', '2026-11-20 14:19:14', '2026-11-20 13:43:04', '2026-11-20 14:19:14', 0.00),
(4, 7, 16, NULL, 'Guest', 1, 'walkin', 'paid', 2200.00, '2026-11-20 13:02:54', '2026-11-28 19:43:13', '2026-11-28 19:41:26', '2026-11-28 19:43:13', 0.00),
(5, 4, 16, NULL, 'Guest', 1, 'walkin', 'open', 0.00, '2026-11-20 13:35:12', '2026-11-20 13:35:12', NULL, NULL, 0.00),
(6, 2, 16, NULL, 'Guest', 1, 'walkin', 'paid', 2850.00, '2026-11-20 13:42:55', '2026-12-07 22:07:36', '2026-12-07 22:06:15', '2026-12-07 22:07:36', 0.00),
(7, 12, 16, NULL, 'Guest', 1, 'walkin', 'paid', 9400.00, '2026-11-28 19:41:28', '2026-11-28 19:43:58', '2026-11-28 19:41:39', '2026-11-28 19:43:58', 0.00),
(8, 10, 16, NULL, 'Guest', 1, 'walkin', 'paid', 3400.00, '2026-11-28 19:41:40', '2026-11-28 19:42:49', '2026-11-28 19:41:53', '2026-11-28 19:42:49', 0.00),
(9, 9, 16, NULL, 'Guest', 1, 'walkin', 'paid', 5500.00, '2026-11-28 21:49:35', '2026-12-07 22:07:07', '2026-11-28 22:00:55', '2026-12-07 22:07:07', 0.00),
(10, 10, 16, NULL, 'Guest', 1, 'reservation', 'open', 0.00, '2026-11-28 22:01:00', '2026-11-28 22:15:35', NULL, NULL, 0.00),
(11, 13, 16, NULL, 'Guest', 1, 'walkin', 'open', 0.00, '2026-11-28 22:09:30', '2026-11-28 22:09:30', NULL, NULL, 0.00),
(12, 9, 16, NULL, 'Guest', 1, 'walkin', 'open', 0.00, '2026-11-28 22:10:31', '2026-11-28 22:10:31', NULL, NULL, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_order_items`
--

CREATE TABLE `restaurant_order_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `menu_id` int(11) NOT NULL,
  `item_name` varchar(150) NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `restaurant_order_items`
--

INSERT INTO `restaurant_order_items` (`id`, `order_id`, `menu_id`, `item_name`, `unit_price`, `quantity`, `created_at`) VALUES
(2, 1, 39, 'Cheery Waffle', 800.00, 6, '2026-11-20 12:37:23'),
(16, 2, 2, 'Punjabi Thali', 300.00, 3, '2026-11-20 13:01:54'),
(24, 3, 43, 'Basundi', 6000.00, 1, '2026-11-20 13:43:02'),
(25, 4, 15, 'Hara Bhara Kabab', 600.00, 2, '2026-11-28 19:25:51'),
(28, 4, 28, 'Mojito', 250.00, 4, '2026-11-28 19:26:01'),
(32, 7, 43, 'Basundi', 6000.00, 1, '2026-11-28 19:41:29'),
(33, 7, 15, 'Hara Bhara Kabab', 600.00, 1, '2026-11-28 19:41:31'),
(34, 7, 41, 'Gulab Jamun', 600.00, 1, '2026-11-28 19:41:31'),
(35, 7, 1, 'Gujarati Thali', 200.00, 1, '2026-11-28 19:41:33'),
(36, 7, 39, 'Cheery Waffle', 800.00, 1, '2026-11-28 19:41:33'),
(37, 7, 4, 'Greek salad', 1200.00, 1, '2026-11-28 19:41:35'),
(38, 8, 39, 'Cheery Waffle', 800.00, 2, '2026-11-28 19:41:41'),
(39, 8, 37, 'Strawberry Cheese Cake', 700.00, 1, '2026-11-28 19:41:42'),
(40, 8, 25, 'Dal Fry Jeera Rice', 500.00, 1, '2026-11-28 19:41:44'),
(42, 8, 24, 'Curd Rice', 600.00, 1, '2026-11-28 19:41:48'),
(51, 9, 6, 'Cucumber Avocado Salad', 2000.00, 2, '2026-11-28 21:56:32'),
(53, 9, 5, 'German salad', 1500.00, 1, '2026-11-28 21:56:35'),
(73, 6, 16, 'Cheese Fries', 250.00, 1, '2026-12-07 22:06:00'),
(74, 6, 19, 'Veg Franky', 250.00, 1, '2026-12-07 22:06:02'),
(75, 6, 31, 'Dragon Star Delight', 600.00, 1, '2026-12-07 22:06:06'),
(76, 6, 35, 'Oreo Shake', 1200.00, 1, '2026-12-07 22:06:08'),
(77, 6, 12, 'Paneer Chilli', 550.00, 1, '2026-12-07 22:06:11');

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_order_payments`
--

CREATE TABLE `restaurant_order_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` int(11) NOT NULL,
  `customer_name` varchar(120) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `method` enum('cash','upi') NOT NULL,
  `status` enum('initiated','paid') NOT NULL DEFAULT 'initiated',
  `razorpay_order_id` varchar(100) DEFAULT NULL,
  `razorpay_payment_id` varchar(100) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `actual_method` varchar(40) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `restaurant_order_payments`
--

INSERT INTO `restaurant_order_payments` (`id`, `order_id`, `customer_name`, `customer_phone`, `method`, `status`, `razorpay_order_id`, `razorpay_payment_id`, `paid_at`, `created_at`, `actual_method`) VALUES
(1, 3, 'dev', '919328189940', 'cash', 'paid', NULL, NULL, '2026-11-20 14:19:14', '2026-11-20 08:49:14', NULL),
(2, 2, 'dev', '919328189940', 'upi', 'paid', 'order_U2MyqCcqPZUxLI', 'pay_U5cZkCOXqYzlMa', '2026-11-28 19:32:46', '2026-11-20 08:50:07', 'wallet'),
(3, 8, 'varsha', '918160469296', 'upi', 'paid', 'order_U5ckBmcFnOaRBz', 'pay_U5ckKdCLyF3fIR', '2026-11-28 19:42:49', '2026-11-28 14:12:22', 'wallet'),
(4, 4, 'manish', '919328189940', 'cash', 'paid', NULL, NULL, '2026-11-28 19:43:13', '2026-11-28 14:13:13', NULL),
(5, 7, 'pratham', '919510993484', 'upi', 'paid', 'order_U5clQ4DSQWuR1x', 'pay_U5clYTjSBMCPGD', '2026-11-28 19:43:58', '2026-11-28 14:13:32', 'wallet'),
(6, 9, 'dev', '919328189940', 'upi', 'paid', 'order_U9E0ZVokM6sHGi', 'pay_U9E0qIzVarV2q3', '2026-12-07 22:07:07', '2026-12-07 16:36:32', 'wallet'),
(7, 6, 'manish', '918160469296', 'cash', 'paid', NULL, NULL, '2026-12-07 22:07:36', '2026-12-07 16:37:36', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_table_releases`
--

CREATE TABLE `restaurant_table_releases` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `table_id` int(11) NOT NULL,
  `released_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `restaurant_table_releases`
--

INSERT INTO `restaurant_table_releases` (`id`, `table_id`, `released_at`) VALUES
(7, 2, '2026-12-07 22:06:15'),
(2, 3, '2026-11-20 13:43:04'),
(3, 7, '2026-11-28 19:41:26'),
(1, 9, '2026-11-20 13:01:58'),
(6, 9, '2026-11-28 22:00:55'),
(5, 10, '2026-11-28 19:41:53'),
(4, 12, '2026-11-28 19:41:39');

-- --------------------------------------------------------

--
-- Table structure for table `tables_list`
--

CREATE TABLE `tables_list` (
  `id` int(11) NOT NULL,
  `table_number` varchar(20) NOT NULL,
  `capacity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tables_list`
--

INSERT INTO `tables_list` (`id`, `table_number`, `capacity`) VALUES
(1, 'T1', 2),
(2, 'T2', 2),
(3, 'T3', 4),
(4, 'T4', 4),
(5, 'T5', 6),
(6, 'T6', 6),
(7, 'T7', 8),
(8, 'T8', 8),
(9, 'T9', 10),
(10, 'T10', 10),
(11, 'T11', 12),
(12, 'T12', 14),
(13, 'T13', 16),
(14, 'T14', 18),
(15, 'T15', 20);

-- --------------------------------------------------------

--
-- Table structure for table `timeline`
--

CREATE TABLE `timeline` (
  `id` int(11) NOT NULL,
  `year` varchar(10) NOT NULL,
  `event_title` varchar(255) NOT NULL,
  `testimonial` text NOT NULL,
  `person_name` varchar(255) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `timeline`
--

INSERT INTO `timeline` (`id`, `year`, `event_title`, `testimonial`, `person_name`) VALUES
(1, '1998', 'Opened as a family tandoor', 'The aromas brought my family back together.', 'Early guest'),
(2, '2015', 'Renovation & expanded menu', 'The new menu is exciting while still comforting.', 'Food critic'),
(3, '2024', 'Awarded Best Regional Cuisine', 'A perfect blend of tradition and flair.', 'City Food Guild');

-- --------------------------------------------------------

--
-- Table structure for table `waiters`
--

CREATE TABLE `waiters` (
  `id` int(10) UNSIGNED NOT NULL,
  `waiter_id` varchar(24) NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 1,
  `email_sent` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `waiters`
--

INSERT INTO `waiters` (`id`, `waiter_id`, `name`, `email`, `password_hash`, `must_change_password`, `email_sent`, `created_at`) VALUES
(16, 'WTR-750040C060', 'DEV MAKWANA', 'devmakwana26104@gmail.com', '$2y$10$ewF2B93d6lvg3anZIabwm.3jEgxc/fATmarQceQKfbebwWtwS3lTC', 0, 1, '2026-11-20 04:56:19');

-- --------------------------------------------------------

--
-- Table structure for table `why_choose_us`
--

CREATE TABLE `why_choose_us` (
  `id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `description` varchar(255) NOT NULL,
  `image` varchar(255) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `why_choose_us`
--

INSERT INTO `why_choose_us` (`id`, `title`, `description`, `image`) VALUES
(0, 'German Salad', 'Fresh-picked perfection tossed in olive oil and love.', 'images/x1.jpg'),
(1, 'Cucumber Avocado Salad', 'Simplicity, flavor, and health wrapped in green goodness.', 'images/x2.jpg'),
(2, 'Tomato Cucumber Feta Salad', 'Cool cucumbers and bold tomatoes—freshness that speaks for itself.', 'images/x3.jpg');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `booking`
--
ALTER TABLE `booking`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_booking_payment` (`razorpay_payment_id`);

--
-- Indexes for table `chefs`
--
ALTER TABLE `chefs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `foodmenu`
--
ALTER TABLE `foodmenu`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `food_items`
--
ALTER TABLE `food_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `gallery`
--
ALTER TABLE `gallery`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hero_section`
--
ALTER TABLE `hero_section`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `info_section`
--
ALTER TABLE `info_section`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `main_slide`
--
ALTER TABLE `main_slide`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `manager_table_reservations`
--
ALTER TABLE `manager_table_reservations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_table_date` (`table_key`,`booking_date`);

--
-- Indexes for table `message`
--
ALTER TABLE `message`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `our_story`
--
ALTER TABLE `our_story`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `popular_food`
--
ALTER TABLE `popular_food`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `registration`
--
ALTER TABLE `registration`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `restaurant_orders`
--
ALTER TABLE `restaurant_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_order_booking` (`booking_id`),
  ADD KEY `idx_table_status` (`table_id`,`status`),
  ADD KEY `idx_waiter` (`waiter_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `restaurant_order_items`
--
ALTER TABLE `restaurant_order_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_order_menu` (`order_id`,`menu_id`);

--
-- Indexes for table `restaurant_order_payments`
--
ALTER TABLE `restaurant_order_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD KEY `status` (`status`),
  ADD KEY `razorpay_order_id` (`razorpay_order_id`);

--
-- Indexes for table `restaurant_table_releases`
--
ALTER TABLE `restaurant_table_releases`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_table_release` (`table_id`,`released_at`);

--
-- Indexes for table `tables_list`
--
ALTER TABLE `tables_list`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `timeline`
--
ALTER TABLE `timeline`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `waiters`
--
ALTER TABLE `waiters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_waiter_id` (`waiter_id`),
  ADD UNIQUE KEY `unique_waiter_email` (`email`);

--
-- Indexes for table `why_choose_us`
--
ALTER TABLE `why_choose_us`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `booking`
--
ALTER TABLE `booking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `chefs`
--
ALTER TABLE `chefs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `foodmenu`
--
ALTER TABLE `foodmenu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `food_items`
--
ALTER TABLE `food_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `gallery`
--
ALTER TABLE `gallery`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `hero_section`
--
ALTER TABLE `hero_section`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `info_section`
--
ALTER TABLE `info_section`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `main_slide`
--
ALTER TABLE `main_slide`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `manager_table_reservations`
--
ALTER TABLE `manager_table_reservations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `message`
--
ALTER TABLE `message`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `our_story`
--
ALTER TABLE `our_story`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `restaurant_orders`
--
ALTER TABLE `restaurant_orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `restaurant_order_items`
--
ALTER TABLE `restaurant_order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT for table `restaurant_order_payments`
--
ALTER TABLE `restaurant_order_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `restaurant_table_releases`
--
ALTER TABLE `restaurant_table_releases`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `tables_list`
--
ALTER TABLE `tables_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `timeline`
--
ALTER TABLE `timeline`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `waiters`
--
ALTER TABLE `waiters`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `restaurant_order_items`
--
ALTER TABLE `restaurant_order_items`
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `restaurant_orders` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
