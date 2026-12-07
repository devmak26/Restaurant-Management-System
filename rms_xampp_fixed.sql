-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 02, 2025 at 04:44 AM
-- Server version: 9.1.0
-- PHP Version: 8.3.14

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

DROP TABLE IF EXISTS `admin_login`;
CREATE TABLE IF NOT EXISTS `admin_login` (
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

DROP TABLE IF EXISTS `booking`;
CREATE TABLE IF NOT EXISTS `booking` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(10) NOT NULL,
  `bookingdate` date NOT NULL,
  `bookingtime` time(6) NOT NULL,
  `guests` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `created _at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chefs`
--

DROP TABLE IF EXISTS `chefs`;
CREATE TABLE IF NOT EXISTS `chefs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `role` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `experience` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `signature_dish` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `photo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chefs`
--

INSERT INTO `chefs` (`id`, `name`, `role`, `experience`, `signature_dish`, `photo`) VALUES
(1, 'Chef Rajiv Patel', 'Head Chef — Regional & Salad Expert', '16+ years experience', 'German salad', 'images/c1.jpg'),
(2, 'Chef Marco Silva', 'Thali Expert', 'International experience', 'Gujarati Thali', 'images/c3.jpg'),
(3, 'Chef Aisha Verma', 'Fast Food Expert', '', 'Beetroot Galouti', 'images/c4.jpg'),
(4, 'Chef Aisha Verma', 'Juice & Shake Expert', '', 'Beetroot Galouti', 'images/c5.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `foodmenu`
--

DROP TABLE IF EXISTS `foodmenu`;
CREATE TABLE IF NOT EXISTS `foodmenu` (
  `id` int NOT NULL AUTO_INCREMENT,
  `category` varchar(100) NOT NULL,
  `itemname` varchar(100) NOT NULL,
  `price` float NOT NULL,
  `image` varchar(1000) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `foodmenu`
--

INSERT INTO `foodmenu` (`id`, `category`, `itemname`, `price`, `image`) VALUES
(4, 'Salad', 'Greek salad', 1200, 'images/x0.jpg'),
(1, 'Thali', 'Gujarati Thali', 200, 'images/four dish/gujdish.jpg'),
(2, 'Thali', 'Punjabi Thali', 300, 'images/four dish/punjabi.jpg'),
(3, 'Thali', 'South-Indian Thali', 250, 'images/four dish/south.jpg'),
(5, 'Salad', 'German salad', 1500, 'images/x1.jpg'),
(6, 'Salad', 'Cucumber Avocado Salad', 2000, 'images/x2.jpg'),
(7, 'Salad', 'Tomato Cucumber Feta Salad', 950, 'images/x3.jpg'),
(8, 'Starter', 'Masala Papad', 100, 'images/menu dish/md1/s1.jpg'),
(9, 'Starter', 'Mexican Nachos', 600, 'images/menu dish/md1/s2.jpg'),
(10, 'Starter', 'Veg Manchow Soup', 200, 'images/menu dish/md1/s3.jpg'),
(11, 'Starter', ' Spicy Schezwan Noodles', 300, 'images/menu dish/md1/s4.jpg'),
(12, 'Starter', 'Paneer Chilli', 550, 'images/menu dish/md1/s5.jpg'),
(13, 'Starter', 'Paneer Tikka', 500, 'images/menu dish/md1/s6.jpg'),
(14, 'Starter', 'Cheese Balls', 800, 'images/menu dish/md1/s7.jpg'),
(15, 'Starter', 'Hara Bhara Kabab', 600, 'images/menu dish/md1/s8.jpg'),
(24, 'Rice', 'Curd Rice', 600, 'images/menu dish/md4/r1.jpg'),
(16, 'FastFood', 'Cheese Fries', 250, 'images/menu dish/md3/faf1.jpg'),
(17, 'FastFood', 'Sandwich', 300, 'images/menu dish/md3/faf2.jpg'),
(18, 'FastFood', 'Steamed Momos', 200, 'images/menu dish/md3/faf3.jpg'),
(19, 'FastFood', 'Veg Franky', 250, 'images/menu dish/md3/faf4.jpg'),
(20, 'FastFood', 'Piza', 450, 'images/menu dish/md3/faf5.jpg'),
(21, 'FastFood', 'Pav Bhaji', 250, 'images/menu dish/md3/faf6.jpg'),
(22, 'FastFood', 'Chole Bhature', 200, 'images/menu dish/md3/faf7.jpg'),
(23, 'FastFood', 'Dosa', 150, 'images/menu dish/md3/faf8.jpg'),
(25, 'Rice', ' Dal Fry Jeera Rice', 500, 'images/menu dish/md4/r2.jpg'),
(26, 'Rice', 'Panner Rice', 650, 'images/menu dish/md4/r3.jpg'),
(27, 'Rice', 'Veg Biryani', 450, 'images/menu dish/md4/r4.jpg'),
(30, 'Juice', 'Sunset Mojito', 300, 'images/menu dish/md2/j3.jpg'),
(29, 'Juice', 'Blueberry Mint Mist', 500, 'images/menu dish/md2/j2.jpg'),
(28, 'Juice', 'Mojito', 250, 'images/menu dish/md2/j1.jpg'),
(31, 'Juice', 'Dragon Star Delight', 600, 'images/menu dish/md2/j4.jpg'),
(32, 'Shake', 'Strawberry Shake', 800, 'images/menu dish/md5/s1.jpg'),
(33, 'Shake', 'Kitkat Shake', 900, 'images/menu dish/md5/s2.jpg'),
(34, 'Shake', 'Blueberry Shake', 1000, 'images/menu dish/md5/s3.jpg'),
(35, 'Shake', 'Oreo Shake', 1200, 'images/menu dish/md5/s4.jpg'),
(36, 'Desert', 'Chocolate Donuts', 600, 'images/menu dish/md6/d1.jpg'),
(37, 'Desert', 'Strawberry Cheese Cake', 700, 'images/menu dish/md6/d2.jpg'),
(38, 'Desert', 'Chocolate Cheese Cake', 750, 'images/menu dish/md6/d3.jpg'),
(39, 'Desert', 'Cheery Waffle', 800, 'images/menu dish/md6/d4.jpg'),
(40, 'Desert', 'Jalebi', 800, 'images/menu dish/md6/d5.jpg'),
(41, 'Desert', 'Gulab Jamun', 600, 'images/menu dish/md6/d6.jpg'),
(42, 'Desert', 'Rasmalai', 900, 'images/menu dish/md6/d7.jpg'),
(43, 'Desert', 'Basundi', 600, 'images/menu dish/md6/d8.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `food_items`
--

DROP TABLE IF EXISTS `food_items`;
CREATE TABLE IF NOT EXISTS `food_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `description` varchar(255) NOT NULL,
  `image` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `food_items`
--

INSERT INTO `food_items` (`id`, `name`, `description`, `image`) VALUES
(1, 'Gujarati Thali', 'Every morsel in a Gujarati thali whispers a tale of love, spice, and legacy.', 'images/four dish/gujdish.jpg'),
(2, 'Punjabi Thali', 'A thali full of soul, spice, and Punjabi pride.', 'images/four dish/punjabi.jpg'),
(3, 'South-Indian Thali', 'Crisp, soft, tangy, sweet—thali bursting with coastal vibrance.', 'images/four dish/south.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `gallery`
--

DROP TABLE IF EXISTS `gallery`;
CREATE TABLE IF NOT EXISTS `gallery` (
  `id` int NOT NULL AUTO_INCREMENT,
  `image` varchar(1000) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

DROP TABLE IF EXISTS `hero_section`;
CREATE TABLE IF NOT EXISTS `hero_section` (
  `id` int NOT NULL AUTO_INCREMENT,
  `logo_text` varchar(50) NOT NULL,
  `hotel_name` varchar(100) NOT NULL,
  `tagline` text NOT NULL,
  `promise_title` varchar(100) NOT NULL,
  `promish_1` varchar(255) NOT NULL,
  `promish_2` varchar(255) NOT NULL,
  `promish_3` varchar(255) NOT NULL,
  `award_title` varchar(100) NOT NULL,
  `award_name` varchar(150) NOT NULL,
  `award_description` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hero_section`
--

INSERT INTO `hero_section` (`id`, `logo_text`, `hotel_name`, `tagline`, `promise_title`, `promish_1`, `promish_2`, `promish_3`, `award_title`, `award_name`, `award_description`) VALUES
(1, 'HM', 'HOTEL MIRAMAR', 'A warm place where traditional flavors meet modern dining — since 2006.', 'Our promise:', 'Locally-sourced produce.', 'Seasonal menus and chef-curated specials.', 'Clean, safe dining experience.', 'Recent Recognition', 'Best Regional Cuisine — 2024', 'Awarded by the City Food Guild for outstanding contribution to regional gastronomy.');

-- --------------------------------------------------------

--
-- Table structure for table `info_section`
--

DROP TABLE IF EXISTS `info_section`;
CREATE TABLE IF NOT EXISTS `info_section` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL,
  `description` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

DROP TABLE IF EXISTS `main_slide`;
CREATE TABLE IF NOT EXISTS `main_slide` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tital` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `subtital` varchar(255) NOT NULL,
  `subtext` varchar(500) NOT NULL,
  `image` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `main_slide`
--

INSERT INTO `main_slide` (`id`, `tital`, `subtital`, `subtext`, `image`) VALUES
(1, 'Enjoy', 'Delicious Food', 'Savor every bite of delicious, wholesome meals that nourish your body and soul. Embrace a healthy lifestyle without giving up taste—discover the joy of eating well and living better every single day.', 'images/hd1.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `message`
--

DROP TABLE IF EXISTS `message`;
CREATE TABLE IF NOT EXISTS `message` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `message`
--

INSERT INTO `message` (`id`, `name`, `email`, `message`) VALUES
(2, 'dev', 'devmakwana@gmail.com', 'asfwsrgwefwrg');

-- --------------------------------------------------------

--
-- Table structure for table `our_story`
--

DROP TABLE IF EXISTS `our_story`;
CREATE TABLE IF NOT EXISTS `our_story` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `paragraph1` text NOT NULL,
  `image` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `our_story`
--

INSERT INTO `our_story` (`id`, `title`, `paragraph1`, `image`) VALUES
(1, 'Our Story', 'HOTEL MIRAMAR began as a humble family-run bhojanalay, where a single tava glowed like a sacred flame and jars of fragrant spices lined \n                    the shelves like treasures from our ancestors. We started as a place to share a home-style meal soon became a gathering spot where neighbors\n                    lingered, stories were exchanged, and every thali carried the blessings of our kitchen.For over nineteen years, we have honored the timeless\n                    rasoi traditions passed down through generations, blending them with thoughtful modern touches.', 'images/hotellogo.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `popular_food`
--

DROP TABLE IF EXISTS `popular_food`;
CREATE TABLE IF NOT EXISTS `popular_food` (
  `id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `price` int NOT NULL,
  `image` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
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

DROP TABLE IF EXISTS `registration`;
CREATE TABLE IF NOT EXISTS `registration` (
  `email` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `phoneno` varchar(10) NOT NULL,
  `gender` varchar(10) NOT NULL,
  `password` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `cpassword` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`email`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `registration`
--

INSERT INTO `registration` (`email`, `phoneno`, `gender`, `password`, `cpassword`) VALUES
('dcu3071@gmail.com', '2435647678', 'Male', '$2y$10$OdjcO0qacyyVcczyHQ7iIehDTqlEwyqxBsXzPu3JSQcfYaCOExRry', '$2y$10$iTMtQ0bJ/GdwKy5r.b40BOtT.WvMBrc/.I/aw5/aYGVNVp9txPf3e'),
('devmailsend26@gmail.com', '1234567890', 'Male', '$2y$10$DCX5AiOWRexoKIZrTZ/tT.zDf7WDMJDoa.uEtHQkf/ybyoV3Q7vW2', '$2y$10$FoNP5DQxK/9Svi7t1gHrd.4/0JYE0iSniorAsv6NGATt74XGhJb6S'),
('devmakwana26104@gmail.com', '2435647678', 'Male', '$2y$10$skcXBTTBVyYd5euo6PKt0eEeCQMf87sE.7pMxMgDfcxKF6wedj60W', '$2y$10$Wp9sx7ipeHioLPrcDgOT9ud2FYtQSDljuHGFhvzI7fNhTjjOdSZWa'),
('siddhiilad@gmail.com', '1234567890', 'Female', '$2y$10$wXa1tb5nplfu5EgcU2T5s.zf7BBaAtpvUmXe/zp4reY.P8gZls9L6', '$2y$10$GzYTXC.7F7C0pORrmpixm.iwnSqfGSWuGW0avcl4tHY2hg4ZfreSO');

-- --------------------------------------------------------

--
-- Table structure for table `timeline`
--

DROP TABLE IF EXISTS `timeline`;
CREATE TABLE IF NOT EXISTS `timeline` (
  `id` int NOT NULL AUTO_INCREMENT,
  `year` varchar(10) NOT NULL,
  `event_title` varchar(255) NOT NULL,
  `testimonial` text NOT NULL,
  `person_name` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `timeline`
--

INSERT INTO `timeline` (`id`, `year`, `event_title`, `testimonial`, `person_name`) VALUES
(1, '1998', 'Opened as a family tandoor', 'The aromas brought my family back together.', 'Early guest'),
(2, '2015', 'Renovation & expanded menu', 'The new menu is exciting while still comforting.', 'Food critic'),
(3, '2024', 'Awarded Best Regional Cuisine', 'A perfect blend of tradition and flair.', 'City Food Guild');

-- --------------------------------------------------------

--
-- Table structure for table `why_choose_us`
--

DROP TABLE IF EXISTS `why_choose_us`;
CREATE TABLE IF NOT EXISTS `why_choose_us` (
  `id` int NOT NULL,
  `title` varchar(100) NOT NULL,
  `description` varchar(255) NOT NULL,
  `image` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `why_choose_us`
--

INSERT INTO `why_choose_us` (`id`, `title`, `description`, `image`) VALUES
(0, 'German Salad', 'Fresh-picked perfection tossed in olive oil and love.', 'images/x1.jpg'),
(1, 'Cucumber Avocado Salad', 'Simplicity, flavor, and health wrapped in green goodness.', 'images/x2.jpg'),
(2, 'Tomato Cucumber Feta Salad', 'Cool cucumbers and bold tomatoes—freshness that speaks for itself.', 'images/x3.jpg');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
