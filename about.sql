-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2026 at 09:34 AM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13
USE learnbridge_db;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `learnbridge_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `about`
--
DROP TABLE IF EXISTS `about`;

CREATE TABLE `about` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `member_name` varchar(100) NOT NULL,
  `project1_contribution` text DEFAULT NULL,
  `project2_contribution` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `about`
--

INSERT INTO `about` (`id`, `student_id`, `member_name`, `project1_contribution`, `project2_contribution`) VALUES
(1, '105706769', 'Nguyễn Trí Dũng', 'Developed index.html (homepage) and section 6 of styles.css. Created the homepage logo, slogan, banner image, search box, benefits cards, job position cards, recruitment process table with merged cells, application call-to-action, and footer links to Jira, GitHub and email. Divided tasks among team members, created the group GitHub repository and Jira board, and guided members in completing their tasks. Made 9 commits on the main branch.', 'Implemented Login and Logout functionality (login.php, logout.php, auth_check.inc) and developed manage.php.'),
(2, '106911603', 'Nguyễn Hữu Bình Minh', 'Developed jobs.html and the Global and Jobs sections in styles.css.', 'Developed header.inc, nav.inc, footer.inc, settings.php, jobs.sql, jobs.php, job_functions.inc, search.php, search_form.inc, home_jobs.inc, .htaccess and styles.css. Converted index.html, apply.html and about.html into PHP files.'),
(3, '106234614', 'Nguyễn Bá Thành Trung', 'Developed apply.html.', 'Developed apply.php, process_eoi and the Apply/EOI database.'),
(4, '105548974', 'Vũ Minh Việt', 'Developed about.html and section 8 of styles.css.', 'Developed about.php and the database for the About page.');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `about`
--
ALTER TABLE `about`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `about`
--
ALTER TABLE `about`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
