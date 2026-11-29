-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 29, 2026 at 03:17 AM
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
-- Database: `school`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_levels`
--

CREATE TABLE `academic_levels` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `level_key` varchar(30) NOT NULL,
  `level_name` varchar(60) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `academic_levels`
--

INSERT INTO `academic_levels` (`id`, `school_id`, `level_key`, `level_name`, `is_active`, `created_at`) VALUES
(2, 6, 'nursery', 'Nursery', 1, '2026-10-14 12:18:43'),
(3, 6, 'primary', 'Primary', 1, '2026-10-14 12:18:48'),
(4, 6, 'olevel', 'O\'Level', 1, '2026-10-14 12:18:50'),
(5, 6, 'alevel', 'A\'Level', 1, '2026-10-14 12:18:52');

-- --------------------------------------------------------

--
-- Table structure for table `academic_years`
--

CREATE TABLE `academic_years` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `year_name` varchar(20) NOT NULL,
  `status` varchar(10) NOT NULL DEFAULT 'open',
  `started_at` datetime DEFAULT current_timestamp(),
  `closed_at` datetime DEFAULT NULL,
  `closed_by` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `academic_years`
--

INSERT INTO `academic_years` (`id`, `school_id`, `year_name`, `status`, `started_at`, `closed_at`, `closed_by`) VALUES
(1, 6, '2026-2027', 'open', '2026-11-25 13:39:54', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `account_holders`
--

CREATE TABLE `account_holders` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `employee_code` varchar(40) DEFAULT NULL,
  `full_name` varchar(150) NOT NULL,
  `phone_number` varchar(40) NOT NULL,
  `self_email` varchar(150) DEFAULT NULL,
  `work_email` varchar(150) DEFAULT NULL,
  `payment_method` varchar(60) NOT NULL DEFAULT 'MoMo',
  `payment_account` varchar(120) DEFAULT NULL,
  `role_title` varchar(100) NOT NULL DEFAULT 'Accountant',
  `password_hash` varchar(255) NOT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `account_holders`
--

INSERT INTO `account_holders` (`id`, `school_id`, `employee_code`, `full_name`, `phone_number`, `self_email`, `work_email`, `payment_method`, `payment_account`, `role_title`, `password_hash`, `photo`, `status`, `created_at`, `updated_at`) VALUES
(2, 6, 'ACH-6-F81CD', 'Bienvenue', '+250 798 779 180', 'bienvenue@gmail.com', 'bienvenue@gmail.com', 'MoMo', '+250 798 779 180', 'Dean of Discipline', '$2y$10$c0OgtobGgRp.0X4WCzGWIOdGCZKTLkPdjOUDh9DRZb8egNeleBfbi', 'uploads/account_holders/ah_6_6b070cb57d8870.92700581.jpg', 'active', '2026-11-25 18:28:37', '2026-11-25 21:25:46'),
(3, 6, 'ACH-6-3A55D', 'Benimana mark', '+250 739 128 818', 'benimana@gmail.com', 'dnzasengamungu@gmail.com', 'MoMo', '+250 739 128 818', 'Patron', '$2y$10$aiB5kANVAsxre/Wfx5IGze5Mra5.Hu.X99WTYvLu2ObGiPOtZ2CT6', '', 'active', '2026-11-25 21:33:46', '2026-11-25 22:31:17'),
(4, 6, 'ACH-6-5A48A', 'matron', '+250787172243', 'uwiragiyeemeritha8@gmail.com', 'emerithauwiragiye7@gmail.com', 'MoMo', '+250787172243', 'Matron', '$2y$10$SPhR.5AL/C0srlPRkxb4detAa9ZYp5YzBwgmtPO0291vn2BPoXVey', '', 'active', '2026-11-25 23:02:19', '2026-11-25 23:02:19'),
(5, 6, 'ACH-6-55070', 'Stocker manajeri', '+250792736300', 'stock@gmail.com', 'alberitinenizeyimana@gmail.com', 'BK Bank', '+250792736300', 'Stock Manager', '$2y$10$Kugh.7DQhlvwxLOFA1yz8.Y3Rv6eOO.FfgsoRd/PkD3YUs7HGH0XK', '', 'active', '2026-11-25 23:03:21', '2026-11-25 23:03:21'),
(6, 6, 'ACH-6-E545A', 'library', '0780000000', 'library@gmail.com', 'library@gmail.com', 'MoMo', '0780000000', 'Librarian', '$2y$10$g1I0vHMtWLookSURxe7uEO9sDLq0G8j/N25w8DJziF28wqQV4l8pi', '', 'active', '2026-11-25 23:04:31', '2026-11-25 23:04:31'),
(7, 6, 'ACH-6-93828', 'perefe', '+250791122221', 'perefe@gmail.com', 'perefe@gmail.com', 'MoMo', '+250791122221', 'Dean of Discipline', '$2y$10$esNK15N4fCaQdM1U6h3OMeoJDIScnXljSH1RhmwV57fmRbD89gIye', '', 'active', '2026-11-25 23:05:18', '2026-11-25 23:05:18'),
(8, 6, 'ACH-6-83F07', 'accountant', '+250798393593', 'accountant@gmail.com', 'accountant@gmail.com', 'BK Bank', '+250798393593', 'Accountant', '$2y$10$IVnhlQ68xI/RTg/W85b9s.CtGprHfgo/cTxUsQC2ynIB9DfuuTBG2', '', 'active', '2026-11-25 23:06:12', '2026-11-25 23:06:12');

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `verified` tinyint(1) NOT NULL DEFAULT 0,
  `otp_code` varchar(6) DEFAULT NULL,
  `otp_expires_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `name`, `email`, `phone`, `password`, `verified`, `otp_code`, `otp_expires_at`, `created_at`, `updated_at`) VALUES
(1, 'Nzasengamungu David', 'nzasengamungudavid@gmail.com', '0798393592', '$2y$10$Wxc4JK4edwwRlskfPTuO2u/Vcm/dLnQFgM3GWVYADAdqbXkcAJQPW', 1, NULL, NULL, '2026-09-20 09:34:55', '2026-10-14 11:39:19'),
(2, 'AHIMANA John', 'benimanamark@gmail.com', '0782790686', '$2y$10$ckiW.GiyawzL02/54Kah/Oxzl3A8K/Hs/vsLhgF2Q8JkZKMyUQwOy', 1, NULL, NULL, '2026-09-20 18:49:05', '2026-09-20 19:20:34');

-- --------------------------------------------------------

--
-- Table structure for table `admin_announcements`
--

CREATE TABLE `admin_announcements` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `sender_name` varchar(150) NOT NULL DEFAULT 'System',
  `title` varchar(200) NOT NULL,
  `body` text NOT NULL,
  `priority` enum('normal','high','urgent') NOT NULL DEFAULT 'normal',
  `audience` enum('schools','parents','all') NOT NULL DEFAULT 'all',
  `scope_type` enum('all','school','parent') NOT NULL DEFAULT 'all',
  `scope_school_id` int(11) DEFAULT NULL,
  `scope_parent_id` int(11) DEFAULT NULL,
  `total_recipients` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_announcements`
--

INSERT INTO `admin_announcements` (`id`, `admin_id`, `sender_name`, `title`, `body`, `priority`, `audience`, `scope_type`, `scope_school_id`, `scope_parent_id`, `total_recipients`, `created_at`) VALUES
(1, 1, 'Nzasengamungu David', 'Test', 'Heyy', 'urgent', 'schools', 'school', 6, NULL, 1, '2026-10-14 22:38:46'),
(2, 1, 'Nzasengamungu David', 'Send it to see', 'Send it to see\r\nforward also to teachers', 'high', 'schools', 'school', 6, NULL, 1, '2026-10-14 23:04:30'),
(3, 1, 'Nzasengamungu David', 'UPDATE OF SYSTEM', 'System is going to be updated so be patients for some functionality that may fail to work\n📍 Online', 'normal', 'schools', 'all', NULL, NULL, 1, '2026-10-15 18:16:07'),
(4, 1, 'Nzasengamungu David', 'System Functionality Testing', 'We shall implement the report system for the Educ-Bridge system \r\nso try to make attendance of you school students and insert marks according to school timeline to test well. Thanks\n\n⏰ Starts at 20:30 – 00:00\n📍 Edu-ridge platiform workispace for local host', 'normal', 'all', 'all', NULL, NULL, 3, '2026-11-22 14:03:13');

-- --------------------------------------------------------

--
-- Table structure for table `admin_announcement_recipients`
--

CREATE TABLE `admin_announcement_recipients` (
  `id` int(11) NOT NULL,
  `announcement_id` int(11) NOT NULL,
  `recipient_type` enum('school','parent') NOT NULL,
  `recipient_id` int(11) NOT NULL,
  `recipient_name` varchar(150) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `delivered_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_announcement_recipients`
--

INSERT INTO `admin_announcement_recipients` (`id`, `announcement_id`, `recipient_type`, `recipient_id`, `recipient_name`, `is_read`, `read_at`, `delivered_at`) VALUES
(2, 2, 'school', 6, 'Lycee De kicukiro APADE', 1, '2026-10-14 23:04:51', '2026-10-14 23:04:30'),
(3, 3, 'school', 6, 'Lycee De kicukiro APADE', 1, '2026-11-22 14:33:37', '2026-10-15 18:16:08'),
(4, 4, 'school', 6, 'Lycee De kicukiro APADE', 1, '2026-11-25 17:25:14', '2026-11-22 14:03:13'),
(5, 4, 'school', 7, 'EP Kiryi', 0, NULL, '2026-11-22 14:03:13'),
(6, 4, 'school', 8, 'Groupe scolaire APAPEC', 0, NULL, '2026-11-22 14:03:13');

-- --------------------------------------------------------

--
-- Table structure for table `admin_events`
--

CREATE TABLE `admin_events` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `priority` enum('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
  `status` enum('scheduled','in_progress','done','cancelled') NOT NULL DEFAULT 'scheduled',
  `as_announcement` tinyint(1) NOT NULL DEFAULT 0,
  `announcement_id` int(11) DEFAULT NULL,
  `audience` enum('schools','parents','all') DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_events`
--

INSERT INTO `admin_events` (`id`, `admin_id`, `title`, `description`, `event_date`, `start_time`, `end_time`, `location`, `priority`, `status`, `as_announcement`, `announcement_id`, `audience`, `created_at`) VALUES
(1, 1, 'UPDATE OF SYSTEM', 'System is going to be updated so be patients for some functionality that may fail to work', '2026-10-16', NULL, NULL, 'Online', 'normal', 'scheduled', 1, 3, '', '2026-10-15 18:16:08'),
(2, 1, 'System Functionality Testing', 'We shall implement the report system for the Educ-Bridge system \r\nso try to make attendance of you school students and insert marks according to school timeline to test well. Thanks', '2026-11-29', '20:30:00', '00:00:00', 'Edu-ridge platiform workispace for local host', 'normal', 'scheduled', 1, 4, 'all', '2026-11-22 14:03:13');

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

CREATE TABLE `applications` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `reference_no` varchar(40) NOT NULL,
  `student_name` varchar(150) NOT NULL,
  `dob` date NOT NULL,
  `sex` enum('Male','Female') NOT NULL,
  `level` enum('Nursery','Primary','O_Level','A_Level') NOT NULL,
  `class_id` int(11) NOT NULL,
  `recent_school` varchar(180) DEFAULT NULL,
  `recent_marks` varchar(40) DEFAULT NULL,
  `response_email` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `status` enum('pending','approved','admitted','rejected') NOT NULL DEFAULT 'pending',
  `decided_at` datetime DEFAULT NULL,
  `decision_note` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `applications`
--

INSERT INTO `applications` (`id`, `school_id`, `reference_no`, `student_name`, `dob`, `sex`, `level`, `class_id`, `recent_school`, `recent_marks`, `response_email`, `phone`, `status`, `decided_at`, `decision_note`, `created_at`) VALUES
(1, 6, 'APP-50-6344', 'MBABAZI Teddy', '2018-10-17', 'Male', 'Primary', 18, 'MUHORO', '94', 'nzasengamungudavid@gmail.com', NULL, 'pending', NULL, NULL, '2026-10-15 11:53:54'),
(2, 6, 'APP-50-2558', 'Nzasengamungu David', '2007-07-15', 'Male', 'Nursery', 15, 'MUHORORO', '78', 'nzasengamungudavid@gmail.com', '0798393592', 'rejected', '2026-10-15 13:57:39', '', '2026-10-15 12:04:45'),
(3, 6, 'APP-50-5928', 'Nzasengamungu David', '2011-08-06', 'Male', 'O_Level', 19, 'kicukoro high school', '90', 'nzasengamungudavid@gmail.com', '0798393592', 'pending', NULL, NULL, '2026-11-20 21:14:57');

-- --------------------------------------------------------

--
-- Table structure for table `application_intakes`
--

CREATE TABLE `application_intakes` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `levels` varchar(120) NOT NULL DEFAULT '',
  `class_ids` text NOT NULL,
  `mode` enum('closed','open','scheduled') NOT NULL DEFAULT 'closed',
  `opens_at` datetime DEFAULT NULL,
  `closes_at` datetime DEFAULT NULL,
  `note` varchar(500) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `application_settings`
--

CREATE TABLE `application_settings` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `academic_year` varchar(20) NOT NULL DEFAULT '',
  `levels` varchar(120) NOT NULL DEFAULT '',
  `class_ids` text NOT NULL DEFAULT '',
  `mode` enum('closed','open','scheduled') NOT NULL DEFAULT 'closed',
  `opens_at` datetime DEFAULT NULL,
  `closes_at` datetime DEFAULT NULL,
  `note` varchar(500) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `application_settings`
--

INSERT INTO `application_settings` (`id`, `school_id`, `academic_year`, `levels`, `class_ids`, `mode`, `opens_at`, `closes_at`, `note`, `updated_at`) VALUES
(1, 6, '2026', 'Nursery,Primary,O_Level,A_Level', '15,16,17,18,19,20', 'open', NULL, NULL, '', '2026-10-15 11:25:52');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `att_date` date NOT NULL,
  `status` enum('present','absent','late','excused') NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `school_id`, `class_id`, `student_id`, `teacher_id`, `att_date`, `status`, `note`, `created_at`) VALUES
(6, 6, 24, 8, 11, '2026-11-22', 'present', NULL, '2026-11-22 17:15:29'),
(7, 6, 24, 9, 11, '2026-11-22', 'present', NULL, '2026-11-22 17:15:30'),
(8, 6, 24, 10, 11, '2026-11-22', 'present', NULL, '2026-11-22 17:15:30'),
(9, 6, 24, 11, 11, '2026-11-22', 'present', NULL, '2026-11-22 17:15:30'),
(10, 6, 24, 12, 11, '2026-11-22', 'present', NULL, '2026-11-22 17:15:30'),
(11, 6, 24, 13, 11, '2026-11-22', 'present', NULL, '2026-11-22 17:15:30'),
(12, 6, 24, 14, 11, '2026-11-22', 'absent', NULL, '2026-11-22 17:15:30'),
(13, 6, 24, 15, 11, '2026-11-22', 'present', NULL, '2026-11-22 17:15:30'),
(14, 6, 24, 16, 11, '2026-11-22', 'late', NULL, '2026-11-22 17:15:30'),
(15, 6, 24, 17, 11, '2026-11-22', 'excused', NULL, '2026-11-22 17:15:30');

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `level` enum('Nursery','Primary','O_Level','A_Level') NOT NULL,
  `year_of_study` varchar(60) DEFAULT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `class_name` varchar(120) NOT NULL,
  `section` varchar(20) DEFAULT NULL,
  `capacity` int(11) DEFAULT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `room` varchar(80) DEFAULT NULL,
  `class_teacher_id` int(11) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`id`, `school_id`, `level`, `year_of_study`, `academic_year`, `class_name`, `section`, `capacity`, `teacher_id`, `room`, `class_teacher_id`, `status`, `created_at`, `updated_at`) VALUES
(24, 6, 'Nursery', NULL, '2026-2027', 'Nursery 1', NULL, 40, 11, 'A-01', 11, 'active', '2026-11-21 21:34:16', '2026-11-25 15:19:51'),
(25, 6, 'Nursery', NULL, '2026-2027', 'Nursery 2', NULL, 40, 12, 'A-02', 12, 'active', '2026-11-21 21:34:16', '2026-11-25 15:19:51'),
(26, 6, 'Nursery', NULL, '2026-2027', 'Nursery 3', NULL, 40, 13, 'A-03', 13, 'active', '2026-11-21 21:34:16', '2026-11-25 15:19:51'),
(27, 6, 'Primary', NULL, '2026-2027', 'Primary 1', NULL, 50, 16, 'B-01', 16, 'active', '2026-11-21 21:34:16', '2026-11-25 15:19:51'),
(28, 6, 'Primary', NULL, '2026-2027', 'Primary 2', NULL, 50, 17, 'B-02', 17, 'active', '2026-11-21 21:34:16', '2026-11-25 15:19:51'),
(29, 6, 'Primary', NULL, '2026-2027', 'Primary 3', NULL, 50, 18, 'B-03', 18, 'active', '2026-11-21 21:34:16', '2026-11-25 15:19:51'),
(30, 6, 'Primary', NULL, '2026-2027', 'Primary 4', NULL, 50, 19, 'B-04', 19, 'active', '2026-11-21 21:34:16', '2026-11-25 15:19:51'),
(31, 6, 'Primary', NULL, '2026-2027', 'Primary 5', NULL, 50, 20, 'B-05', 20, 'active', '2026-11-21 21:34:16', '2026-11-25 15:19:51'),
(32, 6, 'Primary', NULL, '2026-2027', 'Primary 6', NULL, 50, 21, 'B-06', 21, 'active', '2026-11-21 21:34:16', '2026-11-25 15:19:51'),
(33, 6, 'O_Level', 'Senior 1', '2026-2027', 'Senior 1', NULL, 45, 23, 'C-01', 23, 'active', '2026-11-21 21:34:16', '2026-11-25 15:19:51'),
(34, 6, 'O_Level', 'Senior 2', '2026-2027', 'Senior 2', NULL, 45, 24, 'C-02', 24, 'active', '2026-11-21 21:34:16', '2026-11-25 15:19:51'),
(35, 6, 'O_Level', 'Senior 3', '2026-2027', 'Senior 3', NULL, 45, 25, 'C-03', 25, 'active', '2026-11-21 21:34:16', '2026-11-25 15:19:51'),
(51, 6, 'Primary', 'Primary 1', '2026-2027', 'Primary 1', NULL, 0, 10, NULL, 10, 'active', '2026-11-21 22:29:45', '2026-11-25 15:19:51'),
(67, 6, 'A_Level', 'Senior 4', '2026-2027', 'Senior 4 MCB', 'MCB', 35, 33, 'D-01', 33, 'active', '2026-11-21 23:29:14', '2026-11-25 15:19:51'),
(68, 6, 'A_Level', 'Senior 4', '2026-2027', 'Senior 4 PCB', 'PCB', 35, 34, 'D-02', 34, 'active', '2026-11-21 23:29:14', '2026-11-25 15:19:51'),
(69, 6, 'A_Level', 'Senior 4', '2026-2027', 'Senior 4 MEG', 'MEG', 35, 35, 'D-03', 35, 'active', '2026-11-21 23:29:14', '2026-11-25 15:19:51'),
(70, 6, 'A_Level', 'Senior 4', '2026-2027', 'Senior 4 MCE', 'MCE', 35, 36, 'D-04', 36, 'active', '2026-11-21 23:29:14', '2026-11-25 15:19:51'),
(71, 6, 'A_Level', 'Senior 4', '2026-2027', 'Senior 4 PCM', 'PCM', 35, 37, 'D-05', 37, 'active', '2026-11-21 23:29:14', '2026-11-25 15:19:51'),
(72, 6, 'A_Level', 'Senior 5', '2026-2027', 'Senior 5 MCB', 'MCB', 35, 33, 'E-01', 33, 'active', '2026-11-21 23:29:14', '2026-11-25 15:19:51'),
(73, 6, 'A_Level', 'Senior 5', '2026-2027', 'Senior 5 PCB', 'PCB', 35, 34, 'E-02', 34, 'active', '2026-11-21 23:29:14', '2026-11-25 15:19:51'),
(74, 6, 'A_Level', 'Senior 5', '2026-2027', 'Senior 5 MEG', 'MEG', 35, 35, 'E-03', 35, 'active', '2026-11-21 23:29:14', '2026-11-25 15:19:51'),
(75, 6, 'A_Level', 'Senior 5', '2026-2027', 'Senior 5 MCE', 'MCE', 35, 36, 'E-04', 36, 'active', '2026-11-21 23:29:14', '2026-11-25 15:19:51'),
(76, 6, 'A_Level', 'Senior 5', '2026-2027', 'Senior 5 PCM', 'PCM', 35, 37, 'E-05', 37, 'active', '2026-11-21 23:29:14', '2026-11-25 15:19:51'),
(77, 6, 'A_Level', 'Senior 6', '2026-2027', 'Senior 6 MCB', 'MCB', 35, 33, 'F-01', 33, 'active', '2026-11-21 23:29:14', '2026-11-25 15:19:51'),
(78, 6, 'A_Level', 'Senior 6', '2026-2027', 'Senior 6 PCB', 'PCB', 35, 34, 'F-02', 34, 'active', '2026-11-21 23:29:14', '2026-11-25 15:19:51'),
(79, 6, 'A_Level', 'Senior 6', '2026-2027', 'Senior 6 MEG', 'MEG', 35, 35, 'F-03', 35, 'active', '2026-11-21 23:29:14', '2026-11-25 15:19:51'),
(80, 6, 'A_Level', 'Senior 6', '2026-2027', 'Senior 6 MCE', 'MCE', 35, 36, 'F-04', 36, 'active', '2026-11-21 23:29:14', '2026-11-25 15:19:51'),
(81, 6, 'A_Level', 'Senior 6', '2026-2027', 'Senior 6 PCM', 'PCM', 35, 37, 'F-05', 37, 'active', '2026-11-21 23:29:14', '2026-11-25 15:19:51');

-- --------------------------------------------------------

--
-- Table structure for table `class_sections`
--

CREATE TABLE `class_sections` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `base_name` varchar(120) NOT NULL,
  `level` varchar(20) NOT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `last_letter` varchar(2) DEFAULT 'A',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `custom_classes`
--

CREATE TABLE `custom_classes` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `level` varchar(20) NOT NULL,
  `year_of_study` varchar(80) DEFAULT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `class_label` varchar(120) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `custom_classes`
--

INSERT INTO `custom_classes` (`id`, `school_id`, `level`, `year_of_study`, `academic_year`, `class_label`, `created_at`) VALUES
(1, 5, 'Primary', 'Primary 1', '2026-2027', 'P1 B', '2026-09-23 15:53:40'),
(2, 6, 'O_Level', 'Senior 1', '2025-2026', 'Senior 2', '2026-11-20 19:41:02'),
(3, 6, 'Primary', 'Primary 1', '2026-2027', 'Primary 1', '2026-11-21 22:29:46'),
(4, 6, 'Nursery', 'Nursery 1', '2025-2026', 'Nursery 1', '2026-11-23 18:22:37');

-- --------------------------------------------------------

--
-- Table structure for table `custom_year_of_study`
--

CREATE TABLE `custom_year_of_study` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `level` varchar(20) NOT NULL,
  `label` varchar(80) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `custom_year_of_study`
--

INSERT INTO `custom_year_of_study` (`id`, `school_id`, `level`, `label`, `created_at`) VALUES
(2, 6, 'O_Level', 'Senior 1', '2026-11-20 19:41:02'),
(3, 6, 'Primary', 'Primary 1', '2026-11-21 22:29:46'),
(4, 6, 'Nursery', 'Nursery 1', '2026-11-23 18:22:37');

-- --------------------------------------------------------

--
-- Table structure for table `dormitories`
--

CREATE TABLE `dormitories` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `gender` enum('male','female') NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dormitories`
--

INSERT INTO `dormitories` (`id`, `school_id`, `name`, `gender`, `created_at`) VALUES
(1, 6, 'Boys Dormitory Block', 'male', '2026-11-29 00:35:01'),
(2, 6, 'Girls Dormitory Block', 'female', '2026-11-29 00:40:12');

-- --------------------------------------------------------

--
-- Table structure for table `dormitory_beds`
--

CREATE TABLE `dormitory_beds` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `bed_number` varchar(50) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `status` enum('empty','occupied') DEFAULT 'empty',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dormitory_beds`
--

INSERT INTO `dormitory_beds` (`id`, `room_id`, `bed_number`, `student_id`, `status`, `created_at`) VALUES
(1, 1, 'Bed 1', 7, 'occupied', '2026-11-29 00:35:01'),
(2, 1, 'Bed 2', NULL, 'empty', '2026-11-29 00:35:01'),
(3, 1, 'Bed 3', NULL, 'empty', '2026-11-29 00:35:01'),
(4, 1, 'Bed 4', NULL, 'empty', '2026-11-29 00:35:01'),
(5, 1, 'Bed 5', NULL, 'empty', '2026-11-29 00:35:02'),
(6, 1, 'Bed 6', NULL, 'empty', '2026-11-29 00:35:02'),
(7, 1, 'Bed 7', NULL, 'empty', '2026-11-29 00:35:02'),
(8, 1, 'Bed 8', NULL, 'empty', '2026-11-29 00:35:02'),
(9, 1, 'Bed 9', NULL, 'empty', '2026-11-29 00:35:02'),
(10, 1, 'Bed 10', NULL, 'empty', '2026-11-29 00:35:02'),
(11, 1, 'Bed 11', NULL, 'empty', '2026-11-29 00:35:02'),
(12, 1, 'Bed 12', NULL, 'empty', '2026-11-29 00:35:02'),
(13, 1, 'Bed 13', NULL, 'empty', '2026-11-29 00:35:02'),
(14, 1, 'Bed 14', NULL, 'empty', '2026-11-29 00:35:02'),
(15, 1, 'Bed 15', NULL, 'empty', '2026-11-29 00:35:02'),
(16, 1, 'Bed 16', NULL, 'empty', '2026-11-29 00:35:02'),
(17, 1, 'Bed 17', NULL, 'empty', '2026-11-29 00:35:02'),
(18, 1, 'Bed 18', NULL, 'empty', '2026-11-29 00:35:02'),
(19, 1, 'Bed 19', NULL, 'empty', '2026-11-29 00:35:02'),
(20, 1, 'Bed 20', NULL, 'empty', '2026-11-29 00:35:02'),
(21, 1, 'Bed 21', NULL, 'empty', '2026-11-29 00:35:02'),
(22, 1, 'Bed 22', NULL, 'empty', '2026-11-29 00:35:02'),
(23, 1, 'Bed 23', NULL, 'empty', '2026-11-29 00:35:02'),
(24, 1, 'Bed 24', NULL, 'empty', '2026-11-29 00:35:02'),
(25, 1, 'Bed 25', NULL, 'empty', '2026-11-29 00:35:02'),
(26, 1, 'Bed 26', NULL, 'empty', '2026-11-29 00:35:02'),
(27, 1, 'Bed 27', NULL, 'empty', '2026-11-29 00:35:02'),
(28, 1, 'Bed 28', NULL, 'empty', '2026-11-29 00:35:02'),
(29, 1, 'Bed 29', NULL, 'empty', '2026-11-29 00:35:02'),
(30, 1, 'Bed 30', NULL, 'empty', '2026-11-29 00:35:02'),
(31, 1, 'Bed 31', NULL, 'empty', '2026-11-29 00:35:03'),
(32, 1, 'Bed 32', NULL, 'empty', '2026-11-29 00:35:03'),
(33, 1, 'Bed 33', NULL, 'empty', '2026-11-29 00:35:03'),
(34, 1, 'Bed 34', NULL, 'empty', '2026-11-29 00:35:03'),
(35, 1, 'Bed 35', NULL, 'empty', '2026-11-29 00:35:03'),
(36, 1, 'Bed 36', NULL, 'empty', '2026-11-29 00:35:03'),
(37, 1, 'Bed 37', NULL, 'empty', '2026-11-29 00:35:03'),
(38, 1, 'Bed 38', NULL, 'empty', '2026-11-29 00:35:03'),
(39, 1, 'Bed 39', NULL, 'empty', '2026-11-29 00:35:03'),
(40, 1, 'Bed 40', NULL, 'empty', '2026-11-29 00:35:03'),
(41, 1, 'Bed 41', NULL, 'empty', '2026-11-29 00:35:03'),
(42, 1, 'Bed 42', NULL, 'empty', '2026-11-29 00:35:03'),
(43, 1, 'Bed 43', NULL, 'empty', '2026-11-29 00:35:03'),
(44, 1, 'Bed 44', NULL, 'empty', '2026-11-29 00:35:04'),
(45, 1, 'Bed 45', NULL, 'empty', '2026-11-29 00:35:04'),
(46, 1, 'Bed 46', NULL, 'empty', '2026-11-29 00:35:04'),
(47, 1, 'Bed 47', NULL, 'empty', '2026-11-29 00:35:04'),
(48, 1, 'Bed 48', NULL, 'empty', '2026-11-29 00:35:04'),
(49, 1, 'Bed 49', NULL, 'empty', '2026-11-29 00:35:04'),
(50, 1, 'Bed 50', NULL, 'empty', '2026-11-29 00:35:04'),
(51, 1, 'Bed 51', NULL, 'empty', '2026-11-29 00:35:04'),
(52, 1, 'Bed 52', NULL, 'empty', '2026-11-29 00:35:04'),
(53, 1, 'Bed 53', NULL, 'empty', '2026-11-29 00:35:04'),
(54, 1, 'Bed 54', NULL, 'empty', '2026-11-29 00:35:04'),
(55, 1, 'Bed 55', NULL, 'empty', '2026-11-29 00:35:04'),
(56, 1, 'Bed 56', NULL, 'empty', '2026-11-29 00:35:04'),
(57, 1, 'Bed 57', NULL, 'empty', '2026-11-29 00:35:04'),
(58, 1, 'Bed 58', NULL, 'empty', '2026-11-29 00:35:04'),
(59, 1, 'Bed 59', NULL, 'empty', '2026-11-29 00:35:04'),
(60, 1, 'Bed 60', NULL, 'empty', '2026-11-29 00:35:04'),
(61, 1, 'Bed 61', NULL, 'empty', '2026-11-29 00:35:05'),
(62, 1, 'Bed 62', NULL, 'empty', '2026-11-29 00:35:05'),
(63, 1, 'Bed 63', NULL, 'empty', '2026-11-29 00:35:05'),
(64, 1, 'Bed 64', NULL, 'empty', '2026-11-29 00:35:05'),
(65, 1, 'Bed 65', NULL, 'empty', '2026-11-29 00:35:05'),
(66, 1, 'Bed 66', NULL, 'empty', '2026-11-29 00:35:05'),
(67, 1, 'Bed 67', NULL, 'empty', '2026-11-29 00:35:05'),
(68, 1, 'Bed 68', NULL, 'empty', '2026-11-29 00:35:05'),
(69, 1, 'Bed 69', NULL, 'empty', '2026-11-29 00:35:05'),
(70, 1, 'Bed 70', NULL, 'empty', '2026-11-29 00:35:05'),
(71, 1, 'Bed 71', NULL, 'empty', '2026-11-29 00:35:05'),
(72, 1, 'Bed 72', NULL, 'empty', '2026-11-29 00:35:05'),
(73, 1, 'Bed 73', NULL, 'empty', '2026-11-29 00:35:05'),
(74, 1, 'Bed 74', NULL, 'empty', '2026-11-29 00:35:05'),
(75, 1, 'Bed 75', NULL, 'empty', '2026-11-29 00:35:05'),
(76, 1, 'Bed 76', NULL, 'empty', '2026-11-29 00:35:05'),
(77, 1, 'Bed 77', NULL, 'empty', '2026-11-29 00:35:05'),
(78, 1, 'Bed 78', NULL, 'empty', '2026-11-29 00:35:05'),
(79, 1, 'Bed 79', NULL, 'empty', '2026-11-29 00:35:05'),
(80, 1, 'Bed 80', NULL, 'empty', '2026-11-29 00:35:05'),
(81, 2, 'Bed 1', NULL, 'empty', '2026-11-29 00:35:51'),
(82, 2, 'Bed 2', NULL, 'empty', '2026-11-29 00:35:51'),
(83, 2, 'Bed 3', NULL, 'empty', '2026-11-29 00:35:51'),
(84, 2, 'Bed 4', NULL, 'empty', '2026-11-29 00:35:51'),
(85, 2, 'Bed 5', NULL, 'empty', '2026-11-29 00:35:51'),
(86, 2, 'Bed 6', NULL, 'empty', '2026-11-29 00:35:51'),
(87, 2, 'Bed 7', NULL, 'empty', '2026-11-29 00:35:51'),
(88, 2, 'Bed 8', NULL, 'empty', '2026-11-29 00:35:51'),
(89, 2, 'Bed 9', NULL, 'empty', '2026-11-29 00:35:51'),
(90, 2, 'Bed 10', NULL, 'empty', '2026-11-29 00:35:51'),
(91, 2, 'Bed 11', NULL, 'empty', '2026-11-29 00:35:51'),
(92, 2, 'Bed 12', NULL, 'empty', '2026-11-29 00:35:51'),
(93, 2, 'Bed 13', NULL, 'empty', '2026-11-29 00:35:51'),
(94, 2, 'Bed 14', NULL, 'empty', '2026-11-29 00:35:51'),
(95, 2, 'Bed 15', NULL, 'empty', '2026-11-29 00:35:51'),
(96, 2, 'Bed 16', NULL, 'empty', '2026-11-29 00:35:51'),
(97, 2, 'Bed 17', NULL, 'empty', '2026-11-29 00:35:51'),
(98, 2, 'Bed 18', NULL, 'empty', '2026-11-29 00:35:51'),
(99, 2, 'Bed 19', NULL, 'empty', '2026-11-29 00:35:51'),
(100, 2, 'Bed 20', NULL, 'empty', '2026-11-29 00:35:51'),
(101, 2, 'Bed 21', NULL, 'empty', '2026-11-29 00:35:51'),
(102, 2, 'Bed 22', NULL, 'empty', '2026-11-29 00:35:51'),
(103, 2, 'Bed 23', NULL, 'empty', '2026-11-29 00:35:51'),
(104, 2, 'Bed 24', NULL, 'empty', '2026-11-29 00:35:51'),
(105, 2, 'Bed 25', NULL, 'empty', '2026-11-29 00:35:51'),
(106, 2, 'Bed 26', NULL, 'empty', '2026-11-29 00:35:51'),
(107, 2, 'Bed 27', NULL, 'empty', '2026-11-29 00:35:51'),
(108, 2, 'Bed 28', NULL, 'empty', '2026-11-29 00:35:51'),
(109, 2, 'Bed 29', NULL, 'empty', '2026-11-29 00:35:51'),
(110, 2, 'Bed 30', NULL, 'empty', '2026-11-29 00:35:51'),
(111, 2, 'Bed 31', NULL, 'empty', '2026-11-29 00:35:51'),
(112, 2, 'Bed 32', NULL, 'empty', '2026-11-29 00:35:51'),
(113, 2, 'Bed 33', NULL, 'empty', '2026-11-29 00:35:51'),
(114, 2, 'Bed 34', NULL, 'empty', '2026-11-29 00:35:51'),
(115, 2, 'Bed 35', NULL, 'empty', '2026-11-29 00:35:51'),
(116, 2, 'Bed 36', NULL, 'empty', '2026-11-29 00:35:51'),
(117, 2, 'Bed 37', NULL, 'empty', '2026-11-29 00:35:51'),
(118, 2, 'Bed 38', NULL, 'empty', '2026-11-29 00:35:51'),
(119, 2, 'Bed 39', NULL, 'empty', '2026-11-29 00:35:51'),
(120, 2, 'Bed 40', NULL, 'empty', '2026-11-29 00:35:51'),
(121, 2, 'Bed 41', NULL, 'empty', '2026-11-29 00:35:51'),
(122, 2, 'Bed 42', NULL, 'empty', '2026-11-29 00:35:51'),
(123, 2, 'Bed 43', NULL, 'empty', '2026-11-29 00:35:51'),
(124, 2, 'Bed 44', NULL, 'empty', '2026-11-29 00:35:51'),
(125, 2, 'Bed 45', NULL, 'empty', '2026-11-29 00:35:51'),
(126, 2, 'Bed 46', NULL, 'empty', '2026-11-29 00:35:51'),
(127, 2, 'Bed 47', NULL, 'empty', '2026-11-29 00:35:51'),
(128, 2, 'Bed 48', NULL, 'empty', '2026-11-29 00:35:51'),
(129, 2, 'Bed 49', NULL, 'empty', '2026-11-29 00:35:51'),
(130, 2, 'Bed 50', NULL, 'empty', '2026-11-29 00:35:51'),
(131, 2, 'Bed 51', NULL, 'empty', '2026-11-29 00:35:51'),
(132, 2, 'Bed 52', NULL, 'empty', '2026-11-29 00:35:51'),
(133, 2, 'Bed 53', NULL, 'empty', '2026-11-29 00:35:51'),
(134, 2, 'Bed 54', NULL, 'empty', '2026-11-29 00:35:52'),
(135, 2, 'Bed 55', NULL, 'empty', '2026-11-29 00:35:52'),
(136, 2, 'Bed 56', NULL, 'empty', '2026-11-29 00:35:52'),
(137, 2, 'Bed 57', NULL, 'empty', '2026-11-29 00:35:52'),
(138, 2, 'Bed 58', NULL, 'empty', '2026-11-29 00:35:52'),
(139, 2, 'Bed 59', NULL, 'empty', '2026-11-29 00:35:52'),
(140, 2, 'Bed 60', NULL, 'empty', '2026-11-29 00:35:52'),
(141, 2, 'Bed 61', NULL, 'empty', '2026-11-29 00:35:52'),
(142, 2, 'Bed 62', NULL, 'empty', '2026-11-29 00:35:52'),
(143, 2, 'Bed 63', NULL, 'empty', '2026-11-29 00:35:52'),
(144, 2, 'Bed 64', NULL, 'empty', '2026-11-29 00:35:52'),
(145, 2, 'Bed 65', NULL, 'empty', '2026-11-29 00:35:52'),
(146, 2, 'Bed 66', NULL, 'empty', '2026-11-29 00:35:52'),
(147, 2, 'Bed 67', NULL, 'empty', '2026-11-29 00:35:52'),
(148, 2, 'Bed 68', NULL, 'empty', '2026-11-29 00:35:52'),
(149, 2, 'Bed 69', NULL, 'empty', '2026-11-29 00:35:52'),
(150, 2, 'Bed 70', NULL, 'empty', '2026-11-29 00:35:52'),
(151, 2, 'Bed 71', NULL, 'empty', '2026-11-29 00:35:52'),
(152, 2, 'Bed 72', NULL, 'empty', '2026-11-29 00:35:52'),
(153, 2, 'Bed 73', NULL, 'empty', '2026-11-29 00:35:52'),
(154, 2, 'Bed 74', NULL, 'empty', '2026-11-29 00:35:53'),
(155, 2, 'Bed 75', NULL, 'empty', '2026-11-29 00:35:53'),
(156, 2, 'Bed 76', NULL, 'empty', '2026-11-29 00:35:53'),
(157, 2, 'Bed 77', NULL, 'empty', '2026-11-29 00:35:53'),
(158, 2, 'Bed 78', NULL, 'empty', '2026-11-29 00:35:53'),
(159, 2, 'Bed 79', NULL, 'empty', '2026-11-29 00:35:53'),
(160, 2, 'Bed 80', NULL, 'empty', '2026-11-29 00:35:53'),
(161, 3, 'Bed 1', NULL, 'empty', '2026-11-29 00:40:12'),
(162, 3, 'Bed 2', NULL, 'empty', '2026-11-29 00:40:12'),
(163, 3, 'Bed 3', NULL, 'empty', '2026-11-29 00:40:12'),
(164, 3, 'Bed 4', NULL, 'empty', '2026-11-29 00:40:12'),
(165, 3, 'Bed 5', NULL, 'empty', '2026-11-29 00:40:12'),
(166, 3, 'Bed 6', NULL, 'empty', '2026-11-29 00:40:12'),
(167, 3, 'Bed 7', NULL, 'empty', '2026-11-29 00:40:12'),
(168, 3, 'Bed 8', NULL, 'empty', '2026-11-29 00:40:12'),
(169, 3, 'Bed 9', NULL, 'empty', '2026-11-29 00:40:12'),
(170, 3, 'Bed 10', NULL, 'empty', '2026-11-29 00:40:12'),
(171, 3, 'Bed 11', NULL, 'empty', '2026-11-29 00:40:12'),
(172, 3, 'Bed 12', NULL, 'empty', '2026-11-29 00:40:12'),
(173, 3, 'Bed 13', NULL, 'empty', '2026-11-29 00:40:12'),
(174, 3, 'Bed 14', NULL, 'empty', '2026-11-29 00:40:12'),
(175, 3, 'Bed 15', NULL, 'empty', '2026-11-29 00:40:12'),
(176, 3, 'Bed 16', NULL, 'empty', '2026-11-29 00:40:12'),
(177, 3, 'Bed 17', NULL, 'empty', '2026-11-29 00:40:12'),
(178, 3, 'Bed 18', NULL, 'empty', '2026-11-29 00:40:12'),
(179, 3, 'Bed 19', NULL, 'empty', '2026-11-29 00:40:12'),
(180, 3, 'Bed 20', NULL, 'empty', '2026-11-29 00:40:12'),
(181, 3, 'Bed 21', NULL, 'empty', '2026-11-29 00:40:12'),
(182, 3, 'Bed 22', NULL, 'empty', '2026-11-29 00:40:12'),
(183, 3, 'Bed 23', NULL, 'empty', '2026-11-29 00:40:13'),
(184, 3, 'Bed 24', NULL, 'empty', '2026-11-29 00:40:13'),
(185, 3, 'Bed 25', NULL, 'empty', '2026-11-29 00:40:13'),
(186, 3, 'Bed 26', NULL, 'empty', '2026-11-29 00:40:13'),
(187, 3, 'Bed 27', NULL, 'empty', '2026-11-29 00:40:13'),
(188, 3, 'Bed 28', NULL, 'empty', '2026-11-29 00:40:13'),
(189, 3, 'Bed 29', NULL, 'empty', '2026-11-29 00:40:13'),
(190, 3, 'Bed 30', NULL, 'empty', '2026-11-29 00:40:13'),
(191, 3, 'Bed 31', NULL, 'empty', '2026-11-29 00:40:13'),
(192, 3, 'Bed 32', NULL, 'empty', '2026-11-29 00:40:13'),
(193, 3, 'Bed 33', NULL, 'empty', '2026-11-29 00:40:13'),
(194, 3, 'Bed 34', NULL, 'empty', '2026-11-29 00:40:13'),
(195, 3, 'Bed 35', NULL, 'empty', '2026-11-29 00:40:13'),
(196, 3, 'Bed 36', NULL, 'empty', '2026-11-29 00:40:13'),
(197, 3, 'Bed 37', NULL, 'empty', '2026-11-29 00:40:13'),
(198, 3, 'Bed 38', NULL, 'empty', '2026-11-29 00:40:13'),
(199, 3, 'Bed 39', NULL, 'empty', '2026-11-29 00:40:13'),
(200, 3, 'Bed 40', NULL, 'empty', '2026-11-29 00:40:13'),
(201, 3, 'Bed 41', NULL, 'empty', '2026-11-29 00:40:13'),
(202, 3, 'Bed 42', NULL, 'empty', '2026-11-29 00:40:13'),
(203, 3, 'Bed 43', NULL, 'empty', '2026-11-29 00:40:13'),
(204, 3, 'Bed 44', NULL, 'empty', '2026-11-29 00:40:13'),
(205, 3, 'Bed 45', NULL, 'empty', '2026-11-29 00:40:13'),
(206, 3, 'Bed 46', NULL, 'empty', '2026-11-29 00:40:13'),
(207, 3, 'Bed 47', NULL, 'empty', '2026-11-29 00:40:13'),
(208, 3, 'Bed 48', NULL, 'empty', '2026-11-29 00:40:13'),
(209, 3, 'Bed 49', NULL, 'empty', '2026-11-29 00:40:13'),
(210, 3, 'Bed 50', NULL, 'empty', '2026-11-29 00:40:13'),
(211, 3, 'Bed 51', NULL, 'empty', '2026-11-29 00:40:13'),
(212, 3, 'Bed 52', NULL, 'empty', '2026-11-29 00:40:13'),
(213, 3, 'Bed 53', NULL, 'empty', '2026-11-29 00:40:13'),
(214, 3, 'Bed 54', NULL, 'empty', '2026-11-29 00:40:13'),
(215, 3, 'Bed 55', NULL, 'empty', '2026-11-29 00:40:13'),
(216, 3, 'Bed 56', NULL, 'empty', '2026-11-29 00:40:13'),
(217, 3, 'Bed 57', NULL, 'empty', '2026-11-29 00:40:13'),
(218, 3, 'Bed 58', NULL, 'empty', '2026-11-29 00:40:13'),
(219, 3, 'Bed 59', NULL, 'empty', '2026-11-29 00:40:13'),
(220, 3, 'Bed 60', NULL, 'empty', '2026-11-29 00:40:13'),
(221, 3, 'Bed 61', NULL, 'empty', '2026-11-29 00:40:13'),
(222, 3, 'Bed 62', NULL, 'empty', '2026-11-29 00:40:13'),
(223, 3, 'Bed 63', NULL, 'empty', '2026-11-29 00:40:13'),
(224, 3, 'Bed 64', NULL, 'empty', '2026-11-29 00:40:13'),
(225, 3, 'Bed 65', NULL, 'empty', '2026-11-29 00:40:13'),
(226, 3, 'Bed 66', NULL, 'empty', '2026-11-29 00:40:13'),
(227, 3, 'Bed 67', NULL, 'empty', '2026-11-29 00:40:14'),
(228, 3, 'Bed 68', NULL, 'empty', '2026-11-29 00:40:14'),
(229, 3, 'Bed 69', NULL, 'empty', '2026-11-29 00:40:14'),
(230, 3, 'Bed 70', NULL, 'empty', '2026-11-29 00:40:14'),
(231, 3, 'Bed 71', NULL, 'empty', '2026-11-29 00:40:14'),
(232, 3, 'Bed 72', NULL, 'empty', '2026-11-29 00:40:14'),
(233, 3, 'Bed 73', NULL, 'empty', '2026-11-29 00:40:14'),
(234, 3, 'Bed 74', NULL, 'empty', '2026-11-29 00:40:14'),
(235, 3, 'Bed 75', NULL, 'empty', '2026-11-29 00:40:14'),
(236, 3, 'Bed 76', NULL, 'empty', '2026-11-29 00:40:14'),
(237, 3, 'Bed 77', NULL, 'empty', '2026-11-29 00:40:14'),
(238, 3, 'Bed 78', NULL, 'empty', '2026-11-29 00:40:14'),
(239, 3, 'Bed 79', NULL, 'empty', '2026-11-29 00:40:14'),
(240, 3, 'Bed 80', NULL, 'empty', '2026-11-29 00:40:14'),
(241, 3, 'Bed 81', NULL, 'empty', '2026-11-29 00:40:14'),
(242, 3, 'Bed 82', NULL, 'empty', '2026-11-29 00:40:14'),
(243, 3, 'Bed 83', NULL, 'empty', '2026-11-29 00:40:14'),
(244, 3, 'Bed 84', NULL, 'empty', '2026-11-29 00:40:14'),
(245, 3, 'Bed 85', NULL, 'empty', '2026-11-29 00:40:14'),
(246, 3, 'Bed 86', NULL, 'empty', '2026-11-29 00:40:14'),
(247, 3, 'Bed 87', NULL, 'empty', '2026-11-29 00:40:14'),
(248, 3, 'Bed 88', NULL, 'empty', '2026-11-29 00:40:14'),
(249, 3, 'Bed 89', NULL, 'empty', '2026-11-29 00:40:14'),
(250, 3, 'Bed 90', NULL, 'empty', '2026-11-29 00:40:14'),
(251, 3, 'Bed 91', NULL, 'empty', '2026-11-29 00:40:14'),
(252, 3, 'Bed 92', NULL, 'empty', '2026-11-29 00:40:14'),
(253, 3, 'Bed 93', NULL, 'empty', '2026-11-29 00:40:14'),
(254, 3, 'Bed 94', NULL, 'empty', '2026-11-29 00:40:14'),
(255, 3, 'Bed 95', NULL, 'empty', '2026-11-29 00:40:14'),
(256, 3, 'Bed 96', NULL, 'empty', '2026-11-29 00:40:14'),
(257, 3, 'Bed 97', NULL, 'empty', '2026-11-29 00:40:14'),
(258, 3, 'Bed 98', NULL, 'empty', '2026-11-29 00:40:14'),
(259, 3, 'Bed 99', NULL, 'empty', '2026-11-29 00:40:14'),
(260, 3, 'Bed 100', NULL, 'empty', '2026-11-29 00:40:14'),
(261, 4, '1', NULL, 'empty', '2026-11-29 00:54:31'),
(262, 4, '2', NULL, 'empty', '2026-11-29 00:54:31'),
(263, 4, '3', NULL, 'empty', '2026-11-29 00:54:31'),
(264, 4, '4', NULL, 'empty', '2026-11-29 00:54:31'),
(265, 4, '5', NULL, 'empty', '2026-11-29 00:54:31'),
(266, 4, '6', NULL, 'empty', '2026-11-29 00:54:31'),
(267, 4, '7', NULL, 'empty', '2026-11-29 00:54:31'),
(268, 4, '8', NULL, 'empty', '2026-11-29 00:54:31'),
(269, 4, '9', NULL, 'empty', '2026-11-29 00:54:31'),
(270, 4, '10', NULL, 'empty', '2026-11-29 00:54:31'),
(271, 4, '11', NULL, 'empty', '2026-11-29 00:54:31'),
(272, 4, '12', NULL, 'empty', '2026-11-29 00:54:31'),
(273, 4, '13', NULL, 'empty', '2026-11-29 00:54:31'),
(274, 4, '14', NULL, 'empty', '2026-11-29 00:54:31'),
(275, 4, '15', NULL, 'empty', '2026-11-29 00:54:31'),
(276, 4, '16', NULL, 'empty', '2026-11-29 00:54:31'),
(277, 4, '17', NULL, 'empty', '2026-11-29 00:54:31'),
(278, 4, '18', NULL, 'empty', '2026-11-29 00:54:31'),
(279, 4, '19', NULL, 'empty', '2026-11-29 00:54:31'),
(280, 4, '20', NULL, 'empty', '2026-11-29 00:54:31'),
(281, 4, '21', NULL, 'empty', '2026-11-29 00:54:31'),
(282, 4, '22', NULL, 'empty', '2026-11-29 00:54:31'),
(283, 4, '23', NULL, 'empty', '2026-11-29 00:54:31'),
(284, 4, '24', NULL, 'empty', '2026-11-29 00:54:31'),
(285, 4, '25', NULL, 'empty', '2026-11-29 00:54:31'),
(286, 4, '26', NULL, 'empty', '2026-11-29 00:54:31'),
(287, 4, '27', NULL, 'empty', '2026-11-29 00:54:31'),
(288, 4, '28', NULL, 'empty', '2026-11-29 00:54:31'),
(289, 4, '29', NULL, 'empty', '2026-11-29 00:54:31'),
(290, 4, '30', NULL, 'empty', '2026-11-29 00:54:31'),
(291, 4, '31', NULL, 'empty', '2026-11-29 00:54:31'),
(292, 4, '32', NULL, 'empty', '2026-11-29 00:54:31'),
(293, 4, '33', NULL, 'empty', '2026-11-29 00:54:31'),
(294, 4, '34', NULL, 'empty', '2026-11-29 00:54:31'),
(295, 4, '35', NULL, 'empty', '2026-11-29 00:54:31'),
(296, 4, '36', NULL, 'empty', '2026-11-29 00:54:31'),
(297, 4, '37', NULL, 'empty', '2026-11-29 00:54:31'),
(298, 4, '38', NULL, 'empty', '2026-11-29 00:54:31'),
(299, 4, '39', NULL, 'empty', '2026-11-29 00:54:31'),
(300, 4, '40', NULL, 'empty', '2026-11-29 00:54:31'),
(301, 4, '41', NULL, 'empty', '2026-11-29 00:54:31'),
(302, 4, '42', NULL, 'empty', '2026-11-29 00:54:31'),
(303, 4, '43', NULL, 'empty', '2026-11-29 00:54:31'),
(304, 4, '44', NULL, 'empty', '2026-11-29 00:54:31'),
(305, 4, '45', NULL, 'empty', '2026-11-29 00:54:31'),
(306, 4, '46', NULL, 'empty', '2026-11-29 00:54:31'),
(307, 4, '47', NULL, 'empty', '2026-11-29 00:54:31'),
(308, 4, '48', NULL, 'empty', '2026-11-29 00:54:31'),
(309, 4, '49', NULL, 'empty', '2026-11-29 00:54:31'),
(310, 4, '50', NULL, 'empty', '2026-11-29 00:54:31'),
(311, 4, '51', NULL, 'empty', '2026-11-29 00:54:31'),
(312, 4, '52', NULL, 'empty', '2026-11-29 00:54:31'),
(313, 4, '53', NULL, 'empty', '2026-11-29 00:54:31'),
(314, 4, '54', NULL, 'empty', '2026-11-29 00:54:31'),
(315, 4, '55', NULL, 'empty', '2026-11-29 00:54:31'),
(316, 4, '56', NULL, 'empty', '2026-11-29 00:54:31'),
(317, 4, '57', NULL, 'empty', '2026-11-29 00:54:31'),
(318, 4, '58', NULL, 'empty', '2026-11-29 00:54:31'),
(319, 4, '59', NULL, 'empty', '2026-11-29 00:54:31'),
(320, 4, '60', NULL, 'empty', '2026-11-29 00:54:31'),
(321, 4, '61', NULL, 'empty', '2026-11-29 00:54:31'),
(322, 4, '62', NULL, 'empty', '2026-11-29 00:54:31'),
(323, 4, '63', NULL, 'empty', '2026-11-29 00:54:31'),
(324, 4, '64', NULL, 'empty', '2026-11-29 00:54:31'),
(325, 4, '65', NULL, 'empty', '2026-11-29 00:54:31'),
(326, 4, '66', NULL, 'empty', '2026-11-29 00:54:31'),
(327, 4, '67', NULL, 'empty', '2026-11-29 00:54:31'),
(328, 4, '68', NULL, 'empty', '2026-11-29 00:54:32'),
(329, 4, '69', NULL, 'empty', '2026-11-29 00:54:32'),
(330, 4, '70', NULL, 'empty', '2026-11-29 00:54:32'),
(331, 5, '1', 8, 'occupied', '2026-11-29 01:00:08'),
(332, 5, '2', NULL, 'empty', '2026-11-29 01:00:08'),
(333, 5, '3', NULL, 'empty', '2026-11-29 01:00:08'),
(334, 5, '4', NULL, 'empty', '2026-11-29 01:00:08'),
(335, 5, '5', NULL, 'empty', '2026-11-29 01:00:08'),
(336, 5, '6', NULL, 'empty', '2026-11-29 01:00:08'),
(337, 5, '7', NULL, 'empty', '2026-11-29 01:00:08'),
(338, 5, '8', NULL, 'empty', '2026-11-29 01:00:08'),
(339, 5, '9', NULL, 'empty', '2026-11-29 01:00:08'),
(340, 5, '10', NULL, 'empty', '2026-11-29 01:00:08'),
(341, 5, '11', NULL, 'empty', '2026-11-29 01:00:08'),
(342, 5, '12', NULL, 'empty', '2026-11-29 01:00:08'),
(343, 5, '13', NULL, 'empty', '2026-11-29 01:00:08'),
(344, 5, '14', NULL, 'empty', '2026-11-29 01:00:08'),
(345, 5, '15', NULL, 'empty', '2026-11-29 01:00:08'),
(346, 5, '16', NULL, 'empty', '2026-11-29 01:00:08'),
(347, 5, '17', NULL, 'empty', '2026-11-29 01:00:09'),
(348, 5, '18', NULL, 'empty', '2026-11-29 01:00:09'),
(349, 5, '19', NULL, 'empty', '2026-11-29 01:00:09'),
(350, 5, '20', NULL, 'empty', '2026-11-29 01:00:09'),
(351, 5, '21', NULL, 'empty', '2026-11-29 01:00:09'),
(352, 5, '22', NULL, 'empty', '2026-11-29 01:00:09'),
(353, 5, '23', NULL, 'empty', '2026-11-29 01:00:09'),
(354, 5, '24', NULL, 'empty', '2026-11-29 01:00:09'),
(355, 5, '25', NULL, 'empty', '2026-11-29 01:00:09'),
(356, 5, '26', NULL, 'empty', '2026-11-29 01:00:09'),
(357, 5, '27', NULL, 'empty', '2026-11-29 01:00:09'),
(358, 5, '28', NULL, 'empty', '2026-11-29 01:00:09'),
(359, 5, '29', NULL, 'empty', '2026-11-29 01:00:09'),
(360, 5, '30', NULL, 'empty', '2026-11-29 01:00:09'),
(361, 5, '31', NULL, 'empty', '2026-11-29 01:00:09'),
(362, 5, '32', NULL, 'empty', '2026-11-29 01:00:09'),
(363, 5, '33', NULL, 'empty', '2026-11-29 01:00:09'),
(364, 5, '34', NULL, 'empty', '2026-11-29 01:00:09'),
(365, 5, '35', NULL, 'empty', '2026-11-29 01:00:09'),
(366, 5, '36', NULL, 'empty', '2026-11-29 01:00:09'),
(367, 5, '37', NULL, 'empty', '2026-11-29 01:00:09'),
(368, 5, '38', NULL, 'empty', '2026-11-29 01:00:09'),
(369, 5, '39', NULL, 'empty', '2026-11-29 01:00:09'),
(370, 5, '40', NULL, 'empty', '2026-11-29 01:00:09'),
(371, 5, '41', NULL, 'empty', '2026-11-29 01:00:09'),
(372, 5, '42', NULL, 'empty', '2026-11-29 01:00:09'),
(373, 5, '43', NULL, 'empty', '2026-11-29 01:00:09'),
(374, 5, '44', NULL, 'empty', '2026-11-29 01:00:09'),
(375, 5, '45', NULL, 'empty', '2026-11-29 01:00:09'),
(376, 5, '46', NULL, 'empty', '2026-11-29 01:00:09'),
(377, 5, '47', NULL, 'empty', '2026-11-29 01:00:09'),
(378, 5, '48', NULL, 'empty', '2026-11-29 01:00:09'),
(379, 5, '49', NULL, 'empty', '2026-11-29 01:00:09'),
(380, 5, '50', NULL, 'empty', '2026-11-29 01:00:09'),
(381, 5, '51', NULL, 'empty', '2026-11-29 01:00:09'),
(382, 5, '52', NULL, 'empty', '2026-11-29 01:00:09'),
(383, 5, '53', NULL, 'empty', '2026-11-29 01:00:09'),
(384, 5, '54', NULL, 'empty', '2026-11-29 01:00:09'),
(385, 5, '55', NULL, 'empty', '2026-11-29 01:00:10'),
(386, 5, '56', NULL, 'empty', '2026-11-29 01:00:10'),
(387, 5, '57', NULL, 'empty', '2026-11-29 01:00:10'),
(388, 5, '58', NULL, 'empty', '2026-11-29 01:00:10'),
(389, 5, '59', NULL, 'empty', '2026-11-29 01:00:10'),
(390, 5, '60', NULL, 'empty', '2026-11-29 01:00:10'),
(391, 5, '61', NULL, 'empty', '2026-11-29 01:00:10'),
(392, 5, '62', NULL, 'empty', '2026-11-29 01:00:10'),
(393, 5, '63', NULL, 'empty', '2026-11-29 01:00:10'),
(394, 5, '64', NULL, 'empty', '2026-11-29 01:00:10'),
(395, 5, '65', NULL, 'empty', '2026-11-29 01:00:10'),
(396, 5, '66', NULL, 'empty', '2026-11-29 01:00:10'),
(397, 5, '67', NULL, 'empty', '2026-11-29 01:00:10'),
(398, 5, '68', NULL, 'empty', '2026-11-29 01:00:10'),
(399, 5, '69', NULL, 'empty', '2026-11-29 01:00:10'),
(400, 5, '70', NULL, 'empty', '2026-11-29 01:00:10'),
(401, 5, '71', NULL, 'empty', '2026-11-29 01:00:10'),
(402, 5, '72', NULL, 'empty', '2026-11-29 01:00:10'),
(403, 5, '73', NULL, 'empty', '2026-11-29 01:00:10'),
(404, 5, '74', NULL, 'empty', '2026-11-29 01:00:10'),
(405, 5, '75', NULL, 'empty', '2026-11-29 01:00:10'),
(406, 5, '76', NULL, 'empty', '2026-11-29 01:00:10'),
(407, 5, '77', NULL, 'empty', '2026-11-29 01:00:10'),
(408, 5, '78', NULL, 'empty', '2026-11-29 01:00:10'),
(409, 5, '79', NULL, 'empty', '2026-11-29 01:00:10'),
(410, 5, '80', NULL, 'empty', '2026-11-29 01:00:10'),
(411, 5, '81', NULL, 'empty', '2026-11-29 01:00:10'),
(412, 5, '82', NULL, 'empty', '2026-11-29 01:00:10'),
(413, 5, '83', NULL, 'empty', '2026-11-29 01:00:10'),
(414, 5, '84', NULL, 'empty', '2026-11-29 01:00:10'),
(415, 5, '85', NULL, 'empty', '2026-11-29 01:00:10'),
(416, 5, '86', NULL, 'empty', '2026-11-29 01:00:10'),
(417, 5, '87', NULL, 'empty', '2026-11-29 01:00:10'),
(418, 5, '88', NULL, 'empty', '2026-11-29 01:00:10'),
(419, 5, '89', NULL, 'empty', '2026-11-29 01:00:10'),
(420, 5, '90', NULL, 'empty', '2026-11-29 01:00:10'),
(421, 5, '91', NULL, 'empty', '2026-11-29 01:00:10'),
(422, 5, '92', NULL, 'empty', '2026-11-29 01:00:10'),
(423, 5, '93', NULL, 'empty', '2026-11-29 01:00:10'),
(424, 5, '94', NULL, 'empty', '2026-11-29 01:00:10'),
(425, 5, '95', NULL, 'empty', '2026-11-29 01:00:10'),
(426, 5, '96', NULL, 'empty', '2026-11-29 01:00:10'),
(427, 5, '97', NULL, 'empty', '2026-11-29 01:00:10'),
(428, 5, '98', NULL, 'empty', '2026-11-29 01:00:10'),
(429, 5, '99', NULL, 'empty', '2026-11-29 01:00:10'),
(430, 5, '100', NULL, 'empty', '2026-11-29 01:00:10'),
(431, 6, '1', 9, 'occupied', '2026-11-29 01:10:21'),
(432, 6, '2', 530, 'occupied', '2026-11-29 01:10:21'),
(433, 6, '3', 12, 'occupied', '2026-11-29 01:10:21'),
(434, 6, '4', 14, 'occupied', '2026-11-29 01:10:21'),
(435, 6, '5', 16, 'occupied', '2026-11-29 01:10:21'),
(436, 6, '6', 19, 'occupied', '2026-11-29 01:10:21'),
(437, 6, '7', 22, 'occupied', '2026-11-29 01:10:21'),
(438, 6, '8', 24, 'occupied', '2026-11-29 01:10:21'),
(439, 6, '9', 26, 'occupied', '2026-11-29 01:10:21'),
(440, 6, '10', 29, 'occupied', '2026-11-29 01:10:21'),
(441, 6, '11', 32, 'occupied', '2026-11-29 01:10:21'),
(442, 6, '12', 34, 'occupied', '2026-11-29 01:10:21'),
(443, 6, '13', 36, 'occupied', '2026-11-29 01:10:21'),
(444, 6, '14', 7, 'occupied', '2026-11-29 01:10:21'),
(445, 6, '15', 39, 'occupied', '2026-11-29 01:10:21'),
(446, 6, '16', 99, 'occupied', '2026-11-29 01:10:21'),
(447, 6, '17', 42, 'occupied', '2026-11-29 01:10:21'),
(448, 6, '18', 102, 'occupied', '2026-11-29 01:10:21'),
(449, 6, '19', 44, 'occupied', '2026-11-29 01:10:21'),
(450, 6, '20', 104, 'occupied', '2026-11-29 01:10:21'),
(451, 6, '21', 46, 'occupied', '2026-11-29 01:10:21'),
(452, 6, '22', 106, 'occupied', '2026-11-29 01:10:21'),
(453, 6, '23', 49, 'occupied', '2026-11-29 01:10:21'),
(454, 6, '24', 52, 'occupied', '2026-11-29 01:10:21'),
(455, 6, '25', 54, 'occupied', '2026-11-29 01:10:21'),
(456, 6, '26', 56, 'occupied', '2026-11-29 01:10:21'),
(457, 6, '27', 59, 'occupied', '2026-11-29 01:10:21'),
(458, 6, '28', 62, 'occupied', '2026-11-29 01:10:21'),
(459, 6, '29', 64, 'occupied', '2026-11-29 01:10:21'),
(460, 6, '30', 66, 'occupied', '2026-11-29 01:10:21'),
(461, 6, '31', 69, 'occupied', '2026-11-29 01:10:21'),
(462, 6, '32', 72, 'occupied', '2026-11-29 01:10:21'),
(463, 6, '33', 74, 'occupied', '2026-11-29 01:10:21'),
(464, 6, '34', 76, 'occupied', '2026-11-29 01:10:21'),
(465, 6, '35', 79, 'occupied', '2026-11-29 01:10:21'),
(466, 6, '36', 82, 'occupied', '2026-11-29 01:10:21'),
(467, 6, '37', 84, 'occupied', '2026-11-29 01:10:21'),
(468, 6, '38', 86, 'occupied', '2026-11-29 01:10:21'),
(469, 6, '39', 89, 'occupied', '2026-11-29 01:10:21'),
(470, 6, '40', 92, 'occupied', '2026-11-29 01:10:21'),
(471, 6, '41', 94, 'occupied', '2026-11-29 01:10:21'),
(472, 6, '42', 96, 'occupied', '2026-11-29 01:10:21'),
(473, 6, '43', 109, 'occupied', '2026-11-29 01:10:21'),
(474, 6, '44', 112, 'occupied', '2026-11-29 01:10:21'),
(475, 6, '45', 114, 'occupied', '2026-11-29 01:10:21'),
(476, 6, '46', 116, 'occupied', '2026-11-29 01:10:21'),
(477, 6, '47', 119, 'occupied', '2026-11-29 01:10:21'),
(478, 6, '48', 122, 'occupied', '2026-11-29 01:10:21'),
(479, 6, '49', 124, 'occupied', '2026-11-29 01:10:21'),
(480, 6, '50', 126, 'occupied', '2026-11-29 01:10:22'),
(481, 6, '51', 129, 'occupied', '2026-11-29 01:10:22'),
(482, 6, '52', 132, 'occupied', '2026-11-29 01:10:22'),
(483, 6, '53', 134, 'occupied', '2026-11-29 01:10:22'),
(484, 6, '54', 136, 'occupied', '2026-11-29 01:10:22'),
(485, 6, '55', 398, 'occupied', '2026-11-29 01:10:22'),
(486, 6, '56', 390, 'occupied', '2026-11-29 01:10:22'),
(487, 6, '57', 392, 'occupied', '2026-11-29 01:10:22'),
(488, 6, '58', 394, 'occupied', '2026-11-29 01:10:22'),
(489, 6, '59', 396, 'occupied', '2026-11-29 01:10:22'),
(490, 6, '60', 408, 'occupied', '2026-11-29 01:10:22'),
(491, 6, '61', 400, 'occupied', '2026-11-29 01:10:22'),
(492, 6, '62', 402, 'occupied', '2026-11-29 01:10:22'),
(493, 6, '63', 404, 'occupied', '2026-11-29 01:10:22'),
(494, 6, '64', 406, 'occupied', '2026-11-29 01:10:22'),
(495, 6, '65', 428, 'occupied', '2026-11-29 01:10:22'),
(496, 6, '66', 420, 'occupied', '2026-11-29 01:10:22'),
(497, 6, '67', 422, 'occupied', '2026-11-29 01:10:22'),
(498, 6, '68', 424, 'occupied', '2026-11-29 01:10:22'),
(499, 6, '69', 426, 'occupied', '2026-11-29 01:10:22'),
(500, 6, '70', 418, 'occupied', '2026-11-29 01:10:22'),
(501, 6, '71', 410, 'occupied', '2026-11-29 01:10:22'),
(502, 6, '72', 412, 'occupied', '2026-11-29 01:10:22'),
(503, 6, '73', 414, 'occupied', '2026-11-29 01:10:22'),
(631, 8, '1', 524, 'occupied', '2026-11-29 01:11:44'),
(632, 8, '2', 526, 'occupied', '2026-11-29 01:11:44'),
(633, 8, '3', 518, 'occupied', '2026-11-29 01:11:44'),
(634, 8, '4', 510, 'occupied', '2026-11-29 01:11:44'),
(635, 8, '5', 512, 'occupied', '2026-11-29 01:11:44'),
(636, 8, '6', 514, 'occupied', '2026-11-29 01:11:44'),
(637, 8, '7', 516, 'occupied', '2026-11-29 01:11:44'),
(638, 8, '8', 498, 'occupied', '2026-11-29 01:11:44'),
(639, 8, '9', 490, 'occupied', '2026-11-29 01:11:44'),
(640, 8, '10', 492, 'occupied', '2026-11-29 01:11:45'),
(641, 8, '11', 494, 'occupied', '2026-11-29 01:11:45'),
(642, 8, '12', 496, 'occupied', '2026-11-29 01:11:45'),
(643, 8, '13', 5, 'occupied', '2026-11-29 01:11:45'),
(644, 8, '14', 438, 'occupied', '2026-11-29 01:11:45'),
(645, 8, '15', 430, 'occupied', '2026-11-29 01:11:45'),
(646, 8, '16', 432, 'occupied', '2026-11-29 01:11:45'),
(647, 8, '17', 434, 'occupied', '2026-11-29 01:11:45'),
(648, 8, '18', 436, 'occupied', '2026-11-29 01:11:45'),
(649, 8, '19', 416, 'occupied', '2026-11-29 01:11:45'),
(650, 8, '20', 458, 'occupied', '2026-11-29 01:11:45'),
(681, 9, '1', 27, 'occupied', '2026-11-29 01:12:33'),
(682, 9, '2', 18, 'occupied', '2026-11-29 01:12:33'),
(683, 9, '3', 28, 'occupied', '2026-11-29 01:12:33'),
(684, 9, '4', 10, 'occupied', '2026-11-29 01:12:33'),
(685, 9, '5', 509, 'occupied', '2026-11-29 01:12:33'),
(686, 9, '6', 13, 'occupied', '2026-11-29 01:12:33'),
(687, 9, '7', 15, 'occupied', '2026-11-29 01:12:33'),
(688, 9, '8', 17, 'occupied', '2026-11-29 01:12:33'),
(689, 9, '9', 20, 'occupied', '2026-11-29 01:12:33'),
(690, 9, '10', 21, 'occupied', '2026-11-29 01:12:33'),
(691, 9, '11', 23, 'occupied', '2026-11-29 01:12:33'),
(692, 9, '12', 25, 'occupied', '2026-11-29 01:12:33'),
(693, 9, '13', 30, 'occupied', '2026-11-29 01:12:33'),
(694, 9, '14', 31, 'occupied', '2026-11-29 01:12:33'),
(695, 9, '15', 33, 'occupied', '2026-11-29 01:12:33'),
(696, 9, '16', 35, 'occupied', '2026-11-29 01:12:33'),
(697, 9, '17', 37, 'occupied', '2026-11-29 01:12:33'),
(698, 9, '18', 38, 'occupied', '2026-11-29 01:12:33'),
(699, 9, '19', 98, 'occupied', '2026-11-29 01:12:33'),
(700, 9, '20', 40, 'occupied', '2026-11-29 01:12:33'),
(701, 9, '21', 100, 'occupied', '2026-11-29 01:12:33'),
(702, 9, '22', 41, 'occupied', '2026-11-29 01:12:33'),
(703, 9, '23', 43, 'occupied', '2026-11-29 01:12:33'),
(704, 9, '24', 103, 'occupied', '2026-11-29 01:12:33'),
(705, 9, '25', 45, 'occupied', '2026-11-29 01:12:33'),
(706, 9, '26', 105, 'occupied', '2026-11-29 01:12:33'),
(707, 9, '27', 47, 'occupied', '2026-11-29 01:12:33'),
(708, 9, '28', 107, 'occupied', '2026-11-29 01:12:33'),
(709, 9, '29', 48, 'occupied', '2026-11-29 01:12:33'),
(710, 9, '30', 50, 'occupied', '2026-11-29 01:12:33'),
(711, 9, '31', 51, 'occupied', '2026-11-29 01:12:33'),
(712, 9, '32', 53, 'occupied', '2026-11-29 01:12:33'),
(713, 9, '33', 55, 'occupied', '2026-11-29 01:12:33'),
(714, 9, '34', 57, 'occupied', '2026-11-29 01:12:33'),
(715, 9, '35', 58, 'occupied', '2026-11-29 01:12:33'),
(716, 9, '36', 60, 'occupied', '2026-11-29 01:12:33'),
(717, 9, '37', 61, 'occupied', '2026-11-29 01:12:33'),
(718, 9, '38', 63, 'occupied', '2026-11-29 01:12:33'),
(719, 9, '39', 65, 'occupied', '2026-11-29 01:12:33'),
(720, 9, '40', 67, 'occupied', '2026-11-29 01:12:33'),
(721, 9, '41', 68, 'occupied', '2026-11-29 01:12:33'),
(722, 9, '42', 70, 'occupied', '2026-11-29 01:12:33'),
(723, 9, '43', 71, 'occupied', '2026-11-29 01:12:33'),
(724, 9, '44', 73, 'occupied', '2026-11-29 01:12:33'),
(725, 9, '45', 75, 'occupied', '2026-11-29 01:12:33'),
(726, 9, '46', 77, 'occupied', '2026-11-29 01:12:33'),
(727, 9, '47', 78, 'occupied', '2026-11-29 01:12:33'),
(728, 9, '48', 80, 'occupied', '2026-11-29 01:12:33'),
(729, 9, '49', 81, 'occupied', '2026-11-29 01:12:33'),
(730, 9, '50', 83, 'occupied', '2026-11-29 01:12:33'),
(731, 9, '51', 85, 'occupied', '2026-11-29 01:12:33'),
(732, 9, '52', 87, 'occupied', '2026-11-29 01:12:33'),
(733, 9, '53', 88, 'occupied', '2026-11-29 01:12:33'),
(734, 9, '54', 90, 'occupied', '2026-11-29 01:12:33'),
(735, 9, '55', 91, 'occupied', '2026-11-29 01:12:33'),
(736, 9, '56', 93, 'occupied', '2026-11-29 01:12:33'),
(737, 9, '57', 95, 'occupied', '2026-11-29 01:12:33'),
(738, 9, '58', 97, 'occupied', '2026-11-29 01:12:33'),
(739, 9, '59', 118, 'occupied', '2026-11-29 01:12:33'),
(740, 9, '60', 120, 'occupied', '2026-11-29 01:12:33'),
(741, 9, '61', 121, 'occupied', '2026-11-29 01:12:33'),
(742, 9, '62', 123, 'occupied', '2026-11-29 01:12:33'),
(743, 9, '63', 125, 'occupied', '2026-11-29 01:12:33'),
(744, 9, '64', 127, 'occupied', '2026-11-29 01:12:33'),
(745, 9, '65', 108, 'occupied', '2026-11-29 01:12:33'),
(746, 9, '66', 110, 'occupied', '2026-11-29 01:12:33'),
(747, 9, '67', 111, 'occupied', '2026-11-29 01:12:33'),
(748, 9, '68', 113, 'occupied', '2026-11-29 01:12:33'),
(749, 9, '69', 115, 'occupied', '2026-11-29 01:12:33'),
(750, 9, '70', 117, 'occupied', '2026-11-29 01:12:33'),
(751, 9, '71', 128, 'occupied', '2026-11-29 01:12:34'),
(752, 9, '72', 130, 'occupied', '2026-11-29 01:12:34'),
(753, 9, '73', 131, 'occupied', '2026-11-29 01:12:34'),
(754, 9, '74', 133, 'occupied', '2026-11-29 01:12:34'),
(755, 9, '75', 135, 'occupied', '2026-11-29 01:12:34'),
(756, 9, '76', 137, 'occupied', '2026-11-29 01:12:34'),
(757, 9, '77', 399, 'occupied', '2026-11-29 01:12:34'),
(758, 9, '78', 391, 'occupied', '2026-11-29 01:12:34'),
(759, 9, '79', 393, 'occupied', '2026-11-29 01:12:34'),
(760, 9, '80', 395, 'occupied', '2026-11-29 01:12:34'),
(761, 9, '81', 397, 'occupied', '2026-11-29 01:12:34'),
(762, 9, '82', 409, 'occupied', '2026-11-29 01:12:34'),
(763, 9, '83', 401, 'occupied', '2026-11-29 01:12:34'),
(764, 9, '84', 403, 'occupied', '2026-11-29 01:12:34'),
(765, 9, '85', 405, 'occupied', '2026-11-29 01:12:34'),
(766, 9, '86', 407, 'occupied', '2026-11-29 01:12:34'),
(767, 9, '87', 429, 'occupied', '2026-11-29 01:12:34'),
(768, 9, '88', 421, 'occupied', '2026-11-29 01:12:34'),
(769, 9, '89', 423, 'occupied', '2026-11-29 01:12:34'),
(770, 9, '90', 425, 'occupied', '2026-11-29 01:12:34'),
(771, 9, '91', 427, 'occupied', '2026-11-29 01:12:34'),
(772, 9, '92', 419, 'occupied', '2026-11-29 01:12:34'),
(773, 9, '93', 411, 'occupied', '2026-11-29 01:12:34'),
(774, 9, '94', 413, 'occupied', '2026-11-29 01:12:34'),
(775, 9, '95', 415, 'occupied', '2026-11-29 01:12:34'),
(776, 9, '96', 417, 'occupied', '2026-11-29 01:12:34'),
(777, 9, '97', 439, 'occupied', '2026-11-29 01:12:34'),
(778, 9, '98', 431, 'occupied', '2026-11-29 01:12:34'),
(779, 9, '99', 433, 'occupied', '2026-11-29 01:12:34'),
(780, 9, '100', 435, 'occupied', '2026-11-29 01:12:34'),
(781, 9, '101', 437, 'occupied', '2026-11-29 01:12:34'),
(782, 9, '102', 459, 'occupied', '2026-11-29 01:12:34'),
(783, 9, '103', 451, 'occupied', '2026-11-29 01:12:34'),
(784, 9, '104', 453, 'occupied', '2026-11-29 01:12:34'),
(785, 9, '105', 455, 'occupied', '2026-11-29 01:12:34'),
(786, 9, '106', 457, 'occupied', '2026-11-29 01:12:34'),
(787, 9, '107', 479, 'occupied', '2026-11-29 01:12:34'),
(788, 9, '108', 471, 'occupied', '2026-11-29 01:12:34'),
(789, 9, '109', 473, 'occupied', '2026-11-29 01:12:34'),
(790, 9, '110', 475, 'occupied', '2026-11-29 01:12:34'),
(791, 9, '111', 477, 'occupied', '2026-11-29 01:12:34'),
(792, 9, '112', 449, 'occupied', '2026-11-29 01:12:34'),
(793, 9, '113', 441, 'occupied', '2026-11-29 01:12:34'),
(794, 9, '114', 443, 'occupied', '2026-11-29 01:12:34'),
(795, 9, '115', 445, 'occupied', '2026-11-29 01:12:34'),
(796, 9, '116', 447, 'occupied', '2026-11-29 01:12:34'),
(797, 9, '117', 469, 'occupied', '2026-11-29 01:12:34'),
(798, 9, '118', 461, 'occupied', '2026-11-29 01:12:34'),
(799, 9, '119', 463, 'occupied', '2026-11-29 01:12:34'),
(800, 9, '120', 465, 'occupied', '2026-11-29 01:12:34'),
(801, 9, '121', 467, 'occupied', '2026-11-29 01:12:34'),
(802, 9, '122', 489, 'occupied', '2026-11-29 01:12:34'),
(803, 9, '123', 481, 'occupied', '2026-11-29 01:12:34'),
(804, 9, '124', 483, 'occupied', '2026-11-29 01:12:34'),
(805, 9, '125', 485, 'occupied', '2026-11-29 01:12:34'),
(806, 9, '126', 487, 'occupied', '2026-11-29 01:12:34'),
(807, 9, '127', 519, 'occupied', '2026-11-29 01:12:34'),
(808, 9, '128', 511, 'occupied', '2026-11-29 01:12:34'),
(809, 9, '129', 513, 'occupied', '2026-11-29 01:12:34'),
(810, 9, '130', 515, 'occupied', '2026-11-29 01:12:34'),
(811, 9, '131', 517, 'occupied', '2026-11-29 01:12:34'),
(812, 9, '132', 499, 'occupied', '2026-11-29 01:12:34'),
(813, 9, '133', 491, 'occupied', '2026-11-29 01:12:34'),
(814, 9, '134', 493, 'occupied', '2026-11-29 01:12:34'),
(815, 9, '135', 495, 'occupied', '2026-11-29 01:12:35'),
(816, 9, '136', 497, 'occupied', '2026-11-29 01:12:35'),
(817, 9, '137', 529, 'occupied', '2026-11-29 01:12:35'),
(818, 9, '138', 521, 'occupied', '2026-11-29 01:12:35'),
(819, 9, '139', 523, 'occupied', '2026-11-29 01:12:35'),
(820, 9, '140', 525, 'occupied', '2026-11-29 01:12:35'),
(821, 9, '141', 527, 'occupied', '2026-11-29 01:12:35'),
(822, 9, '142', 501, 'occupied', '2026-11-29 01:12:35'),
(823, 9, '143', 503, 'occupied', '2026-11-29 01:12:35'),
(824, 9, '144', 505, 'occupied', '2026-11-29 01:12:35'),
(825, 9, '145', 507, 'occupied', '2026-11-29 01:12:35'),
(1241, 11, '1', 28, 'occupied', '2026-11-29 01:13:24'),
(1242, 11, '2', 8, 'occupied', '2026-11-29 01:13:24'),
(1243, 11, '3', NULL, 'empty', '2026-11-29 01:13:24'),
(1244, 11, '4', NULL, 'empty', '2026-11-29 01:13:24'),
(1245, 11, '5', NULL, 'empty', '2026-11-29 01:13:24'),
(1246, 11, '6', NULL, 'empty', '2026-11-29 01:13:24'),
(1247, 11, '7', NULL, 'empty', '2026-11-29 01:13:24'),
(1248, 11, '8', NULL, 'empty', '2026-11-29 01:13:24'),
(1249, 11, '9', NULL, 'empty', '2026-11-29 01:13:24'),
(1250, 11, '10', NULL, 'empty', '2026-11-29 01:13:24'),
(1251, 11, '11', NULL, 'empty', '2026-11-29 01:13:24'),
(1252, 11, '12', NULL, 'empty', '2026-11-29 01:13:24'),
(1253, 11, '13', NULL, 'empty', '2026-11-29 01:13:24'),
(1254, 11, '14', NULL, 'empty', '2026-11-29 01:13:24'),
(1255, 11, '15', NULL, 'empty', '2026-11-29 01:13:24'),
(1256, 11, '16', NULL, 'empty', '2026-11-29 01:13:24'),
(1257, 11, '17', 27, 'occupied', '2026-11-29 01:13:24'),
(1258, 11, '18', NULL, 'empty', '2026-11-29 01:13:24'),
(1259, 11, '19', NULL, 'empty', '2026-11-29 01:13:24'),
(1260, 11, '20', NULL, 'empty', '2026-11-29 01:13:24'),
(1391, 12, '1', 450, 'occupied', '2026-11-29 02:49:18'),
(1392, 12, '2', 452, 'occupied', '2026-11-29 02:49:18'),
(1393, 12, '3', 454, 'occupied', '2026-11-29 02:49:18'),
(1394, 12, '4', 456, 'occupied', '2026-11-29 02:49:18'),
(1395, 12, '5', 448, 'occupied', '2026-11-29 02:49:18'),
(1396, 12, '6', 440, 'occupied', '2026-11-29 02:49:18'),
(1397, 12, '7', 442, 'occupied', '2026-11-29 02:49:18'),
(1398, 12, '8', 444, 'occupied', '2026-11-29 02:49:18'),
(1399, 12, '9', 446, 'occupied', '2026-11-29 02:49:18'),
(1400, 12, '10', 478, 'occupied', '2026-11-29 02:49:18'),
(1401, 12, '11', 470, 'occupied', '2026-11-29 02:49:18'),
(1402, 12, '12', 472, 'occupied', '2026-11-29 02:49:18'),
(1403, 12, '13', 474, 'occupied', '2026-11-29 02:49:18'),
(1404, 12, '14', 476, 'occupied', '2026-11-29 02:49:18'),
(1405, 12, '15', 468, 'occupied', '2026-11-29 02:49:18'),
(1406, 12, '16', 460, 'occupied', '2026-11-29 02:49:18'),
(1407, 12, '17', 462, 'occupied', '2026-11-29 02:49:18'),
(1408, 12, '18', 464, 'occupied', '2026-11-29 02:49:18'),
(1409, 12, '19', 466, 'occupied', '2026-11-29 02:49:18'),
(1410, 12, '20', 488, 'occupied', '2026-11-29 02:49:18'),
(1411, 12, '21', 480, 'occupied', '2026-11-29 02:49:18'),
(1412, 12, '22', 482, 'occupied', '2026-11-29 02:49:18'),
(1413, 12, '23', 484, 'occupied', '2026-11-29 02:49:18'),
(1414, 12, '24', 486, 'occupied', '2026-11-29 02:49:18'),
(1415, 12, '25', 508, 'occupied', '2026-11-29 02:49:18'),
(1416, 12, '26', 500, 'occupied', '2026-11-29 02:49:18'),
(1417, 12, '27', 504, 'occupied', '2026-11-29 02:49:19'),
(1418, 12, '28', 506, 'occupied', '2026-11-29 02:49:19'),
(1419, 12, '29', 528, 'occupied', '2026-11-29 02:49:19'),
(1420, 12, '30', 520, 'occupied', '2026-11-29 02:49:19'),
(1421, 12, '31', 522, 'occupied', '2026-11-29 02:49:19');

-- --------------------------------------------------------

--
-- Table structure for table `dormitory_rooms`
--

CREATE TABLE `dormitory_rooms` (
  `id` int(11) NOT NULL,
  `dormitory_id` int(11) NOT NULL,
  `room_number` varchar(50) NOT NULL,
  `capacity` int(11) DEFAULT 4,
  `representative_id` int(11) DEFAULT NULL,
  `created_by_role` varchar(20) DEFAULT NULL,
  `created_by_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dormitory_rooms`
--

INSERT INTO `dormitory_rooms` (`id`, `dormitory_id`, `room_number`, `capacity`, `representative_id`, `created_by_role`, `created_by_id`, `created_at`) VALUES
(5, 2, 'ACH-6-5A48A-MISEREORE', 100, NULL, NULL, NULL, '2026-11-29 01:00:08'),
(6, 1, 'ACH-6-3A55D-MISEREORE', 73, NULL, 'patron', 3, '2026-11-29 01:10:21'),
(8, 1, 'ACH-6-3A55D-COMBOGIE', 20, NULL, 'patron', 3, '2026-11-29 01:11:44'),
(9, 2, 'ACH-6-5A48A-BENGHAZE', 145, 18, 'matron', 4, '2026-11-29 01:12:32'),
(11, 2, 'ACH-6-5A48A-NYARUTANAMA', 20, 8, 'matron', 4, '2026-11-29 01:13:24'),
(12, 1, 'ACH-6-3A55D-remain', 31, NULL, 'patron', 3, '2026-11-29 02:49:18');

-- --------------------------------------------------------

--
-- Table structure for table `grading_scales`
--

CREATE TABLE `grading_scales` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `grade_letter` varchar(5) NOT NULL,
  `min_mark` decimal(5,2) NOT NULL,
  `max_mark` decimal(5,2) NOT NULL,
  `grade_value` decimal(5,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `grading_scales`
--

INSERT INTO `grading_scales` (`id`, `school_id`, `grade_letter`, `min_mark`, `max_mark`, `grade_value`) VALUES
(1, 6, 'A', 70.00, 100.00, 6.00),
(2, 6, 'B', 65.00, 69.99, 5.00),
(3, 6, 'C', 60.00, 64.99, 4.00),
(4, 6, 'D', 50.00, 59.99, 3.00),
(5, 6, 'E', 40.00, 49.99, 2.00),
(6, 6, 'S', 30.00, 39.99, 1.00),
(7, 6, 'F', 0.00, 29.99, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `marks`
--

CREATE TABLE `marks` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `term` tinyint(4) NOT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `ast` decimal(6,2) DEFAULT NULL,
  `cat` decimal(6,2) DEFAULT NULL,
  `fat` decimal(6,2) DEFAULT NULL,
  `tot` decimal(6,2) DEFAULT NULL,
  `practical` decimal(6,2) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `marks`
--

INSERT INTO `marks` (`id`, `school_id`, `student_id`, `class_id`, `subject_id`, `term`, `academic_year`, `ast`, `cat`, `fat`, `tot`, `practical`, `updated_at`) VALUES
(1, 6, 8, 24, 36, 1, '2025-2026', 20.00, 20.00, 10.00, 50.00, 0.00, '2026-11-22 18:14:28'),
(2, 6, 9, 24, 36, 1, '2025-2026', 24.00, 25.00, 49.00, 98.00, 0.00, '2026-11-23 17:37:11'),
(3, 6, 10, 24, 36, 1, '2025-2026', 0.00, 0.00, 0.00, 0.00, 0.00, '2026-11-22 18:14:28'),
(4, 6, 11, 24, 36, 1, '2025-2026', 0.00, 0.00, 0.00, 0.00, 0.00, '2026-11-22 18:14:28'),
(5, 6, 12, 24, 36, 1, '2025-2026', 0.00, 0.00, 0.00, 0.00, 0.00, '2026-11-22 18:14:28'),
(6, 6, 13, 24, 36, 1, '2025-2026', 0.00, 0.00, 0.00, 0.00, 0.00, '2026-11-22 18:14:28'),
(7, 6, 14, 24, 36, 1, '2025-2026', 0.00, 0.00, 0.00, 0.00, 0.00, '2026-11-22 18:14:28'),
(8, 6, 15, 24, 36, 1, '2025-2026', 0.00, 0.00, 0.00, 0.00, 0.00, '2026-11-22 18:14:28'),
(9, 6, 16, 24, 36, 1, '2025-2026', 0.00, 0.00, 0.00, 0.00, 0.00, '2026-11-22 18:14:28'),
(10, 6, 17, 24, 36, 1, '2025-2026', 0.00, 0.00, 0.00, 0.00, 0.00, '2026-11-22 18:14:28');

-- --------------------------------------------------------

--
-- Table structure for table `matron_activity_stages`
--

CREATE TABLE `matron_activity_stages` (
  `id` int(10) UNSIGNED NOT NULL,
  `activity_id` int(10) UNSIGNED NOT NULL,
  `school_id` int(10) UNSIGNED NOT NULL,
  `holder_id` int(10) UNSIGNED NOT NULL,
  `stage_label` varchar(120) NOT NULL,
  `stage_activity` varchar(255) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `participant` varchar(255) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `matron_scheduled_activities`
--

CREATE TABLE `matron_scheduled_activities` (
  `id` int(10) UNSIGNED NOT NULL,
  `school_id` int(10) UNSIGNED NOT NULL,
  `holder_id` int(10) UNSIGNED NOT NULL,
  `activity_name` varchar(255) NOT NULL,
  `day_name` varchar(16) NOT NULL,
  `activity_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `is_done` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `matron_student_requirement_entries`
--

CREATE TABLE `matron_student_requirement_entries` (
  `id` int(10) UNSIGNED NOT NULL,
  `welcome_id` int(10) UNSIGNED NOT NULL,
  `requirement_id` int(10) UNSIGNED NOT NULL,
  `school_id` int(10) UNSIGNED NOT NULL,
  `yes_no_value` enum('yes','no') DEFAULT NULL,
  `brought_qty` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `required_qty` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `remaining_qty` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `matron_student_requirement_entries`
--

INSERT INTO `matron_student_requirement_entries` (`id`, `welcome_id`, `requirement_id`, `school_id`, `yes_no_value`, `brought_qty`, `required_qty`, `remaining_qty`, `created_at`) VALUES
(1, 1, 1, 6, NULL, 10, 10, 0, '2026-11-26 14:00:53'),
(2, 1, 2, 6, 'yes', 1, 1, 0, '2026-11-26 14:00:53'),
(3, 2, 1, 6, NULL, 9, 10, 1, '2026-11-26 14:02:04'),
(4, 2, 2, 6, 'no', 0, 1, 1, '2026-11-26 14:02:04');

-- --------------------------------------------------------

--
-- Table structure for table `matron_term_requirements`
--

CREATE TABLE `matron_term_requirements` (
  `id` int(10) UNSIGNED NOT NULL,
  `term_id` int(10) UNSIGNED NOT NULL,
  `school_id` int(10) UNSIGNED NOT NULL,
  `holder_id` int(10) UNSIGNED NOT NULL,
  `requirement_name` varchar(255) NOT NULL,
  `requirement_type` enum('yes_no','number') NOT NULL DEFAULT 'yes_no',
  `required_qty` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `matron_term_requirements`
--

INSERT INTO `matron_term_requirements` (`id`, `term_id`, `school_id`, `holder_id`, `requirement_name`, `requirement_type`, `required_qty`, `sort_order`, `created_at`) VALUES
(1, 1, 6, 4, 'shoes', 'number', 10, 1, '2026-11-26 13:58:00'),
(2, 1, 6, 4, 'bucket', 'yes_no', 1, 2, '2026-11-26 13:58:22');

-- --------------------------------------------------------

--
-- Table structure for table `matron_weekly_schedule`
--

CREATE TABLE `matron_weekly_schedule` (
  `id` int(10) UNSIGNED NOT NULL,
  `school_id` int(10) UNSIGNED NOT NULL,
  `holder_id` int(10) UNSIGNED NOT NULL,
  `day_of_week` varchar(120) NOT NULL,
  `activity_name` varchar(255) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `matron_welcomed_students`
--

CREATE TABLE `matron_welcomed_students` (
  `id` int(10) UNSIGNED NOT NULL,
  `term_id` int(10) UNSIGNED NOT NULL,
  `school_id` int(10) UNSIGNED NOT NULL,
  `holder_id` int(10) UNSIGNED NOT NULL,
  `student_type` enum('newcomer','normal') NOT NULL DEFAULT 'normal',
  `student_code` varchar(80) DEFAULT NULL,
  `student_name` varchar(255) NOT NULL,
  `gender` varchar(20) NOT NULL DEFAULT 'Female',
  `class_name` varchar(120) NOT NULL,
  `notes` text DEFAULT NULL,
  `welcomed_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `matron_welcomed_students`
--

INSERT INTO `matron_welcomed_students` (`id`, `term_id`, `school_id`, `holder_id`, `student_type`, `student_code`, `student_name`, `gender`, `class_name`, `notes`, `welcomed_at`) VALUES
(1, 1, 6, 4, 'normal', '5090270026', 'Beatrice Kagabo MEG-Senior6', 'Female', 'Senior 6 MEG', NULL, '2026-11-26 14:00:53'),
(2, 1, 6, 4, 'normal', '5090270026', 'Beatrice Kagabo MEG-Senior6', 'Female', 'Senior 6 MEG', NULL, '2026-11-26 14:02:04');

-- --------------------------------------------------------

--
-- Table structure for table `matron_welcoming_terms`
--

CREATE TABLE `matron_welcoming_terms` (
  `id` int(10) UNSIGNED NOT NULL,
  `school_id` int(10) UNSIGNED NOT NULL,
  `holder_id` int(10) UNSIGNED NOT NULL,
  `academic_year` varchar(40) NOT NULL,
  `num_terms` int(10) UNSIGNED NOT NULL DEFAULT 3,
  `active_term_number` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `term_label` varchar(80) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `matron_welcoming_terms`
--

INSERT INTO `matron_welcoming_terms` (`id`, `school_id`, `holder_id`, `academic_year`, `num_terms`, `active_term_number`, `term_label`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 6, 4, '2026-2027', 3, 1, 'Term 1', 1, '2026-11-26 13:57:33', '2026-11-26 13:57:33');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `status` enum('unread','read') DEFAULT 'unread',
  `created_at` datetime DEFAULT current_timestamp(),
  `reply` text DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL,
  `replied_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `name`, `email`, `subject`, `message`, `status`, `created_at`, `reply`, `replied_at`, `replied_by`) VALUES
(1, 'Kwizera Jean Claude', 'benimanamark@gmail.com', 'Report', 'Hello dear', 'read', '2026-09-20 21:23:53', 'Asante sana brother', '2026-09-20 21:53:09', 2),
(2, 'Kwizera Jean Claude', 'benimanamark@gmail.com', 'Report', 'Hello dear', 'read', '2026-09-20 21:24:38', 'done dear', '2026-09-20 21:50:47', 2),
(3, 'Nzasengamungu David', 'nzasengamungudavid@gmail.com', 'Notification', 'System ese mwashyizemo uburyo bwo gusubiza mukazajya mubona kuri dashbaord when we re-replay to your reply', 'read', '2026-09-20 21:58:46', 'one well dear', '2026-09-20 22:31:34', 2),
(4, 'Kwizera Jean Claude', 'emerithauwiragiye7@gmail.com', 'Notification', 'Done return', 'read', '2026-09-20 22:38:03', 'Done check on footer and send the email text', '2026-09-20 22:44:02', 1),
(5, 'Albertine', 'emerithauwiragiye8@gmail.com', 'Notification', 'Abavandimwe', 'read', '2026-09-20 22:43:51', 'done check it now', '2026-09-20 22:44:36', 1),
(6, 'Emeritha', 'uwiragiyeemeritha8@gmail.com', 'Check for footer', 'Check for footer message', 'read', '2026-09-20 22:46:40', 'Check now', '2026-09-20 22:47:15', 1);

-- --------------------------------------------------------

--
-- Table structure for table `message_replies`
--

CREATE TABLE `message_replies` (
  `id` int(11) NOT NULL,
  `message_id` int(11) NOT NULL,
  `sender` enum('admin','visitor') NOT NULL,
  `body` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `message_replies`
--

INSERT INTO `message_replies` (`id`, `message_id`, `sender`, `body`, `created_at`) VALUES
(1, 2, 'visitor', 'okay check for requested task', '2026-09-20 22:23:43');

-- --------------------------------------------------------

--
-- Table structure for table `online_registration_config`
--

CREATE TABLE `online_registration_config` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `academic_year` varchar(20) NOT NULL DEFAULT '',
  `levels` varchar(120) NOT NULL DEFAULT '',
  `mode` enum('closed','open','scheduled') NOT NULL DEFAULT 'closed',
  `opens_at` datetime DEFAULT NULL,
  `closes_at` datetime DEFAULT NULL,
  `note` text DEFAULT NULL,
  `allow_index_reg` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `online_registration_config`
--

INSERT INTO `online_registration_config` (`id`, `school_id`, `academic_year`, `levels`, `mode`, `opens_at`, `closes_at`, `note`, `allow_index_reg`, `created_at`, `updated_at`) VALUES
(2, 6, '2026-2027', 'A_Level', 'open', NULL, NULL, '', 0, '2026-10-14 18:50:05', '2026-11-29 03:39:28');

-- --------------------------------------------------------

--
-- Table structure for table `patron_activity_stages`
--

CREATE TABLE `patron_activity_stages` (
  `id` int(10) UNSIGNED NOT NULL,
  `activity_id` int(10) UNSIGNED NOT NULL,
  `school_id` int(10) UNSIGNED NOT NULL,
  `holder_id` int(10) UNSIGNED NOT NULL,
  `stage_label` varchar(120) NOT NULL,
  `stage_activity` varchar(255) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `participant` varchar(255) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `patron_activity_stages`
--

INSERT INTO `patron_activity_stages` (`id`, `activity_id`, `school_id`, `holder_id`, `stage_label`, `stage_activity`, `start_time`, `end_time`, `participant`, `location`, `sort_order`, `created_at`) VALUES
(1, 1, 6, 3, 'Ijamo Ryikaze', 'Kwibuka', '09:00:00', '09:45:00', NULL, 'church', 1, '2026-11-26 13:02:36'),
(2, 1, 6, 3, 'Ijamo Ryikaze rya 2', 'Kwibuka', '09:45:00', '10:00:00', NULL, NULL, 2, '2026-11-26 13:03:09');

-- --------------------------------------------------------

--
-- Table structure for table `patron_scheduled_activities`
--

CREATE TABLE `patron_scheduled_activities` (
  `id` int(10) UNSIGNED NOT NULL,
  `school_id` int(10) UNSIGNED NOT NULL,
  `holder_id` int(10) UNSIGNED NOT NULL,
  `activity_name` varchar(255) NOT NULL,
  `day_name` varchar(16) NOT NULL,
  `activity_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `is_done` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `patron_scheduled_activities`
--

INSERT INTO `patron_scheduled_activities` (`id`, `school_id`, `holder_id`, `activity_name`, `day_name`, `activity_date`, `start_time`, `end_time`, `location`, `notes`, `is_done`, `created_at`, `updated_at`) VALUES
(1, 6, 3, 'teting system', 'Thursday', '2026-11-26', '14:00:00', '15:00:00', NULL, 'let us see', 0, '2026-11-26 12:45:47', '2026-11-26 12:45:47');

-- --------------------------------------------------------

--
-- Table structure for table `patron_student_requirement_entries`
--

CREATE TABLE `patron_student_requirement_entries` (
  `id` int(10) UNSIGNED NOT NULL,
  `welcome_id` int(10) UNSIGNED NOT NULL,
  `requirement_id` int(10) UNSIGNED NOT NULL,
  `school_id` int(10) UNSIGNED NOT NULL,
  `yes_no_value` enum('yes','no') DEFAULT NULL,
  `brought_qty` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `required_qty` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `remaining_qty` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `patron_student_requirement_entries`
--

INSERT INTO `patron_student_requirement_entries` (`id`, `welcome_id`, `requirement_id`, `school_id`, `yes_no_value`, `brought_qty`, `required_qty`, `remaining_qty`, `created_at`, `updated_at`) VALUES
(4, 1, 4, 6, NULL, 1, 1, 0, '2026-11-26 15:47:00', '2026-11-26 15:47:00'),
(5, 1, 5, 6, 'yes', 1, 1, 0, '2026-11-26 15:47:00', '2026-11-26 15:47:00'),
(6, 1, 6, 6, 'yes', 1, 1, 0, '2026-11-26 15:47:00', '2026-11-26 15:47:00'),
(7, 1, 7, 6, NULL, 2, 3, 1, '2026-11-26 15:47:00', '2026-11-26 15:47:00');

-- --------------------------------------------------------

--
-- Table structure for table `patron_term_requirements`
--

CREATE TABLE `patron_term_requirements` (
  `id` int(10) UNSIGNED NOT NULL,
  `term_id` int(10) UNSIGNED NOT NULL,
  `school_id` int(10) UNSIGNED NOT NULL,
  `holder_id` int(10) UNSIGNED NOT NULL,
  `requirement_name` varchar(255) NOT NULL,
  `requirement_type` enum('yes_no','number') NOT NULL DEFAULT 'yes_no',
  `required_qty` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `patron_term_requirements`
--

INSERT INTO `patron_term_requirements` (`id`, `term_id`, `school_id`, `holder_id`, `requirement_name`, `requirement_type`, `required_qty`, `sort_order`, `created_at`) VALUES
(1, 2, 6, 3, 'shoes', 'yes_no', 1, 1, '2026-11-26 15:32:55'),
(2, 2, 6, 3, 'bb', 'number', 1, 2, '2026-11-26 15:33:04'),
(3, 2, 6, 3, 'nn', 'yes_no', 1, 3, '2026-11-26 15:33:13'),
(4, 1, 6, 3, '333', 'number', 1, 1, '2026-11-26 15:34:13'),
(5, 1, 6, 3, 'bucket', 'yes_no', 1, 2, '2026-11-26 15:34:19'),
(6, 1, 6, 3, 'bb', 'yes_no', 1, 3, '2026-11-26 15:34:25'),
(7, 1, 6, 3, 'iubjn', 'number', 3, 4, '2026-11-26 15:45:52');

-- --------------------------------------------------------

--
-- Table structure for table `patron_weekly_schedule`
--

CREATE TABLE `patron_weekly_schedule` (
  `id` int(10) UNSIGNED NOT NULL,
  `school_id` int(10) UNSIGNED NOT NULL,
  `holder_id` int(10) UNSIGNED NOT NULL,
  `day_of_week` varchar(120) NOT NULL,
  `activity_name` varchar(255) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `patron_weekly_schedule`
--

INSERT INTO `patron_weekly_schedule` (`id`, `school_id`, `holder_id`, `day_of_week`, `activity_name`, `start_time`, `end_time`, `location`, `notes`, `created_at`, `updated_at`) VALUES
(1, 6, 3, 'Monday,Tuesday,Wednesday,Thursday,Friday', 'CLass Time', '08:00:00', '12:30:00', NULL, 'Morining Sesssion', '2026-11-26 12:42:20', '2026-11-26 12:42:20'),
(2, 6, 3, 'Monday,Tuesday,Wednesday,Thursday,Friday', 'CLass Time', '12:00:00', '17:00:00', NULL, 'After noon Session', '2026-11-26 12:44:18', '2026-11-26 13:21:55');

-- --------------------------------------------------------

--
-- Table structure for table `patron_welcomed_students`
--

CREATE TABLE `patron_welcomed_students` (
  `id` int(10) UNSIGNED NOT NULL,
  `term_id` int(10) UNSIGNED NOT NULL,
  `school_id` int(10) UNSIGNED NOT NULL,
  `holder_id` int(10) UNSIGNED NOT NULL,
  `student_type` enum('newcomer','normal') NOT NULL DEFAULT 'normal',
  `student_code` varchar(80) DEFAULT NULL,
  `student_name` varchar(255) NOT NULL,
  `gender` varchar(20) NOT NULL DEFAULT 'Male',
  `class_name` varchar(120) NOT NULL,
  `notes` text DEFAULT NULL,
  `welcomed_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `patron_welcomed_students`
--

INSERT INTO `patron_welcomed_students` (`id`, `term_id`, `school_id`, `holder_id`, `student_type`, `student_code`, `student_name`, `gender`, `class_name`, `notes`, `welcomed_at`, `updated_at`) VALUES
(1, 1, 6, 3, 'normal', '509872026', 'David test', 'Male', 'Nursery 1', NULL, '2026-11-26 15:35:46', '2026-11-26 15:35:46');

-- --------------------------------------------------------

--
-- Table structure for table `patron_welcoming_terms`
--

CREATE TABLE `patron_welcoming_terms` (
  `id` int(10) UNSIGNED NOT NULL,
  `school_id` int(10) UNSIGNED NOT NULL,
  `holder_id` int(10) UNSIGNED NOT NULL,
  `academic_year` varchar(40) NOT NULL,
  `num_terms` int(10) UNSIGNED NOT NULL DEFAULT 3,
  `active_term_number` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `term_label` varchar(80) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `patron_welcoming_terms`
--

INSERT INTO `patron_welcoming_terms` (`id`, `school_id`, `holder_id`, `academic_year`, `num_terms`, `active_term_number`, `term_label`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 6, 3, '2026-2027', 3, 1, 'Term 1', 1, '2026-11-26 15:31:32', '2026-11-26 15:34:01'),
(2, 6, 3, '2026-2027', 3, 2, 'Term 2', 0, '2026-11-26 15:32:27', '2026-11-26 15:34:01');

-- --------------------------------------------------------

--
-- Table structure for table `report_decisions`
--

CREATE TABLE `report_decisions` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `decision_text` varchar(50) NOT NULL,
  `min_mark` decimal(5,2) NOT NULL DEFAULT 50.00,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `report_decisions`
--

INSERT INTO `report_decisions` (`id`, `school_id`, `decision_text`, `min_mark`, `description`) VALUES
(1, 6, 'Promoted', 50.00, 'Next class'),
(2, 6, 'Repeat', 50.00, 'Same class'),
(3, 6, 'Suspended', 50.00, ''),
(4, 6, 'Graduated', 50.00, '');

-- --------------------------------------------------------

--
-- Table structure for table `schools`
--

CREATE TABLE `schools` (
  `id` int(11) NOT NULL,
  `school_code` varchar(20) DEFAULT NULL,
  `name` varchar(200) NOT NULL,
  `admin_name` varchar(150) NOT NULL,
  `country` varchar(100) NOT NULL DEFAULT 'Rwanda',
  `province` varchar(100) NOT NULL,
  `district` varchar(100) NOT NULL,
  `type` enum('public','private') NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `status` enum('active','deactivated') NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  `logo` varchar(255) DEFAULT NULL,
  `card_expiry_date` varchar(7) DEFAULT NULL,
  `admin_avatar` varchar(255) DEFAULT NULL,
  `admin_signature` varchar(255) DEFAULT NULL,
  `emp_card_watermark_mode` enum('photo','text','both') NOT NULL DEFAULT 'photo',
  `emp_card_watermark_text` varchar(120) DEFAULT NULL,
  `emp_card_expiry_date` varchar(7) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `schools`
--

INSERT INTO `schools` (`id`, `school_code`, `name`, `admin_name`, `country`, `province`, `district`, `type`, `email`, `phone`, `status`, `created_at`, `logo`, `card_expiry_date`, `admin_avatar`, `admin_signature`, `emp_card_watermark_mode`, `emp_card_watermark_text`, `emp_card_expiry_date`) VALUES
(6, '5092022026', 'Lycee De kicukiro APADE', 'NIYITANGA Jean Claude', 'Rwanda', 'Kigali City', 'Gasabo', 'private', 'nzasengamungudavid@gmail.com', '0798393592', 'active', '2026-10-14 13:59:55', 'logo_6_1795549765.png', '', NULL, NULL, 'text', 'Lycee De kicukiro APADE Employee Card', ''),
(7, '1178582026', 'EP Kiryi', 'UTUJE Roger Aime', 'Rwanda', 'Northern Province', 'Musanze', 'public', 'utujerogeraime@gmail.com', '0796909899', 'active', '2026-11-22 13:39:38', NULL, NULL, NULL, NULL, 'photo', NULL, NULL),
(8, '8127332026', 'Groupe scolaire APAPEC', 'MUTUYIMANA Justin', 'Rwanda', 'Northern Province', 'Rulindo', 'public', 'mutuyimanajusti60@gmail.com', '0795422729', 'active', '2026-11-22 13:47:41', NULL, NULL, NULL, NULL, 'photo', NULL, NULL),
(9, '6255022026', 'ESB', 'Iradukunda Bienvenue', 'Rwanda', 'Kigali City', 'Gasabo', 'private', 'ethanebikabyo@gmail.com', '0798779180', 'active', '2026-11-22 14:07:53', NULL, NULL, NULL, NULL, 'photo', NULL, NULL),
(10, '1028962026', 'Lycee De Musanze MWANAGANZARA', 'MANZI Honore', 'Rwanda', 'Northern Province', 'Musanze', 'private', 'manzihonore09@gmail.com', '0793516922', 'active', '2026-11-22 14:24:45', NULL, NULL, NULL, NULL, 'photo', NULL, NULL),
(11, '4144722026', 'Ecole des Science de Gisenyi', 'TUYISINGIZE Cedric', 'Rwanda', 'Western Province', 'Rubavu', 'public', 'cedricktuyisingize5@gmail.com', '+250 798 480 595', 'active', '2026-11-22 14:28:12', NULL, NULL, NULL, NULL, 'photo', NULL, NULL),
(12, '9985222026', 'Groupe scolaire KIGEME A', 'HABAKUBAHO LAMBERT', 'Rwanda', 'Southern Province', 'Nyamagabe', 'public', 'habakubaholambert5@gmail.com', '0784 914 747', 'active', '2026-11-22 17:11:23', NULL, NULL, NULL, NULL, 'photo', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `school_accounts`
--

CREATE TABLE `school_accounts` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `otp_hash` varchar(64) DEFAULT NULL,
  `otp_expires_at` datetime DEFAULT NULL,
  `otp_attempts` int(11) DEFAULT 0,
  `is_verified` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `verified_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `school_accounts`
--

INSERT INTO `school_accounts` (`id`, `school_id`, `password_hash`, `otp_hash`, `otp_expires_at`, `otp_attempts`, `is_verified`, `created_at`, `verified_at`) VALUES
(2, 6, '$2y$10$fsbAt02EsFKNFB6fSIaaeeaJXKT5igfxgd5C3cSI/6m/gMGThHoD.', NULL, NULL, 0, 1, '2026-10-14 14:00:44', '2026-10-14 14:01:14');

-- --------------------------------------------------------

--
-- Table structure for table `school_announcements`
--

CREATE TABLE `school_announcements` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `sender_type` enum('system','school') NOT NULL DEFAULT 'system',
  `sender_id` int(11) DEFAULT NULL,
  `sender_name` varchar(150) NOT NULL DEFAULT 'System',
  `audience` enum('teachers','all','students_parents','class_students') NOT NULL DEFAULT 'all',
  `channel` enum('email','phone','both') NOT NULL DEFAULT 'email',
  `scope_type` enum('all','level','class','individual') NOT NULL DEFAULT 'all',
  `scope_level` varchar(20) DEFAULT NULL,
  `scope_class` int(11) DEFAULT NULL,
  `total_recipients` int(11) NOT NULL DEFAULT 0,
  `title` varchar(200) NOT NULL,
  `body` text NOT NULL,
  `priority` enum('normal','high','urgent') NOT NULL DEFAULT 'normal',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `school_announcements`
--

INSERT INTO `school_announcements` (`id`, `school_id`, `sender_type`, `sender_id`, `sender_name`, `audience`, `channel`, `scope_type`, `scope_level`, `scope_class`, `total_recipients`, `title`, `body`, `priority`, `is_read`, `created_at`) VALUES
(548, 6, 'school', NULL, 'NIYITANGA Jean Claude', 'all', 'email', 'all', NULL, NULL, 567, 'test for account holders', 'heyeheye', 'normal', 0, '2026-11-25 23:58:02'),
(549, 6, 'school', 4, 'matron (Matron)', '', 'email', 'all', NULL, NULL, 266, 'heyee', 'murebe muri dashbaord zanyu', 'urgent', 0, '2026-11-26 00:20:34'),
(550, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'all', NULL, NULL, 266, 'patron test', 'patron test', 'urgent', 0, '2026-11-26 00:22:25'),
(551, 6, 'system', NULL, 'NIYITANGA Jean Claude (Lycee De kicukiro APADE)', 'all', 'email', 'all', NULL, NULL, 307, 'Hello event school', 'Test for school event\n\n📅 Date: 2026-12-22\n⏰ Time: 12:00 PM – 12:00 AM\n📍 Location: Main hole', 'normal', 0, '2026-11-26 13:45:02'),
(552, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 1)', 'Hello Bruno Nkusi Nursery1, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 1.', 'normal', 0, '2026-11-29 03:12:01'),
(553, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 2)', 'Hello David test, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 2.', 'normal', 0, '2026-11-29 03:12:01'),
(554, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 3)', 'Hello Eric Manzi Nursery1, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 3.', 'normal', 0, '2026-11-29 03:12:01'),
(555, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 4)', 'Hello Gilbert Habimana Nursery1, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 4.', 'normal', 0, '2026-11-29 03:12:01'),
(556, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 5)', 'Hello Ivan Ndayisaba Nursery1, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 5.', 'normal', 0, '2026-11-29 03:12:01'),
(557, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 6)', 'Hello Bruno Nkusi Nursery2, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 6.', 'normal', 0, '2026-11-29 03:12:01'),
(558, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 7)', 'Hello Eric Manzi Nursery2, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 7.', 'normal', 0, '2026-11-29 03:12:01'),
(559, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 8)', 'Hello Gilbert Habimana Nursery2, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 8.', 'normal', 0, '2026-11-29 03:12:01'),
(560, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 9)', 'Hello Ivan Ndayisaba Nursery2, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 9.', 'normal', 0, '2026-11-29 03:12:01'),
(561, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 10)', 'Hello Bruno Nkusi Nursery3, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 10.', 'normal', 0, '2026-11-29 03:12:01'),
(562, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 11)', 'Hello Eric Manzi Nursery3, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 11.', 'normal', 0, '2026-11-29 03:12:01'),
(563, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 12)', 'Hello Gilbert Habimana Nursery3, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 12.', 'normal', 0, '2026-11-29 03:12:01'),
(564, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 13)', 'Hello Ivan Ndayisaba Nursery3, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 13.', 'normal', 0, '2026-11-29 03:12:01'),
(565, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 14)', 'Hello bienveni, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 14.', 'normal', 0, '2026-11-29 03:12:01'),
(566, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 15)', 'Hello Bruno Nkusi Primary1, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 15.', 'normal', 0, '2026-11-29 03:12:01'),
(567, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 16)', 'Hello Bruno Nkusi Primary1, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 16.', 'normal', 0, '2026-11-29 03:12:01'),
(568, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 17)', 'Hello Eric Manzi Primary1, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 17.', 'normal', 0, '2026-11-29 03:12:01'),
(569, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 18)', 'Hello Eric Manzi Primary1, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 18.', 'normal', 0, '2026-11-29 03:12:01'),
(570, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 19)', 'Hello Gilbert Habimana Primary1, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 19.', 'normal', 0, '2026-11-29 03:12:01'),
(571, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 20)', 'Hello Gilbert Habimana Primary1, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 20.', 'normal', 0, '2026-11-29 03:12:01'),
(572, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 21)', 'Hello Ivan Ndayisaba Primary1, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 21.', 'normal', 0, '2026-11-29 03:12:01'),
(573, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 22)', 'Hello Ivan Ndayisaba Primary1, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 22.', 'normal', 0, '2026-11-29 03:12:01'),
(574, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 23)', 'Hello Bruno Nkusi Primary2, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 23.', 'normal', 0, '2026-11-29 03:12:01'),
(575, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 24)', 'Hello Eric Manzi Primary2, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 24.', 'normal', 0, '2026-11-29 03:12:01'),
(576, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 25)', 'Hello Gilbert Habimana Primary2, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 25.', 'normal', 0, '2026-11-29 03:12:01'),
(577, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 26)', 'Hello Ivan Ndayisaba Primary2, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 26.', 'normal', 0, '2026-11-29 03:12:01'),
(578, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 27)', 'Hello Bruno Nkusi Primary3, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 27.', 'normal', 0, '2026-11-29 03:12:01'),
(579, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 28)', 'Hello Eric Manzi Primary3, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 28.', 'normal', 0, '2026-11-29 03:12:01'),
(580, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 29)', 'Hello Gilbert Habimana Primary3, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 29.', 'normal', 0, '2026-11-29 03:12:01'),
(581, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 30)', 'Hello Ivan Ndayisaba Primary3, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 30.', 'normal', 0, '2026-11-29 03:12:01'),
(582, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 31)', 'Hello Bruno Nkusi Primary4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 31.', 'normal', 0, '2026-11-29 03:12:01'),
(583, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 32)', 'Hello Eric Manzi Primary4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 32.', 'normal', 0, '2026-11-29 03:12:01'),
(584, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 33)', 'Hello Gilbert Habimana Primary4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 33.', 'normal', 0, '2026-11-29 03:12:01'),
(585, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 34)', 'Hello Ivan Ndayisaba Primary4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 34.', 'normal', 0, '2026-11-29 03:12:01'),
(586, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 35)', 'Hello Bruno Nkusi Primary5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 35.', 'normal', 0, '2026-11-29 03:12:01'),
(587, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 36)', 'Hello Eric Manzi Primary5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 36.', 'normal', 0, '2026-11-29 03:12:01'),
(588, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 37)', 'Hello Gilbert Habimana Primary5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 37.', 'normal', 0, '2026-11-29 03:12:01'),
(589, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 38)', 'Hello Ivan Ndayisaba Primary5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 38.', 'normal', 0, '2026-11-29 03:12:01'),
(590, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 39)', 'Hello Bruno Nkusi Primary6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 39.', 'normal', 0, '2026-11-29 03:12:01'),
(591, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 40)', 'Hello Eric Manzi Primary6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 40.', 'normal', 0, '2026-11-29 03:12:01'),
(592, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 41)', 'Hello Gilbert Habimana Primary6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 41.', 'normal', 0, '2026-11-29 03:12:01'),
(593, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 42)', 'Hello Ivan Ndayisaba Primary6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 42.', 'normal', 0, '2026-11-29 03:12:01'),
(594, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 43)', 'Hello Bruno Nkusi Senior1, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 43.', 'normal', 0, '2026-11-29 03:12:01'),
(595, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 44)', 'Hello Eric Manzi Senior1, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 44.', 'normal', 0, '2026-11-29 03:12:01'),
(596, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 45)', 'Hello Gilbert Habimana Senior1, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 45.', 'normal', 0, '2026-11-29 03:12:01'),
(597, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 46)', 'Hello Ivan Ndayisaba Senior1, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 46.', 'normal', 0, '2026-11-29 03:12:01'),
(598, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 47)', 'Hello Bruno Nkusi Senior2, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 47.', 'normal', 0, '2026-11-29 03:12:01'),
(599, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 48)', 'Hello Eric Manzi Senior2, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 48.', 'normal', 0, '2026-11-29 03:12:01'),
(600, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 49)', 'Hello Gilbert Habimana Senior2, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 49.', 'normal', 0, '2026-11-29 03:12:01'),
(601, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 50)', 'Hello Ivan Ndayisaba Senior2, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 50.', 'normal', 0, '2026-11-29 03:12:01'),
(602, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 51)', 'Hello Bruno Nkusi Senior3, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 51.', 'normal', 0, '2026-11-29 03:12:01'),
(603, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 52)', 'Hello Eric Manzi Senior3, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 52.', 'normal', 0, '2026-11-29 03:12:01'),
(604, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 53)', 'Hello Gilbert Habimana Senior3, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 53.', 'normal', 0, '2026-11-29 03:12:01'),
(605, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 54)', 'Hello Ivan Ndayisaba Senior3, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 54.', 'normal', 0, '2026-11-29 03:12:01'),
(606, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 55)', 'Hello Arthur Mutoni PCB-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 55.', 'normal', 0, '2026-11-29 03:12:01'),
(607, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 56)', 'Hello Patrick Habimana PCB-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 56.', 'normal', 0, '2026-11-29 03:12:01'),
(608, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 57)', 'Hello Thierry Manzi PCB-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 57.', 'normal', 0, '2026-11-29 03:12:01'),
(609, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 58)', 'Hello Vincent Rwigema PCB-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 58.', 'normal', 0, '2026-11-29 03:12:01'),
(610, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 59)', 'Hello Yves Nkusi PCB-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 59.', 'normal', 0, '2026-11-29 03:12:01'),
(611, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 60)', 'Hello Arthur Mutoni MCE-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 60.', 'normal', 0, '2026-11-29 03:12:01'),
(612, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 61)', 'Hello Patrick Habimana MCE-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 61.', 'normal', 0, '2026-11-29 03:12:01'),
(613, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 62)', 'Hello Thierry Manzi MCE-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 62.', 'normal', 0, '2026-11-29 03:12:01'),
(614, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 63)', 'Hello Vincent Rwigema MCE-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 63.', 'normal', 0, '2026-11-29 03:12:01'),
(615, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 64)', 'Hello Yves Nkusi MCE-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 64.', 'normal', 0, '2026-11-29 03:12:01'),
(616, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 65)', 'Hello Arthur Mutoni MEG-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 65.', 'normal', 0, '2026-11-29 03:12:01'),
(617, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 66)', 'Hello Patrick Habimana MEG-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 66.', 'normal', 0, '2026-11-29 03:12:01'),
(618, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 67)', 'Hello Thierry Manzi MEG-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 67.', 'normal', 0, '2026-11-29 03:12:01'),
(619, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 68)', 'Hello Vincent Rwigema MEG-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 68.', 'normal', 0, '2026-11-29 03:12:01'),
(620, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 69)', 'Hello Yves Nkusi MEG-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 69.', 'normal', 0, '2026-11-29 03:12:01'),
(621, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 70)', 'Hello Arthur Mutoni PCM-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 70.', 'normal', 0, '2026-11-29 03:12:01'),
(622, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 71)', 'Hello Patrick Habimana PCM-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 71.', 'normal', 0, '2026-11-29 03:12:01'),
(623, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 72)', 'Hello Thierry Manzi PCM-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 72.', 'normal', 0, '2026-11-29 03:12:01'),
(624, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 73)', 'Hello Vincent Rwigema PCM-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 73.', 'normal', 0, '2026-11-29 03:12:01'),
(625, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 74)', 'Hello Yves Nkusi PCM-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 74.', 'normal', 0, '2026-11-29 03:12:01'),
(626, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 75)', 'Hello Arthur Mutoni MCB-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 75.', 'normal', 0, '2026-11-29 03:12:01'),
(627, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 76)', 'Hello Patrick Habimana MCB-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 76.', 'normal', 0, '2026-11-29 03:12:01'),
(628, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 77)', 'Hello Thierry Manzi MCB-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 77.', 'normal', 0, '2026-11-29 03:12:01'),
(629, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 78)', 'Hello Vincent Rwigema MCB-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 78.', 'normal', 0, '2026-11-29 03:12:01'),
(630, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 79)', 'Hello Yves Nkusi MCB-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 79.', 'normal', 0, '2026-11-29 03:12:01'),
(631, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-MISEREORE (Bed 80)', 'Hello Arthur Mutoni MCE-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-MISEREORE, Bed 80.', 'normal', 0, '2026-11-29 03:12:01'),
(632, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 1)', 'Hello Patrick Habimana MCE-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 1.', 'normal', 0, '2026-11-29 03:12:28'),
(633, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 2)', 'Hello Thierry Manzi MCE-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 2.', 'normal', 0, '2026-11-29 03:12:28'),
(634, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 3)', 'Hello Vincent Rwigema MCE-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 3.', 'normal', 0, '2026-11-29 03:12:28'),
(635, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 4)', 'Hello Yves Nkusi MCE-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 4.', 'normal', 0, '2026-11-29 03:12:28'),
(636, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 5)', 'Hello Arthur Mutoni PCB-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 5.', 'normal', 0, '2026-11-29 03:12:28'),
(637, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 6)', 'Hello Patrick Habimana PCB-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 6.', 'normal', 0, '2026-11-29 03:12:28'),
(638, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 7)', 'Hello Thierry Manzi PCB-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 7.', 'normal', 0, '2026-11-29 03:12:28'),
(639, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 8)', 'Hello Vincent Rwigema PCB-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 8.', 'normal', 0, '2026-11-29 03:12:28'),
(640, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 9)', 'Hello Yves Nkusi PCB-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 9.', 'normal', 0, '2026-11-29 03:12:28'),
(641, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 10)', 'Hello Arthur Mutoni MEG-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 10.', 'normal', 0, '2026-11-29 03:12:28'),
(642, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 11)', 'Hello Patrick Habimana MEG-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 11.', 'normal', 0, '2026-11-29 03:12:28'),
(643, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 12)', 'Hello Thierry Manzi MEG-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 12.', 'normal', 0, '2026-11-29 03:12:28'),
(644, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 13)', 'Hello Vincent Rwigema MEG-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 13.', 'normal', 0, '2026-11-29 03:12:28'),
(645, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 14)', 'Hello Yves Nkusi MEG-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 14.', 'normal', 0, '2026-11-29 03:12:28'),
(646, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 15)', 'Hello Arthur Mutoni PCM-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 15.', 'normal', 0, '2026-11-29 03:12:28'),
(647, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 16)', 'Hello Patrick Habimana PCM-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 16.', 'normal', 0, '2026-11-29 03:12:28'),
(648, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 17)', 'Hello Thierry Manzi PCM-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 17.', 'normal', 0, '2026-11-29 03:12:28'),
(649, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 18)', 'Hello Vincent Rwigema PCM-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 18.', 'normal', 0, '2026-11-29 03:12:28'),
(650, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 19)', 'Hello Yves Nkusi PCM-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 19.', 'normal', 0, '2026-11-29 03:12:28'),
(651, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 20)', 'Hello Arthur Mutoni MCB-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 20.', 'normal', 0, '2026-11-29 03:12:28'),
(652, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 21)', 'Hello Patrick Habimana MCB-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 21.', 'normal', 0, '2026-11-29 03:12:28'),
(653, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 22)', 'Hello Thierry Manzi MCB-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 22.', 'normal', 0, '2026-11-29 03:12:28'),
(654, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 23)', 'Hello Vincent Rwigema MCB-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 23.', 'normal', 0, '2026-11-29 03:12:28'),
(655, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 24)', 'Hello Yves Nkusi MCB-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 24.', 'normal', 0, '2026-11-29 03:12:28'),
(656, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 25)', 'Hello Arthur Mutoni MCE-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 25.', 'normal', 0, '2026-11-29 03:12:28'),
(657, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 26)', 'Hello Patrick Habimana MCE-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 26.', 'normal', 0, '2026-11-29 03:12:28'),
(658, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 27)', 'Hello Vincent Rwigema MCE-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 27.', 'normal', 0, '2026-11-29 03:12:28'),
(659, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 28)', 'Hello Yves Nkusi MCE-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 28.', 'normal', 0, '2026-11-29 03:12:28'),
(660, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 29)', 'Hello Arthur Mutoni MEG-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 29.', 'normal', 0, '2026-11-29 03:12:28'),
(661, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 30)', 'Hello Patrick Habimana MEG-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 30.', 'normal', 0, '2026-11-29 03:12:28'),
(662, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-remain (Bed 31)', 'Hello Thierry Manzi MEG-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-remain, Bed 31.', 'normal', 0, '2026-11-29 03:12:28'),
(663, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 1)', 'Hello Vincent Rwigema MEG-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 1.', 'normal', 0, '2026-11-29 03:12:55'),
(664, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 2)', 'Hello Yves Nkusi MEG-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 2.', 'normal', 0, '2026-11-29 03:12:55'),
(665, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 3)', 'Hello Arthur Mutoni PCM-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 3.', 'normal', 0, '2026-11-29 03:12:55'),
(666, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 4)', 'Hello Patrick Habimana PCM-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 4.', 'normal', 0, '2026-11-29 03:12:55'),
(667, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 5)', 'Hello Thierry Manzi PCM-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 5.', 'normal', 0, '2026-11-29 03:12:55'),
(668, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 6)', 'Hello Vincent Rwigema PCM-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 6.', 'normal', 0, '2026-11-29 03:12:55'),
(669, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 7)', 'Hello Yves Nkusi PCM-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 7.', 'normal', 0, '2026-11-29 03:12:55'),
(670, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 8)', 'Hello Arthur Mutoni PCB-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 8.', 'normal', 0, '2026-11-29 03:12:55'),
(671, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 9)', 'Hello Patrick Habimana PCB-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 9.', 'normal', 0, '2026-11-29 03:12:55'),
(672, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 10)', 'Hello Thierry Manzi PCB-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 10.', 'normal', 0, '2026-11-29 03:12:55'),
(673, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 11)', 'Hello Vincent Rwigema PCB-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 11.', 'normal', 0, '2026-11-29 03:12:55'),
(674, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 12)', 'Hello Yves Nkusi PCB-Senior6, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 12.', 'normal', 0, '2026-11-29 03:12:55'),
(675, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 13)', 'Hello Nzasengamungu David, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 13.', 'normal', 0, '2026-11-29 03:12:55'),
(676, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 14)', 'Hello Arthur Mutoni MCB-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 14.', 'normal', 0, '2026-11-29 03:15:05'),
(677, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 15)', 'Hello Patrick Habimana MCB-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 15.', 'normal', 0, '2026-11-29 03:15:05'),
(678, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 16)', 'Hello Thierry Manzi MCB-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 16.', 'normal', 0, '2026-11-29 03:15:05'),
(679, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 17)', 'Hello Vincent Rwigema MCB-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 17.', 'normal', 0, '2026-11-29 03:15:05'),
(680, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 18)', 'Hello Yves Nkusi MCB-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 18.', 'normal', 0, '2026-11-29 03:15:05'),
(681, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 19)', 'Hello Yves Nkusi PCM-Senior4, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 19.', 'normal', 0, '2026-11-29 03:15:05'),
(682, 6, 'school', 3, 'Benimana mark (Patron)', '', 'email', 'individual', NULL, NULL, 1, 'Dormitory Room Assigned: Room ACH-6-3A55D-COMBOGIE (Bed 20)', 'Hello Arthur Mutoni MCE-Senior5, you have been assigned to Boys Dormitory Block, Room ACH-6-3A55D-COMBOGIE, Bed 20.', 'normal', 0, '2026-11-29 03:15:05');

-- --------------------------------------------------------

--
-- Table structure for table `school_announcement_holder_reads`
--

CREATE TABLE `school_announcement_holder_reads` (
  `id` int(11) NOT NULL,
  `holder_id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `origin` enum('local','admin') NOT NULL DEFAULT 'local',
  `announcement_id` int(11) NOT NULL,
  `read_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `school_announcement_holder_reads`
--

INSERT INTO `school_announcement_holder_reads` (`id`, `holder_id`, `school_id`, `origin`, `announcement_id`, `read_at`) VALUES
(1, 4, 6, 'local', 548, '2026-11-26 00:18:18'),
(2, 4, 6, 'admin', 3, '2026-11-26 00:18:27'),
(3, 4, 6, 'admin', 2, '2026-11-26 00:18:28'),
(4, 4, 6, 'admin', 4, '2026-11-26 00:18:29');

-- --------------------------------------------------------

--
-- Table structure for table `school_announcement_recipients`
--

CREATE TABLE `school_announcement_recipients` (
  `id` int(11) NOT NULL,
  `announcement_id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `recipient_type` enum('teacher','parent','student','account') NOT NULL,
  `recipient_id` int(11) NOT NULL,
  `recipient_name` varchar(150) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `delivered_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `school_announcement_recipients`
--

INSERT INTO `school_announcement_recipients` (`id`, `announcement_id`, `school_id`, `recipient_type`, `recipient_id`, `recipient_name`, `is_read`, `read_at`, `delivered_at`) VALUES
(857, 548, 6, 'teacher', 10, 'Albertine', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(858, 548, 6, 'teacher', 28, 'Bizimana Eric', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(859, 548, 6, 'teacher', 11, 'David Nzasengamungu', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(860, 548, 6, 'teacher', 18, 'Habimana Emmanuel', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(861, 548, 6, 'teacher', 25, 'Habimana Emmanuel 2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(862, 548, 6, 'teacher', 24, 'Habimana Emmanuel O', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(863, 548, 6, 'teacher', 38, 'Habimana Fabrice', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(864, 548, 6, 'teacher', 27, 'Ingabire Diane', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(865, 548, 6, 'teacher', 41, 'Kamana Odette', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(866, 548, 6, 'teacher', 29, 'Kamikazi Sandrine', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(867, 548, 6, 'teacher', 19, 'Mugisha Patrick', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(868, 548, 6, 'teacher', 12, 'Mukamana Josiane', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(869, 548, 6, 'teacher', 17, 'Mukamana Josiane P', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(870, 548, 6, 'teacher', 39, 'Mukamana Vestine', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(871, 548, 6, 'teacher', 14, 'Mukandayisenga Rose', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(872, 548, 6, 'teacher', 30, 'Munyaneza Joseph', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(873, 548, 6, 'teacher', 31, 'Mutesi Chantal', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(874, 548, 6, 'teacher', 37, 'Mutoni Solange', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(875, 548, 6, 'teacher', 21, 'Ndayisaba Jean', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(876, 548, 6, 'teacher', 32, 'Nkurunziza Eric', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(877, 548, 6, 'teacher', 35, 'Nkusi Bernard', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(878, 548, 6, 'teacher', 26, 'Nshimiyimana Eric', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(879, 548, 6, 'teacher', 34, 'Ntwari Kevin', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(880, 548, 6, 'teacher', 15, 'Nyirahabimana Solange', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(881, 548, 6, 'teacher', 6, 'Nzasengamungu David', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(882, 548, 6, 'teacher', 23, 'Rwigema Innocent', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(883, 548, 6, 'teacher', 40, 'Rwigema Patrick', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(884, 548, 6, 'teacher', 9, 'Teacher Cedric', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(885, 548, 6, 'teacher', 8, 'Teacher Ethane', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(886, 548, 6, 'teacher', 36, 'Umuhoza Diane', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(887, 548, 6, 'teacher', 33, 'Uwamahoro Alice', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(888, 548, 6, 'teacher', 13, 'Uwase Alice', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(889, 548, 6, 'teacher', 20, 'Uwera Beatha', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(890, 548, 6, 'teacher', 22, 'Uwimana Clarisse', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(891, 548, 6, 'teacher', 16, 'Uwimana Grace', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(892, 548, 6, 'student', 7, 'bienveni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(893, 548, 6, 'student', 8, 'Aline Mutoni Nursery1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(894, 548, 6, 'student', 9, 'Bruno Nkusi Nursery1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(895, 548, 6, 'student', 10, 'Cynthia Uwera Nursery1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(896, 548, 6, 'student', 11, 'Divine Iradukunda Nursery1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(897, 548, 6, 'student', 12, 'Eric Manzi Nursery1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(898, 548, 6, 'student', 13, 'Fiona Umutesi Nursery1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(899, 548, 6, 'student', 14, 'Gilbert Habimana Nursery1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(900, 548, 6, 'student', 15, 'Hellen Uwase Nursery1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(901, 548, 6, 'student', 16, 'Ivan Ndayisaba Nursery1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(902, 548, 6, 'student', 17, 'Joy Umuhoza Nursery1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(903, 548, 6, 'student', 18, 'Aline Mutoni Nursery2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(904, 548, 6, 'student', 19, 'Bruno Nkusi Nursery2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(905, 548, 6, 'student', 20, 'Cynthia Uwera Nursery2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(906, 548, 6, 'student', 21, 'Divine Iradukunda Nursery2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(907, 548, 6, 'student', 22, 'Eric Manzi Nursery2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(908, 548, 6, 'student', 23, 'Fiona Umutesi Nursery2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(909, 548, 6, 'student', 24, 'Gilbert Habimana Nursery2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(910, 548, 6, 'student', 25, 'Hellen Uwase Nursery2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(911, 548, 6, 'student', 26, 'Ivan Ndayisaba Nursery2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(912, 548, 6, 'student', 27, 'Joy Umuhoza Nursery2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(913, 548, 6, 'student', 28, 'Aline Mutoni Nursery3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(914, 548, 6, 'student', 29, 'Bruno Nkusi Nursery3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(915, 548, 6, 'student', 30, 'Cynthia Uwera Nursery3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(916, 548, 6, 'student', 31, 'Divine Iradukunda Nursery3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(917, 548, 6, 'student', 32, 'Eric Manzi Nursery3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(918, 548, 6, 'student', 33, 'Fiona Umutesi Nursery3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(919, 548, 6, 'student', 34, 'Gilbert Habimana Nursery3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(920, 548, 6, 'student', 35, 'Hellen Uwase Nursery3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(921, 548, 6, 'student', 36, 'Ivan Ndayisaba Nursery3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(922, 548, 6, 'student', 37, 'Joy Umuhoza Nursery3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(923, 548, 6, 'student', 38, 'Aline Mutoni Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(924, 548, 6, 'student', 39, 'Bruno Nkusi Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(925, 548, 6, 'student', 40, 'Cynthia Uwera Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(926, 548, 6, 'student', 41, 'Divine Iradukunda Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(927, 548, 6, 'student', 42, 'Eric Manzi Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(928, 548, 6, 'student', 43, 'Fiona Umutesi Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(929, 548, 6, 'student', 44, 'Gilbert Habimana Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(930, 548, 6, 'student', 45, 'Hellen Uwase Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(931, 548, 6, 'student', 46, 'Ivan Ndayisaba Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(932, 548, 6, 'student', 47, 'Joy Umuhoza Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(933, 548, 6, 'student', 48, 'Aline Mutoni Primary2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(934, 548, 6, 'student', 49, 'Bruno Nkusi Primary2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(935, 548, 6, 'student', 50, 'Cynthia Uwera Primary2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(936, 548, 6, 'student', 51, 'Divine Iradukunda Primary2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(937, 548, 6, 'student', 52, 'Eric Manzi Primary2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(938, 548, 6, 'student', 53, 'Fiona Umutesi Primary2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(939, 548, 6, 'student', 54, 'Gilbert Habimana Primary2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(940, 548, 6, 'student', 55, 'Hellen Uwase Primary2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(941, 548, 6, 'student', 56, 'Ivan Ndayisaba Primary2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(942, 548, 6, 'student', 58, 'Aline Mutoni Primary3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(943, 548, 6, 'student', 59, 'Bruno Nkusi Primary3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(944, 548, 6, 'student', 60, 'Cynthia Uwera Primary3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(945, 548, 6, 'student', 61, 'Divine Iradukunda Primary3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(946, 548, 6, 'student', 62, 'Eric Manzi Primary3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(947, 548, 6, 'student', 63, 'Fiona Umutesi Primary3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(948, 548, 6, 'student', 64, 'Gilbert Habimana Primary3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(949, 548, 6, 'student', 65, 'Hellen Uwase Primary3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(950, 548, 6, 'student', 66, 'Ivan Ndayisaba Primary3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(951, 548, 6, 'student', 67, 'Joy Umuhoza Primary3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(952, 548, 6, 'student', 68, 'Aline Mutoni Primary4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(953, 548, 6, 'student', 69, 'Bruno Nkusi Primary4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(954, 548, 6, 'student', 70, 'Cynthia Uwera Primary4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(955, 548, 6, 'student', 71, 'Divine Iradukunda Primary4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(956, 548, 6, 'student', 72, 'Eric Manzi Primary4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(957, 548, 6, 'student', 73, 'Fiona Umutesi Primary4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(958, 548, 6, 'student', 74, 'Gilbert Habimana Primary4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(959, 548, 6, 'student', 75, 'Hellen Uwase Primary4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(960, 548, 6, 'student', 76, 'Ivan Ndayisaba Primary4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(961, 548, 6, 'student', 77, 'Joy Umuhoza Primary4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(962, 548, 6, 'student', 78, 'Aline Mutoni Primary5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(963, 548, 6, 'student', 79, 'Bruno Nkusi Primary5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(964, 548, 6, 'student', 80, 'Cynthia Uwera Primary5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(965, 548, 6, 'student', 81, 'Divine Iradukunda Primary5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(966, 548, 6, 'student', 82, 'Eric Manzi Primary5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(967, 548, 6, 'student', 83, 'Fiona Umutesi Primary5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(968, 548, 6, 'student', 84, 'Gilbert Habimana Primary5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(969, 548, 6, 'student', 85, 'Hellen Uwase Primary5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(970, 548, 6, 'student', 86, 'Ivan Ndayisaba Primary5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(971, 548, 6, 'student', 87, 'Joy Umuhoza Primary5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(972, 548, 6, 'student', 88, 'Aline Mutoni Primary6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(973, 548, 6, 'student', 89, 'Bruno Nkusi Primary6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(974, 548, 6, 'student', 90, 'Cynthia Uwera Primary6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(975, 548, 6, 'student', 91, 'Divine Iradukunda Primary6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(976, 548, 6, 'student', 92, 'Eric Manzi Primary6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(977, 548, 6, 'student', 93, 'Fiona Umutesi Primary6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(978, 548, 6, 'student', 94, 'Gilbert Habimana Primary6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(979, 548, 6, 'student', 95, 'Hellen Uwase Primary6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(980, 548, 6, 'student', 96, 'Ivan Ndayisaba Primary6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(981, 548, 6, 'student', 97, 'Joy Umuhoza Primary6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(982, 548, 6, 'student', 98, 'Aline Mutoni Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(983, 548, 6, 'student', 99, 'Bruno Nkusi Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(984, 548, 6, 'student', 100, 'Cynthia Uwera Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(985, 548, 6, 'student', 101, 'Divine Iradukunda Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(986, 548, 6, 'student', 102, 'Eric Manzi Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(987, 548, 6, 'student', 103, 'Fiona Umutesi Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(988, 548, 6, 'student', 104, 'Gilbert Habimana Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(989, 548, 6, 'student', 105, 'Hellen Uwase Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(990, 548, 6, 'student', 106, 'Ivan Ndayisaba Primary1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(991, 548, 6, 'student', 108, 'Aline Mutoni Senior1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(992, 548, 6, 'student', 109, 'Bruno Nkusi Senior1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(993, 548, 6, 'student', 110, 'Cynthia Uwera Senior1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(994, 548, 6, 'student', 111, 'Divine Iradukunda Senior1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(995, 548, 6, 'student', 112, 'Eric Manzi Senior1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(996, 548, 6, 'student', 113, 'Fiona Umutesi Senior1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(997, 548, 6, 'student', 114, 'Gilbert Habimana Senior1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(998, 548, 6, 'student', 115, 'Hellen Uwase Senior1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(999, 548, 6, 'student', 116, 'Ivan Ndayisaba Senior1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1000, 548, 6, 'student', 117, 'Joy Umuhoza Senior1', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1001, 548, 6, 'student', 118, 'Aline Mutoni Senior2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1002, 548, 6, 'student', 119, 'Bruno Nkusi Senior2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1003, 548, 6, 'student', 120, 'Cynthia Uwera Senior2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1004, 548, 6, 'student', 121, 'Divine Iradukunda Senior2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1005, 548, 6, 'student', 122, 'Eric Manzi Senior2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1006, 548, 6, 'student', 123, 'Fiona Umutesi Senior2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1007, 548, 6, 'student', 124, 'Gilbert Habimana Senior2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1008, 548, 6, 'student', 125, 'Hellen Uwase Senior2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1009, 548, 6, 'student', 126, 'Ivan Ndayisaba Senior2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1010, 548, 6, 'student', 127, 'Joy Umuhoza Senior2', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1011, 548, 6, 'student', 128, 'Aline Mutoni Senior3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1012, 548, 6, 'student', 129, 'Bruno Nkusi Senior3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1013, 548, 6, 'student', 130, 'Cynthia Uwera Senior3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1014, 548, 6, 'student', 131, 'Divine Iradukunda Senior3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1015, 548, 6, 'student', 132, 'Eric Manzi Senior3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1016, 548, 6, 'student', 133, 'Fiona Umutesi Senior3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1017, 548, 6, 'student', 134, 'Gilbert Habimana Senior3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1018, 548, 6, 'student', 135, 'Hellen Uwase Senior3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1019, 548, 6, 'student', 136, 'Ivan Ndayisaba Senior3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1020, 548, 6, 'student', 137, 'Joy Umuhoza Senior3', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1021, 548, 6, 'student', 390, 'Patrick Habimana PCB-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1022, 548, 6, 'student', 391, 'Sandrine Iradukunda PCB-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1023, 548, 6, 'student', 392, 'Thierry Manzi PCB-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1024, 548, 6, 'student', 393, 'Ursula Umuhoza PCB-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1025, 548, 6, 'student', 394, 'Vincent Rwigema PCB-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1026, 548, 6, 'student', 395, 'Winnie Uwera PCB-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1027, 548, 6, 'student', 396, 'Yves Nkusi PCB-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1028, 548, 6, 'student', 397, 'Zelda Uwase PCB-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1029, 548, 6, 'student', 398, 'Arthur Mutoni PCB-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1030, 548, 6, 'student', 399, 'Beatrice Kagabo PCB-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1031, 548, 6, 'student', 400, 'Patrick Habimana MCE-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1032, 548, 6, 'student', 401, 'Sandrine Iradukunda MCE-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1033, 548, 6, 'student', 402, 'Thierry Manzi MCE-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1034, 548, 6, 'student', 403, 'Ursula Umuhoza MCE-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1035, 548, 6, 'student', 404, 'Vincent Rwigema MCE-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1036, 548, 6, 'student', 405, 'Winnie Uwera MCE-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1037, 548, 6, 'student', 406, 'Yves Nkusi MCE-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1038, 548, 6, 'student', 407, 'Zelda Uwase MCE-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1039, 548, 6, 'student', 408, 'Arthur Mutoni MCE-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1040, 548, 6, 'student', 409, 'Beatrice Kagabo MCE-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1041, 548, 6, 'student', 410, 'Patrick Habimana PCM-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1042, 548, 6, 'student', 411, 'Sandrine Iradukunda PCM-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1043, 548, 6, 'student', 412, 'Thierry Manzi PCM-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1044, 548, 6, 'student', 413, 'Ursula Umuhoza PCM-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1045, 548, 6, 'student', 414, 'Vincent Rwigema PCM-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1046, 548, 6, 'student', 415, 'Winnie Uwera PCM-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1047, 548, 6, 'student', 416, 'Yves Nkusi PCM-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1048, 548, 6, 'student', 417, 'Zelda Uwase PCM-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1049, 548, 6, 'student', 418, 'Arthur Mutoni PCM-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1050, 548, 6, 'student', 420, 'Patrick Habimana MEG-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1051, 548, 6, 'student', 421, 'Sandrine Iradukunda MEG-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1052, 548, 6, 'student', 422, 'Thierry Manzi MEG-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1053, 548, 6, 'student', 423, 'Ursula Umuhoza MEG-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1054, 548, 6, 'student', 424, 'Vincent Rwigema MEG-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1055, 548, 6, 'student', 425, 'Winnie Uwera MEG-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1056, 548, 6, 'student', 426, 'Yves Nkusi MEG-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1057, 548, 6, 'student', 427, 'Zelda Uwase MEG-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1058, 548, 6, 'student', 428, 'Arthur Mutoni MEG-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1059, 548, 6, 'student', 429, 'Beatrice Kagabo MEG-Senior4', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1060, 548, 6, 'student', 430, 'Patrick Habimana MCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1061, 548, 6, 'student', 431, 'Sandrine Iradukunda MCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1062, 548, 6, 'student', 432, 'Thierry Manzi MCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1063, 548, 6, 'student', 433, 'Ursula Umuhoza MCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1064, 548, 6, 'student', 434, 'Vincent Rwigema MCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1065, 548, 6, 'student', 435, 'Winnie Uwera MCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1066, 548, 6, 'student', 436, 'Yves Nkusi MCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1067, 548, 6, 'student', 437, 'Zelda Uwase MCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1068, 548, 6, 'student', 438, 'Arthur Mutoni MCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1069, 548, 6, 'student', 439, 'Beatrice Kagabo MCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1070, 548, 6, 'student', 440, 'Patrick Habimana PCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1071, 548, 6, 'student', 441, 'Sandrine Iradukunda PCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1072, 548, 6, 'student', 442, 'Thierry Manzi PCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1073, 548, 6, 'student', 443, 'Ursula Umuhoza PCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1074, 548, 6, 'student', 444, 'Vincent Rwigema PCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1075, 548, 6, 'student', 445, 'Winnie Uwera PCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1076, 548, 6, 'student', 446, 'Yves Nkusi PCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1077, 548, 6, 'student', 447, 'Zelda Uwase PCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1078, 548, 6, 'student', 448, 'Arthur Mutoni PCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1079, 548, 6, 'student', 449, 'Beatrice Kagabo PCB-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1080, 548, 6, 'student', 450, 'Patrick Habimana MCE-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1081, 548, 6, 'student', 451, 'Sandrine Iradukunda MCE-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1082, 548, 6, 'student', 452, 'Thierry Manzi MCE-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1083, 548, 6, 'student', 453, 'Ursula Umuhoza MCE-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1084, 548, 6, 'student', 454, 'Vincent Rwigema MCE-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1085, 548, 6, 'student', 455, 'Winnie Uwera MCE-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1086, 548, 6, 'student', 456, 'Yves Nkusi MCE-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1087, 548, 6, 'student', 457, 'Zelda Uwase MCE-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1088, 548, 6, 'student', 458, 'Arthur Mutoni MCE-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1089, 548, 6, 'student', 460, 'Patrick Habimana PCM-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1090, 548, 6, 'student', 461, 'Sandrine Iradukunda PCM-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1091, 548, 6, 'student', 462, 'Thierry Manzi PCM-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1092, 548, 6, 'student', 463, 'Ursula Umuhoza PCM-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1093, 548, 6, 'student', 464, 'Vincent Rwigema PCM-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1094, 548, 6, 'student', 465, 'Winnie Uwera PCM-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1095, 548, 6, 'student', 466, 'Yves Nkusi PCM-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1096, 548, 6, 'student', 467, 'Zelda Uwase PCM-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1097, 548, 6, 'student', 468, 'Arthur Mutoni PCM-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1098, 548, 6, 'student', 469, 'Beatrice Kagabo PCM-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1099, 548, 6, 'student', 470, 'Patrick Habimana MEG-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1100, 548, 6, 'student', 471, 'Sandrine Iradukunda MEG-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1101, 548, 6, 'student', 472, 'Thierry Manzi MEG-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1102, 548, 6, 'student', 473, 'Ursula Umuhoza MEG-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1103, 548, 6, 'student', 474, 'Vincent Rwigema MEG-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1104, 548, 6, 'student', 475, 'Winnie Uwera MEG-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1105, 548, 6, 'student', 476, 'Yves Nkusi MEG-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1106, 548, 6, 'student', 477, 'Zelda Uwase MEG-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1107, 548, 6, 'student', 478, 'Arthur Mutoni MEG-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1108, 548, 6, 'student', 479, 'Beatrice Kagabo MEG-Senior5', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1109, 548, 6, 'student', 480, 'Patrick Habimana MCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1110, 548, 6, 'student', 481, 'Sandrine Iradukunda MCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1111, 548, 6, 'student', 482, 'Thierry Manzi MCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1112, 548, 6, 'student', 483, 'Ursula Umuhoza MCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1113, 548, 6, 'student', 484, 'Vincent Rwigema MCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1114, 548, 6, 'student', 485, 'Winnie Uwera MCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1115, 548, 6, 'student', 486, 'Yves Nkusi MCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1116, 548, 6, 'student', 487, 'Zelda Uwase MCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1117, 548, 6, 'student', 488, 'Arthur Mutoni MCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1118, 548, 6, 'student', 489, 'Beatrice Kagabo MCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1119, 548, 6, 'student', 490, 'Patrick Habimana PCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1120, 548, 6, 'student', 491, 'Sandrine Iradukunda PCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1121, 548, 6, 'student', 492, 'Thierry Manzi PCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1122, 548, 6, 'student', 493, 'Ursula Umuhoza PCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1123, 548, 6, 'student', 494, 'Vincent Rwigema PCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1124, 548, 6, 'student', 495, 'Winnie Uwera PCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1125, 548, 6, 'student', 496, 'Yves Nkusi PCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1126, 548, 6, 'student', 497, 'Zelda Uwase PCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1127, 548, 6, 'student', 498, 'Arthur Mutoni PCB-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1128, 548, 6, 'student', 500, 'Patrick Habimana MCE-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1129, 548, 6, 'student', 501, 'Sandrine Iradukunda MCE-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1130, 548, 6, 'student', 503, 'Ursula Umuhoza MCE-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1131, 548, 6, 'student', 504, 'Vincent Rwigema MCE-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1132, 548, 6, 'student', 505, 'Winnie Uwera MCE-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1133, 548, 6, 'student', 506, 'Yves Nkusi MCE-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1134, 548, 6, 'student', 507, 'Zelda Uwase MCE-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1135, 548, 6, 'student', 508, 'Arthur Mutoni MCE-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1136, 548, 6, 'student', 509, 'Beatrice Kagabo MCE-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1137, 548, 6, 'student', 510, 'Patrick Habimana PCM-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1138, 548, 6, 'student', 511, 'Sandrine Iradukunda PCM-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1139, 548, 6, 'student', 512, 'Thierry Manzi PCM-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1140, 548, 6, 'student', 513, 'Ursula Umuhoza PCM-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1141, 548, 6, 'student', 514, 'Vincent Rwigema PCM-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1142, 548, 6, 'student', 515, 'Winnie Uwera PCM-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1143, 548, 6, 'student', 516, 'Yves Nkusi PCM-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1144, 548, 6, 'student', 517, 'Zelda Uwase PCM-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1145, 548, 6, 'student', 518, 'Arthur Mutoni PCM-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1146, 548, 6, 'student', 519, 'Beatrice Kagabo PCM-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1147, 548, 6, 'student', 520, 'Patrick Habimana MEG-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1148, 548, 6, 'student', 521, 'Sandrine Iradukunda MEG-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1149, 548, 6, 'student', 522, 'Thierry Manzi MEG-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1150, 548, 6, 'student', 523, 'Ursula Umuhoza MEG-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1151, 548, 6, 'student', 524, 'Vincent Rwigema MEG-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1152, 548, 6, 'student', 525, 'Winnie Uwera MEG-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1153, 548, 6, 'student', 526, 'Yves Nkusi MEG-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1154, 548, 6, 'student', 527, 'Zelda Uwase MEG-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1155, 548, 6, 'student', 528, 'Arthur Mutoni MEG-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1156, 548, 6, 'student', 529, 'Beatrice Kagabo MEG-Senior6', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1157, 548, 6, 'student', 530, 'David test', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1158, 548, 6, 'parent', 7, 'David Nzasengamungu', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1159, 548, 6, 'parent', 8, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1160, 548, 6, 'parent', 9, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1161, 548, 6, 'parent', 10, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1162, 548, 6, 'parent', 11, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1163, 548, 6, 'parent', 12, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1164, 548, 6, 'parent', 13, 'Father Umutesi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1165, 548, 6, 'parent', 14, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1166, 548, 6, 'parent', 15, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1167, 548, 6, 'parent', 16, 'Father Ndayisaba', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1168, 548, 6, 'parent', 17, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1169, 548, 6, 'parent', 18, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1170, 548, 6, 'parent', 19, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1171, 548, 6, 'parent', 20, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1172, 548, 6, 'parent', 21, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1173, 548, 6, 'parent', 22, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1174, 548, 6, 'parent', 23, 'Father Umutesi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1175, 548, 6, 'parent', 24, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1176, 548, 6, 'parent', 25, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1177, 548, 6, 'parent', 26, 'Father Ndayisaba', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1178, 548, 6, 'parent', 27, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1179, 548, 6, 'parent', 28, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1180, 548, 6, 'parent', 29, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1181, 548, 6, 'parent', 30, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1182, 548, 6, 'parent', 31, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1183, 548, 6, 'parent', 32, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1184, 548, 6, 'parent', 33, 'Father Umutesi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1185, 548, 6, 'parent', 34, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1186, 548, 6, 'parent', 35, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1187, 548, 6, 'parent', 36, 'Father Ndayisaba', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1188, 548, 6, 'parent', 37, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1189, 548, 6, 'parent', 38, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1190, 548, 6, 'parent', 39, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1191, 548, 6, 'parent', 40, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1192, 548, 6, 'parent', 41, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1193, 548, 6, 'parent', 42, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1194, 548, 6, 'parent', 43, 'Father Umutesi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1195, 548, 6, 'parent', 44, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1196, 548, 6, 'parent', 45, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1197, 548, 6, 'parent', 46, 'Father Ndayisaba', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1198, 548, 6, 'parent', 47, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1199, 548, 6, 'parent', 48, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1200, 548, 6, 'parent', 49, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1201, 548, 6, 'parent', 50, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1202, 548, 6, 'parent', 51, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1203, 548, 6, 'parent', 52, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1204, 548, 6, 'parent', 53, 'Father Umutesi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1205, 548, 6, 'parent', 54, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1206, 548, 6, 'parent', 55, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1207, 548, 6, 'parent', 56, 'Father Ndayisaba', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1208, 548, 6, 'parent', 58, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1209, 548, 6, 'parent', 59, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1210, 548, 6, 'parent', 60, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1211, 548, 6, 'parent', 61, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1212, 548, 6, 'parent', 62, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1213, 548, 6, 'parent', 63, 'Father Umutesi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1214, 548, 6, 'parent', 64, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1215, 548, 6, 'parent', 65, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1216, 548, 6, 'parent', 66, 'Father Ndayisaba', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1217, 548, 6, 'parent', 67, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1218, 548, 6, 'parent', 68, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1219, 548, 6, 'parent', 69, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1220, 548, 6, 'parent', 70, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1221, 548, 6, 'parent', 71, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1222, 548, 6, 'parent', 72, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1223, 548, 6, 'parent', 73, 'Father Umutesi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1224, 548, 6, 'parent', 74, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1225, 548, 6, 'parent', 75, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1226, 548, 6, 'parent', 76, 'Father Ndayisaba', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1227, 548, 6, 'parent', 77, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1228, 548, 6, 'parent', 78, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1229, 548, 6, 'parent', 79, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1230, 548, 6, 'parent', 80, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1231, 548, 6, 'parent', 81, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1232, 548, 6, 'parent', 82, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1233, 548, 6, 'parent', 83, 'Father Umutesi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1234, 548, 6, 'parent', 84, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1235, 548, 6, 'parent', 85, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1236, 548, 6, 'parent', 86, 'Father Ndayisaba', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1237, 548, 6, 'parent', 87, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1238, 548, 6, 'parent', 88, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1239, 548, 6, 'parent', 89, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1240, 548, 6, 'parent', 90, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1241, 548, 6, 'parent', 91, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1242, 548, 6, 'parent', 92, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1243, 548, 6, 'parent', 93, 'Father Umutesi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1244, 548, 6, 'parent', 94, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1245, 548, 6, 'parent', 95, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1246, 548, 6, 'parent', 96, 'Father Ndayisaba', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1247, 548, 6, 'parent', 97, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1248, 548, 6, 'parent', 98, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1249, 548, 6, 'parent', 99, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1250, 548, 6, 'parent', 100, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1251, 548, 6, 'parent', 101, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1252, 548, 6, 'parent', 102, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1253, 548, 6, 'parent', 103, 'Father Umutesi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1254, 548, 6, 'parent', 104, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1255, 548, 6, 'parent', 105, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1256, 548, 6, 'parent', 106, 'Father Ndayisaba', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1257, 548, 6, 'parent', 108, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1258, 548, 6, 'parent', 109, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1259, 548, 6, 'parent', 110, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1260, 548, 6, 'parent', 111, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1261, 548, 6, 'parent', 112, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1262, 548, 6, 'parent', 113, 'Father Umutesi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1263, 548, 6, 'parent', 114, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1264, 548, 6, 'parent', 115, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1265, 548, 6, 'parent', 116, 'Father Ndayisaba', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1266, 548, 6, 'parent', 117, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1267, 548, 6, 'parent', 118, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1268, 548, 6, 'parent', 119, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1269, 548, 6, 'parent', 120, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1270, 548, 6, 'parent', 121, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1271, 548, 6, 'parent', 122, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1272, 548, 6, 'parent', 123, 'Father Umutesi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1273, 548, 6, 'parent', 124, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1274, 548, 6, 'parent', 125, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1275, 548, 6, 'parent', 126, 'Father Ndayisaba', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1276, 548, 6, 'parent', 127, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1277, 548, 6, 'parent', 128, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1278, 548, 6, 'parent', 129, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1279, 548, 6, 'parent', 130, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1280, 548, 6, 'parent', 131, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1281, 548, 6, 'parent', 132, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1282, 548, 6, 'parent', 133, 'Father Umutesi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1283, 548, 6, 'parent', 134, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1284, 548, 6, 'parent', 135, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1285, 548, 6, 'parent', 136, 'Father Ndayisaba', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1286, 548, 6, 'parent', 137, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1287, 548, 6, 'parent', 390, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1288, 548, 6, 'parent', 391, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1289, 548, 6, 'parent', 392, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1290, 548, 6, 'parent', 393, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1291, 548, 6, 'parent', 394, 'Father Rwigema', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1292, 548, 6, 'parent', 395, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1293, 548, 6, 'parent', 396, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1294, 548, 6, 'parent', 397, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1295, 548, 6, 'parent', 398, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1296, 548, 6, 'parent', 399, 'Father Kagabo', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1297, 548, 6, 'parent', 400, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1298, 548, 6, 'parent', 401, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1299, 548, 6, 'parent', 402, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1300, 548, 6, 'parent', 403, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1301, 548, 6, 'parent', 404, 'Father Rwigema', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1302, 548, 6, 'parent', 405, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1303, 548, 6, 'parent', 406, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1304, 548, 6, 'parent', 407, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1305, 548, 6, 'parent', 408, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1306, 548, 6, 'parent', 409, 'Father Kagabo', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1307, 548, 6, 'parent', 410, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1308, 548, 6, 'parent', 411, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1309, 548, 6, 'parent', 412, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1310, 548, 6, 'parent', 413, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1311, 548, 6, 'parent', 414, 'Father Rwigema', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1312, 548, 6, 'parent', 415, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1313, 548, 6, 'parent', 416, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1314, 548, 6, 'parent', 417, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1315, 548, 6, 'parent', 418, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1316, 548, 6, 'parent', 420, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1317, 548, 6, 'parent', 421, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1318, 548, 6, 'parent', 422, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1319, 548, 6, 'parent', 423, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1320, 548, 6, 'parent', 424, 'Father Rwigema', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1321, 548, 6, 'parent', 425, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1322, 548, 6, 'parent', 426, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1323, 548, 6, 'parent', 427, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1324, 548, 6, 'parent', 428, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1325, 548, 6, 'parent', 429, 'Father Kagabo', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1326, 548, 6, 'parent', 430, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1327, 548, 6, 'parent', 431, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1328, 548, 6, 'parent', 432, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1329, 548, 6, 'parent', 433, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1330, 548, 6, 'parent', 434, 'Father Rwigema', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1331, 548, 6, 'parent', 435, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1332, 548, 6, 'parent', 436, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1333, 548, 6, 'parent', 437, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1334, 548, 6, 'parent', 438, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1335, 548, 6, 'parent', 439, 'Father Kagabo', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1336, 548, 6, 'parent', 440, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1337, 548, 6, 'parent', 441, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1338, 548, 6, 'parent', 442, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1339, 548, 6, 'parent', 443, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1340, 548, 6, 'parent', 444, 'Father Rwigema', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1341, 548, 6, 'parent', 445, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1342, 548, 6, 'parent', 446, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1343, 548, 6, 'parent', 447, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1344, 548, 6, 'parent', 448, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1345, 548, 6, 'parent', 449, 'Father Kagabo', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1346, 548, 6, 'parent', 450, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1347, 548, 6, 'parent', 451, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1348, 548, 6, 'parent', 452, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1349, 548, 6, 'parent', 453, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02');
INSERT INTO `school_announcement_recipients` (`id`, `announcement_id`, `school_id`, `recipient_type`, `recipient_id`, `recipient_name`, `is_read`, `read_at`, `delivered_at`) VALUES
(1350, 548, 6, 'parent', 454, 'Father Rwigema', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1351, 548, 6, 'parent', 455, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1352, 548, 6, 'parent', 456, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1353, 548, 6, 'parent', 457, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1354, 548, 6, 'parent', 458, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1355, 548, 6, 'parent', 460, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1356, 548, 6, 'parent', 461, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1357, 548, 6, 'parent', 462, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1358, 548, 6, 'parent', 463, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1359, 548, 6, 'parent', 464, 'Father Rwigema', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1360, 548, 6, 'parent', 465, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1361, 548, 6, 'parent', 466, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1362, 548, 6, 'parent', 467, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1363, 548, 6, 'parent', 468, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1364, 548, 6, 'parent', 469, 'Father Kagabo', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1365, 548, 6, 'parent', 470, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1366, 548, 6, 'parent', 471, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1367, 548, 6, 'parent', 472, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1368, 548, 6, 'parent', 473, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1369, 548, 6, 'parent', 474, 'Father Rwigema', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1370, 548, 6, 'parent', 475, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1371, 548, 6, 'parent', 476, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1372, 548, 6, 'parent', 477, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1373, 548, 6, 'parent', 478, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1374, 548, 6, 'parent', 479, 'Father Kagabo', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1375, 548, 6, 'parent', 480, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1376, 548, 6, 'parent', 481, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1377, 548, 6, 'parent', 482, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1378, 548, 6, 'parent', 483, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1379, 548, 6, 'parent', 484, 'Father Rwigema', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1380, 548, 6, 'parent', 485, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1381, 548, 6, 'parent', 486, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1382, 548, 6, 'parent', 487, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1383, 548, 6, 'parent', 488, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1384, 548, 6, 'parent', 489, 'Father Kagabo', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1385, 548, 6, 'parent', 490, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1386, 548, 6, 'parent', 491, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1387, 548, 6, 'parent', 492, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1388, 548, 6, 'parent', 493, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1389, 548, 6, 'parent', 494, 'Father Rwigema', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1390, 548, 6, 'parent', 495, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1391, 548, 6, 'parent', 496, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1392, 548, 6, 'parent', 497, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1393, 548, 6, 'parent', 498, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1394, 548, 6, 'parent', 500, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1395, 548, 6, 'parent', 501, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1396, 548, 6, 'parent', 503, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1397, 548, 6, 'parent', 504, 'Father Rwigema', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1398, 548, 6, 'parent', 505, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1399, 548, 6, 'parent', 506, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1400, 548, 6, 'parent', 507, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1401, 548, 6, 'parent', 508, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1402, 548, 6, 'parent', 509, 'Father Kagabo', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1403, 548, 6, 'parent', 510, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1404, 548, 6, 'parent', 511, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1405, 548, 6, 'parent', 512, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1406, 548, 6, 'parent', 513, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1407, 548, 6, 'parent', 514, 'Father Rwigema', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1408, 548, 6, 'parent', 515, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1409, 548, 6, 'parent', 516, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1410, 548, 6, 'parent', 517, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1411, 548, 6, 'parent', 518, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1412, 548, 6, 'parent', 519, 'Father Kagabo', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1413, 548, 6, 'parent', 520, 'Father Habimana', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1414, 548, 6, 'parent', 521, 'Father Iradukunda', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1415, 548, 6, 'parent', 522, 'Father Manzi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1416, 548, 6, 'parent', 523, 'Father Umuhoza', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1417, 548, 6, 'parent', 524, 'Father Rwigema', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1418, 548, 6, 'parent', 525, 'Father Uwera', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1419, 548, 6, 'parent', 526, 'Father Nkusi', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1420, 548, 6, 'parent', 527, 'Father Uwase', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1421, 548, 6, 'parent', 528, 'Father Mutoni', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1422, 548, 6, 'parent', 529, 'Father Kagabo', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1423, 548, 6, 'parent', 530, 'David Nzasengamungu kabamba', 1, '2026-11-25 23:58:08', '2026-11-25 23:58:02'),
(1424, 549, 6, 'student', 8, 'Aline Mutoni Nursery1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1425, 549, 6, 'student', 18, 'Aline Mutoni Nursery2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1426, 549, 6, 'student', 28, 'Aline Mutoni Nursery3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1427, 549, 6, 'student', 38, 'Aline Mutoni Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1428, 549, 6, 'student', 98, 'Aline Mutoni Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1429, 549, 6, 'student', 48, 'Aline Mutoni Primary2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1430, 549, 6, 'student', 58, 'Aline Mutoni Primary3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1431, 549, 6, 'student', 68, 'Aline Mutoni Primary4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1432, 549, 6, 'student', 78, 'Aline Mutoni Primary5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1433, 549, 6, 'student', 88, 'Aline Mutoni Primary6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1434, 549, 6, 'student', 108, 'Aline Mutoni Senior1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1435, 549, 6, 'student', 118, 'Aline Mutoni Senior2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1436, 549, 6, 'student', 128, 'Aline Mutoni Senior3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1437, 549, 6, 'student', 438, 'Arthur Mutoni MCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1438, 549, 6, 'student', 488, 'Arthur Mutoni MCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1439, 549, 6, 'student', 408, 'Arthur Mutoni MCE-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1440, 549, 6, 'student', 458, 'Arthur Mutoni MCE-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1441, 549, 6, 'student', 508, 'Arthur Mutoni MCE-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1442, 549, 6, 'student', 428, 'Arthur Mutoni MEG-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1443, 549, 6, 'student', 478, 'Arthur Mutoni MEG-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1444, 549, 6, 'student', 528, 'Arthur Mutoni MEG-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1445, 549, 6, 'student', 398, 'Arthur Mutoni PCB-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1446, 549, 6, 'student', 448, 'Arthur Mutoni PCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1447, 549, 6, 'student', 498, 'Arthur Mutoni PCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1448, 549, 6, 'student', 418, 'Arthur Mutoni PCM-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1449, 549, 6, 'student', 468, 'Arthur Mutoni PCM-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1450, 549, 6, 'student', 518, 'Arthur Mutoni PCM-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1451, 549, 6, 'student', 439, 'Beatrice Kagabo MCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1452, 549, 6, 'student', 489, 'Beatrice Kagabo MCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1453, 549, 6, 'student', 409, 'Beatrice Kagabo MCE-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1454, 549, 6, 'student', 509, 'Beatrice Kagabo MCE-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1455, 549, 6, 'student', 429, 'Beatrice Kagabo MEG-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1456, 549, 6, 'student', 479, 'Beatrice Kagabo MEG-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1457, 549, 6, 'student', 529, 'Beatrice Kagabo MEG-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1458, 549, 6, 'student', 399, 'Beatrice Kagabo PCB-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1459, 549, 6, 'student', 449, 'Beatrice Kagabo PCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1460, 549, 6, 'student', 469, 'Beatrice Kagabo PCM-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1461, 549, 6, 'student', 519, 'Beatrice Kagabo PCM-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1462, 549, 6, 'student', 7, 'bienveni', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1463, 549, 6, 'student', 9, 'Bruno Nkusi Nursery1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1464, 549, 6, 'student', 19, 'Bruno Nkusi Nursery2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1465, 549, 6, 'student', 29, 'Bruno Nkusi Nursery3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1466, 549, 6, 'student', 39, 'Bruno Nkusi Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1467, 549, 6, 'student', 99, 'Bruno Nkusi Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1468, 549, 6, 'student', 49, 'Bruno Nkusi Primary2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1469, 549, 6, 'student', 59, 'Bruno Nkusi Primary3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1470, 549, 6, 'student', 69, 'Bruno Nkusi Primary4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1471, 549, 6, 'student', 79, 'Bruno Nkusi Primary5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1472, 549, 6, 'student', 89, 'Bruno Nkusi Primary6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1473, 549, 6, 'student', 109, 'Bruno Nkusi Senior1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1474, 549, 6, 'student', 119, 'Bruno Nkusi Senior2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1475, 549, 6, 'student', 129, 'Bruno Nkusi Senior3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1476, 549, 6, 'student', 10, 'Cynthia Uwera Nursery1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1477, 549, 6, 'student', 20, 'Cynthia Uwera Nursery2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1478, 549, 6, 'student', 30, 'Cynthia Uwera Nursery3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1479, 549, 6, 'student', 100, 'Cynthia Uwera Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1480, 549, 6, 'student', 40, 'Cynthia Uwera Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1481, 549, 6, 'student', 50, 'Cynthia Uwera Primary2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1482, 549, 6, 'student', 60, 'Cynthia Uwera Primary3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1483, 549, 6, 'student', 70, 'Cynthia Uwera Primary4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1484, 549, 6, 'student', 80, 'Cynthia Uwera Primary5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1485, 549, 6, 'student', 90, 'Cynthia Uwera Primary6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1486, 549, 6, 'student', 110, 'Cynthia Uwera Senior1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1487, 549, 6, 'student', 120, 'Cynthia Uwera Senior2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1488, 549, 6, 'student', 130, 'Cynthia Uwera Senior3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1489, 549, 6, 'student', 530, 'David test', 1, NULL, '2026-11-26 00:20:34'),
(1490, 549, 6, 'student', 11, 'Divine Iradukunda Nursery1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1491, 549, 6, 'student', 21, 'Divine Iradukunda Nursery2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1492, 549, 6, 'student', 31, 'Divine Iradukunda Nursery3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1493, 549, 6, 'student', 41, 'Divine Iradukunda Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1494, 549, 6, 'student', 101, 'Divine Iradukunda Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1495, 549, 6, 'student', 51, 'Divine Iradukunda Primary2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1496, 549, 6, 'student', 61, 'Divine Iradukunda Primary3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1497, 549, 6, 'student', 71, 'Divine Iradukunda Primary4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1498, 549, 6, 'student', 81, 'Divine Iradukunda Primary5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1499, 549, 6, 'student', 91, 'Divine Iradukunda Primary6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1500, 549, 6, 'student', 111, 'Divine Iradukunda Senior1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1501, 549, 6, 'student', 121, 'Divine Iradukunda Senior2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1502, 549, 6, 'student', 131, 'Divine Iradukunda Senior3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1503, 549, 6, 'student', 12, 'Eric Manzi Nursery1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1504, 549, 6, 'student', 22, 'Eric Manzi Nursery2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1505, 549, 6, 'student', 32, 'Eric Manzi Nursery3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1506, 549, 6, 'student', 102, 'Eric Manzi Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1507, 549, 6, 'student', 42, 'Eric Manzi Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1508, 549, 6, 'student', 52, 'Eric Manzi Primary2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1509, 549, 6, 'student', 62, 'Eric Manzi Primary3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1510, 549, 6, 'student', 72, 'Eric Manzi Primary4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1511, 549, 6, 'student', 82, 'Eric Manzi Primary5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1512, 549, 6, 'student', 92, 'Eric Manzi Primary6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1513, 549, 6, 'student', 112, 'Eric Manzi Senior1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1514, 549, 6, 'student', 122, 'Eric Manzi Senior2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1515, 549, 6, 'student', 132, 'Eric Manzi Senior3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1516, 549, 6, 'student', 13, 'Fiona Umutesi Nursery1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1517, 549, 6, 'student', 23, 'Fiona Umutesi Nursery2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1518, 549, 6, 'student', 33, 'Fiona Umutesi Nursery3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1519, 549, 6, 'student', 43, 'Fiona Umutesi Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1520, 549, 6, 'student', 103, 'Fiona Umutesi Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1521, 549, 6, 'student', 53, 'Fiona Umutesi Primary2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1522, 549, 6, 'student', 63, 'Fiona Umutesi Primary3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1523, 549, 6, 'student', 73, 'Fiona Umutesi Primary4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1524, 549, 6, 'student', 83, 'Fiona Umutesi Primary5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1525, 549, 6, 'student', 93, 'Fiona Umutesi Primary6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1526, 549, 6, 'student', 113, 'Fiona Umutesi Senior1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1527, 549, 6, 'student', 123, 'Fiona Umutesi Senior2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1528, 549, 6, 'student', 133, 'Fiona Umutesi Senior3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1529, 549, 6, 'student', 14, 'Gilbert Habimana Nursery1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1530, 549, 6, 'student', 24, 'Gilbert Habimana Nursery2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1531, 549, 6, 'student', 34, 'Gilbert Habimana Nursery3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1532, 549, 6, 'student', 104, 'Gilbert Habimana Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1533, 549, 6, 'student', 44, 'Gilbert Habimana Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1534, 549, 6, 'student', 54, 'Gilbert Habimana Primary2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1535, 549, 6, 'student', 64, 'Gilbert Habimana Primary3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1536, 549, 6, 'student', 74, 'Gilbert Habimana Primary4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1537, 549, 6, 'student', 84, 'Gilbert Habimana Primary5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1538, 549, 6, 'student', 94, 'Gilbert Habimana Primary6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1539, 549, 6, 'student', 114, 'Gilbert Habimana Senior1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1540, 549, 6, 'student', 124, 'Gilbert Habimana Senior2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1541, 549, 6, 'student', 134, 'Gilbert Habimana Senior3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1542, 549, 6, 'student', 15, 'Hellen Uwase Nursery1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1543, 549, 6, 'student', 25, 'Hellen Uwase Nursery2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1544, 549, 6, 'student', 35, 'Hellen Uwase Nursery3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1545, 549, 6, 'student', 105, 'Hellen Uwase Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1546, 549, 6, 'student', 45, 'Hellen Uwase Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1547, 549, 6, 'student', 55, 'Hellen Uwase Primary2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1548, 549, 6, 'student', 65, 'Hellen Uwase Primary3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1549, 549, 6, 'student', 75, 'Hellen Uwase Primary4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1550, 549, 6, 'student', 85, 'Hellen Uwase Primary5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1551, 549, 6, 'student', 95, 'Hellen Uwase Primary6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1552, 549, 6, 'student', 115, 'Hellen Uwase Senior1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1553, 549, 6, 'student', 125, 'Hellen Uwase Senior2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1554, 549, 6, 'student', 135, 'Hellen Uwase Senior3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1555, 549, 6, 'student', 16, 'Ivan Ndayisaba Nursery1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1556, 549, 6, 'student', 26, 'Ivan Ndayisaba Nursery2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1557, 549, 6, 'student', 36, 'Ivan Ndayisaba Nursery3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1558, 549, 6, 'student', 46, 'Ivan Ndayisaba Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1559, 549, 6, 'student', 106, 'Ivan Ndayisaba Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1560, 549, 6, 'student', 56, 'Ivan Ndayisaba Primary2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1561, 549, 6, 'student', 66, 'Ivan Ndayisaba Primary3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1562, 549, 6, 'student', 76, 'Ivan Ndayisaba Primary4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1563, 549, 6, 'student', 86, 'Ivan Ndayisaba Primary5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1564, 549, 6, 'student', 96, 'Ivan Ndayisaba Primary6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1565, 549, 6, 'student', 116, 'Ivan Ndayisaba Senior1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1566, 549, 6, 'student', 126, 'Ivan Ndayisaba Senior2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1567, 549, 6, 'student', 136, 'Ivan Ndayisaba Senior3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1568, 549, 6, 'student', 17, 'Joy Umuhoza Nursery1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1569, 549, 6, 'student', 27, 'Joy Umuhoza Nursery2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1570, 549, 6, 'student', 37, 'Joy Umuhoza Nursery3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1571, 549, 6, 'student', 47, 'Joy Umuhoza Primary1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1572, 549, 6, 'student', 67, 'Joy Umuhoza Primary3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1573, 549, 6, 'student', 77, 'Joy Umuhoza Primary4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1574, 549, 6, 'student', 87, 'Joy Umuhoza Primary5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1575, 549, 6, 'student', 97, 'Joy Umuhoza Primary6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1576, 549, 6, 'student', 117, 'Joy Umuhoza Senior1', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1577, 549, 6, 'student', 127, 'Joy Umuhoza Senior2', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1578, 549, 6, 'student', 137, 'Joy Umuhoza Senior3', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1579, 549, 6, 'student', 430, 'Patrick Habimana MCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1580, 549, 6, 'student', 480, 'Patrick Habimana MCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1581, 549, 6, 'student', 400, 'Patrick Habimana MCE-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1582, 549, 6, 'student', 450, 'Patrick Habimana MCE-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1583, 549, 6, 'student', 500, 'Patrick Habimana MCE-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1584, 549, 6, 'student', 420, 'Patrick Habimana MEG-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1585, 549, 6, 'student', 470, 'Patrick Habimana MEG-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1586, 549, 6, 'student', 520, 'Patrick Habimana MEG-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1587, 549, 6, 'student', 390, 'Patrick Habimana PCB-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1588, 549, 6, 'student', 440, 'Patrick Habimana PCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1589, 549, 6, 'student', 490, 'Patrick Habimana PCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1590, 549, 6, 'student', 410, 'Patrick Habimana PCM-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1591, 549, 6, 'student', 460, 'Patrick Habimana PCM-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1592, 549, 6, 'student', 510, 'Patrick Habimana PCM-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1593, 549, 6, 'student', 431, 'Sandrine Iradukunda MCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1594, 549, 6, 'student', 481, 'Sandrine Iradukunda MCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1595, 549, 6, 'student', 401, 'Sandrine Iradukunda MCE-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1596, 549, 6, 'student', 451, 'Sandrine Iradukunda MCE-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1597, 549, 6, 'student', 501, 'Sandrine Iradukunda MCE-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1598, 549, 6, 'student', 421, 'Sandrine Iradukunda MEG-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1599, 549, 6, 'student', 471, 'Sandrine Iradukunda MEG-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1600, 549, 6, 'student', 521, 'Sandrine Iradukunda MEG-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1601, 549, 6, 'student', 391, 'Sandrine Iradukunda PCB-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1602, 549, 6, 'student', 441, 'Sandrine Iradukunda PCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1603, 549, 6, 'student', 491, 'Sandrine Iradukunda PCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1604, 549, 6, 'student', 411, 'Sandrine Iradukunda PCM-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1605, 549, 6, 'student', 461, 'Sandrine Iradukunda PCM-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1606, 549, 6, 'student', 511, 'Sandrine Iradukunda PCM-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1607, 549, 6, 'student', 432, 'Thierry Manzi MCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1608, 549, 6, 'student', 482, 'Thierry Manzi MCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1609, 549, 6, 'student', 402, 'Thierry Manzi MCE-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1610, 549, 6, 'student', 452, 'Thierry Manzi MCE-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1611, 549, 6, 'student', 422, 'Thierry Manzi MEG-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1612, 549, 6, 'student', 472, 'Thierry Manzi MEG-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1613, 549, 6, 'student', 522, 'Thierry Manzi MEG-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1614, 549, 6, 'student', 392, 'Thierry Manzi PCB-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1615, 549, 6, 'student', 442, 'Thierry Manzi PCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1616, 549, 6, 'student', 492, 'Thierry Manzi PCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1617, 549, 6, 'student', 412, 'Thierry Manzi PCM-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1618, 549, 6, 'student', 462, 'Thierry Manzi PCM-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1619, 549, 6, 'student', 512, 'Thierry Manzi PCM-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1620, 549, 6, 'student', 433, 'Ursula Umuhoza MCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1621, 549, 6, 'student', 483, 'Ursula Umuhoza MCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1622, 549, 6, 'student', 403, 'Ursula Umuhoza MCE-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1623, 549, 6, 'student', 453, 'Ursula Umuhoza MCE-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1624, 549, 6, 'student', 503, 'Ursula Umuhoza MCE-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1625, 549, 6, 'student', 423, 'Ursula Umuhoza MEG-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1626, 549, 6, 'student', 473, 'Ursula Umuhoza MEG-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1627, 549, 6, 'student', 523, 'Ursula Umuhoza MEG-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1628, 549, 6, 'student', 393, 'Ursula Umuhoza PCB-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1629, 549, 6, 'student', 443, 'Ursula Umuhoza PCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1630, 549, 6, 'student', 493, 'Ursula Umuhoza PCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1631, 549, 6, 'student', 413, 'Ursula Umuhoza PCM-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1632, 549, 6, 'student', 463, 'Ursula Umuhoza PCM-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1633, 549, 6, 'student', 513, 'Ursula Umuhoza PCM-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1634, 549, 6, 'student', 434, 'Vincent Rwigema MCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1635, 549, 6, 'student', 484, 'Vincent Rwigema MCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1636, 549, 6, 'student', 404, 'Vincent Rwigema MCE-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1637, 549, 6, 'student', 454, 'Vincent Rwigema MCE-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1638, 549, 6, 'student', 504, 'Vincent Rwigema MCE-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1639, 549, 6, 'student', 424, 'Vincent Rwigema MEG-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1640, 549, 6, 'student', 474, 'Vincent Rwigema MEG-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1641, 549, 6, 'student', 524, 'Vincent Rwigema MEG-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1642, 549, 6, 'student', 394, 'Vincent Rwigema PCB-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1643, 549, 6, 'student', 444, 'Vincent Rwigema PCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1644, 549, 6, 'student', 494, 'Vincent Rwigema PCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1645, 549, 6, 'student', 414, 'Vincent Rwigema PCM-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1646, 549, 6, 'student', 464, 'Vincent Rwigema PCM-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1647, 549, 6, 'student', 514, 'Vincent Rwigema PCM-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1648, 549, 6, 'student', 435, 'Winnie Uwera MCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1649, 549, 6, 'student', 485, 'Winnie Uwera MCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1650, 549, 6, 'student', 405, 'Winnie Uwera MCE-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1651, 549, 6, 'student', 455, 'Winnie Uwera MCE-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1652, 549, 6, 'student', 505, 'Winnie Uwera MCE-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1653, 549, 6, 'student', 425, 'Winnie Uwera MEG-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1654, 549, 6, 'student', 475, 'Winnie Uwera MEG-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1655, 549, 6, 'student', 525, 'Winnie Uwera MEG-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1656, 549, 6, 'student', 395, 'Winnie Uwera PCB-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1657, 549, 6, 'student', 445, 'Winnie Uwera PCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1658, 549, 6, 'student', 495, 'Winnie Uwera PCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1659, 549, 6, 'student', 415, 'Winnie Uwera PCM-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1660, 549, 6, 'student', 465, 'Winnie Uwera PCM-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1661, 549, 6, 'student', 515, 'Winnie Uwera PCM-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1662, 549, 6, 'student', 436, 'Yves Nkusi MCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1663, 549, 6, 'student', 486, 'Yves Nkusi MCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1664, 549, 6, 'student', 406, 'Yves Nkusi MCE-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1665, 549, 6, 'student', 456, 'Yves Nkusi MCE-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1666, 549, 6, 'student', 506, 'Yves Nkusi MCE-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1667, 549, 6, 'student', 426, 'Yves Nkusi MEG-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1668, 549, 6, 'student', 476, 'Yves Nkusi MEG-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1669, 549, 6, 'student', 526, 'Yves Nkusi MEG-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1670, 549, 6, 'student', 396, 'Yves Nkusi PCB-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1671, 549, 6, 'student', 446, 'Yves Nkusi PCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1672, 549, 6, 'student', 496, 'Yves Nkusi PCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1673, 549, 6, 'student', 416, 'Yves Nkusi PCM-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1674, 549, 6, 'student', 466, 'Yves Nkusi PCM-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1675, 549, 6, 'student', 516, 'Yves Nkusi PCM-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1676, 549, 6, 'student', 437, 'Zelda Uwase MCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1677, 549, 6, 'student', 487, 'Zelda Uwase MCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1678, 549, 6, 'student', 407, 'Zelda Uwase MCE-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1679, 549, 6, 'student', 457, 'Zelda Uwase MCE-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1680, 549, 6, 'student', 507, 'Zelda Uwase MCE-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1681, 549, 6, 'student', 427, 'Zelda Uwase MEG-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1682, 549, 6, 'student', 477, 'Zelda Uwase MEG-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1683, 549, 6, 'student', 527, 'Zelda Uwase MEG-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1684, 549, 6, 'student', 397, 'Zelda Uwase PCB-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1685, 549, 6, 'student', 447, 'Zelda Uwase PCB-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1686, 549, 6, 'student', 497, 'Zelda Uwase PCB-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1687, 549, 6, 'student', 417, 'Zelda Uwase PCM-Senior4', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1688, 549, 6, 'student', 467, 'Zelda Uwase PCM-Senior5', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1689, 549, 6, 'student', 517, 'Zelda Uwase PCM-Senior6', 1, '2026-11-29 03:02:32', '2026-11-26 00:20:34'),
(1690, 550, 6, 'student', 8, 'Aline Mutoni Nursery1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1691, 550, 6, 'student', 18, 'Aline Mutoni Nursery2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1692, 550, 6, 'student', 28, 'Aline Mutoni Nursery3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1693, 550, 6, 'student', 38, 'Aline Mutoni Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1694, 550, 6, 'student', 98, 'Aline Mutoni Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1695, 550, 6, 'student', 48, 'Aline Mutoni Primary2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1696, 550, 6, 'student', 58, 'Aline Mutoni Primary3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1697, 550, 6, 'student', 68, 'Aline Mutoni Primary4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1698, 550, 6, 'student', 78, 'Aline Mutoni Primary5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1699, 550, 6, 'student', 88, 'Aline Mutoni Primary6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1700, 550, 6, 'student', 108, 'Aline Mutoni Senior1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1701, 550, 6, 'student', 118, 'Aline Mutoni Senior2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1702, 550, 6, 'student', 128, 'Aline Mutoni Senior3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1703, 550, 6, 'student', 438, 'Arthur Mutoni MCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1704, 550, 6, 'student', 488, 'Arthur Mutoni MCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1705, 550, 6, 'student', 408, 'Arthur Mutoni MCE-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1706, 550, 6, 'student', 458, 'Arthur Mutoni MCE-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1707, 550, 6, 'student', 508, 'Arthur Mutoni MCE-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1708, 550, 6, 'student', 428, 'Arthur Mutoni MEG-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1709, 550, 6, 'student', 478, 'Arthur Mutoni MEG-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1710, 550, 6, 'student', 528, 'Arthur Mutoni MEG-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1711, 550, 6, 'student', 398, 'Arthur Mutoni PCB-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1712, 550, 6, 'student', 448, 'Arthur Mutoni PCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1713, 550, 6, 'student', 498, 'Arthur Mutoni PCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1714, 550, 6, 'student', 418, 'Arthur Mutoni PCM-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1715, 550, 6, 'student', 468, 'Arthur Mutoni PCM-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1716, 550, 6, 'student', 518, 'Arthur Mutoni PCM-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1717, 550, 6, 'student', 439, 'Beatrice Kagabo MCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1718, 550, 6, 'student', 489, 'Beatrice Kagabo MCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1719, 550, 6, 'student', 409, 'Beatrice Kagabo MCE-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1720, 550, 6, 'student', 509, 'Beatrice Kagabo MCE-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1721, 550, 6, 'student', 429, 'Beatrice Kagabo MEG-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1722, 550, 6, 'student', 479, 'Beatrice Kagabo MEG-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1723, 550, 6, 'student', 529, 'Beatrice Kagabo MEG-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1724, 550, 6, 'student', 399, 'Beatrice Kagabo PCB-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1725, 550, 6, 'student', 449, 'Beatrice Kagabo PCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1726, 550, 6, 'student', 469, 'Beatrice Kagabo PCM-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1727, 550, 6, 'student', 519, 'Beatrice Kagabo PCM-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1728, 550, 6, 'student', 7, 'bienveni', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1729, 550, 6, 'student', 9, 'Bruno Nkusi Nursery1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1730, 550, 6, 'student', 19, 'Bruno Nkusi Nursery2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1731, 550, 6, 'student', 29, 'Bruno Nkusi Nursery3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1732, 550, 6, 'student', 39, 'Bruno Nkusi Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1733, 550, 6, 'student', 99, 'Bruno Nkusi Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1734, 550, 6, 'student', 49, 'Bruno Nkusi Primary2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1735, 550, 6, 'student', 59, 'Bruno Nkusi Primary3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1736, 550, 6, 'student', 69, 'Bruno Nkusi Primary4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1737, 550, 6, 'student', 79, 'Bruno Nkusi Primary5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1738, 550, 6, 'student', 89, 'Bruno Nkusi Primary6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1739, 550, 6, 'student', 109, 'Bruno Nkusi Senior1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1740, 550, 6, 'student', 119, 'Bruno Nkusi Senior2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1741, 550, 6, 'student', 129, 'Bruno Nkusi Senior3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1742, 550, 6, 'student', 10, 'Cynthia Uwera Nursery1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1743, 550, 6, 'student', 20, 'Cynthia Uwera Nursery2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1744, 550, 6, 'student', 30, 'Cynthia Uwera Nursery3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1745, 550, 6, 'student', 100, 'Cynthia Uwera Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1746, 550, 6, 'student', 40, 'Cynthia Uwera Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1747, 550, 6, 'student', 50, 'Cynthia Uwera Primary2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1748, 550, 6, 'student', 60, 'Cynthia Uwera Primary3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1749, 550, 6, 'student', 70, 'Cynthia Uwera Primary4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1750, 550, 6, 'student', 80, 'Cynthia Uwera Primary5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1751, 550, 6, 'student', 90, 'Cynthia Uwera Primary6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1752, 550, 6, 'student', 110, 'Cynthia Uwera Senior1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1753, 550, 6, 'student', 120, 'Cynthia Uwera Senior2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1754, 550, 6, 'student', 130, 'Cynthia Uwera Senior3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1755, 550, 6, 'student', 530, 'David test', 1, NULL, '2026-11-26 00:22:25'),
(1756, 550, 6, 'student', 11, 'Divine Iradukunda Nursery1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1757, 550, 6, 'student', 21, 'Divine Iradukunda Nursery2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1758, 550, 6, 'student', 31, 'Divine Iradukunda Nursery3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1759, 550, 6, 'student', 41, 'Divine Iradukunda Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1760, 550, 6, 'student', 101, 'Divine Iradukunda Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1761, 550, 6, 'student', 51, 'Divine Iradukunda Primary2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1762, 550, 6, 'student', 61, 'Divine Iradukunda Primary3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1763, 550, 6, 'student', 71, 'Divine Iradukunda Primary4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1764, 550, 6, 'student', 81, 'Divine Iradukunda Primary5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1765, 550, 6, 'student', 91, 'Divine Iradukunda Primary6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1766, 550, 6, 'student', 111, 'Divine Iradukunda Senior1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1767, 550, 6, 'student', 121, 'Divine Iradukunda Senior2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1768, 550, 6, 'student', 131, 'Divine Iradukunda Senior3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1769, 550, 6, 'student', 12, 'Eric Manzi Nursery1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1770, 550, 6, 'student', 22, 'Eric Manzi Nursery2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1771, 550, 6, 'student', 32, 'Eric Manzi Nursery3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1772, 550, 6, 'student', 102, 'Eric Manzi Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1773, 550, 6, 'student', 42, 'Eric Manzi Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1774, 550, 6, 'student', 52, 'Eric Manzi Primary2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1775, 550, 6, 'student', 62, 'Eric Manzi Primary3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1776, 550, 6, 'student', 72, 'Eric Manzi Primary4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1777, 550, 6, 'student', 82, 'Eric Manzi Primary5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1778, 550, 6, 'student', 92, 'Eric Manzi Primary6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1779, 550, 6, 'student', 112, 'Eric Manzi Senior1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1780, 550, 6, 'student', 122, 'Eric Manzi Senior2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1781, 550, 6, 'student', 132, 'Eric Manzi Senior3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1782, 550, 6, 'student', 13, 'Fiona Umutesi Nursery1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1783, 550, 6, 'student', 23, 'Fiona Umutesi Nursery2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1784, 550, 6, 'student', 33, 'Fiona Umutesi Nursery3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1785, 550, 6, 'student', 43, 'Fiona Umutesi Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1786, 550, 6, 'student', 103, 'Fiona Umutesi Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1787, 550, 6, 'student', 53, 'Fiona Umutesi Primary2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1788, 550, 6, 'student', 63, 'Fiona Umutesi Primary3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1789, 550, 6, 'student', 73, 'Fiona Umutesi Primary4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1790, 550, 6, 'student', 83, 'Fiona Umutesi Primary5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1791, 550, 6, 'student', 93, 'Fiona Umutesi Primary6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1792, 550, 6, 'student', 113, 'Fiona Umutesi Senior1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:25'),
(1793, 550, 6, 'student', 123, 'Fiona Umutesi Senior2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1794, 550, 6, 'student', 133, 'Fiona Umutesi Senior3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1795, 550, 6, 'student', 14, 'Gilbert Habimana Nursery1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1796, 550, 6, 'student', 24, 'Gilbert Habimana Nursery2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1797, 550, 6, 'student', 34, 'Gilbert Habimana Nursery3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1798, 550, 6, 'student', 104, 'Gilbert Habimana Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1799, 550, 6, 'student', 44, 'Gilbert Habimana Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1800, 550, 6, 'student', 54, 'Gilbert Habimana Primary2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1801, 550, 6, 'student', 64, 'Gilbert Habimana Primary3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1802, 550, 6, 'student', 74, 'Gilbert Habimana Primary4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1803, 550, 6, 'student', 84, 'Gilbert Habimana Primary5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1804, 550, 6, 'student', 94, 'Gilbert Habimana Primary6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1805, 550, 6, 'student', 114, 'Gilbert Habimana Senior1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1806, 550, 6, 'student', 124, 'Gilbert Habimana Senior2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1807, 550, 6, 'student', 134, 'Gilbert Habimana Senior3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1808, 550, 6, 'student', 15, 'Hellen Uwase Nursery1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1809, 550, 6, 'student', 25, 'Hellen Uwase Nursery2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1810, 550, 6, 'student', 35, 'Hellen Uwase Nursery3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1811, 550, 6, 'student', 105, 'Hellen Uwase Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1812, 550, 6, 'student', 45, 'Hellen Uwase Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1813, 550, 6, 'student', 55, 'Hellen Uwase Primary2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1814, 550, 6, 'student', 65, 'Hellen Uwase Primary3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1815, 550, 6, 'student', 75, 'Hellen Uwase Primary4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1816, 550, 6, 'student', 85, 'Hellen Uwase Primary5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1817, 550, 6, 'student', 95, 'Hellen Uwase Primary6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1818, 550, 6, 'student', 115, 'Hellen Uwase Senior1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1819, 550, 6, 'student', 125, 'Hellen Uwase Senior2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1820, 550, 6, 'student', 135, 'Hellen Uwase Senior3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1821, 550, 6, 'student', 16, 'Ivan Ndayisaba Nursery1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1822, 550, 6, 'student', 26, 'Ivan Ndayisaba Nursery2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1823, 550, 6, 'student', 36, 'Ivan Ndayisaba Nursery3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1824, 550, 6, 'student', 46, 'Ivan Ndayisaba Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1825, 550, 6, 'student', 106, 'Ivan Ndayisaba Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1826, 550, 6, 'student', 56, 'Ivan Ndayisaba Primary2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1827, 550, 6, 'student', 66, 'Ivan Ndayisaba Primary3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26');
INSERT INTO `school_announcement_recipients` (`id`, `announcement_id`, `school_id`, `recipient_type`, `recipient_id`, `recipient_name`, `is_read`, `read_at`, `delivered_at`) VALUES
(1828, 550, 6, 'student', 76, 'Ivan Ndayisaba Primary4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1829, 550, 6, 'student', 86, 'Ivan Ndayisaba Primary5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1830, 550, 6, 'student', 96, 'Ivan Ndayisaba Primary6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1831, 550, 6, 'student', 116, 'Ivan Ndayisaba Senior1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1832, 550, 6, 'student', 126, 'Ivan Ndayisaba Senior2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1833, 550, 6, 'student', 136, 'Ivan Ndayisaba Senior3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1834, 550, 6, 'student', 17, 'Joy Umuhoza Nursery1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1835, 550, 6, 'student', 27, 'Joy Umuhoza Nursery2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1836, 550, 6, 'student', 37, 'Joy Umuhoza Nursery3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1837, 550, 6, 'student', 47, 'Joy Umuhoza Primary1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1838, 550, 6, 'student', 67, 'Joy Umuhoza Primary3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1839, 550, 6, 'student', 77, 'Joy Umuhoza Primary4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1840, 550, 6, 'student', 87, 'Joy Umuhoza Primary5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1841, 550, 6, 'student', 97, 'Joy Umuhoza Primary6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1842, 550, 6, 'student', 117, 'Joy Umuhoza Senior1', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1843, 550, 6, 'student', 127, 'Joy Umuhoza Senior2', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1844, 550, 6, 'student', 137, 'Joy Umuhoza Senior3', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1845, 550, 6, 'student', 430, 'Patrick Habimana MCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1846, 550, 6, 'student', 480, 'Patrick Habimana MCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1847, 550, 6, 'student', 400, 'Patrick Habimana MCE-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1848, 550, 6, 'student', 450, 'Patrick Habimana MCE-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1849, 550, 6, 'student', 500, 'Patrick Habimana MCE-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1850, 550, 6, 'student', 420, 'Patrick Habimana MEG-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1851, 550, 6, 'student', 470, 'Patrick Habimana MEG-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1852, 550, 6, 'student', 520, 'Patrick Habimana MEG-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1853, 550, 6, 'student', 390, 'Patrick Habimana PCB-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1854, 550, 6, 'student', 440, 'Patrick Habimana PCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1855, 550, 6, 'student', 490, 'Patrick Habimana PCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1856, 550, 6, 'student', 410, 'Patrick Habimana PCM-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1857, 550, 6, 'student', 460, 'Patrick Habimana PCM-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1858, 550, 6, 'student', 510, 'Patrick Habimana PCM-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1859, 550, 6, 'student', 431, 'Sandrine Iradukunda MCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1860, 550, 6, 'student', 481, 'Sandrine Iradukunda MCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1861, 550, 6, 'student', 401, 'Sandrine Iradukunda MCE-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1862, 550, 6, 'student', 451, 'Sandrine Iradukunda MCE-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1863, 550, 6, 'student', 501, 'Sandrine Iradukunda MCE-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1864, 550, 6, 'student', 421, 'Sandrine Iradukunda MEG-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1865, 550, 6, 'student', 471, 'Sandrine Iradukunda MEG-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1866, 550, 6, 'student', 521, 'Sandrine Iradukunda MEG-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1867, 550, 6, 'student', 391, 'Sandrine Iradukunda PCB-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1868, 550, 6, 'student', 441, 'Sandrine Iradukunda PCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1869, 550, 6, 'student', 491, 'Sandrine Iradukunda PCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1870, 550, 6, 'student', 411, 'Sandrine Iradukunda PCM-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1871, 550, 6, 'student', 461, 'Sandrine Iradukunda PCM-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1872, 550, 6, 'student', 511, 'Sandrine Iradukunda PCM-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1873, 550, 6, 'student', 432, 'Thierry Manzi MCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1874, 550, 6, 'student', 482, 'Thierry Manzi MCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1875, 550, 6, 'student', 402, 'Thierry Manzi MCE-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1876, 550, 6, 'student', 452, 'Thierry Manzi MCE-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1877, 550, 6, 'student', 422, 'Thierry Manzi MEG-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1878, 550, 6, 'student', 472, 'Thierry Manzi MEG-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1879, 550, 6, 'student', 522, 'Thierry Manzi MEG-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1880, 550, 6, 'student', 392, 'Thierry Manzi PCB-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1881, 550, 6, 'student', 442, 'Thierry Manzi PCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1882, 550, 6, 'student', 492, 'Thierry Manzi PCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1883, 550, 6, 'student', 412, 'Thierry Manzi PCM-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1884, 550, 6, 'student', 462, 'Thierry Manzi PCM-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1885, 550, 6, 'student', 512, 'Thierry Manzi PCM-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1886, 550, 6, 'student', 433, 'Ursula Umuhoza MCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1887, 550, 6, 'student', 483, 'Ursula Umuhoza MCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1888, 550, 6, 'student', 403, 'Ursula Umuhoza MCE-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1889, 550, 6, 'student', 453, 'Ursula Umuhoza MCE-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1890, 550, 6, 'student', 503, 'Ursula Umuhoza MCE-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1891, 550, 6, 'student', 423, 'Ursula Umuhoza MEG-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1892, 550, 6, 'student', 473, 'Ursula Umuhoza MEG-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1893, 550, 6, 'student', 523, 'Ursula Umuhoza MEG-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1894, 550, 6, 'student', 393, 'Ursula Umuhoza PCB-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1895, 550, 6, 'student', 443, 'Ursula Umuhoza PCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1896, 550, 6, 'student', 493, 'Ursula Umuhoza PCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1897, 550, 6, 'student', 413, 'Ursula Umuhoza PCM-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1898, 550, 6, 'student', 463, 'Ursula Umuhoza PCM-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1899, 550, 6, 'student', 513, 'Ursula Umuhoza PCM-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1900, 550, 6, 'student', 434, 'Vincent Rwigema MCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1901, 550, 6, 'student', 484, 'Vincent Rwigema MCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1902, 550, 6, 'student', 404, 'Vincent Rwigema MCE-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1903, 550, 6, 'student', 454, 'Vincent Rwigema MCE-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1904, 550, 6, 'student', 504, 'Vincent Rwigema MCE-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1905, 550, 6, 'student', 424, 'Vincent Rwigema MEG-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1906, 550, 6, 'student', 474, 'Vincent Rwigema MEG-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1907, 550, 6, 'student', 524, 'Vincent Rwigema MEG-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1908, 550, 6, 'student', 394, 'Vincent Rwigema PCB-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1909, 550, 6, 'student', 444, 'Vincent Rwigema PCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1910, 550, 6, 'student', 494, 'Vincent Rwigema PCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1911, 550, 6, 'student', 414, 'Vincent Rwigema PCM-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1912, 550, 6, 'student', 464, 'Vincent Rwigema PCM-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1913, 550, 6, 'student', 514, 'Vincent Rwigema PCM-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1914, 550, 6, 'student', 435, 'Winnie Uwera MCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1915, 550, 6, 'student', 485, 'Winnie Uwera MCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1916, 550, 6, 'student', 405, 'Winnie Uwera MCE-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1917, 550, 6, 'student', 455, 'Winnie Uwera MCE-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1918, 550, 6, 'student', 505, 'Winnie Uwera MCE-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1919, 550, 6, 'student', 425, 'Winnie Uwera MEG-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1920, 550, 6, 'student', 475, 'Winnie Uwera MEG-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1921, 550, 6, 'student', 525, 'Winnie Uwera MEG-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1922, 550, 6, 'student', 395, 'Winnie Uwera PCB-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1923, 550, 6, 'student', 445, 'Winnie Uwera PCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1924, 550, 6, 'student', 495, 'Winnie Uwera PCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1925, 550, 6, 'student', 415, 'Winnie Uwera PCM-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1926, 550, 6, 'student', 465, 'Winnie Uwera PCM-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1927, 550, 6, 'student', 515, 'Winnie Uwera PCM-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1928, 550, 6, 'student', 436, 'Yves Nkusi MCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1929, 550, 6, 'student', 486, 'Yves Nkusi MCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1930, 550, 6, 'student', 406, 'Yves Nkusi MCE-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1931, 550, 6, 'student', 456, 'Yves Nkusi MCE-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1932, 550, 6, 'student', 506, 'Yves Nkusi MCE-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1933, 550, 6, 'student', 426, 'Yves Nkusi MEG-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1934, 550, 6, 'student', 476, 'Yves Nkusi MEG-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1935, 550, 6, 'student', 526, 'Yves Nkusi MEG-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1936, 550, 6, 'student', 396, 'Yves Nkusi PCB-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1937, 550, 6, 'student', 446, 'Yves Nkusi PCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1938, 550, 6, 'student', 496, 'Yves Nkusi PCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1939, 550, 6, 'student', 416, 'Yves Nkusi PCM-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1940, 550, 6, 'student', 466, 'Yves Nkusi PCM-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1941, 550, 6, 'student', 516, 'Yves Nkusi PCM-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1942, 550, 6, 'student', 437, 'Zelda Uwase MCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1943, 550, 6, 'student', 487, 'Zelda Uwase MCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1944, 550, 6, 'student', 407, 'Zelda Uwase MCE-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1945, 550, 6, 'student', 457, 'Zelda Uwase MCE-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1946, 550, 6, 'student', 507, 'Zelda Uwase MCE-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1947, 550, 6, 'student', 427, 'Zelda Uwase MEG-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1948, 550, 6, 'student', 477, 'Zelda Uwase MEG-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1949, 550, 6, 'student', 527, 'Zelda Uwase MEG-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1950, 550, 6, 'student', 397, 'Zelda Uwase PCB-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1951, 550, 6, 'student', 447, 'Zelda Uwase PCB-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1952, 550, 6, 'student', 497, 'Zelda Uwase PCB-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1953, 550, 6, 'student', 417, 'Zelda Uwase PCM-Senior4', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1954, 550, 6, 'student', 467, 'Zelda Uwase PCM-Senior5', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1955, 550, 6, 'student', 517, 'Zelda Uwase PCM-Senior6', 1, '2026-11-29 03:02:33', '2026-11-26 00:22:26'),
(1956, 551, 6, 'teacher', 6, 'Nzasengamungu David', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1957, 551, 6, 'teacher', 8, 'Teacher Ethane', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1958, 551, 6, 'teacher', 9, 'Teacher Cedric', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1959, 551, 6, 'teacher', 10, 'Albertine', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1960, 551, 6, 'teacher', 11, 'David Nzasengamungu', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1961, 551, 6, 'teacher', 12, 'Mukamana Josiane', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1962, 551, 6, 'teacher', 13, 'Uwase Alice', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1963, 551, 6, 'teacher', 14, 'Mukandayisenga Rose', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1964, 551, 6, 'teacher', 15, 'Nyirahabimana Solange', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1965, 551, 6, 'teacher', 16, 'Uwimana Grace', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1966, 551, 6, 'teacher', 17, 'Mukamana Josiane P', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1967, 551, 6, 'teacher', 18, 'Habimana Emmanuel', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1968, 551, 6, 'teacher', 19, 'Mugisha Patrick', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1969, 551, 6, 'teacher', 20, 'Uwera Beatha', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1970, 551, 6, 'teacher', 21, 'Ndayisaba Jean', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1971, 551, 6, 'teacher', 22, 'Uwimana Clarisse', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1972, 551, 6, 'teacher', 23, 'Rwigema Innocent', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1973, 551, 6, 'teacher', 24, 'Habimana Emmanuel O', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1974, 551, 6, 'teacher', 25, 'Habimana Emmanuel 2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1975, 551, 6, 'teacher', 26, 'Nshimiyimana Eric', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1976, 551, 6, 'teacher', 27, 'Ingabire Diane', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1977, 551, 6, 'teacher', 28, 'Bizimana Eric', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1978, 551, 6, 'teacher', 29, 'Kamikazi Sandrine', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1979, 551, 6, 'teacher', 30, 'Munyaneza Joseph', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1980, 551, 6, 'teacher', 31, 'Mutesi Chantal', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1981, 551, 6, 'teacher', 32, 'Nkurunziza Eric', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1982, 551, 6, 'teacher', 33, 'Uwamahoro Alice', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1983, 551, 6, 'teacher', 34, 'Ntwari Kevin', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1984, 551, 6, 'teacher', 35, 'Nkusi Bernard', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1985, 551, 6, 'teacher', 36, 'Umuhoza Diane', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1986, 551, 6, 'teacher', 37, 'Mutoni Solange', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1987, 551, 6, 'teacher', 38, 'Habimana Fabrice', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1988, 551, 6, 'teacher', 39, 'Mukamana Vestine', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1989, 551, 6, 'teacher', 40, 'Rwigema Patrick', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1990, 551, 6, 'teacher', 41, 'Kamana Odette', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1991, 551, 6, 'student', 5, 'Nzasengamungu David', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1992, 551, 6, 'student', 7, 'bienveni', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1993, 551, 6, 'student', 8, 'Aline Mutoni Nursery1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1994, 551, 6, 'student', 9, 'Bruno Nkusi Nursery1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1995, 551, 6, 'student', 10, 'Cynthia Uwera Nursery1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1996, 551, 6, 'student', 11, 'Divine Iradukunda Nursery1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1997, 551, 6, 'student', 12, 'Eric Manzi Nursery1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1998, 551, 6, 'student', 13, 'Fiona Umutesi Nursery1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(1999, 551, 6, 'student', 14, 'Gilbert Habimana Nursery1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2000, 551, 6, 'student', 15, 'Hellen Uwase Nursery1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2001, 551, 6, 'student', 16, 'Ivan Ndayisaba Nursery1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2002, 551, 6, 'student', 17, 'Joy Umuhoza Nursery1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2003, 551, 6, 'student', 18, 'Aline Mutoni Nursery2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2004, 551, 6, 'student', 19, 'Bruno Nkusi Nursery2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2005, 551, 6, 'student', 20, 'Cynthia Uwera Nursery2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2006, 551, 6, 'student', 21, 'Divine Iradukunda Nursery2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2007, 551, 6, 'student', 22, 'Eric Manzi Nursery2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2008, 551, 6, 'student', 23, 'Fiona Umutesi Nursery2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2009, 551, 6, 'student', 24, 'Gilbert Habimana Nursery2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2010, 551, 6, 'student', 25, 'Hellen Uwase Nursery2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2011, 551, 6, 'student', 26, 'Ivan Ndayisaba Nursery2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2012, 551, 6, 'student', 27, 'Joy Umuhoza Nursery2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2013, 551, 6, 'student', 28, 'Aline Mutoni Nursery3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2014, 551, 6, 'student', 29, 'Bruno Nkusi Nursery3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2015, 551, 6, 'student', 30, 'Cynthia Uwera Nursery3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2016, 551, 6, 'student', 31, 'Divine Iradukunda Nursery3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2017, 551, 6, 'student', 32, 'Eric Manzi Nursery3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2018, 551, 6, 'student', 33, 'Fiona Umutesi Nursery3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2019, 551, 6, 'student', 34, 'Gilbert Habimana Nursery3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2020, 551, 6, 'student', 35, 'Hellen Uwase Nursery3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2021, 551, 6, 'student', 36, 'Ivan Ndayisaba Nursery3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2022, 551, 6, 'student', 37, 'Joy Umuhoza Nursery3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2023, 551, 6, 'student', 38, 'Aline Mutoni Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2024, 551, 6, 'student', 39, 'Bruno Nkusi Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2025, 551, 6, 'student', 40, 'Cynthia Uwera Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2026, 551, 6, 'student', 41, 'Divine Iradukunda Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2027, 551, 6, 'student', 42, 'Eric Manzi Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2028, 551, 6, 'student', 43, 'Fiona Umutesi Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2029, 551, 6, 'student', 44, 'Gilbert Habimana Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2030, 551, 6, 'student', 45, 'Hellen Uwase Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2031, 551, 6, 'student', 46, 'Ivan Ndayisaba Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2032, 551, 6, 'student', 47, 'Joy Umuhoza Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2033, 551, 6, 'student', 48, 'Aline Mutoni Primary2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2034, 551, 6, 'student', 49, 'Bruno Nkusi Primary2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2035, 551, 6, 'student', 50, 'Cynthia Uwera Primary2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2036, 551, 6, 'student', 51, 'Divine Iradukunda Primary2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2037, 551, 6, 'student', 52, 'Eric Manzi Primary2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2038, 551, 6, 'student', 53, 'Fiona Umutesi Primary2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2039, 551, 6, 'student', 54, 'Gilbert Habimana Primary2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2040, 551, 6, 'student', 55, 'Hellen Uwase Primary2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2041, 551, 6, 'student', 56, 'Ivan Ndayisaba Primary2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2042, 551, 6, 'student', 57, 'Joy Umuhoza Primary2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2043, 551, 6, 'student', 58, 'Aline Mutoni Primary3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2044, 551, 6, 'student', 59, 'Bruno Nkusi Primary3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2045, 551, 6, 'student', 60, 'Cynthia Uwera Primary3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2046, 551, 6, 'student', 61, 'Divine Iradukunda Primary3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2047, 551, 6, 'student', 62, 'Eric Manzi Primary3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2048, 551, 6, 'student', 63, 'Fiona Umutesi Primary3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2049, 551, 6, 'student', 64, 'Gilbert Habimana Primary3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2050, 551, 6, 'student', 65, 'Hellen Uwase Primary3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2051, 551, 6, 'student', 66, 'Ivan Ndayisaba Primary3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2052, 551, 6, 'student', 67, 'Joy Umuhoza Primary3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2053, 551, 6, 'student', 68, 'Aline Mutoni Primary4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2054, 551, 6, 'student', 69, 'Bruno Nkusi Primary4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2055, 551, 6, 'student', 70, 'Cynthia Uwera Primary4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2056, 551, 6, 'student', 71, 'Divine Iradukunda Primary4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2057, 551, 6, 'student', 72, 'Eric Manzi Primary4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2058, 551, 6, 'student', 73, 'Fiona Umutesi Primary4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2059, 551, 6, 'student', 74, 'Gilbert Habimana Primary4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2060, 551, 6, 'student', 75, 'Hellen Uwase Primary4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2061, 551, 6, 'student', 76, 'Ivan Ndayisaba Primary4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2062, 551, 6, 'student', 77, 'Joy Umuhoza Primary4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2063, 551, 6, 'student', 78, 'Aline Mutoni Primary5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2064, 551, 6, 'student', 79, 'Bruno Nkusi Primary5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2065, 551, 6, 'student', 80, 'Cynthia Uwera Primary5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2066, 551, 6, 'student', 81, 'Divine Iradukunda Primary5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2067, 551, 6, 'student', 82, 'Eric Manzi Primary5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2068, 551, 6, 'student', 83, 'Fiona Umutesi Primary5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2069, 551, 6, 'student', 84, 'Gilbert Habimana Primary5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2070, 551, 6, 'student', 85, 'Hellen Uwase Primary5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2071, 551, 6, 'student', 86, 'Ivan Ndayisaba Primary5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2072, 551, 6, 'student', 87, 'Joy Umuhoza Primary5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2073, 551, 6, 'student', 88, 'Aline Mutoni Primary6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2074, 551, 6, 'student', 89, 'Bruno Nkusi Primary6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2075, 551, 6, 'student', 90, 'Cynthia Uwera Primary6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2076, 551, 6, 'student', 91, 'Divine Iradukunda Primary6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2077, 551, 6, 'student', 92, 'Eric Manzi Primary6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2078, 551, 6, 'student', 93, 'Fiona Umutesi Primary6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2079, 551, 6, 'student', 94, 'Gilbert Habimana Primary6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2080, 551, 6, 'student', 95, 'Hellen Uwase Primary6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2081, 551, 6, 'student', 96, 'Ivan Ndayisaba Primary6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2082, 551, 6, 'student', 97, 'Joy Umuhoza Primary6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2083, 551, 6, 'student', 98, 'Aline Mutoni Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2084, 551, 6, 'student', 99, 'Bruno Nkusi Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2085, 551, 6, 'student', 100, 'Cynthia Uwera Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2086, 551, 6, 'student', 101, 'Divine Iradukunda Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2087, 551, 6, 'student', 102, 'Eric Manzi Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2088, 551, 6, 'student', 103, 'Fiona Umutesi Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2089, 551, 6, 'student', 104, 'Gilbert Habimana Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2090, 551, 6, 'student', 105, 'Hellen Uwase Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2091, 551, 6, 'student', 106, 'Ivan Ndayisaba Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2092, 551, 6, 'student', 107, 'Joy Umuhoza Primary1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2093, 551, 6, 'student', 108, 'Aline Mutoni Senior1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2094, 551, 6, 'student', 109, 'Bruno Nkusi Senior1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2095, 551, 6, 'student', 110, 'Cynthia Uwera Senior1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2096, 551, 6, 'student', 111, 'Divine Iradukunda Senior1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2097, 551, 6, 'student', 112, 'Eric Manzi Senior1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2098, 551, 6, 'student', 113, 'Fiona Umutesi Senior1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2099, 551, 6, 'student', 114, 'Gilbert Habimana Senior1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2100, 551, 6, 'student', 115, 'Hellen Uwase Senior1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2101, 551, 6, 'student', 116, 'Ivan Ndayisaba Senior1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2102, 551, 6, 'student', 117, 'Joy Umuhoza Senior1', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2103, 551, 6, 'student', 118, 'Aline Mutoni Senior2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2104, 551, 6, 'student', 119, 'Bruno Nkusi Senior2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2105, 551, 6, 'student', 120, 'Cynthia Uwera Senior2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2106, 551, 6, 'student', 121, 'Divine Iradukunda Senior2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2107, 551, 6, 'student', 122, 'Eric Manzi Senior2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2108, 551, 6, 'student', 123, 'Fiona Umutesi Senior2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2109, 551, 6, 'student', 124, 'Gilbert Habimana Senior2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2110, 551, 6, 'student', 125, 'Hellen Uwase Senior2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2111, 551, 6, 'student', 126, 'Ivan Ndayisaba Senior2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2112, 551, 6, 'student', 127, 'Joy Umuhoza Senior2', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2113, 551, 6, 'student', 128, 'Aline Mutoni Senior3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2114, 551, 6, 'student', 129, 'Bruno Nkusi Senior3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2115, 551, 6, 'student', 130, 'Cynthia Uwera Senior3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2116, 551, 6, 'student', 131, 'Divine Iradukunda Senior3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2117, 551, 6, 'student', 132, 'Eric Manzi Senior3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2118, 551, 6, 'student', 133, 'Fiona Umutesi Senior3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2119, 551, 6, 'student', 134, 'Gilbert Habimana Senior3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2120, 551, 6, 'student', 135, 'Hellen Uwase Senior3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2121, 551, 6, 'student', 136, 'Ivan Ndayisaba Senior3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2122, 551, 6, 'student', 137, 'Joy Umuhoza Senior3', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2123, 551, 6, 'student', 390, 'Patrick Habimana PCB-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2124, 551, 6, 'student', 391, 'Sandrine Iradukunda PCB-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2125, 551, 6, 'student', 392, 'Thierry Manzi PCB-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2126, 551, 6, 'student', 393, 'Ursula Umuhoza PCB-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2127, 551, 6, 'student', 394, 'Vincent Rwigema PCB-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2128, 551, 6, 'student', 395, 'Winnie Uwera PCB-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2129, 551, 6, 'student', 396, 'Yves Nkusi PCB-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2130, 551, 6, 'student', 397, 'Zelda Uwase PCB-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2131, 551, 6, 'student', 398, 'Arthur Mutoni PCB-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2132, 551, 6, 'student', 399, 'Beatrice Kagabo PCB-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2133, 551, 6, 'student', 400, 'Patrick Habimana MCE-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2134, 551, 6, 'student', 401, 'Sandrine Iradukunda MCE-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2135, 551, 6, 'student', 402, 'Thierry Manzi MCE-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2136, 551, 6, 'student', 403, 'Ursula Umuhoza MCE-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2137, 551, 6, 'student', 404, 'Vincent Rwigema MCE-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2138, 551, 6, 'student', 405, 'Winnie Uwera MCE-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2139, 551, 6, 'student', 406, 'Yves Nkusi MCE-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2140, 551, 6, 'student', 407, 'Zelda Uwase MCE-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2141, 551, 6, 'student', 408, 'Arthur Mutoni MCE-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2142, 551, 6, 'student', 409, 'Beatrice Kagabo MCE-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2143, 551, 6, 'student', 410, 'Patrick Habimana PCM-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2144, 551, 6, 'student', 411, 'Sandrine Iradukunda PCM-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2145, 551, 6, 'student', 412, 'Thierry Manzi PCM-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2146, 551, 6, 'student', 413, 'Ursula Umuhoza PCM-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2147, 551, 6, 'student', 414, 'Vincent Rwigema PCM-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2148, 551, 6, 'student', 415, 'Winnie Uwera PCM-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2149, 551, 6, 'student', 416, 'Yves Nkusi PCM-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2150, 551, 6, 'student', 417, 'Zelda Uwase PCM-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2151, 551, 6, 'student', 418, 'Arthur Mutoni PCM-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2152, 551, 6, 'student', 419, 'Beatrice Kagabo PCM-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2153, 551, 6, 'student', 420, 'Patrick Habimana MEG-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2154, 551, 6, 'student', 421, 'Sandrine Iradukunda MEG-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2155, 551, 6, 'student', 422, 'Thierry Manzi MEG-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2156, 551, 6, 'student', 423, 'Ursula Umuhoza MEG-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2157, 551, 6, 'student', 424, 'Vincent Rwigema MEG-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2158, 551, 6, 'student', 425, 'Winnie Uwera MEG-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2159, 551, 6, 'student', 426, 'Yves Nkusi MEG-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2160, 551, 6, 'student', 427, 'Zelda Uwase MEG-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2161, 551, 6, 'student', 428, 'Arthur Mutoni MEG-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2162, 551, 6, 'student', 429, 'Beatrice Kagabo MEG-Senior4', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2163, 551, 6, 'student', 430, 'Patrick Habimana MCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2164, 551, 6, 'student', 431, 'Sandrine Iradukunda MCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2165, 551, 6, 'student', 432, 'Thierry Manzi MCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2166, 551, 6, 'student', 433, 'Ursula Umuhoza MCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2167, 551, 6, 'student', 434, 'Vincent Rwigema MCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2168, 551, 6, 'student', 435, 'Winnie Uwera MCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2169, 551, 6, 'student', 436, 'Yves Nkusi MCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2170, 551, 6, 'student', 437, 'Zelda Uwase MCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2171, 551, 6, 'student', 438, 'Arthur Mutoni MCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2172, 551, 6, 'student', 439, 'Beatrice Kagabo MCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2173, 551, 6, 'student', 440, 'Patrick Habimana PCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2174, 551, 6, 'student', 441, 'Sandrine Iradukunda PCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2175, 551, 6, 'student', 442, 'Thierry Manzi PCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2176, 551, 6, 'student', 443, 'Ursula Umuhoza PCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2177, 551, 6, 'student', 444, 'Vincent Rwigema PCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2178, 551, 6, 'student', 445, 'Winnie Uwera PCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2179, 551, 6, 'student', 446, 'Yves Nkusi PCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2180, 551, 6, 'student', 447, 'Zelda Uwase PCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2181, 551, 6, 'student', 448, 'Arthur Mutoni PCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2182, 551, 6, 'student', 449, 'Beatrice Kagabo PCB-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2183, 551, 6, 'student', 450, 'Patrick Habimana MCE-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2184, 551, 6, 'student', 451, 'Sandrine Iradukunda MCE-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2185, 551, 6, 'student', 452, 'Thierry Manzi MCE-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2186, 551, 6, 'student', 453, 'Ursula Umuhoza MCE-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2187, 551, 6, 'student', 454, 'Vincent Rwigema MCE-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2188, 551, 6, 'student', 455, 'Winnie Uwera MCE-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2189, 551, 6, 'student', 456, 'Yves Nkusi MCE-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2190, 551, 6, 'student', 457, 'Zelda Uwase MCE-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2191, 551, 6, 'student', 458, 'Arthur Mutoni MCE-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2192, 551, 6, 'student', 459, 'Beatrice Kagabo MCE-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2193, 551, 6, 'student', 460, 'Patrick Habimana PCM-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2194, 551, 6, 'student', 461, 'Sandrine Iradukunda PCM-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2195, 551, 6, 'student', 462, 'Thierry Manzi PCM-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2196, 551, 6, 'student', 463, 'Ursula Umuhoza PCM-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2197, 551, 6, 'student', 464, 'Vincent Rwigema PCM-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2198, 551, 6, 'student', 465, 'Winnie Uwera PCM-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2199, 551, 6, 'student', 466, 'Yves Nkusi PCM-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2200, 551, 6, 'student', 467, 'Zelda Uwase PCM-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2201, 551, 6, 'student', 468, 'Arthur Mutoni PCM-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2202, 551, 6, 'student', 469, 'Beatrice Kagabo PCM-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2203, 551, 6, 'student', 470, 'Patrick Habimana MEG-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2204, 551, 6, 'student', 471, 'Sandrine Iradukunda MEG-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2205, 551, 6, 'student', 472, 'Thierry Manzi MEG-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2206, 551, 6, 'student', 473, 'Ursula Umuhoza MEG-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2207, 551, 6, 'student', 474, 'Vincent Rwigema MEG-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2208, 551, 6, 'student', 475, 'Winnie Uwera MEG-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2209, 551, 6, 'student', 476, 'Yves Nkusi MEG-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2210, 551, 6, 'student', 477, 'Zelda Uwase MEG-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:02'),
(2211, 551, 6, 'student', 478, 'Arthur Mutoni MEG-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2212, 551, 6, 'student', 479, 'Beatrice Kagabo MEG-Senior5', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2213, 551, 6, 'student', 480, 'Patrick Habimana MCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2214, 551, 6, 'student', 481, 'Sandrine Iradukunda MCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2215, 551, 6, 'student', 482, 'Thierry Manzi MCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2216, 551, 6, 'student', 483, 'Ursula Umuhoza MCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2217, 551, 6, 'student', 484, 'Vincent Rwigema MCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2218, 551, 6, 'student', 485, 'Winnie Uwera MCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2219, 551, 6, 'student', 486, 'Yves Nkusi MCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2220, 551, 6, 'student', 487, 'Zelda Uwase MCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2221, 551, 6, 'student', 488, 'Arthur Mutoni MCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2222, 551, 6, 'student', 489, 'Beatrice Kagabo MCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2223, 551, 6, 'student', 490, 'Patrick Habimana PCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2224, 551, 6, 'student', 491, 'Sandrine Iradukunda PCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2225, 551, 6, 'student', 492, 'Thierry Manzi PCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2226, 551, 6, 'student', 493, 'Ursula Umuhoza PCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2227, 551, 6, 'student', 494, 'Vincent Rwigema PCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2228, 551, 6, 'student', 495, 'Winnie Uwera PCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2229, 551, 6, 'student', 496, 'Yves Nkusi PCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2230, 551, 6, 'student', 497, 'Zelda Uwase PCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2231, 551, 6, 'student', 498, 'Arthur Mutoni PCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2232, 551, 6, 'student', 499, 'Beatrice Kagabo PCB-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2233, 551, 6, 'student', 500, 'Patrick Habimana MCE-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2234, 551, 6, 'student', 501, 'Sandrine Iradukunda MCE-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2235, 551, 6, 'student', 503, 'Ursula Umuhoza MCE-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2236, 551, 6, 'student', 504, 'Vincent Rwigema MCE-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2237, 551, 6, 'student', 505, 'Winnie Uwera MCE-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2238, 551, 6, 'student', 506, 'Yves Nkusi MCE-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2239, 551, 6, 'student', 507, 'Zelda Uwase MCE-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2240, 551, 6, 'student', 508, 'Arthur Mutoni MCE-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2241, 551, 6, 'student', 509, 'Beatrice Kagabo MCE-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2242, 551, 6, 'student', 510, 'Patrick Habimana PCM-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2243, 551, 6, 'student', 511, 'Sandrine Iradukunda PCM-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2244, 551, 6, 'student', 512, 'Thierry Manzi PCM-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2245, 551, 6, 'student', 513, 'Ursula Umuhoza PCM-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2246, 551, 6, 'student', 514, 'Vincent Rwigema PCM-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2247, 551, 6, 'student', 515, 'Winnie Uwera PCM-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2248, 551, 6, 'student', 516, 'Yves Nkusi PCM-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2249, 551, 6, 'student', 517, 'Zelda Uwase PCM-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2250, 551, 6, 'student', 518, 'Arthur Mutoni PCM-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2251, 551, 6, 'student', 519, 'Beatrice Kagabo PCM-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2252, 551, 6, 'student', 520, 'Patrick Habimana MEG-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2253, 551, 6, 'student', 521, 'Sandrine Iradukunda MEG-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2254, 551, 6, 'student', 522, 'Thierry Manzi MEG-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2255, 551, 6, 'student', 523, 'Ursula Umuhoza MEG-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2256, 551, 6, 'student', 524, 'Vincent Rwigema MEG-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2257, 551, 6, 'student', 525, 'Winnie Uwera MEG-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2258, 551, 6, 'student', 526, 'Yves Nkusi MEG-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2259, 551, 6, 'student', 527, 'Zelda Uwase MEG-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2260, 551, 6, 'student', 528, 'Arthur Mutoni MEG-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2261, 551, 6, 'student', 529, 'Beatrice Kagabo MEG-Senior6', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2262, 551, 6, 'student', 530, 'David test', 1, '2026-11-29 03:02:35', '2026-11-26 13:45:03'),
(2263, 552, 6, 'student', 9, 'Bruno Nkusi Nursery1', 0, NULL, '2026-11-29 03:12:01'),
(2264, 553, 6, 'student', 530, 'David test', 1, NULL, '2026-11-29 03:12:01'),
(2265, 554, 6, 'student', 12, 'Eric Manzi Nursery1', 0, NULL, '2026-11-29 03:12:01'),
(2266, 555, 6, 'student', 14, 'Gilbert Habimana Nursery1', 0, NULL, '2026-11-29 03:12:01'),
(2267, 556, 6, 'student', 16, 'Ivan Ndayisaba Nursery1', 0, NULL, '2026-11-29 03:12:01'),
(2268, 557, 6, 'student', 19, 'Bruno Nkusi Nursery2', 0, NULL, '2026-11-29 03:12:01'),
(2269, 558, 6, 'student', 22, 'Eric Manzi Nursery2', 0, NULL, '2026-11-29 03:12:01'),
(2270, 559, 6, 'student', 24, 'Gilbert Habimana Nursery2', 0, NULL, '2026-11-29 03:12:01'),
(2271, 560, 6, 'student', 26, 'Ivan Ndayisaba Nursery2', 0, NULL, '2026-11-29 03:12:01'),
(2272, 561, 6, 'student', 29, 'Bruno Nkusi Nursery3', 0, NULL, '2026-11-29 03:12:01'),
(2273, 562, 6, 'student', 32, 'Eric Manzi Nursery3', 0, NULL, '2026-11-29 03:12:01'),
(2274, 563, 6, 'student', 34, 'Gilbert Habimana Nursery3', 0, NULL, '2026-11-29 03:12:01'),
(2275, 564, 6, 'student', 36, 'Ivan Ndayisaba Nursery3', 0, NULL, '2026-11-29 03:12:01'),
(2276, 565, 6, 'student', 7, 'bienveni', 1, NULL, '2026-11-29 03:12:01'),
(2277, 566, 6, 'student', 39, 'Bruno Nkusi Primary1', 0, NULL, '2026-11-29 03:12:01'),
(2278, 567, 6, 'student', 99, 'Bruno Nkusi Primary1', 0, NULL, '2026-11-29 03:12:01'),
(2279, 568, 6, 'student', 42, 'Eric Manzi Primary1', 0, NULL, '2026-11-29 03:12:01'),
(2280, 569, 6, 'student', 102, 'Eric Manzi Primary1', 0, NULL, '2026-11-29 03:12:01'),
(2281, 570, 6, 'student', 44, 'Gilbert Habimana Primary1', 0, NULL, '2026-11-29 03:12:01'),
(2282, 571, 6, 'student', 104, 'Gilbert Habimana Primary1', 0, NULL, '2026-11-29 03:12:01'),
(2283, 572, 6, 'student', 46, 'Ivan Ndayisaba Primary1', 0, NULL, '2026-11-29 03:12:01'),
(2284, 573, 6, 'student', 106, 'Ivan Ndayisaba Primary1', 0, NULL, '2026-11-29 03:12:01'),
(2285, 574, 6, 'student', 49, 'Bruno Nkusi Primary2', 0, NULL, '2026-11-29 03:12:01'),
(2286, 575, 6, 'student', 52, 'Eric Manzi Primary2', 0, NULL, '2026-11-29 03:12:01'),
(2287, 576, 6, 'student', 54, 'Gilbert Habimana Primary2', 0, NULL, '2026-11-29 03:12:01'),
(2288, 577, 6, 'student', 56, 'Ivan Ndayisaba Primary2', 0, NULL, '2026-11-29 03:12:01'),
(2289, 578, 6, 'student', 59, 'Bruno Nkusi Primary3', 0, NULL, '2026-11-29 03:12:01'),
(2290, 579, 6, 'student', 62, 'Eric Manzi Primary3', 0, NULL, '2026-11-29 03:12:01'),
(2291, 580, 6, 'student', 64, 'Gilbert Habimana Primary3', 0, NULL, '2026-11-29 03:12:01'),
(2292, 581, 6, 'student', 66, 'Ivan Ndayisaba Primary3', 0, NULL, '2026-11-29 03:12:01'),
(2293, 582, 6, 'student', 69, 'Bruno Nkusi Primary4', 0, NULL, '2026-11-29 03:12:01'),
(2294, 583, 6, 'student', 72, 'Eric Manzi Primary4', 0, NULL, '2026-11-29 03:12:01'),
(2295, 584, 6, 'student', 74, 'Gilbert Habimana Primary4', 0, NULL, '2026-11-29 03:12:01'),
(2296, 585, 6, 'student', 76, 'Ivan Ndayisaba Primary4', 0, NULL, '2026-11-29 03:12:01'),
(2297, 586, 6, 'student', 79, 'Bruno Nkusi Primary5', 0, NULL, '2026-11-29 03:12:01'),
(2298, 587, 6, 'student', 82, 'Eric Manzi Primary5', 0, NULL, '2026-11-29 03:12:01'),
(2299, 588, 6, 'student', 84, 'Gilbert Habimana Primary5', 0, NULL, '2026-11-29 03:12:01'),
(2300, 589, 6, 'student', 86, 'Ivan Ndayisaba Primary5', 0, NULL, '2026-11-29 03:12:01'),
(2301, 590, 6, 'student', 89, 'Bruno Nkusi Primary6', 0, NULL, '2026-11-29 03:12:01'),
(2302, 591, 6, 'student', 92, 'Eric Manzi Primary6', 0, NULL, '2026-11-29 03:12:01'),
(2303, 592, 6, 'student', 94, 'Gilbert Habimana Primary6', 0, NULL, '2026-11-29 03:12:01'),
(2304, 593, 6, 'student', 96, 'Ivan Ndayisaba Primary6', 0, NULL, '2026-11-29 03:12:01');
INSERT INTO `school_announcement_recipients` (`id`, `announcement_id`, `school_id`, `recipient_type`, `recipient_id`, `recipient_name`, `is_read`, `read_at`, `delivered_at`) VALUES
(2305, 594, 6, 'student', 109, 'Bruno Nkusi Senior1', 0, NULL, '2026-11-29 03:12:01'),
(2306, 595, 6, 'student', 112, 'Eric Manzi Senior1', 0, NULL, '2026-11-29 03:12:01'),
(2307, 596, 6, 'student', 114, 'Gilbert Habimana Senior1', 0, NULL, '2026-11-29 03:12:01'),
(2308, 597, 6, 'student', 116, 'Ivan Ndayisaba Senior1', 0, NULL, '2026-11-29 03:12:01'),
(2309, 598, 6, 'student', 119, 'Bruno Nkusi Senior2', 0, NULL, '2026-11-29 03:12:01'),
(2310, 599, 6, 'student', 122, 'Eric Manzi Senior2', 0, NULL, '2026-11-29 03:12:01'),
(2311, 600, 6, 'student', 124, 'Gilbert Habimana Senior2', 0, NULL, '2026-11-29 03:12:01'),
(2312, 601, 6, 'student', 126, 'Ivan Ndayisaba Senior2', 0, NULL, '2026-11-29 03:12:01'),
(2313, 602, 6, 'student', 129, 'Bruno Nkusi Senior3', 0, NULL, '2026-11-29 03:12:01'),
(2314, 603, 6, 'student', 132, 'Eric Manzi Senior3', 0, NULL, '2026-11-29 03:12:01'),
(2315, 604, 6, 'student', 134, 'Gilbert Habimana Senior3', 0, NULL, '2026-11-29 03:12:01'),
(2316, 605, 6, 'student', 136, 'Ivan Ndayisaba Senior3', 0, NULL, '2026-11-29 03:12:01'),
(2317, 606, 6, 'student', 398, 'Arthur Mutoni PCB-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2318, 607, 6, 'student', 390, 'Patrick Habimana PCB-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2319, 608, 6, 'student', 392, 'Thierry Manzi PCB-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2320, 609, 6, 'student', 394, 'Vincent Rwigema PCB-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2321, 610, 6, 'student', 396, 'Yves Nkusi PCB-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2322, 611, 6, 'student', 408, 'Arthur Mutoni MCE-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2323, 612, 6, 'student', 400, 'Patrick Habimana MCE-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2324, 613, 6, 'student', 402, 'Thierry Manzi MCE-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2325, 614, 6, 'student', 404, 'Vincent Rwigema MCE-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2326, 615, 6, 'student', 406, 'Yves Nkusi MCE-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2327, 616, 6, 'student', 428, 'Arthur Mutoni MEG-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2328, 617, 6, 'student', 420, 'Patrick Habimana MEG-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2329, 618, 6, 'student', 422, 'Thierry Manzi MEG-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2330, 619, 6, 'student', 424, 'Vincent Rwigema MEG-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2331, 620, 6, 'student', 426, 'Yves Nkusi MEG-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2332, 621, 6, 'student', 418, 'Arthur Mutoni PCM-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2333, 622, 6, 'student', 410, 'Patrick Habimana PCM-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2334, 623, 6, 'student', 412, 'Thierry Manzi PCM-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2335, 624, 6, 'student', 414, 'Vincent Rwigema PCM-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2336, 625, 6, 'student', 416, 'Yves Nkusi PCM-Senior4', 0, NULL, '2026-11-29 03:12:01'),
(2337, 626, 6, 'student', 438, 'Arthur Mutoni MCB-Senior5', 0, NULL, '2026-11-29 03:12:01'),
(2338, 627, 6, 'student', 430, 'Patrick Habimana MCB-Senior5', 0, NULL, '2026-11-29 03:12:01'),
(2339, 628, 6, 'student', 432, 'Thierry Manzi MCB-Senior5', 0, NULL, '2026-11-29 03:12:01'),
(2340, 629, 6, 'student', 434, 'Vincent Rwigema MCB-Senior5', 0, NULL, '2026-11-29 03:12:01'),
(2341, 630, 6, 'student', 436, 'Yves Nkusi MCB-Senior5', 0, NULL, '2026-11-29 03:12:01'),
(2342, 631, 6, 'student', 458, 'Arthur Mutoni MCE-Senior5', 0, NULL, '2026-11-29 03:12:01'),
(2343, 632, 6, 'student', 450, 'Patrick Habimana MCE-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2344, 633, 6, 'student', 452, 'Thierry Manzi MCE-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2345, 634, 6, 'student', 454, 'Vincent Rwigema MCE-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2346, 635, 6, 'student', 456, 'Yves Nkusi MCE-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2347, 636, 6, 'student', 448, 'Arthur Mutoni PCB-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2348, 637, 6, 'student', 440, 'Patrick Habimana PCB-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2349, 638, 6, 'student', 442, 'Thierry Manzi PCB-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2350, 639, 6, 'student', 444, 'Vincent Rwigema PCB-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2351, 640, 6, 'student', 446, 'Yves Nkusi PCB-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2352, 641, 6, 'student', 478, 'Arthur Mutoni MEG-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2353, 642, 6, 'student', 470, 'Patrick Habimana MEG-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2354, 643, 6, 'student', 472, 'Thierry Manzi MEG-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2355, 644, 6, 'student', 474, 'Vincent Rwigema MEG-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2356, 645, 6, 'student', 476, 'Yves Nkusi MEG-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2357, 646, 6, 'student', 468, 'Arthur Mutoni PCM-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2358, 647, 6, 'student', 460, 'Patrick Habimana PCM-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2359, 648, 6, 'student', 462, 'Thierry Manzi PCM-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2360, 649, 6, 'student', 464, 'Vincent Rwigema PCM-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2361, 650, 6, 'student', 466, 'Yves Nkusi PCM-Senior5', 0, NULL, '2026-11-29 03:12:28'),
(2362, 651, 6, 'student', 488, 'Arthur Mutoni MCB-Senior6', 0, NULL, '2026-11-29 03:12:28'),
(2363, 652, 6, 'student', 480, 'Patrick Habimana MCB-Senior6', 0, NULL, '2026-11-29 03:12:28'),
(2364, 653, 6, 'student', 482, 'Thierry Manzi MCB-Senior6', 0, NULL, '2026-11-29 03:12:28'),
(2365, 654, 6, 'student', 484, 'Vincent Rwigema MCB-Senior6', 0, NULL, '2026-11-29 03:12:28'),
(2366, 655, 6, 'student', 486, 'Yves Nkusi MCB-Senior6', 0, NULL, '2026-11-29 03:12:28'),
(2367, 656, 6, 'student', 508, 'Arthur Mutoni MCE-Senior6', 0, NULL, '2026-11-29 03:12:28'),
(2368, 657, 6, 'student', 500, 'Patrick Habimana MCE-Senior6', 0, NULL, '2026-11-29 03:12:28'),
(2369, 658, 6, 'student', 504, 'Vincent Rwigema MCE-Senior6', 0, NULL, '2026-11-29 03:12:28'),
(2370, 659, 6, 'student', 506, 'Yves Nkusi MCE-Senior6', 0, NULL, '2026-11-29 03:12:28'),
(2371, 660, 6, 'student', 528, 'Arthur Mutoni MEG-Senior6', 0, NULL, '2026-11-29 03:12:28'),
(2372, 661, 6, 'student', 520, 'Patrick Habimana MEG-Senior6', 0, NULL, '2026-11-29 03:12:28'),
(2373, 662, 6, 'student', 522, 'Thierry Manzi MEG-Senior6', 0, NULL, '2026-11-29 03:12:28'),
(2374, 663, 6, 'student', 524, 'Vincent Rwigema MEG-Senior6', 0, NULL, '2026-11-29 03:12:55'),
(2375, 664, 6, 'student', 526, 'Yves Nkusi MEG-Senior6', 0, NULL, '2026-11-29 03:12:55'),
(2376, 665, 6, 'student', 518, 'Arthur Mutoni PCM-Senior6', 0, NULL, '2026-11-29 03:12:55'),
(2377, 666, 6, 'student', 510, 'Patrick Habimana PCM-Senior6', 0, NULL, '2026-11-29 03:12:55'),
(2378, 667, 6, 'student', 512, 'Thierry Manzi PCM-Senior6', 0, NULL, '2026-11-29 03:12:55'),
(2379, 668, 6, 'student', 514, 'Vincent Rwigema PCM-Senior6', 0, NULL, '2026-11-29 03:12:55'),
(2380, 669, 6, 'student', 516, 'Yves Nkusi PCM-Senior6', 0, NULL, '2026-11-29 03:12:55'),
(2381, 670, 6, 'student', 498, 'Arthur Mutoni PCB-Senior6', 0, NULL, '2026-11-29 03:12:55'),
(2382, 671, 6, 'student', 490, 'Patrick Habimana PCB-Senior6', 0, NULL, '2026-11-29 03:12:55'),
(2383, 672, 6, 'student', 492, 'Thierry Manzi PCB-Senior6', 0, NULL, '2026-11-29 03:12:55'),
(2384, 673, 6, 'student', 494, 'Vincent Rwigema PCB-Senior6', 0, NULL, '2026-11-29 03:12:55'),
(2385, 674, 6, 'student', 496, 'Yves Nkusi PCB-Senior6', 0, NULL, '2026-11-29 03:12:55'),
(2386, 675, 6, 'student', 5, 'Nzasengamungu David', 0, NULL, '2026-11-29 03:12:55'),
(2387, 676, 6, 'student', 438, 'Arthur Mutoni MCB-Senior5', 0, NULL, '2026-11-29 03:15:05'),
(2388, 677, 6, 'student', 430, 'Patrick Habimana MCB-Senior5', 0, NULL, '2026-11-29 03:15:05'),
(2389, 678, 6, 'student', 432, 'Thierry Manzi MCB-Senior5', 0, NULL, '2026-11-29 03:15:05'),
(2390, 679, 6, 'student', 434, 'Vincent Rwigema MCB-Senior5', 0, NULL, '2026-11-29 03:15:05'),
(2391, 680, 6, 'student', 436, 'Yves Nkusi MCB-Senior5', 0, NULL, '2026-11-29 03:15:05'),
(2392, 681, 6, 'student', 416, 'Yves Nkusi PCM-Senior4', 0, NULL, '2026-11-29 03:15:05'),
(2393, 682, 6, 'student', 458, 'Arthur Mutoni MCE-Senior5', 0, NULL, '2026-11-29 03:15:05');

-- --------------------------------------------------------

--
-- Table structure for table `school_attendance`
--

CREATE TABLE `school_attendance` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('Present','Absent','Late','Excused') NOT NULL DEFAULT 'Present',
  `recorded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `school_attendance`
--

INSERT INTO `school_attendance` (`id`, `school_id`, `class_id`, `student_id`, `attendance_date`, `status`, `recorded_by`, `created_at`, `updated_at`) VALUES
(1, 6, 24, 8, '2026-11-25', 'Late', 3, '2026-11-25 21:40:55', '2026-11-25 21:41:28'),
(2, 6, 24, 9, '2026-11-25', 'Absent', 3, '2026-11-25 21:40:56', '2026-11-25 21:41:28'),
(3, 6, 24, 10, '2026-11-25', 'Absent', 3, '2026-11-25 21:40:56', '2026-11-25 21:41:28'),
(4, 6, 24, 530, '2026-11-25', 'Present', 3, '2026-11-25 21:40:56', '2026-11-25 21:41:28'),
(5, 6, 24, 11, '2026-11-25', 'Present', 3, '2026-11-25 21:40:56', '2026-11-25 21:41:28'),
(6, 6, 24, 12, '2026-11-25', 'Present', 3, '2026-11-25 21:40:56', '2026-11-25 21:41:28'),
(7, 6, 24, 13, '2026-11-25', 'Present', 3, '2026-11-25 21:40:56', '2026-11-25 21:41:28'),
(8, 6, 24, 14, '2026-11-25', 'Present', 3, '2026-11-25 21:40:56', '2026-11-25 21:41:28'),
(9, 6, 24, 15, '2026-11-25', 'Present', 3, '2026-11-25 21:40:56', '2026-11-25 21:41:28'),
(10, 6, 24, 16, '2026-11-25', 'Present', 3, '2026-11-25 21:40:56', '2026-11-25 21:41:28'),
(11, 6, 24, 17, '2026-11-25', 'Present', 3, '2026-11-25 21:40:56', '2026-11-25 21:41:28');

-- --------------------------------------------------------

--
-- Table structure for table `school_events`
--

CREATE TABLE `school_events` (
  `id` int(10) UNSIGNED NOT NULL,
  `school_id` int(10) UNSIGNED NOT NULL,
  `class_id` int(10) UNSIGNED DEFAULT NULL,
  `created_by_teacher_id` int(10) UNSIGNED DEFAULT NULL,
  `created_by_holder_id` int(10) UNSIGNED DEFAULT NULL,
  `event_name` varchar(255) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `event_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time DEFAULT NULL,
  `notify_minutes` int(11) NOT NULL DEFAULT 0,
  `notified_at` datetime DEFAULT NULL,
  `share_with_teachers` tinyint(1) NOT NULL DEFAULT 1,
  `share_with_account_holders` tinyint(1) NOT NULL DEFAULT 0,
  `account_holder_ids` text DEFAULT NULL,
  `as_announcement` tinyint(1) NOT NULL DEFAULT 0,
  `announcement_id` int(10) UNSIGNED DEFAULT NULL,
  `announcement_audience` enum('teachers','all','students_parents','class_students') DEFAULT 'all',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `school_events`
--

INSERT INTO `school_events` (`id`, `school_id`, `class_id`, `created_by_teacher_id`, `created_by_holder_id`, `event_name`, `location`, `description`, `event_date`, `start_time`, `end_time`, `notify_minutes`, `notified_at`, `share_with_teachers`, `share_with_account_holders`, `account_holder_ids`, `as_announcement`, `announcement_id`, `announcement_audience`, `created_at`, `updated_at`) VALUES
(4, 6, NULL, NULL, NULL, 'test all', 'Main hole', 'test all', '2026-11-26', '15:00:00', '15:01:00', 60, '2026-11-26 14:08:03', 0, 1, '[8,3,2,6,4,7,5]', 0, NULL, 'all', '2026-11-26 12:05:58', '2026-11-26 12:08:03');

-- --------------------------------------------------------

--
-- Table structure for table `school_settings`
--

CREATE TABLE `school_settings` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `school_settings`
--

INSERT INTO `school_settings` (`id`, `school_id`, `setting_key`, `setting_value`) VALUES
(1, 6, 'allow_marks_entry', '0'),
(2, 6, 'allow_teacher_print', '1'),
(3, 6, 'allow_parent_print', '0'),
(4, 6, 'current_academic_year', '2026-2027'),
(9, 6, 'promotion_pass_mark', '7.59'),
(10, 6, 'fail_action', 'second_sitting'),
(23, 6, 'allow_parent_view_marks', '0'),
(36, 6, 'admin_signature', 'uploads/signatures/admin_6_1795555147_04110ff1.png');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_code` varchar(40) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `first_name` varchar(80) DEFAULT NULL,
  `last_name` varchar(80) DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `preferred_contact` enum('phone','email') NOT NULL DEFAULT 'phone',
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `sex` enum('Male','Female') DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `id_number` varchar(60) DEFAULT NULL,
  `has_disability` tinyint(1) NOT NULL DEFAULT 0,
  `disability_details` text DEFAULT NULL,
  `father_name` varchar(150) DEFAULT NULL,
  `father_email` varchar(150) DEFAULT NULL,
  `father_phone` varchar(30) DEFAULT NULL,
  `mother_name` varchar(150) DEFAULT NULL,
  `mother_email` varchar(150) DEFAULT NULL,
  `mother_phone` varchar(30) DEFAULT NULL,
  `guardian_name` varchar(150) DEFAULT NULL,
  `guardian_phone` varchar(30) DEFAULT NULL,
  `index_number` varchar(60) DEFAULT NULL,
  `guardian_email` varchar(150) DEFAULT NULL,
  `previous_school` varchar(180) DEFAULT NULL,
  `last_marks_pct` decimal(5,2) DEFAULT NULL,
  `academic_level` enum('Nursery','Primary','O_Level','A_Level') DEFAULT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `term` enum('term_1','term_2','term_3') DEFAULT NULL,
  `year_of_study` varchar(60) DEFAULT NULL,
  `country` varchar(80) DEFAULT 'Rwanda',
  `province` varchar(80) DEFAULT NULL,
  `district` varchar(80) DEFAULT NULL,
  `sector` varchar(80) DEFAULT NULL,
  `cell` varchar(80) DEFAULT NULL,
  `village` varchar(80) DEFAULT NULL,
  `address_line` varchar(255) DEFAULT NULL,
  `status` enum('inactive','active') NOT NULL DEFAULT 'inactive',
  `is_transferred` tinyint(1) NOT NULL DEFAULT 0,
  `transferred_at` datetime DEFAULT NULL,
  `transferred_to` varchar(180) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `disability` enum('none','yes') NOT NULL DEFAULT 'none',
  `disability_note` varchar(255) DEFAULT NULL,
  `previous_marks` varchar(40) DEFAULT NULL,
  `level` varchar(20) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `parent_name` varchar(150) DEFAULT NULL,
  `parent_phone` varchar(30) DEFAULT NULL,
  `parent_email` varchar(150) DEFAULT NULL,
  `activated_at` datetime DEFAULT NULL,
  `activated_by` int(11) DEFAULT NULL,
  `completed_year` varchar(20) DEFAULT NULL,
  `boarding_status` enum('day','boarding') NOT NULL DEFAULT 'day'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `school_id`, `student_code`, `password`, `avatar`, `last_login`, `first_name`, `last_name`, `class_id`, `preferred_contact`, `email`, `phone`, `sex`, `dob`, `id_number`, `has_disability`, `disability_details`, `father_name`, `father_email`, `father_phone`, `mother_name`, `mother_email`, `mother_phone`, `guardian_name`, `guardian_phone`, `index_number`, `guardian_email`, `previous_school`, `last_marks_pct`, `academic_level`, `academic_year`, `term`, `year_of_study`, `country`, `province`, `district`, `sector`, `cell`, `village`, `address_line`, `status`, `is_transferred`, `transferred_at`, `transferred_to`, `created_at`, `updated_at`, `disability`, `disability_note`, `previous_marks`, `level`, `ip_address`, `parent_name`, `parent_phone`, `parent_email`, `activated_at`, `activated_by`, `completed_year`, `boarding_status`) VALUES
(5, 6, '5098542026', '$2y$10$PHVVYQ4.iAtDg4ZeeU0Y7.z5fy1xig2HfEzaRO/zMopQ5kbKbkFBW', NULL, '2026-10-15 01:17:01', 'Nzasengamungu', 'David', NULL, 'phone', 'nzasengamungudavid@gmail.com', '+250798393592', 'Male', '2007-07-11', NULL, 0, NULL, 'gapita', '', '0798612330', 'Emeritha', '', '', 'Tongopo', '', NULL, '', '', NULL, NULL, NULL, NULL, NULL, 'Rwanda', 'Southern Province', 'Ruhango', 'Ruhango', 'Tambwe', 'Rgondo', '', 'inactive', 0, NULL, NULL, '2026-10-15 01:05:57', '2026-11-21 21:34:16', 'none', '', '', 'A_Level', '::1', NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(7, 6, '509862026', '$2y$10$e2k5WahUGoOzp4k8XdSs7.Oal.XOLiWw8cz3u7wmbMleM2N6tgiSi', NULL, '2026-11-29 03:16:36', 'bienveni', '', 51, 'phone', NULL, NULL, 'Male', '2005-11-19', '1234123412341234', 1, 'not', 'David Nzasengamungu', 'dnzasengamungu@gmail.com', '0786545738', 'emerine Nzasengamungu', 'dnzasengamungu@gmail.com', '', '', '', '', '', '', NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Gasabo', 'Kacyiru', 'nyabisindu', 'Nyamaugari', '', 'active', 0, NULL, NULL, '2026-11-21 22:29:46', '2026-11-29 03:16:36', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(8, 6, '5090001026', '$2y$10$LHS2p3D0sDS1iRpW.s9wWO3UeApIAECDHI6815Rb.up1lMUZmssFe', 'uploads/students/s6_8_1795549147_984.png', '2026-11-25 16:33:25', 'Aline', 'Mutoni Nursery1', 24, 'phone', '', '', 'Female', '2011-11-21', '', 0, '', 'Father Mutoni', '', '0788000101', 'Mother Mutoni', '', '', '', '', '', '', NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', '', '', '', 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-29 04:12:17', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'boarding'),
(9, 6, '5090002026', NULL, 'uploads/students/s6_9_1795549147_768.png', NULL, 'Bruno', 'Nkusi Nursery1', 24, 'phone', NULL, NULL, 'Male', '2010-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788000102', 'Mother Nkusi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(10, 6, '5090003026', NULL, 'uploads/students/s6_10_1795549147_100.jpg', NULL, 'Cynthia', 'Uwera Nursery1', 24, 'phone', NULL, NULL, 'Female', '2009-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788000103', 'Mother Uwera', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(11, 6, '5090004026', NULL, 'uploads/students/s6_11_1795549147_351.jpg', NULL, 'Divine', 'Iradukunda Nursery1', 24, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788000104', 'Mother Iradukunda', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(12, 6, '5090005026', '$2y$10$ULXcCEsXAnlBzopsLGNGU.aQtmmuFQ1i/p8DqAXiGbxXNnWqgX0MK', 'uploads/students/s6_12_1795549147_858.jpg', '2026-11-25 15:40:40', 'Eric', 'Manzi Nursery1', 24, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788000105', 'Mother Manzi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:40:40', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(13, 6, '5090006026', NULL, NULL, NULL, 'Fiona', 'Umutesi Nursery1', 24, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Umutesi', NULL, '0788000106', 'Mother Umutesi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(14, 6, '5090007026', NULL, NULL, NULL, 'Gilbert', 'Habimana Nursery1', 24, 'phone', NULL, NULL, 'Male', '2005-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788000107', 'Mother Habimana', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(15, 6, '5090008026', NULL, NULL, NULL, 'Hellen', 'Uwase Nursery1', 24, 'phone', NULL, NULL, 'Female', '2004-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788000108', 'Mother Uwase', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(16, 6, '5090009026', NULL, NULL, NULL, 'Ivan', 'Ndayisaba Nursery1', 24, 'phone', NULL, NULL, 'Male', '2003-11-21', NULL, 0, NULL, 'Father Ndayisaba', NULL, '0788000109', 'Mother Ndayisaba', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(17, 6, '5090010026', NULL, NULL, NULL, 'Joy', 'Umuhoza Nursery1', 24, 'phone', NULL, NULL, 'Female', '2002-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788000110', 'Mother Umuhoza', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(18, 6, '5090011026', NULL, NULL, NULL, 'Aline', 'Mutoni Nursery2', 25, 'phone', NULL, NULL, 'Female', '2013-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788000201', 'Mother Mutoni', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(19, 6, '5090012026', NULL, NULL, NULL, 'Bruno', 'Nkusi Nursery2', 25, 'phone', NULL, NULL, 'Male', '2012-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788000202', 'Mother Nkusi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(20, 6, '5090013026', NULL, NULL, NULL, 'Cynthia', 'Uwera Nursery2', 25, 'phone', NULL, NULL, 'Female', '2011-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788000203', 'Mother Uwera', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(21, 6, '5090014026', NULL, NULL, NULL, 'Divine', 'Iradukunda Nursery2', 25, 'phone', NULL, NULL, 'Female', '2010-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788000204', 'Mother Iradukunda', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(22, 6, '5090015026', NULL, NULL, NULL, 'Eric', 'Manzi Nursery2', 25, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788000205', 'Mother Manzi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(23, 6, '5090016026', NULL, NULL, NULL, 'Fiona', 'Umutesi Nursery2', 25, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Umutesi', NULL, '0788000206', 'Mother Umutesi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(24, 6, '5090017026', NULL, NULL, NULL, 'Gilbert', 'Habimana Nursery2', 25, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788000207', 'Mother Habimana', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(25, 6, '5090018026', NULL, NULL, NULL, 'Hellen', 'Uwase Nursery2', 25, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788000208', 'Mother Uwase', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(26, 6, '5090019026', NULL, NULL, NULL, 'Ivan', 'Ndayisaba Nursery2', 25, 'phone', NULL, NULL, 'Male', '2005-11-21', NULL, 0, NULL, 'Father Ndayisaba', NULL, '0788000209', 'Mother Ndayisaba', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(27, 6, '5090020026', NULL, NULL, NULL, 'Joy', 'Umuhoza Nursery2', 25, 'phone', NULL, NULL, 'Female', '2004-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788000210', 'Mother Umuhoza', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(28, 6, '5090021026', NULL, NULL, NULL, 'Aline', 'Mutoni Nursery3', 26, 'phone', NULL, NULL, 'Female', '2015-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788000301', 'Mother Mutoni', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(29, 6, '5090022026', NULL, NULL, NULL, 'Bruno', 'Nkusi Nursery3', 26, 'phone', NULL, NULL, 'Male', '2014-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788000302', 'Mother Nkusi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(30, 6, '5090023026', NULL, NULL, NULL, 'Cynthia', 'Uwera Nursery3', 26, 'phone', NULL, NULL, 'Female', '2013-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788000303', 'Mother Uwera', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(31, 6, '5090024026', NULL, NULL, NULL, 'Divine', 'Iradukunda Nursery3', 26, 'phone', NULL, NULL, 'Female', '2012-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788000304', 'Mother Iradukunda', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(32, 6, '5090025026', NULL, NULL, NULL, 'Eric', 'Manzi Nursery3', 26, 'phone', NULL, NULL, 'Male', '2011-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788000305', 'Mother Manzi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(33, 6, '5090026026', NULL, NULL, NULL, 'Fiona', 'Umutesi Nursery3', 26, 'phone', NULL, NULL, 'Female', '2010-11-21', NULL, 0, NULL, 'Father Umutesi', NULL, '0788000306', 'Mother Umutesi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(34, 6, '5090027026', NULL, NULL, NULL, 'Gilbert', 'Habimana Nursery3', 26, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788000307', 'Mother Habimana', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(35, 6, '5090028026', NULL, NULL, NULL, 'Hellen', 'Uwase Nursery3', 26, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788000308', 'Mother Uwase', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(36, 6, '5090029026', NULL, NULL, NULL, 'Ivan', 'Ndayisaba Nursery3', 26, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Ndayisaba', NULL, '0788000309', 'Mother Ndayisaba', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(37, 6, '5090030026', NULL, NULL, NULL, 'Joy', 'Umuhoza Nursery3', 26, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788000310', 'Mother Umuhoza', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(38, 6, '5090031026', NULL, NULL, NULL, 'Aline', 'Mutoni Primary1', 27, 'phone', NULL, NULL, 'Female', '2017-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788000401', 'Mother Mutoni', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(39, 6, '5090032026', NULL, NULL, NULL, 'Bruno', 'Nkusi Primary1', 27, 'phone', NULL, NULL, 'Male', '2016-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788000402', 'Mother Nkusi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(40, 6, '5090033026', NULL, NULL, NULL, 'Cynthia', 'Uwera Primary1', 27, 'phone', NULL, NULL, 'Female', '2015-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788000403', 'Mother Uwera', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(41, 6, '5090034026', NULL, NULL, NULL, 'Divine', 'Iradukunda Primary1', 27, 'phone', NULL, NULL, 'Female', '2014-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788000404', 'Mother Iradukunda', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(42, 6, '5090035026', NULL, NULL, NULL, 'Eric', 'Manzi Primary1', 27, 'phone', NULL, NULL, 'Male', '2013-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788000405', 'Mother Manzi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(43, 6, '5090036026', NULL, NULL, NULL, 'Fiona', 'Umutesi Primary1', 27, 'phone', NULL, NULL, 'Female', '2012-11-21', NULL, 0, NULL, 'Father Umutesi', NULL, '0788000406', 'Mother Umutesi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(44, 6, '5090037026', NULL, NULL, NULL, 'Gilbert', 'Habimana Primary1', 27, 'phone', NULL, NULL, 'Male', '2011-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788000407', 'Mother Habimana', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(45, 6, '5090038026', NULL, NULL, NULL, 'Hellen', 'Uwase Primary1', 27, 'phone', NULL, NULL, 'Female', '2010-11-21', NULL, 1, 'Special needs recorded', 'Father Uwase', NULL, '0788000408', 'Mother Uwase', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(46, 6, '5090039026', NULL, NULL, NULL, 'Ivan', 'Ndayisaba Primary1', 27, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Ndayisaba', NULL, '0788000409', 'Mother Ndayisaba', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(47, 6, '5090040026', NULL, NULL, NULL, 'Joy', 'Umuhoza Primary1', 27, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788000410', 'Mother Umuhoza', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(48, 6, '5090041026', NULL, NULL, NULL, 'Aline', 'Mutoni Primary2', 28, 'phone', NULL, NULL, 'Female', '2009-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788000501', 'Mother Mutoni', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(49, 6, '5090042026', NULL, NULL, NULL, 'Bruno', 'Nkusi Primary2', 28, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788000502', 'Mother Nkusi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(50, 6, '5090043026', NULL, NULL, NULL, 'Cynthia', 'Uwera Primary2', 28, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788000503', 'Mother Uwera', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(51, 6, '5090044026', NULL, NULL, NULL, 'Divine', 'Iradukunda Primary2', 28, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788000504', 'Mother Iradukunda', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(52, 6, '5090045026', NULL, NULL, NULL, 'Eric', 'Manzi Primary2', 28, 'phone', NULL, NULL, 'Male', '2005-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788000505', 'Mother Manzi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(53, 6, '5090046026', NULL, NULL, NULL, 'Fiona', 'Umutesi Primary2', 28, 'phone', NULL, NULL, 'Female', '2004-11-21', NULL, 0, NULL, 'Father Umutesi', NULL, '0788000506', 'Mother Umutesi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(54, 6, '5090047026', NULL, NULL, NULL, 'Gilbert', 'Habimana Primary2', 28, 'phone', NULL, NULL, 'Male', '2003-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788000507', 'Mother Habimana', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(55, 6, '5090048026', NULL, NULL, NULL, 'Hellen', 'Uwase Primary2', 28, 'phone', NULL, NULL, 'Female', '2002-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788000508', 'Mother Uwase', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(56, 6, '5090049026', NULL, NULL, NULL, 'Ivan', 'Ndayisaba Primary2', 28, 'phone', NULL, NULL, 'Male', '2001-11-21', NULL, 0, NULL, 'Father Ndayisaba', NULL, '0788000509', 'Mother Ndayisaba', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(57, 6, '5090050026', NULL, NULL, NULL, 'Joy', 'Umuhoza Primary2', 28, 'phone', NULL, NULL, 'Female', '2000-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788000510', 'Mother Umuhoza', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'inactive', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(58, 6, '5090051026', NULL, NULL, NULL, 'Aline', 'Mutoni Primary3', 29, 'phone', NULL, NULL, 'Female', '2011-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788000601', 'Mother Mutoni', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(59, 6, '5090052026', NULL, NULL, NULL, 'Bruno', 'Nkusi Primary3', 29, 'phone', NULL, NULL, 'Male', '2010-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788000602', 'Mother Nkusi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(60, 6, '5090053026', NULL, NULL, NULL, 'Cynthia', 'Uwera Primary3', 29, 'phone', NULL, NULL, 'Female', '2009-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788000603', 'Mother Uwera', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(61, 6, '5090054026', NULL, NULL, NULL, 'Divine', 'Iradukunda Primary3', 29, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788000604', 'Mother Iradukunda', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(62, 6, '5090055026', NULL, NULL, NULL, 'Eric', 'Manzi Primary3', 29, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788000605', 'Mother Manzi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(63, 6, '5090056026', NULL, NULL, NULL, 'Fiona', 'Umutesi Primary3', 29, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Umutesi', NULL, '0788000606', 'Mother Umutesi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(64, 6, '5090057026', NULL, NULL, NULL, 'Gilbert', 'Habimana Primary3', 29, 'phone', NULL, NULL, 'Male', '2005-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788000607', 'Mother Habimana', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(65, 6, '5090058026', NULL, NULL, NULL, 'Hellen', 'Uwase Primary3', 29, 'phone', NULL, NULL, 'Female', '2004-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788000608', 'Mother Uwase', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(66, 6, '5090059026', NULL, NULL, NULL, 'Ivan', 'Ndayisaba Primary3', 29, 'phone', NULL, NULL, 'Male', '2003-11-21', NULL, 0, NULL, 'Father Ndayisaba', NULL, '0788000609', 'Mother Ndayisaba', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(67, 6, '5090060026', NULL, NULL, NULL, 'Joy', 'Umuhoza Primary3', 29, 'phone', NULL, NULL, 'Female', '2002-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788000610', 'Mother Umuhoza', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(68, 6, '5090061026', NULL, NULL, NULL, 'Aline', 'Mutoni Primary4', 30, 'phone', NULL, NULL, 'Female', '2013-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788000701', 'Mother Mutoni', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(69, 6, '5090062026', NULL, NULL, NULL, 'Bruno', 'Nkusi Primary4', 30, 'phone', NULL, NULL, 'Male', '2012-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788000702', 'Mother Nkusi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(70, 6, '5090063026', NULL, NULL, NULL, 'Cynthia', 'Uwera Primary4', 30, 'phone', NULL, NULL, 'Female', '2011-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788000703', 'Mother Uwera', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(71, 6, '5090064026', NULL, NULL, NULL, 'Divine', 'Iradukunda Primary4', 30, 'phone', NULL, NULL, 'Female', '2010-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788000704', 'Mother Iradukunda', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(72, 6, '5090065026', NULL, NULL, NULL, 'Eric', 'Manzi Primary4', 30, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788000705', 'Mother Manzi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(73, 6, '5090066026', NULL, NULL, NULL, 'Fiona', 'Umutesi Primary4', 30, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Umutesi', NULL, '0788000706', 'Mother Umutesi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(74, 6, '5090067026', NULL, NULL, NULL, 'Gilbert', 'Habimana Primary4', 30, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788000707', 'Mother Habimana', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(75, 6, '5090068026', NULL, NULL, NULL, 'Hellen', 'Uwase Primary4', 30, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788000708', 'Mother Uwase', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(76, 6, '5090069026', NULL, NULL, NULL, 'Ivan', 'Ndayisaba Primary4', 30, 'phone', NULL, NULL, 'Male', '2005-11-21', NULL, 0, NULL, 'Father Ndayisaba', NULL, '0788000709', 'Mother Ndayisaba', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(77, 6, '5090070026', NULL, NULL, NULL, 'Joy', 'Umuhoza Primary4', 30, 'phone', NULL, NULL, 'Female', '2004-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788000710', 'Mother Umuhoza', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(78, 6, '5090071026', NULL, NULL, NULL, 'Aline', 'Mutoni Primary5', 31, 'phone', NULL, NULL, 'Female', '2015-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788000801', 'Mother Mutoni', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(79, 6, '5090072026', NULL, NULL, NULL, 'Bruno', 'Nkusi Primary5', 31, 'phone', NULL, NULL, 'Male', '2014-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788000802', 'Mother Nkusi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(80, 6, '5090073026', NULL, NULL, NULL, 'Cynthia', 'Uwera Primary5', 31, 'phone', NULL, NULL, 'Female', '2013-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788000803', 'Mother Uwera', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(81, 6, '5090074026', NULL, NULL, NULL, 'Divine', 'Iradukunda Primary5', 31, 'phone', NULL, NULL, 'Female', '2012-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788000804', 'Mother Iradukunda', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(82, 6, '5090075026', NULL, NULL, NULL, 'Eric', 'Manzi Primary5', 31, 'phone', NULL, NULL, 'Male', '2011-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788000805', 'Mother Manzi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(83, 6, '5090076026', NULL, NULL, NULL, 'Fiona', 'Umutesi Primary5', 31, 'phone', NULL, NULL, 'Female', '2010-11-21', NULL, 0, NULL, 'Father Umutesi', NULL, '0788000806', 'Mother Umutesi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(84, 6, '5090077026', NULL, NULL, NULL, 'Gilbert', 'Habimana Primary5', 31, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788000807', 'Mother Habimana', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(85, 6, '5090078026', NULL, NULL, NULL, 'Hellen', 'Uwase Primary5', 31, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 1, 'Special needs recorded', 'Father Uwase', NULL, '0788000808', 'Mother Uwase', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(86, 6, '5090079026', NULL, NULL, NULL, 'Ivan', 'Ndayisaba Primary5', 31, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Ndayisaba', NULL, '0788000809', 'Mother Ndayisaba', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(87, 6, '5090080026', NULL, NULL, NULL, 'Joy', 'Umuhoza Primary5', 31, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788000810', 'Mother Umuhoza', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(88, 6, '5090081026', NULL, NULL, NULL, 'Aline', 'Mutoni Primary6', 32, 'phone', NULL, NULL, 'Female', '2017-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788000901', 'Mother Mutoni', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(89, 6, '5090082026', NULL, NULL, NULL, 'Bruno', 'Nkusi Primary6', 32, 'phone', NULL, NULL, 'Male', '2016-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788000902', 'Mother Nkusi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(90, 6, '5090083026', NULL, NULL, NULL, 'Cynthia', 'Uwera Primary6', 32, 'phone', NULL, NULL, 'Female', '2015-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788000903', 'Mother Uwera', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(91, 6, '5090084026', NULL, NULL, NULL, 'Divine', 'Iradukunda Primary6', 32, 'phone', NULL, NULL, 'Female', '2014-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788000904', 'Mother Iradukunda', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(92, 6, '5090085026', NULL, NULL, NULL, 'Eric', 'Manzi Primary6', 32, 'phone', NULL, NULL, 'Male', '2013-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788000905', 'Mother Manzi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(93, 6, '5090086026', NULL, NULL, NULL, 'Fiona', 'Umutesi Primary6', 32, 'phone', NULL, NULL, 'Female', '2012-11-21', NULL, 0, NULL, 'Father Umutesi', NULL, '0788000906', 'Mother Umutesi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(94, 6, '5090087026', NULL, NULL, NULL, 'Gilbert', 'Habimana Primary6', 32, 'phone', NULL, NULL, 'Male', '2011-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788000907', 'Mother Habimana', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(95, 6, '5090088026', NULL, NULL, NULL, 'Hellen', 'Uwase Primary6', 32, 'phone', NULL, NULL, 'Female', '2010-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788000908', 'Mother Uwase', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(96, 6, '5090089026', NULL, NULL, NULL, 'Ivan', 'Ndayisaba Primary6', 32, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Ndayisaba', NULL, '0788000909', 'Mother Ndayisaba', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(97, 6, '5090090026', NULL, NULL, NULL, 'Joy', 'Umuhoza Primary6', 32, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788000910', 'Mother Umuhoza', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(98, 6, '5090091026', NULL, NULL, NULL, 'Aline', 'Mutoni Primary1', 51, 'phone', NULL, NULL, 'Female', '2009-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788001001', 'Mother Mutoni', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(99, 6, '5090092026', NULL, NULL, NULL, 'Bruno', 'Nkusi Primary1', 51, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788001002', 'Mother Nkusi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(100, 6, '5090093026', NULL, NULL, NULL, 'Cynthia', 'Uwera Primary1', 51, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788001003', 'Mother Uwera', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(101, 6, '5090094026', NULL, NULL, NULL, 'Divine', 'Iradukunda Primary1', 51, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788001004', 'Mother Iradukunda', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(102, 6, '5090095026', NULL, NULL, NULL, 'Eric', 'Manzi Primary1', 51, 'phone', NULL, NULL, 'Male', '2005-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788001005', 'Mother Manzi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day');
INSERT INTO `students` (`id`, `school_id`, `student_code`, `password`, `avatar`, `last_login`, `first_name`, `last_name`, `class_id`, `preferred_contact`, `email`, `phone`, `sex`, `dob`, `id_number`, `has_disability`, `disability_details`, `father_name`, `father_email`, `father_phone`, `mother_name`, `mother_email`, `mother_phone`, `guardian_name`, `guardian_phone`, `index_number`, `guardian_email`, `previous_school`, `last_marks_pct`, `academic_level`, `academic_year`, `term`, `year_of_study`, `country`, `province`, `district`, `sector`, `cell`, `village`, `address_line`, `status`, `is_transferred`, `transferred_at`, `transferred_to`, `created_at`, `updated_at`, `disability`, `disability_note`, `previous_marks`, `level`, `ip_address`, `parent_name`, `parent_phone`, `parent_email`, `activated_at`, `activated_by`, `completed_year`, `boarding_status`) VALUES
(103, 6, '5090096026', NULL, NULL, NULL, 'Fiona', 'Umutesi Primary1', 51, 'phone', NULL, NULL, 'Female', '2004-11-21', NULL, 0, NULL, 'Father Umutesi', NULL, '0788001006', 'Mother Umutesi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(104, 6, '5090097026', NULL, NULL, NULL, 'Gilbert', 'Habimana Primary1', 51, 'phone', NULL, NULL, 'Male', '2003-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788001007', 'Mother Habimana', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(105, 6, '5090098026', NULL, NULL, NULL, 'Hellen', 'Uwase Primary1', 51, 'phone', NULL, NULL, 'Female', '2002-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788001008', 'Mother Uwase', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(106, 6, '5090099026', NULL, NULL, NULL, 'Ivan', 'Ndayisaba Primary1', 51, 'phone', NULL, NULL, 'Male', '2001-11-21', NULL, 0, NULL, 'Father Ndayisaba', NULL, '0788001009', 'Mother Ndayisaba', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(107, 6, '5090100026', NULL, NULL, NULL, 'Joy', 'Umuhoza Primary1', 51, 'phone', NULL, NULL, 'Female', '2000-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788001010', 'Mother Umuhoza', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Primary', '2026-2027', 'term_1', 'Primary 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'inactive', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'Primary', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(108, 6, '5090101026', NULL, NULL, NULL, 'Aline', 'Mutoni Senior1', 33, 'phone', NULL, NULL, 'Female', '2011-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788001101', 'Mother Mutoni', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(109, 6, '5090102026', NULL, NULL, NULL, 'Bruno', 'Nkusi Senior1', 33, 'phone', NULL, NULL, 'Male', '2010-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788001102', 'Mother Nkusi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(110, 6, '5090103026', NULL, NULL, NULL, 'Cynthia', 'Uwera Senior1', 33, 'phone', NULL, NULL, 'Female', '2009-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788001103', 'Mother Uwera', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(111, 6, '5090104026', NULL, NULL, NULL, 'Divine', 'Iradukunda Senior1', 33, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788001104', 'Mother Iradukunda', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(112, 6, '5090105026', NULL, NULL, NULL, 'Eric', 'Manzi Senior1', 33, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788001105', 'Mother Manzi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(113, 6, '5090106026', NULL, NULL, NULL, 'Fiona', 'Umutesi Senior1', 33, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Umutesi', NULL, '0788001106', 'Mother Umutesi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(114, 6, '5090107026', NULL, NULL, NULL, 'Gilbert', 'Habimana Senior1', 33, 'phone', NULL, NULL, 'Male', '2005-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788001107', 'Mother Habimana', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(115, 6, '5090108026', NULL, NULL, NULL, 'Hellen', 'Uwase Senior1', 33, 'phone', NULL, NULL, 'Female', '2004-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788001108', 'Mother Uwase', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(116, 6, '5090109026', NULL, NULL, NULL, 'Ivan', 'Ndayisaba Senior1', 33, 'phone', NULL, NULL, 'Male', '2003-11-21', NULL, 0, NULL, 'Father Ndayisaba', NULL, '0788001109', 'Mother Ndayisaba', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(117, 6, '5090110026', NULL, NULL, NULL, 'Joy', 'Umuhoza Senior1', 33, 'phone', NULL, NULL, 'Female', '2002-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788001110', 'Mother Umuhoza', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 1', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(118, 6, '5090111026', NULL, NULL, NULL, 'Aline', 'Mutoni Senior2', 34, 'phone', NULL, NULL, 'Female', '2013-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788001201', 'Mother Mutoni', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(119, 6, '5090112026', NULL, NULL, NULL, 'Bruno', 'Nkusi Senior2', 34, 'phone', NULL, NULL, 'Male', '2012-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788001202', 'Mother Nkusi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(120, 6, '5090113026', NULL, NULL, NULL, 'Cynthia', 'Uwera Senior2', 34, 'phone', NULL, NULL, 'Female', '2011-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788001203', 'Mother Uwera', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(121, 6, '5090114026', NULL, NULL, NULL, 'Divine', 'Iradukunda Senior2', 34, 'phone', NULL, NULL, 'Female', '2010-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788001204', 'Mother Iradukunda', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(122, 6, '5090115026', NULL, NULL, NULL, 'Eric', 'Manzi Senior2', 34, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788001205', 'Mother Manzi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(123, 6, '5090116026', NULL, NULL, NULL, 'Fiona', 'Umutesi Senior2', 34, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Umutesi', NULL, '0788001206', 'Mother Umutesi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(124, 6, '5090117026', NULL, NULL, NULL, 'Gilbert', 'Habimana Senior2', 34, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788001207', 'Mother Habimana', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(125, 6, '5090118026', NULL, NULL, NULL, 'Hellen', 'Uwase Senior2', 34, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 1, 'Special needs recorded', 'Father Uwase', NULL, '0788001208', 'Mother Uwase', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(126, 6, '5090119026', NULL, NULL, NULL, 'Ivan', 'Ndayisaba Senior2', 34, 'phone', NULL, NULL, 'Male', '2005-11-21', NULL, 0, NULL, 'Father Ndayisaba', NULL, '0788001209', 'Mother Ndayisaba', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(127, 6, '5090120026', NULL, NULL, NULL, 'Joy', 'Umuhoza Senior2', 34, 'phone', NULL, NULL, 'Female', '2004-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788001210', 'Mother Umuhoza', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 2', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(128, 6, '5090121026', NULL, NULL, NULL, 'Aline', 'Mutoni Senior3', 35, 'phone', NULL, NULL, 'Female', '2015-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788001301', 'Mother Mutoni', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(129, 6, '5090122026', NULL, NULL, NULL, 'Bruno', 'Nkusi Senior3', 35, 'phone', NULL, NULL, 'Male', '2014-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788001302', 'Mother Nkusi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(130, 6, '5090123026', NULL, NULL, NULL, 'Cynthia', 'Uwera Senior3', 35, 'phone', NULL, NULL, 'Female', '2013-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788001303', 'Mother Uwera', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(131, 6, '5090124026', NULL, NULL, NULL, 'Divine', 'Iradukunda Senior3', 35, 'phone', NULL, NULL, 'Female', '2012-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788001304', 'Mother Iradukunda', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(132, 6, '5090125026', NULL, NULL, NULL, 'Eric', 'Manzi Senior3', 35, 'phone', NULL, NULL, 'Male', '2011-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788001305', 'Mother Manzi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(133, 6, '5090126026', NULL, NULL, NULL, 'Fiona', 'Umutesi Senior3', 35, 'phone', NULL, NULL, 'Female', '2010-11-21', NULL, 0, NULL, 'Father Umutesi', NULL, '0788001306', 'Mother Umutesi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(134, 6, '5090127026', NULL, NULL, NULL, 'Gilbert', 'Habimana Senior3', 35, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788001307', 'Mother Habimana', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(135, 6, '5090128026', NULL, NULL, NULL, 'Hellen', 'Uwase Senior3', 35, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788001308', 'Mother Uwase', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(136, 6, '5090129026', NULL, NULL, NULL, 'Ivan', 'Ndayisaba Senior3', 35, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Ndayisaba', NULL, '0788001309', 'Mother Ndayisaba', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(137, 6, '5090130026', NULL, NULL, NULL, 'Joy', 'Umuhoza Senior3', 35, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788001310', 'Mother Umuhoza', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'O_Level', '2026-2027', 'term_1', 'Senior 3', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 22:46:23', '2026-11-25 15:19:51', 'none', NULL, NULL, 'O_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(390, 6, '5090131026', NULL, NULL, NULL, 'Patrick', 'Habimana PCB-Senior4', 67, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788000401', 'Mother Habimana', NULL, '0722000401', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(391, 6, '5090132026', NULL, NULL, NULL, 'Sandrine', 'Iradukunda PCB-Senior4', 67, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788000402', 'Mother Iradukunda', NULL, '0722000402', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(392, 6, '5090133026', NULL, NULL, NULL, 'Thierry', 'Manzi PCB-Senior4', 67, 'phone', NULL, NULL, 'Male', '2010-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788000403', 'Mother Manzi', NULL, '0722000403', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(393, 6, '5090134026', NULL, NULL, NULL, 'Ursula', 'Umuhoza PCB-Senior4', 67, 'phone', NULL, NULL, 'Female', '2009-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788000404', 'Mother Umuhoza', NULL, '0722000404', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(394, 6, '5090135026', NULL, NULL, NULL, 'Vincent', 'Rwigema PCB-Senior4', 67, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Rwigema', NULL, '0788000405', 'Mother Rwigema', NULL, '0722000405', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(395, 6, '5090136026', NULL, NULL, NULL, 'Winnie', 'Uwera PCB-Senior4', 67, 'phone', NULL, NULL, 'Female', '2010-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788000406', 'Mother Uwera', NULL, '0722000406', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(396, 6, '5090137026', NULL, NULL, NULL, 'Yves', 'Nkusi PCB-Senior4', 67, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788000407', 'Mother Nkusi', NULL, '0722000407', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(397, 6, '5090138026', NULL, NULL, NULL, 'Zelda', 'Uwase PCB-Senior4', 67, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788000408', 'Mother Uwase', NULL, '0722000408', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(398, 6, '5090139026', NULL, NULL, NULL, 'Arthur', 'Mutoni PCB-Senior4', 67, 'phone', NULL, NULL, 'Male', '2010-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788000409', 'Mother Mutoni', NULL, '0722000409', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(399, 6, '5090140026', NULL, NULL, NULL, 'Beatrice', 'Kagabo PCB-Senior4', 67, 'phone', NULL, NULL, 'Female', '2009-11-21', NULL, 0, NULL, 'Father Kagabo', NULL, '0788000410', 'Mother Kagabo', NULL, '0722000410', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(400, 6, '5090141026', NULL, NULL, NULL, 'Patrick', 'Habimana MCE-Senior4', 70, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788000501', 'Mother Habimana', NULL, '0722000501', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(401, 6, '5090142026', NULL, NULL, NULL, 'Sandrine', 'Iradukunda MCE-Senior4', 70, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788000502', 'Mother Iradukunda', NULL, '0722000502', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(402, 6, '5090143026', NULL, NULL, NULL, 'Thierry', 'Manzi MCE-Senior4', 70, 'phone', NULL, NULL, 'Male', '2010-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788000503', 'Mother Manzi', NULL, '0722000503', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(403, 6, '5090144026', NULL, NULL, NULL, 'Ursula', 'Umuhoza MCE-Senior4', 70, 'phone', NULL, NULL, 'Female', '2009-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788000504', 'Mother Umuhoza', NULL, '0722000504', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(404, 6, '5090145026', NULL, NULL, NULL, 'Vincent', 'Rwigema MCE-Senior4', 70, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Rwigema', NULL, '0788000505', 'Mother Rwigema', NULL, '0722000505', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(405, 6, '5090146026', NULL, NULL, NULL, 'Winnie', 'Uwera MCE-Senior4', 70, 'phone', NULL, NULL, 'Female', '2010-11-21', NULL, 1, 'Special needs recorded', 'Father Uwera', NULL, '0788000506', 'Mother Uwera', NULL, '0722000506', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(406, 6, '5090147026', NULL, NULL, NULL, 'Yves', 'Nkusi MCE-Senior4', 70, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788000507', 'Mother Nkusi', NULL, '0722000507', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(407, 6, '5090148026', NULL, NULL, NULL, 'Zelda', 'Uwase MCE-Senior4', 70, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788000508', 'Mother Uwase', NULL, '0722000508', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(408, 6, '5090149026', NULL, NULL, NULL, 'Arthur', 'Mutoni MCE-Senior4', 70, 'phone', NULL, NULL, 'Male', '2010-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788000509', 'Mother Mutoni', NULL, '0722000509', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(409, 6, '5090150026', NULL, NULL, NULL, 'Beatrice', 'Kagabo MCE-Senior4', 70, 'phone', NULL, NULL, 'Female', '2009-11-21', NULL, 0, NULL, 'Father Kagabo', NULL, '0788000510', 'Mother Kagabo', NULL, '0722000510', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(410, 6, '5090151026', NULL, NULL, NULL, 'Patrick', 'Habimana PCM-Senior4', 71, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788000601', 'Mother Habimana', NULL, '0722000601', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(411, 6, '5090152026', NULL, NULL, NULL, 'Sandrine', 'Iradukunda PCM-Senior4', 71, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788000602', 'Mother Iradukunda', NULL, '0722000602', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(412, 6, '5090153026', NULL, NULL, NULL, 'Thierry', 'Manzi PCM-Senior4', 71, 'phone', NULL, NULL, 'Male', '2010-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788000603', 'Mother Manzi', NULL, '0722000603', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(413, 6, '5090154026', NULL, NULL, NULL, 'Ursula', 'Umuhoza PCM-Senior4', 71, 'phone', NULL, NULL, 'Female', '2009-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788000604', 'Mother Umuhoza', NULL, '0722000604', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(414, 6, '5090155026', NULL, NULL, NULL, 'Vincent', 'Rwigema PCM-Senior4', 71, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Rwigema', NULL, '0788000605', 'Mother Rwigema', NULL, '0722000605', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(415, 6, '5090156026', NULL, NULL, NULL, 'Winnie', 'Uwera PCM-Senior4', 71, 'phone', NULL, NULL, 'Female', '2010-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788000606', 'Mother Uwera', NULL, '0722000606', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(416, 6, '5090157026', NULL, NULL, NULL, 'Yves', 'Nkusi PCM-Senior4', 71, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788000607', 'Mother Nkusi', NULL, '0722000607', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(417, 6, '5090158026', NULL, NULL, NULL, 'Zelda', 'Uwase PCM-Senior4', 71, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788000608', 'Mother Uwase', NULL, '0722000608', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(418, 6, '5090159026', NULL, NULL, NULL, 'Arthur', 'Mutoni PCM-Senior4', 71, 'phone', NULL, NULL, 'Male', '2010-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788000609', 'Mother Mutoni', NULL, '0722000609', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(419, 6, '5090160026', NULL, NULL, NULL, 'Beatrice', 'Kagabo PCM-Senior4', 71, 'phone', NULL, NULL, 'Female', '2009-11-21', NULL, 0, NULL, 'Father Kagabo', NULL, '0788000610', 'Mother Kagabo', NULL, '0722000610', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'inactive', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(420, 6, '5090161026', NULL, NULL, NULL, 'Patrick', 'Habimana MEG-Senior4', 69, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788000701', 'Mother Habimana', NULL, '0722000701', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(421, 6, '5090162026', NULL, NULL, NULL, 'Sandrine', 'Iradukunda MEG-Senior4', 69, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788000702', 'Mother Iradukunda', NULL, '0722000702', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(422, 6, '5090163026', NULL, NULL, NULL, 'Thierry', 'Manzi MEG-Senior4', 69, 'phone', NULL, NULL, 'Male', '2010-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788000703', 'Mother Manzi', NULL, '0722000703', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(423, 6, '5090164026', NULL, NULL, NULL, 'Ursula', 'Umuhoza MEG-Senior4', 69, 'phone', NULL, NULL, 'Female', '2009-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788000704', 'Mother Umuhoza', NULL, '0722000704', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(424, 6, '5090165026', NULL, NULL, NULL, 'Vincent', 'Rwigema MEG-Senior4', 69, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Rwigema', NULL, '0788000705', 'Mother Rwigema', NULL, '0722000705', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(425, 6, '5090166026', NULL, NULL, NULL, 'Winnie', 'Uwera MEG-Senior4', 69, 'phone', NULL, NULL, 'Female', '2010-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788000706', 'Mother Uwera', NULL, '0722000706', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(426, 6, '5090167026', NULL, NULL, NULL, 'Yves', 'Nkusi MEG-Senior4', 69, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788000707', 'Mother Nkusi', NULL, '0722000707', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(427, 6, '5090168026', NULL, NULL, NULL, 'Zelda', 'Uwase MEG-Senior4', 69, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788000708', 'Mother Uwase', NULL, '0722000708', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(428, 6, '5090169026', NULL, NULL, NULL, 'Arthur', 'Mutoni MEG-Senior4', 69, 'phone', NULL, NULL, 'Male', '2010-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788000709', 'Mother Mutoni', NULL, '0722000709', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(429, 6, '5090170026', NULL, NULL, NULL, 'Beatrice', 'Kagabo MEG-Senior4', 69, 'phone', NULL, NULL, 'Female', '2009-11-21', NULL, 0, NULL, 'Father Kagabo', NULL, '0788000710', 'Mother Kagabo', NULL, '0722000710', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 4', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(430, 6, '5090171026', NULL, NULL, NULL, 'Patrick', 'Habimana MCB-Senior5', 72, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788000801', 'Mother Habimana', NULL, '0722000801', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(431, 6, '5090172026', NULL, NULL, NULL, 'Sandrine', 'Iradukunda MCB-Senior5', 72, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788000802', 'Mother Iradukunda', NULL, '0722000802', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(432, 6, '5090173026', NULL, NULL, NULL, 'Thierry', 'Manzi MCB-Senior5', 72, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788000803', 'Mother Manzi', NULL, '0722000803', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(433, 6, '5090174026', NULL, NULL, NULL, 'Ursula', 'Umuhoza MCB-Senior5', 72, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788000804', 'Mother Umuhoza', NULL, '0722000804', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(434, 6, '5090175026', NULL, NULL, NULL, 'Vincent', 'Rwigema MCB-Senior5', 72, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Rwigema', NULL, '0788000805', 'Mother Rwigema', NULL, '0722000805', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(435, 6, '5090176026', NULL, NULL, NULL, 'Winnie', 'Uwera MCB-Senior5', 72, 'phone', NULL, NULL, 'Female', '2009-11-21', NULL, 1, 'Special needs recorded', 'Father Uwera', NULL, '0788000806', 'Mother Uwera', NULL, '0722000806', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(436, 6, '5090177026', NULL, NULL, NULL, 'Yves', 'Nkusi MCB-Senior5', 72, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788000807', 'Mother Nkusi', NULL, '0722000807', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(437, 6, '5090178026', NULL, NULL, NULL, 'Zelda', 'Uwase MCB-Senior5', 72, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788000808', 'Mother Uwase', NULL, '0722000808', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(438, 6, '5090179026', NULL, NULL, NULL, 'Arthur', 'Mutoni MCB-Senior5', 72, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788000809', 'Mother Mutoni', NULL, '0722000809', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(439, 6, '5090180026', NULL, NULL, NULL, 'Beatrice', 'Kagabo MCB-Senior5', 72, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Kagabo', NULL, '0788000810', 'Mother Kagabo', NULL, '0722000810', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(440, 6, '5090181026', NULL, NULL, NULL, 'Patrick', 'Habimana PCB-Senior5', 73, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788000901', 'Mother Habimana', NULL, '0722000901', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(441, 6, '5090182026', NULL, NULL, NULL, 'Sandrine', 'Iradukunda PCB-Senior5', 73, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788000902', 'Mother Iradukunda', NULL, '0722000902', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(442, 6, '5090183026', NULL, NULL, NULL, 'Thierry', 'Manzi PCB-Senior5', 73, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788000903', 'Mother Manzi', NULL, '0722000903', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(443, 6, '5090184026', NULL, NULL, NULL, 'Ursula', 'Umuhoza PCB-Senior5', 73, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788000904', 'Mother Umuhoza', NULL, '0722000904', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(444, 6, '5090185026', NULL, NULL, NULL, 'Vincent', 'Rwigema PCB-Senior5', 73, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Rwigema', NULL, '0788000905', 'Mother Rwigema', NULL, '0722000905', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(445, 6, '5090186026', NULL, NULL, NULL, 'Winnie', 'Uwera PCB-Senior5', 73, 'phone', NULL, NULL, 'Female', '2009-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788000906', 'Mother Uwera', NULL, '0722000906', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(446, 6, '5090187026', NULL, NULL, NULL, 'Yves', 'Nkusi PCB-Senior5', 73, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788000907', 'Mother Nkusi', NULL, '0722000907', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(447, 6, '5090188026', NULL, NULL, NULL, 'Zelda', 'Uwase PCB-Senior5', 73, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788000908', 'Mother Uwase', NULL, '0722000908', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(448, 6, '5090189026', NULL, NULL, NULL, 'Arthur', 'Mutoni PCB-Senior5', 73, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788000909', 'Mother Mutoni', NULL, '0722000909', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(449, 6, '5090190026', NULL, NULL, NULL, 'Beatrice', 'Kagabo PCB-Senior5', 73, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Kagabo', NULL, '0788000910', 'Mother Kagabo', NULL, '0722000910', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(450, 6, '5090191026', NULL, NULL, NULL, 'Patrick', 'Habimana MCE-Senior5', 75, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788001001', 'Mother Habimana', NULL, '0722001001', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day');
INSERT INTO `students` (`id`, `school_id`, `student_code`, `password`, `avatar`, `last_login`, `first_name`, `last_name`, `class_id`, `preferred_contact`, `email`, `phone`, `sex`, `dob`, `id_number`, `has_disability`, `disability_details`, `father_name`, `father_email`, `father_phone`, `mother_name`, `mother_email`, `mother_phone`, `guardian_name`, `guardian_phone`, `index_number`, `guardian_email`, `previous_school`, `last_marks_pct`, `academic_level`, `academic_year`, `term`, `year_of_study`, `country`, `province`, `district`, `sector`, `cell`, `village`, `address_line`, `status`, `is_transferred`, `transferred_at`, `transferred_to`, `created_at`, `updated_at`, `disability`, `disability_note`, `previous_marks`, `level`, `ip_address`, `parent_name`, `parent_phone`, `parent_email`, `activated_at`, `activated_by`, `completed_year`, `boarding_status`) VALUES
(451, 6, '5090192026', NULL, NULL, NULL, 'Sandrine', 'Iradukunda MCE-Senior5', 75, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788001002', 'Mother Iradukunda', NULL, '0722001002', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(452, 6, '5090193026', NULL, NULL, NULL, 'Thierry', 'Manzi MCE-Senior5', 75, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788001003', 'Mother Manzi', NULL, '0722001003', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(453, 6, '5090194026', NULL, NULL, NULL, 'Ursula', 'Umuhoza MCE-Senior5', 75, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788001004', 'Mother Umuhoza', NULL, '0722001004', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(454, 6, '5090195026', NULL, NULL, NULL, 'Vincent', 'Rwigema MCE-Senior5', 75, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Rwigema', NULL, '0788001005', 'Mother Rwigema', NULL, '0722001005', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(455, 6, '5090196026', NULL, NULL, NULL, 'Winnie', 'Uwera MCE-Senior5', 75, 'phone', NULL, NULL, 'Female', '2009-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788001006', 'Mother Uwera', NULL, '0722001006', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(456, 6, '5090197026', NULL, NULL, NULL, 'Yves', 'Nkusi MCE-Senior5', 75, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788001007', 'Mother Nkusi', NULL, '0722001007', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(457, 6, '5090198026', NULL, NULL, NULL, 'Zelda', 'Uwase MCE-Senior5', 75, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788001008', 'Mother Uwase', NULL, '0722001008', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(458, 6, '5090199026', NULL, NULL, NULL, 'Arthur', 'Mutoni MCE-Senior5', 75, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788001009', 'Mother Mutoni', NULL, '0722001009', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(459, 6, '5090200026', NULL, NULL, NULL, 'Beatrice', 'Kagabo MCE-Senior5', 75, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Kagabo', NULL, '0788001010', 'Mother Kagabo', NULL, '0722001010', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'inactive', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(460, 6, '5090201026', NULL, NULL, NULL, 'Patrick', 'Habimana PCM-Senior5', 76, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788001101', 'Mother Habimana', NULL, '0722001101', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(461, 6, '5090202026', NULL, NULL, NULL, 'Sandrine', 'Iradukunda PCM-Senior5', 76, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788001102', 'Mother Iradukunda', NULL, '0722001102', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(462, 6, '5090203026', NULL, NULL, NULL, 'Thierry', 'Manzi PCM-Senior5', 76, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788001103', 'Mother Manzi', NULL, '0722001103', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(463, 6, '5090204026', NULL, NULL, NULL, 'Ursula', 'Umuhoza PCM-Senior5', 76, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788001104', 'Mother Umuhoza', NULL, '0722001104', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(464, 6, '5090205026', NULL, NULL, NULL, 'Vincent', 'Rwigema PCM-Senior5', 76, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Rwigema', NULL, '0788001105', 'Mother Rwigema', NULL, '0722001105', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(465, 6, '5090206026', NULL, NULL, NULL, 'Winnie', 'Uwera PCM-Senior5', 76, 'phone', NULL, NULL, 'Female', '2009-11-21', NULL, 1, 'Special needs recorded', 'Father Uwera', NULL, '0788001106', 'Mother Uwera', NULL, '0722001106', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(466, 6, '5090207026', NULL, NULL, NULL, 'Yves', 'Nkusi PCM-Senior5', 76, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788001107', 'Mother Nkusi', NULL, '0722001107', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(467, 6, '5090208026', NULL, NULL, NULL, 'Zelda', 'Uwase PCM-Senior5', 76, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788001108', 'Mother Uwase', NULL, '0722001108', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(468, 6, '5090209026', NULL, NULL, NULL, 'Arthur', 'Mutoni PCM-Senior5', 76, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788001109', 'Mother Mutoni', NULL, '0722001109', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(469, 6, '5090210026', NULL, NULL, NULL, 'Beatrice', 'Kagabo PCM-Senior5', 76, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Kagabo', NULL, '0788001110', 'Mother Kagabo', NULL, '0722001110', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(470, 6, '5090211026', NULL, NULL, NULL, 'Patrick', 'Habimana MEG-Senior5', 74, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788001201', 'Mother Habimana', NULL, '0722001201', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(471, 6, '5090212026', NULL, NULL, NULL, 'Sandrine', 'Iradukunda MEG-Senior5', 74, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788001202', 'Mother Iradukunda', NULL, '0722001202', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(472, 6, '5090213026', NULL, NULL, NULL, 'Thierry', 'Manzi MEG-Senior5', 74, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788001203', 'Mother Manzi', NULL, '0722001203', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(473, 6, '5090214026', NULL, NULL, NULL, 'Ursula', 'Umuhoza MEG-Senior5', 74, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788001204', 'Mother Umuhoza', NULL, '0722001204', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(474, 6, '5090215026', NULL, NULL, NULL, 'Vincent', 'Rwigema MEG-Senior5', 74, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Rwigema', NULL, '0788001205', 'Mother Rwigema', NULL, '0722001205', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(475, 6, '5090216026', NULL, NULL, NULL, 'Winnie', 'Uwera MEG-Senior5', 74, 'phone', NULL, NULL, 'Female', '2009-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788001206', 'Mother Uwera', NULL, '0722001206', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(476, 6, '5090217026', NULL, NULL, NULL, 'Yves', 'Nkusi MEG-Senior5', 74, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788001207', 'Mother Nkusi', NULL, '0722001207', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(477, 6, '5090218026', NULL, NULL, NULL, 'Zelda', 'Uwase MEG-Senior5', 74, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788001208', 'Mother Uwase', NULL, '0722001208', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(478, 6, '5090219026', NULL, NULL, NULL, 'Arthur', 'Mutoni MEG-Senior5', 74, 'phone', NULL, NULL, 'Male', '2009-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788001209', 'Mother Mutoni', NULL, '0722001209', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(479, 6, '5090220026', NULL, NULL, NULL, 'Beatrice', 'Kagabo MEG-Senior5', 74, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Kagabo', NULL, '0788001210', 'Mother Kagabo', NULL, '0722001210', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 5', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(480, 6, '5090221026', NULL, NULL, NULL, 'Patrick', 'Habimana MCB-Senior6', 77, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788001301', 'Mother Habimana', NULL, '0722001301', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(481, 6, '5090222026', NULL, NULL, NULL, 'Sandrine', 'Iradukunda MCB-Senior6', 77, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788001302', 'Mother Iradukunda', NULL, '0722001302', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(482, 6, '5090223026', NULL, NULL, NULL, 'Thierry', 'Manzi MCB-Senior6', 77, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788001303', 'Mother Manzi', NULL, '0722001303', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(483, 6, '5090224026', NULL, NULL, NULL, 'Ursula', 'Umuhoza MCB-Senior6', 77, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788001304', 'Mother Umuhoza', NULL, '0722001304', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(484, 6, '5090225026', NULL, NULL, NULL, 'Vincent', 'Rwigema MCB-Senior6', 77, 'phone', NULL, NULL, 'Male', '2006-11-21', NULL, 0, NULL, 'Father Rwigema', NULL, '0788001305', 'Mother Rwigema', NULL, '0722001305', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(485, 6, '5090226026', NULL, NULL, NULL, 'Winnie', 'Uwera MCB-Senior6', 77, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788001306', 'Mother Uwera', NULL, '0722001306', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(486, 6, '5090227026', NULL, NULL, NULL, 'Yves', 'Nkusi MCB-Senior6', 77, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788001307', 'Mother Nkusi', NULL, '0722001307', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(487, 6, '5090228026', NULL, NULL, NULL, 'Zelda', 'Uwase MCB-Senior6', 77, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788001308', 'Mother Uwase', NULL, '0722001308', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(488, 6, '5090229026', NULL, NULL, NULL, 'Arthur', 'Mutoni MCB-Senior6', 77, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788001309', 'Mother Mutoni', NULL, '0722001309', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(489, 6, '5090230026', NULL, NULL, NULL, 'Beatrice', 'Kagabo MCB-Senior6', 77, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Kagabo', NULL, '0788001310', 'Mother Kagabo', NULL, '0722001310', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(490, 6, '5090231026', NULL, NULL, NULL, 'Patrick', 'Habimana PCB-Senior6', 78, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788001401', 'Mother Habimana', NULL, '0722001401', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(491, 6, '5090232026', NULL, NULL, NULL, 'Sandrine', 'Iradukunda PCB-Senior6', 78, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788001402', 'Mother Iradukunda', NULL, '0722001402', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(492, 6, '5090233026', NULL, NULL, NULL, 'Thierry', 'Manzi PCB-Senior6', 78, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788001403', 'Mother Manzi', NULL, '0722001403', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(493, 6, '5090234026', NULL, NULL, NULL, 'Ursula', 'Umuhoza PCB-Senior6', 78, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788001404', 'Mother Umuhoza', NULL, '0722001404', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(494, 6, '5090235026', NULL, NULL, NULL, 'Vincent', 'Rwigema PCB-Senior6', 78, 'phone', NULL, NULL, 'Male', '2006-11-21', NULL, 0, NULL, 'Father Rwigema', NULL, '0788001405', 'Mother Rwigema', NULL, '0722001405', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(495, 6, '5090236026', NULL, NULL, NULL, 'Winnie', 'Uwera PCB-Senior6', 78, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 1, 'Special needs recorded', 'Father Uwera', NULL, '0788001406', 'Mother Uwera', NULL, '0722001406', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(496, 6, '5090237026', NULL, NULL, NULL, 'Yves', 'Nkusi PCB-Senior6', 78, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788001407', 'Mother Nkusi', NULL, '0722001407', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(497, 6, '5090238026', NULL, NULL, NULL, 'Zelda', 'Uwase PCB-Senior6', 78, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788001408', 'Mother Uwase', NULL, '0722001408', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(498, 6, '5090239026', NULL, NULL, NULL, 'Arthur', 'Mutoni PCB-Senior6', 78, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788001409', 'Mother Mutoni', NULL, '0722001409', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(499, 6, '5090240026', NULL, NULL, NULL, 'Beatrice', 'Kagabo PCB-Senior6', 78, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Kagabo', NULL, '0788001410', 'Mother Kagabo', NULL, '0722001410', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'inactive', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(500, 6, '5090241026', NULL, NULL, NULL, 'Patrick', 'Habimana MCE-Senior6', 80, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788001501', 'Mother Habimana', NULL, '0722001501', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(501, 6, '5090242026', NULL, NULL, NULL, 'Sandrine', 'Iradukunda MCE-Senior6', 80, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788001502', 'Mother Iradukunda', NULL, '0722001502', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(503, 6, '5090244026', NULL, NULL, NULL, 'Ursula', 'Umuhoza MCE-Senior6', 80, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788001504', 'Mother Umuhoza', NULL, '0722001504', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(504, 6, '5090245026', NULL, NULL, NULL, 'Vincent', 'Rwigema MCE-Senior6', 80, 'phone', NULL, NULL, 'Male', '2006-11-21', NULL, 0, NULL, 'Father Rwigema', NULL, '0788001505', 'Mother Rwigema', NULL, '0722001505', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(505, 6, '5090246026', NULL, NULL, NULL, 'Winnie', 'Uwera MCE-Senior6', 80, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788001506', 'Mother Uwera', NULL, '0722001506', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(506, 6, '5090247026', NULL, NULL, NULL, 'Yves', 'Nkusi MCE-Senior6', 80, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788001507', 'Mother Nkusi', NULL, '0722001507', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(507, 6, '5090248026', NULL, NULL, NULL, 'Zelda', 'Uwase MCE-Senior6', 80, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788001508', 'Mother Uwase', NULL, '0722001508', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(508, 6, '5090249026', NULL, NULL, NULL, 'Arthur', 'Mutoni MCE-Senior6', 80, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788001509', 'Mother Mutoni', NULL, '0722001509', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(509, 6, '5090250026', NULL, NULL, NULL, 'Beatrice', 'Kagabo MCE-Senior6', 80, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Kagabo', NULL, '0788001510', 'Mother Kagabo', NULL, '0722001510', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(510, 6, '5090251026', NULL, NULL, NULL, 'Patrick', 'Habimana PCM-Senior6', 81, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788001601', 'Mother Habimana', NULL, '0722001601', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(511, 6, '5090252026', NULL, NULL, NULL, 'Sandrine', 'Iradukunda PCM-Senior6', 81, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788001602', 'Mother Iradukunda', NULL, '0722001602', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(512, 6, '5090253026', NULL, NULL, NULL, 'Thierry', 'Manzi PCM-Senior6', 81, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788001603', 'Mother Manzi', NULL, '0722001603', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(513, 6, '5090254026', NULL, NULL, NULL, 'Ursula', 'Umuhoza PCM-Senior6', 81, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788001604', 'Mother Umuhoza', NULL, '0722001604', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(514, 6, '5090255026', NULL, NULL, NULL, 'Vincent', 'Rwigema PCM-Senior6', 81, 'phone', NULL, NULL, 'Male', '2006-11-21', NULL, 0, NULL, 'Father Rwigema', NULL, '0788001605', 'Mother Rwigema', NULL, '0722001605', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(515, 6, '5090256026', NULL, NULL, NULL, 'Winnie', 'Uwera PCM-Senior6', 81, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 0, NULL, 'Father Uwera', NULL, '0788001606', 'Mother Uwera', NULL, '0722001606', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(516, 6, '5090257026', NULL, NULL, NULL, 'Yves', 'Nkusi PCM-Senior6', 81, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788001607', 'Mother Nkusi', NULL, '0722001607', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(517, 6, '5090258026', NULL, NULL, NULL, 'Zelda', 'Uwase PCM-Senior6', 81, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788001608', 'Mother Uwase', NULL, '0722001608', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(518, 6, '5090259026', NULL, NULL, NULL, 'Arthur', 'Mutoni PCM-Senior6', 81, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788001609', 'Mother Mutoni', NULL, '0722001609', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(519, 6, '5090260026', NULL, NULL, NULL, 'Beatrice', 'Kagabo PCM-Senior6', 81, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Kagabo', NULL, '0788001610', 'Mother Kagabo', NULL, '0722001610', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(520, 6, '5090261026', NULL, NULL, NULL, 'Patrick', 'Habimana MEG-Senior6', 79, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Habimana', NULL, '0788001701', 'Mother Habimana', NULL, '0722001701', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(521, 6, '5090262026', NULL, NULL, NULL, 'Sandrine', 'Iradukunda MEG-Senior6', 79, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Iradukunda', NULL, '0788001702', 'Mother Iradukunda', NULL, '0722001702', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(522, 6, '5090263026', NULL, NULL, NULL, 'Thierry', 'Manzi MEG-Senior6', 79, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788001703', 'Mother Manzi', NULL, '0722001703', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(523, 6, '5090264026', NULL, NULL, NULL, 'Ursula', 'Umuhoza MEG-Senior6', 79, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Umuhoza', NULL, '0788001704', 'Mother Umuhoza', NULL, '0722001704', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(524, 6, '5090265026', NULL, NULL, NULL, 'Vincent', 'Rwigema MEG-Senior6', 79, 'phone', NULL, NULL, 'Male', '2006-11-21', NULL, 0, NULL, 'Father Rwigema', NULL, '0788001705', 'Mother Rwigema', NULL, '0722001705', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(525, 6, '5090266026', NULL, NULL, NULL, 'Winnie', 'Uwera MEG-Senior6', 79, 'phone', NULL, NULL, 'Female', '2008-11-21', NULL, 1, 'Special needs recorded', 'Father Uwera', NULL, '0788001706', 'Mother Uwera', NULL, '0722001706', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(526, 6, '5090267026', NULL, NULL, NULL, 'Yves', 'Nkusi MEG-Senior6', 79, 'phone', NULL, NULL, 'Male', '2007-11-21', NULL, 0, NULL, 'Father Nkusi', NULL, '0788001707', 'Mother Nkusi', NULL, '0722001707', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(527, 6, '5090268026', NULL, NULL, NULL, 'Zelda', 'Uwase MEG-Senior6', 79, 'phone', NULL, NULL, 'Female', '2006-11-21', NULL, 0, NULL, 'Father Uwase', NULL, '0788001708', 'Mother Uwase', NULL, '0722001708', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(528, 6, '5090269026', NULL, NULL, NULL, 'Arthur', 'Mutoni MEG-Senior6', 79, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Mutoni', NULL, '0788001709', 'Mother Mutoni', NULL, '0722001709', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-25 15:19:51', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(529, 6, '5090270026', '$2y$10$NEsjRgRtUoY.cYgWKGExbeRZPVUCOjlCH0LDgDLFAxGfSVKuz6KXy', NULL, '2026-11-29 03:23:37', 'Beatrice', 'Kagabo MEG-Senior6', 79, 'phone', NULL, NULL, 'Female', '2007-11-21', NULL, 0, NULL, 'Father Kagabo', NULL, '0788001710', 'Mother Kagabo', NULL, '0722001710', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-29 03:23:37', 'none', NULL, NULL, 'A_Level', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(530, 6, '509872026', '$2y$10$ndLGKVz4OyUO35WN.OitFOtER3cOhgxVkeOPEes5lCku1cOYAOrGm', 'uploads/students/s6_530_1795528445.jpg', '2026-11-29 03:31:22', 'David', 'test', 24, 'phone', '', '', 'Male', '2020-01-01', '1200780071198016', 0, '', 'David Nzasengamungu kabamba', 'dnzasengamungu@gmail.com', '0798393592', 'uwase karangwa', '', '', '', '', '', '', '', NULL, 'Nursery', '2026-2027', 'term_1', 'Nursery 1', 'Rwanda', 'Southern Province', 'Muhanga', 'Nyamabuye', 'karambo', 'karambo', '0', 'active', 0, NULL, NULL, '2026-11-23 18:22:37', '2026-11-29 03:31:22', 'none', NULL, NULL, 'Nursery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(531, 6, '5074712026', '$2y$10$.jAR18Kdg3RC5OLc2Y8tj.Xbsh47/tkC20UoZInTbJUL4LxAWNDq6', NULL, '2026-11-29 03:46:11', 'kayumba', 'david', 67, 'email', '', '0723245464', 'Male', '2008-11-29', NULL, 0, NULL, 'kayumba elise', 'nzasengamungudavid@gmail.com', '0798393592', 'kayumba monique', '', '', '', '', NULL, '', '', NULL, NULL, NULL, NULL, NULL, 'Rwanda', 'Southern Province', 'Ruhango', 'Ruhango', 'Tambwe', 'Rugondo', '', 'inactive', 0, NULL, NULL, '2026-11-29 03:43:18', '2026-11-29 03:46:11', 'none', '', '', 'A_Level', '::1', NULL, NULL, NULL, NULL, NULL, NULL, 'day'),
(532, 6, '5087012026', '$2y$10$okOju0Ish.A8cbT.zY1ys.eA9Bj/MPBHLZbngz9laVqU6U13YLA5a', NULL, '2026-11-29 04:05:20', 'irumva', 'ephrone', 67, 'phone', '', '', 'Male', '2010-02-28', NULL, 0, NULL, 'mwenyemari elise', '', '+250723245464', 'minka safari', '', '', '', '', NULL, '', '', NULL, NULL, NULL, NULL, NULL, 'Rwanda', 'Southern Province', 'Huye', 'Huye', 'Kabutare', 'Kaminuza', '', 'inactive', 0, NULL, NULL, '2026-11-29 04:04:38', '2026-11-29 04:14:59', 'none', '', '', 'A_Level', '::1', NULL, NULL, NULL, NULL, NULL, NULL, 'boarding');

-- --------------------------------------------------------

--
-- Table structure for table `students_deleted`
--

CREATE TABLE `students_deleted` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_code` varchar(40) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `first_name` varchar(80) DEFAULT NULL,
  `last_name` varchar(80) DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `preferred_contact` enum('phone','email') NOT NULL DEFAULT 'phone',
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `sex` enum('Male','Female') DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `id_number` varchar(60) DEFAULT NULL,
  `has_disability` tinyint(1) NOT NULL DEFAULT 0,
  `disability_details` text DEFAULT NULL,
  `father_name` varchar(150) DEFAULT NULL,
  `father_email` varchar(150) DEFAULT NULL,
  `father_phone` varchar(30) DEFAULT NULL,
  `mother_name` varchar(150) DEFAULT NULL,
  `mother_email` varchar(150) DEFAULT NULL,
  `mother_phone` varchar(30) DEFAULT NULL,
  `guardian_name` varchar(150) DEFAULT NULL,
  `guardian_phone` varchar(30) DEFAULT NULL,
  `index_number` varchar(60) DEFAULT NULL,
  `guardian_email` varchar(150) DEFAULT NULL,
  `previous_school` varchar(180) DEFAULT NULL,
  `last_marks_pct` decimal(5,2) DEFAULT NULL,
  `academic_level` enum('Nursery','Primary','O_Level','A_Level') DEFAULT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `term` enum('term_1','term_2','term_3') DEFAULT NULL,
  `year_of_study` varchar(60) DEFAULT NULL,
  `country` varchar(80) DEFAULT 'Rwanda',
  `province` varchar(80) DEFAULT NULL,
  `district` varchar(80) DEFAULT NULL,
  `sector` varchar(80) DEFAULT NULL,
  `cell` varchar(80) DEFAULT NULL,
  `village` varchar(80) DEFAULT NULL,
  `address_line` varchar(255) DEFAULT NULL,
  `status` enum('inactive','active') NOT NULL DEFAULT 'inactive',
  `is_transferred` tinyint(1) NOT NULL DEFAULT 0,
  `transferred_at` datetime DEFAULT NULL,
  `transferred_to` varchar(180) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `disability` enum('none','yes') NOT NULL DEFAULT 'none',
  `disability_note` varchar(255) DEFAULT NULL,
  `previous_marks` varchar(40) DEFAULT NULL,
  `level` varchar(20) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `parent_name` varchar(150) DEFAULT NULL,
  `parent_phone` varchar(30) DEFAULT NULL,
  `parent_email` varchar(150) DEFAULT NULL,
  `activated_at` datetime DEFAULT NULL,
  `activated_by` int(11) DEFAULT NULL,
  `deleted_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students_deleted`
--

INSERT INTO `students_deleted` (`id`, `school_id`, `student_code`, `password`, `avatar`, `last_login`, `first_name`, `last_name`, `class_id`, `preferred_contact`, `email`, `phone`, `sex`, `dob`, `id_number`, `has_disability`, `disability_details`, `father_name`, `father_email`, `father_phone`, `mother_name`, `mother_email`, `mother_phone`, `guardian_name`, `guardian_phone`, `index_number`, `guardian_email`, `previous_school`, `last_marks_pct`, `academic_level`, `academic_year`, `term`, `year_of_study`, `country`, `province`, `district`, `sector`, `cell`, `village`, `address_line`, `status`, `is_transferred`, `transferred_at`, `transferred_to`, `created_at`, `updated_at`, `disability`, `disability_note`, `previous_marks`, `level`, `ip_address`, `parent_name`, `parent_phone`, `parent_email`, `activated_at`, `activated_by`, `deleted_at`) VALUES
(502, 6, '5090243026', NULL, NULL, NULL, 'Thierry', 'Manzi MCE-Senior6', 80, 'phone', NULL, NULL, 'Male', '2008-11-21', NULL, 0, NULL, 'Father Manzi', NULL, '0788001503', 'Mother Manzi', NULL, '0722001503', NULL, NULL, NULL, NULL, NULL, NULL, 'A_Level', '2026-2027', 'term_1', 'Senior 6', 'Rwanda', 'Kigali City', 'Kicukiro', 'Kicukiro', NULL, NULL, NULL, 'active', 0, NULL, NULL, '2026-11-21 23:30:49', '2026-11-21 23:30:49', 'none', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-23 20:41:33');

-- --------------------------------------------------------

--
-- Table structure for table `student_decisions`
--

CREATE TABLE `student_decisions` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `decision` varchar(20) NOT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_decisions`
--

INSERT INTO `student_decisions` (`id`, `school_id`, `student_id`, `academic_year`, `decision`, `updated_at`) VALUES
(1, 6, 8, '2025-2026', 'suspended', '2026-11-23 17:01:55');

-- --------------------------------------------------------

--
-- Table structure for table `student_promotions`
--

CREATE TABLE `student_promotions` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `from_class_id` int(11) DEFAULT NULL,
  `to_class_id` int(11) DEFAULT NULL,
  `outcome` varchar(20) NOT NULL,
  `annual_pct` decimal(5,2) DEFAULT NULL,
  `second_pct` decimal(5,2) DEFAULT NULL,
  `resolved_outcome` varchar(20) DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `new_academic_year` varchar(20) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `subject_name` varchar(150) NOT NULL,
  `subject_code` varchar(40) DEFAULT NULL,
  `level` enum('Nursery','Primary','O_Level','A_Level') NOT NULL,
  `credits` decimal(4,1) DEFAULT NULL,
  `week_hours` decimal(4,1) DEFAULT NULL,
  `max_marks` int(11) DEFAULT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `claimed_at` datetime DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `school_id`, `subject_name`, `subject_code`, `level`, `credits`, `week_hours`, `max_marks`, `teacher_id`, `class_id`, `claimed_at`, `description`, `status`, `created_at`, `updated_at`) VALUES
(19, 6, 'English', 'ENG-001', 'Nursery', 4.0, 5.0, 100, NULL, NULL, NULL, 'English language', 'active', '2026-11-21 21:58:56', '2026-11-21 21:58:56'),
(20, 6, 'French', 'FRE-001', 'Nursery', 3.0, 4.0, 100, NULL, NULL, NULL, 'French language', 'active', '2026-11-21 21:58:56', '2026-11-21 21:58:56'),
(21, 6, 'Kinyarwanda', 'KIN-001', 'Nursery', 4.0, 5.0, 100, NULL, NULL, NULL, 'Kinyarwanda language', 'active', '2026-11-21 21:58:56', '2026-11-21 21:58:56'),
(22, 6, 'Artistic Work and Drawing', 'ART-001', 'Nursery', 2.0, 3.0, 100, NULL, NULL, NULL, 'Artistic work and drawing', 'active', '2026-11-21 21:58:56', '2026-11-21 21:58:56'),
(23, 6, 'PES (Physical Education & Sport)', 'PES-001', 'Nursery', 2.0, 3.0, 100, NULL, NULL, NULL, 'Physical Education & Sport (PES)', 'active', '2026-11-21 21:58:56', '2026-11-21 21:58:56'),
(24, 6, 'Mathematics', 'MAT-001', 'Primary', 5.0, 6.0, 100, NULL, NULL, NULL, 'Mathematics', 'active', '2026-11-21 21:58:56', '2026-11-21 21:58:56'),
(25, 6, 'Social Studies', 'SST-001', 'Primary', 4.0, 5.0, 100, NULL, NULL, NULL, 'Social Studies', 'active', '2026-11-21 21:58:56', '2026-11-21 21:58:56'),
(26, 6, 'Science and Elementary Technology', 'SET-001', 'Primary', 4.0, 5.0, 100, NULL, NULL, NULL, 'Science and Elementary Technology (SET)', 'active', '2026-11-21 21:58:56', '2026-11-21 21:58:56'),
(27, 6, 'Religion', 'REL-001', 'Primary', 2.0, 3.0, 100, NULL, NULL, NULL, 'Religious Education', 'active', '2026-11-21 21:58:56', '2026-11-21 21:58:56'),
(28, 6, 'Sport', 'SPT-001', 'Primary', 2.0, 3.0, 100, NULL, NULL, NULL, 'Physical Education & Sport', 'active', '2026-11-21 21:58:56', '2026-11-21 21:58:56'),
(29, 6, 'Kiswahili', 'KSW-001', 'O_Level', 3.0, 4.0, 100, NULL, NULL, NULL, 'Kiswahili language', 'active', '2026-11-21 21:58:56', '2026-11-21 21:58:56'),
(30, 6, 'Biology', 'BIO-001', 'O_Level', 5.0, 6.0, 100, NULL, NULL, NULL, 'Biology', 'active', '2026-11-21 21:58:56', '2026-11-21 21:58:56'),
(31, 6, 'Chemistry', 'CHE-001', 'O_Level', 5.0, 6.0, 100, NULL, NULL, NULL, 'Chemistry', 'active', '2026-11-21 21:58:56', '2026-11-21 21:58:56'),
(32, 6, 'Physics', 'PHY-001', 'O_Level', 5.0, 6.0, 100, NULL, NULL, NULL, 'Physics', 'active', '2026-11-21 21:58:56', '2026-11-21 21:58:56'),
(33, 6, 'Geography', 'GEO-001', 'O_Level', 4.0, 5.0, 100, NULL, NULL, NULL, 'Geography', 'active', '2026-11-21 21:58:56', '2026-11-21 21:58:56'),
(34, 6, 'Entrepreneurship', 'ENT-001', 'O_Level', 3.0, 4.0, 100, NULL, NULL, NULL, 'Entrepreneurship', 'active', '2026-11-21 21:58:56', '2026-11-21 21:58:56'),
(35, 6, 'History', 'HIS-001', 'O_Level', 4.0, 5.0, 100, NULL, NULL, NULL, 'History', 'active', '2026-11-21 21:58:56', '2026-11-21 21:58:56'),
(36, 6, 'Computer', 'CMP-001', 'A_Level', 4.0, 5.0, 100, NULL, NULL, NULL, 'Computer Science', 'active', '2026-11-21 22:14:04', '2026-11-21 22:14:04'),
(37, 6, 'Economics', 'ECO-001', 'A_Level', 5.0, 6.0, 100, NULL, NULL, NULL, 'Economics', 'active', '2026-11-21 22:14:04', '2026-11-21 22:14:04'),
(38, 6, 'General Studies', 'GST-001', 'A_Level', 2.0, 3.0, 100, NULL, NULL, NULL, 'General Studies', 'active', '2026-11-21 22:14:04', '2026-11-21 22:14:04'),
(39, 6, 'Sub-Physics', 'SPH-001', 'A_Level', 3.0, 4.0, 100, NULL, NULL, NULL, 'Subsidiary Physics', 'active', '2026-11-21 22:14:04', '2026-11-21 22:14:04'),
(40, 6, 'Sub-Mathematics', 'SMT-001', 'A_Level', 3.0, 4.0, 100, NULL, NULL, NULL, 'Subsidiary Mathematics', 'active', '2026-11-21 22:14:04', '2026-11-21 22:14:04');

-- --------------------------------------------------------

--
-- Table structure for table `subject_claims`
--

CREATE TABLE `subject_claims` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `claimed_at` datetime DEFAULT current_timestamp(),
  `status` enum('active','released') DEFAULT 'active',
  `released_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subject_claims`
--

INSERT INTO `subject_claims` (`id`, `school_id`, `subject_id`, `teacher_id`, `claimed_at`, `status`, `released_at`) VALUES
(1, 6, 4, 6, '2026-10-14 20:46:35', 'released', '2026-10-14 20:53:29');

-- --------------------------------------------------------

--
-- Table structure for table `subject_classes`
--

CREATE TABLE `subject_classes` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `credits` float DEFAULT NULL,
  `week_hours` float DEFAULT NULL,
  `max_marks` int(11) DEFAULT NULL,
  `max_ast` decimal(6,2) DEFAULT NULL,
  `max_cat` decimal(6,2) DEFAULT NULL,
  `max_fat` decimal(6,2) DEFAULT NULL,
  `max_practical` decimal(6,2) DEFAULT NULL,
  `assigned_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subject_classes`
--

INSERT INTO `subject_classes` (`id`, `school_id`, `subject_id`, `class_id`, `credits`, `week_hours`, `max_marks`, `max_ast`, `max_cat`, `max_fat`, `max_practical`, `assigned_at`) VALUES
(96, 6, 20, 24, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(97, 6, 20, 25, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(98, 6, 20, 26, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(99, 6, 20, 27, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(100, 6, 20, 28, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(101, 6, 20, 29, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(102, 6, 20, 30, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(103, 6, 20, 31, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(104, 6, 20, 32, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(105, 6, 21, 24, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(106, 6, 21, 25, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(107, 6, 21, 26, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(108, 6, 21, 27, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(109, 6, 21, 28, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(110, 6, 21, 29, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(111, 6, 21, 30, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(112, 6, 21, 31, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(113, 6, 21, 32, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(118, 6, 22, 24, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(119, 6, 22, 25, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(120, 6, 22, 26, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(121, 6, 23, 24, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(122, 6, 23, 25, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(123, 6, 23, 26, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(125, 6, 24, 27, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(126, 6, 24, 28, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(127, 6, 24, 29, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(128, 6, 24, 30, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(129, 6, 24, 31, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(130, 6, 24, 32, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(131, 6, 25, 27, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(132, 6, 25, 28, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(133, 6, 25, 29, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(134, 6, 25, 30, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(135, 6, 25, 31, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(136, 6, 25, 32, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(137, 6, 26, 27, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(138, 6, 26, 28, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(139, 6, 26, 29, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(140, 6, 26, 30, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(141, 6, 26, 31, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(142, 6, 26, 32, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(143, 6, 27, 27, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(144, 6, 27, 28, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(145, 6, 27, 29, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(146, 6, 27, 30, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(147, 6, 27, 31, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(148, 6, 27, 32, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(149, 6, 28, 27, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(150, 6, 28, 28, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(151, 6, 28, 29, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(152, 6, 28, 30, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(153, 6, 28, 31, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(154, 6, 28, 32, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(159, 6, 20, 33, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(160, 6, 20, 34, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(161, 6, 20, 35, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(162, 6, 21, 33, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(163, 6, 21, 34, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(164, 6, 21, 35, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(165, 6, 24, 33, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(166, 6, 24, 34, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(167, 6, 24, 35, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(168, 6, 27, 33, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(169, 6, 27, 34, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(170, 6, 27, 35, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(171, 6, 28, 33, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(172, 6, 28, 34, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(173, 6, 28, 35, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(174, 6, 29, 33, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(175, 6, 29, 34, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(176, 6, 29, 35, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(177, 6, 30, 33, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(178, 6, 30, 34, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(179, 6, 30, 35, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(180, 6, 31, 33, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(181, 6, 31, 34, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(182, 6, 31, 35, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(183, 6, 32, 33, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(184, 6, 32, 34, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(185, 6, 32, 35, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(186, 6, 33, 33, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(187, 6, 33, 34, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(188, 6, 33, 35, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(189, 6, 34, 33, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(190, 6, 34, 34, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(191, 6, 34, 35, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(192, 6, 35, 33, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(193, 6, 35, 34, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(194, 6, 35, 35, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 21:58:56'),
(441, 6, 20, 67, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(442, 6, 20, 72, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(443, 6, 20, 77, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(444, 6, 21, 67, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(445, 6, 21, 72, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(446, 6, 21, 77, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(447, 6, 24, 67, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(448, 6, 24, 72, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(449, 6, 24, 77, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(450, 6, 28, 67, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(451, 6, 28, 72, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(452, 6, 28, 77, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(453, 6, 30, 67, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(454, 6, 30, 72, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(455, 6, 30, 77, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(456, 6, 31, 67, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(457, 6, 31, 72, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(458, 6, 31, 77, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(459, 6, 34, 67, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(460, 6, 34, 72, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(461, 6, 34, 77, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(465, 6, 38, 67, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(466, 6, 38, 72, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(467, 6, 38, 77, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(468, 6, 39, 67, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(469, 6, 39, 72, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(470, 6, 39, 77, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(504, 6, 20, 68, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(505, 6, 20, 73, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(506, 6, 20, 78, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(507, 6, 21, 68, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(508, 6, 21, 73, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(509, 6, 21, 78, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(510, 6, 28, 68, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(511, 6, 28, 73, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(512, 6, 28, 78, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(513, 6, 30, 68, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(514, 6, 30, 73, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(515, 6, 30, 78, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(516, 6, 31, 68, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(517, 6, 31, 73, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(518, 6, 31, 78, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(519, 6, 32, 68, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(520, 6, 32, 73, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(521, 6, 32, 78, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(522, 6, 34, 68, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(523, 6, 34, 73, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(524, 6, 34, 78, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(528, 6, 38, 68, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(529, 6, 38, 73, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(530, 6, 38, 78, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(531, 6, 40, 68, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(532, 6, 40, 73, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(533, 6, 40, 78, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(567, 6, 20, 70, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(568, 6, 20, 75, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(569, 6, 20, 80, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(570, 6, 21, 70, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(571, 6, 21, 75, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(572, 6, 21, 80, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(573, 6, 24, 70, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(574, 6, 24, 75, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(575, 6, 24, 80, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(576, 6, 28, 70, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(577, 6, 28, 75, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(578, 6, 28, 80, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(579, 6, 34, 70, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(580, 6, 34, 75, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(581, 6, 34, 80, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(585, 6, 37, 70, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(586, 6, 37, 75, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(587, 6, 37, 80, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(588, 6, 38, 70, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(589, 6, 38, 75, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(590, 6, 38, 80, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(591, 6, 39, 70, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(592, 6, 39, 75, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(593, 6, 39, 80, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(598, 6, 20, 69, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(599, 6, 20, 74, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(600, 6, 20, 79, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(601, 6, 21, 69, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(602, 6, 21, 74, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(603, 6, 21, 79, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(604, 6, 24, 69, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(605, 6, 24, 74, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(606, 6, 24, 79, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(607, 6, 28, 69, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(608, 6, 28, 74, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(609, 6, 28, 79, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(610, 6, 33, 69, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(611, 6, 33, 74, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(612, 6, 33, 79, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(613, 6, 34, 69, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(614, 6, 34, 74, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(615, 6, 34, 79, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(616, 6, 37, 69, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(617, 6, 37, 74, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(618, 6, 37, 79, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(619, 6, 38, 69, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(620, 6, 38, 74, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(621, 6, 38, 79, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(622, 6, 39, 69, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(623, 6, 39, 74, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(624, 6, 39, 79, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:09'),
(629, 6, 20, 71, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(630, 6, 20, 76, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(631, 6, 20, 81, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(632, 6, 21, 71, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(633, 6, 21, 76, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(634, 6, 21, 81, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(635, 6, 24, 71, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(636, 6, 24, 76, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(637, 6, 24, 81, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(638, 6, 28, 71, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(639, 6, 28, 76, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(640, 6, 28, 81, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(641, 6, 31, 71, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(642, 6, 31, 76, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(643, 6, 31, 81, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(644, 6, 32, 71, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(645, 6, 32, 76, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(646, 6, 32, 81, 5, 6, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(647, 6, 34, 71, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(648, 6, 34, 76, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(649, 6, 34, 81, 3, 4, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(653, 6, 38, 71, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(654, 6, 38, 76, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(655, 6, 38, 81, 2, 3, 100, NULL, NULL, NULL, NULL, '2026-11-21 23:36:10'),
(656, 6, 19, 24, 4, 5, 100, 25.00, 25.00, 50.00, 0.00, '2026-11-22 17:23:47'),
(657, 6, 19, 25, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(658, 6, 19, 26, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(659, 6, 19, 27, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(660, 6, 19, 28, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(661, 6, 19, 29, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(662, 6, 19, 30, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(663, 6, 19, 31, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(664, 6, 19, 32, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(665, 6, 19, 33, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(666, 6, 19, 34, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(667, 6, 19, 35, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(668, 6, 19, 67, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(669, 6, 19, 70, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(670, 6, 19, 69, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(671, 6, 19, 68, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(672, 6, 19, 71, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(673, 6, 19, 72, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(674, 6, 19, 75, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(675, 6, 19, 74, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(676, 6, 19, 73, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(677, 6, 19, 76, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(678, 6, 19, 77, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(679, 6, 19, 80, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(680, 6, 19, 79, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(681, 6, 19, 78, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(682, 6, 19, 81, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:23:47'),
(683, 6, 36, 24, NULL, NULL, 100, 25.00, 25.00, 50.00, 0.00, '2026-11-22 17:25:28'),
(684, 6, 36, 25, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-22 17:25:28'),
(685, 6, 36, 26, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-22 17:25:28'),
(686, 6, 36, 67, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:25:28'),
(687, 6, 36, 70, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:25:28'),
(688, 6, 36, 68, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:25:28'),
(689, 6, 36, 71, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:25:28'),
(690, 6, 36, 72, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:25:28'),
(691, 6, 36, 75, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:25:28'),
(692, 6, 36, 73, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:25:28'),
(693, 6, 36, 76, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:25:28'),
(694, 6, 36, 77, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:25:28'),
(695, 6, 36, 80, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:25:28'),
(696, 6, 36, 78, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:25:28'),
(697, 6, 36, 81, 4, 5, 100, NULL, NULL, NULL, NULL, '2026-11-22 17:25:28');

-- --------------------------------------------------------

--
-- Table structure for table `subject_class_teachers`
--

CREATE TABLE `subject_class_teachers` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `assigned_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subject_class_teachers`
--

INSERT INTO `subject_class_teachers` (`id`, `school_id`, `subject_id`, `class_id`, `teacher_id`, `assigned_at`) VALUES
(23, 6, 19, 24, 11, '2026-11-22 17:23:47'),
(24, 6, 19, 25, 11, '2026-11-22 17:23:47'),
(25, 6, 19, 26, 11, '2026-11-22 17:23:47'),
(26, 6, 19, 27, NULL, '2026-11-22 17:23:47'),
(27, 6, 19, 28, NULL, '2026-11-22 17:23:47'),
(28, 6, 19, 29, NULL, '2026-11-22 17:23:47'),
(29, 6, 19, 30, NULL, '2026-11-22 17:23:47'),
(30, 6, 19, 31, NULL, '2026-11-22 17:23:47'),
(31, 6, 19, 32, NULL, '2026-11-22 17:23:47'),
(32, 6, 19, 33, NULL, '2026-11-22 17:23:47'),
(33, 6, 19, 34, NULL, '2026-11-22 17:23:47'),
(34, 6, 19, 35, NULL, '2026-11-22 17:23:47'),
(35, 6, 19, 67, NULL, '2026-11-22 17:23:47'),
(36, 6, 19, 70, NULL, '2026-11-22 17:23:47'),
(37, 6, 19, 69, NULL, '2026-11-22 17:23:47'),
(38, 6, 19, 68, NULL, '2026-11-22 17:23:47'),
(39, 6, 19, 71, NULL, '2026-11-22 17:23:47'),
(40, 6, 19, 72, NULL, '2026-11-22 17:23:47'),
(41, 6, 19, 75, NULL, '2026-11-22 17:23:47'),
(42, 6, 19, 74, NULL, '2026-11-22 17:23:47'),
(43, 6, 19, 73, NULL, '2026-11-22 17:23:47'),
(44, 6, 19, 76, NULL, '2026-11-22 17:23:47'),
(45, 6, 19, 77, NULL, '2026-11-22 17:23:47'),
(46, 6, 19, 80, NULL, '2026-11-22 17:23:47'),
(47, 6, 19, 79, NULL, '2026-11-22 17:23:47'),
(48, 6, 19, 78, NULL, '2026-11-22 17:23:47'),
(49, 6, 19, 81, NULL, '2026-11-22 17:23:47'),
(50, 6, 36, 24, 11, '2026-11-22 17:25:28'),
(51, 6, 36, 25, 11, '2026-11-22 17:25:28'),
(52, 6, 36, 26, 11, '2026-11-22 17:25:28'),
(53, 6, 36, 67, NULL, '2026-11-22 17:25:28'),
(54, 6, 36, 70, NULL, '2026-11-22 17:25:28'),
(55, 6, 36, 68, NULL, '2026-11-22 17:25:28'),
(56, 6, 36, 71, NULL, '2026-11-22 17:25:28'),
(57, 6, 36, 72, NULL, '2026-11-22 17:25:28'),
(58, 6, 36, 75, NULL, '2026-11-22 17:25:28'),
(59, 6, 36, 73, NULL, '2026-11-22 17:25:28'),
(60, 6, 36, 76, NULL, '2026-11-22 17:25:28'),
(61, 6, 36, 77, NULL, '2026-11-22 17:25:28'),
(62, 6, 36, 80, NULL, '2026-11-22 17:25:28'),
(63, 6, 36, 78, NULL, '2026-11-22 17:25:28'),
(64, 6, 36, 81, NULL, '2026-11-22 17:25:28');

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

CREATE TABLE `teachers` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `signature` varchar(255) DEFAULT NULL,
  `registered` tinyint(1) DEFAULT 0,
  `otp_hash` varchar(64) DEFAULT NULL,
  `otp_expires_at` datetime DEFAULT NULL,
  `otp_attempts` int(11) DEFAULT 0,
  `verified_at` datetime DEFAULT NULL,
  `reset_hash` varchar(64) DEFAULT NULL,
  `reset_expires_at` datetime DEFAULT NULL,
  `phone` varchar(30) NOT NULL,
  `subject` varchar(120) DEFAULT NULL,
  `id_number` varchar(30) DEFAULT NULL,
  `diploma` enum('A2','A1','A0','Masters','PhD','Professor') NOT NULL,
  `teaching_level` varchar(120) NOT NULL,
  `sex` enum('Male','Female') NOT NULL,
  `bank_type` varchar(120) DEFAULT NULL,
  `account_name` varchar(150) DEFAULT NULL,
  `account_number` varchar(80) DEFAULT NULL,
  `has_disability` tinyint(1) DEFAULT 0,
  `disability_details` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`id`, `school_id`, `name`, `email`, `password_hash`, `avatar`, `signature`, `registered`, `otp_hash`, `otp_expires_at`, `otp_attempts`, `verified_at`, `reset_hash`, `reset_expires_at`, `phone`, `subject`, `id_number`, `diploma`, `teaching_level`, `sex`, `bank_type`, `account_name`, `account_number`, `has_disability`, `disability_details`, `status`, `created_at`, `updated_at`) VALUES
(6, 6, 'Nzasengamungu David', 'nzasengamungudavid@gmail.com', '$2y$10$1jRX7SxwA1b5x5TWDlDvXedOxcQ3gDUrjFudBMUYlgmFty5UIb8ze', NULL, NULL, 1, NULL, NULL, 0, '2026-10-14 20:39:32', NULL, NULL, '0798393592', NULL, NULL, 'A0', 'O_Level,A_Level', 'Male', 'Mobile Money (MoMo)', 'Nzasengamungu David', '0798393592', 1, 'Arm disability', 'active', '2026-10-14 17:50:26', '2026-11-20 18:36:43'),
(8, 6, 'Teacher Ethane', 'etanebikabyo@gmail.com', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0798779180', NULL, '1234567890123456', 'A0', 'Primary,O_Level,A_Level', 'Male', 'Mobile Money (MoMo)', 'Teacher Ethane', '0798779180', 0, NULL, 'active', '2026-10-14 21:03:47', '2026-11-20 19:32:13'),
(9, 6, 'Teacher Cedric', 'cedricktuyisingize5@gmail.com', '$2y$10$QSTlwHZi3i9WlpNmbjiISOozlPYseZcXjumU3GF0yRZI6YJl6AIHa', NULL, NULL, 1, NULL, NULL, 0, '2026-10-14 21:08:35', NULL, NULL, '0798480595', NULL, '1234567891234567', 'A0', 'O_Level,A_Level', 'Male', 'Mobile Money (MoMo)', 'Teacher Cedric', '0798480595', 0, NULL, 'active', '2026-10-14 21:06:28', '2026-10-14 21:08:35'),
(10, 6, 'Albertine', 'alberitinenizeyimana@gmail.com', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0792736300', NULL, '1234567890123476', 'A1', 'Primary,O_Level', 'Male', 'Mobile Money (MoMo)', 'hhr', '0789999999', 1, 'hy', 'active', '2026-11-20 19:31:53', '2026-11-20 19:31:53'),
(11, 6, 'David Nzasengamungu', 'dnzasengamungu@gmail.com', '$2y$10$ySP.Q9ePX.qcL6El2Upcq.Z71TfqipnbL64pmlVGfjqD7l1yRRrYi', 'uploads/teachers/avatars/t_avatar_11_1795554095.png', 'uploads/teachers/signatures/t_sig_11_1795554129.jpg', 1, NULL, NULL, 0, '2026-11-22 15:05:50', NULL, NULL, '0789999990', NULL, '1234567890000222', 'A2', 'Nursery', 'Male', 'BK Bank', 'Hb', '23456', 0, NULL, 'active', '2026-11-21 21:03:49', '2026-11-24 23:02:09'),
(12, 6, 'Mukamana Josiane', 'josiane.mukamana@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788110001', 'Early Childhood', 'T-1101', 'A1', 'Nursery', 'Female', 'Mobile Money (MoMo)', 'Mukamana Josiane', '0788110001', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(13, 6, 'Uwase Alice', 'alice.uwase@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788110002', 'Kinyarwanda', 'T-1102', 'A1', 'Nursery,Primary', 'Female', 'Bank of Kigali', 'Uwase Alice', '0788110002', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(14, 6, 'Mukandayisenga Rose', 'rose.mukandayisenga@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788110003', 'Nursery Care', 'T-1103', 'A2', 'Nursery', 'Female', 'Mobile Money (MoMo)', 'Mukandayisenga Rose', '0788110003', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(15, 6, 'Nyirahabimana Solange', 'solange.nyira@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788110004', 'Songs & Games', 'T-1104', 'A2', 'Nursery', 'Female', 'Mobile Money (MoMo)', 'Nyirahabimana Solange', '0788110004', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(16, 6, 'Uwimana Grace', 'grace.uwimana@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788110005', 'Nursery Care', 'T-1105', 'A2', 'Nursery', 'Female', 'Mobile Money (MoMo)', 'Uwimana Grace', '0788110005', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(17, 6, 'Mukamana Josiane P', 'josiane.p@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788120001', 'Mathematics', 'T-1201', 'A0', 'Primary', 'Female', 'Bank of Kigali', 'Mukamana Josiane P', '0788120001', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(18, 6, 'Habimana Emmanuel', 'emmanuel.habimana@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788120002', 'Science', 'T-1202', 'A1', 'Primary', 'Male', 'Mobile Money (MoMo)', 'Habimana Emmanuel', '0788120002', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(19, 6, 'Mugisha Patrick', 'patrick.mugisha@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788120003', 'English', 'T-1203', 'A0', 'Primary,O_Level', 'Male', 'Mobile Money (MoMo)', 'Mugisha Patrick', '0788120003', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(20, 6, 'Uwera Beatha', 'beatha.uwera@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788120004', 'Kinyarwanda', 'T-1204', 'A1', 'Primary', 'Female', 'Bank of Kigali', 'Uwera Beatha', '0788120004', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(21, 6, 'Ndayisaba Jean', 'jean.ndayisaba@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788120005', 'Social Studies', 'T-1205', 'A1', 'Primary', 'Male', 'Mobile Money (MoMo)', 'Ndayisaba Jean', '0788120005', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(22, 6, 'Uwimana Clarisse', 'clarisse.uwimana@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788120006', 'Creative Arts', 'T-1206', 'A2', 'Primary', 'Female', 'Mobile Money (MoMo)', 'Uwimana Clarisse', '0788120006', 1, 'Mild hearing loss', 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(23, 6, 'Rwigema Innocent', 'innocent.rwigema@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788120007', 'ICT', 'T-1207', 'A0', 'Primary,O_Level', 'Male', 'Mobile Money (MoMo)', 'Rwigema Innocent', '0788120007', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(24, 6, 'Habimana Emmanuel O', 'emmanuel.habimana.o@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788130001', 'Mathematics', 'T-1301', 'A0', 'O_Level', 'Male', 'Bank of Kigali', 'Habimana Emmanuel O', '0788130001', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(25, 6, 'Habimana Emmanuel 2', 'emmanuel.habimana2@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788130002', 'Physics', 'T-1302', 'A0', 'O_Level,A_Level', 'Male', 'Bank of Kigali', 'Habimana Emmanuel 2', '0788130002', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(26, 6, 'Nshimiyimana Eric', 'eric.nshimiyimana@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788130003', 'Chemistry', 'T-1303', 'A1', 'O_Level,A_Level', 'Male', 'Mobile Money (MoMo)', 'Nshimiyimana Eric', '0788130003', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(27, 6, 'Ingabire Diane', 'diane.ingabire@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788130004', 'Biology', 'T-1304', 'A0', 'O_Level,A_Level', 'Female', 'Bank of Kigali', 'Ingabire Diane', '0788130004', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(28, 6, 'Bizimana Eric', 'eric.bizimana@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788130005', 'History', 'T-1305', 'A0', 'O_Level', 'Male', 'Mobile Money (MoMo)', 'Bizimana Eric', '0788130005', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(29, 6, 'Kamikazi Sandrine', 'sandrine.kamikazi@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788130006', 'Geography', 'T-1306', 'A1', 'O_Level', 'Female', 'Bank of Kigali', 'Kamikazi Sandrine', '0788130006', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(30, 6, 'Munyaneza Joseph', 'joseph.munyaneza@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788130007', 'Entrepreneurship', 'T-1307', 'A0', 'O_Level', 'Male', 'Mobile Money (MoMo)', 'Munyaneza Joseph', '0788130007', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(31, 6, 'Mutesi Chantal', 'chantal.mutesi@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788130008', 'French', 'T-1308', 'A1', 'O_Level', 'Female', 'Mobile Money (MoMo)', 'Mutesi Chantal', '0788130008', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(32, 6, 'Nkurunziza Eric', 'eric.nkurunziza@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788130009', 'Physical Education', 'T-1309', 'A2', 'O_Level,Primary', 'Male', 'Mobile Money (MoMo)', 'Nkurunziza Eric', '0788130009', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(33, 6, 'Uwamahoro Alice', 'alice.uwamahoro@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788130010', 'Religious Education', 'T-1310', 'A1', 'O_Level', 'Female', 'Bank of Kigali', 'Uwamahoro Alice', '0788130010', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(34, 6, 'Ntwari Kevin', 'kevin.ntwari@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788140001', 'Advanced Mathematics', 'T-1401', 'A0', 'A_Level', 'Male', 'Bank of Kigali', 'Ntwari Kevin', '0788140001', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(35, 6, 'Nkusi Bernard', 'bernard.nkusi@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788140002', 'Advanced Physics', 'T-1402', 'Masters', 'A_Level', 'Male', 'Bank of Kigali', 'Nkusi Bernard', '0788140002', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(36, 6, 'Umuhoza Diane', 'diane.umuhoza@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788140003', 'Advanced Chemistry', 'T-1403', 'A0', 'A_Level', 'Female', 'Bank of Kigali', 'Umuhoza Diane', '0788140003', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(37, 6, 'Mutoni Solange', 'solange.mutoni@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788140004', 'Advanced Biology', 'T-1404', 'A0', 'A_Level', 'Female', 'Bank of Kigali', 'Mutoni Solange', '0788140004', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(38, 6, 'Habimana Fabrice', 'fabrice.habimana@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788140005', 'Economics', 'T-1405', 'A0', 'A_Level', 'Male', 'Mobile Money (MoMo)', 'Habimana Fabrice', '0788140005', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(39, 6, 'Mukamana Vestine', 'vestine.mukamana@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788140006', 'Literature', 'T-1406', 'A0', 'A_Level', 'Female', 'Bank of Kigali', 'Mukamana Vestine', '0788140006', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(40, 6, 'Rwigema Patrick', 'patrick.rwigema@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788140007', 'ICT', 'T-1407', 'A1', 'A_Level,O_Level', 'Male', 'Mobile Money (MoMo)', 'Rwigema Patrick', '0788140007', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09'),
(41, 6, 'Kamana Odette', 'odette.kamana@lycee.test', NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, '0788140008', 'General Studies', 'T-1408', 'A0', 'A_Level', 'Female', 'Mobile Money (MoMo)', 'Kamana Odette', '0788140008', 0, NULL, 'active', '2026-11-21 21:27:09', '2026-11-21 21:27:09');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `academic_levels`
--
ALTER TABLE `academic_levels`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_school_level` (`school_id`,`level_key`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `academic_years`
--
ALTER TABLE `academic_years`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ay` (`school_id`,`year_name`);

--
-- Indexes for table `account_holders`
--
ALTER TABLE `account_holders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ah_school` (`school_id`),
  ADD KEY `idx_ah_role` (`role_title`);

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `phone` (`phone`);

--
-- Indexes for table `admin_announcements`
--
ALTER TABLE `admin_announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_aa_admin` (`admin_id`),
  ADD KEY `idx_aa_aud` (`audience`),
  ADD KEY `idx_aa_created` (`created_at`);

--
-- Indexes for table `admin_announcement_recipients`
--
ALTER TABLE `admin_announcement_recipients`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_aar_ann` (`announcement_id`),
  ADD KEY `idx_aar_type` (`recipient_type`),
  ADD KEY `idx_aar_rec` (`recipient_type`,`recipient_id`),
  ADD KEY `idx_aar_read` (`is_read`);

--
-- Indexes for table `admin_events`
--
ALTER TABLE `admin_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ev_date` (`event_date`),
  ADD KEY `idx_ev_admin` (`admin_id`),
  ADD KEY `idx_ev_status` (`status`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_announcements_school` (`school_id`);

--
-- Indexes for table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reference_no` (`reference_no`),
  ADD KEY `idx_apps_school` (`school_id`),
  ADD KEY `idx_apps_status` (`school_id`,`status`),
  ADD KEY `idx_apps_class` (`class_id`);

--
-- Indexes for table `application_intakes`
--
ALTER TABLE `application_intakes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_intake_year` (`school_id`,`academic_year`),
  ADD KEY `idx_intake_school` (`school_id`);

--
-- Indexes for table `application_settings`
--
ALTER TABLE `application_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `school_id` (`school_id`),
  ADD KEY `idx_appset_school` (`school_id`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_att` (`class_id`,`student_id`,`att_date`),
  ADD KEY `idx_att_school` (`school_id`),
  ADD KEY `idx_att_date` (`att_date`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_classes_school` (`school_id`),
  ADD KEY `idx_classes_level` (`school_id`,`level`),
  ADD KEY `idx_classes_year` (`school_id`);

--
-- Indexes for table `class_sections`
--
ALTER TABLE `class_sections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_class_section` (`school_id`,`base_name`,`level`,`academic_year`),
  ADD KEY `idx_cs_school` (`school_id`);

--
-- Indexes for table `custom_classes`
--
ALTER TABLE `custom_classes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_custom_class` (`school_id`,`level`,`year_of_study`,`academic_year`,`class_label`),
  ADD KEY `idx_cc_school` (`school_id`),
  ADD KEY `idx_cc_lookup` (`school_id`,`level`,`year_of_study`,`academic_year`);

--
-- Indexes for table `custom_year_of_study`
--
ALTER TABLE `custom_year_of_study`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_custom_yos` (`school_id`,`level`,`label`),
  ADD KEY `idx_yos_school_level` (`school_id`,`level`);

--
-- Indexes for table `dormitories`
--
ALTER TABLE `dormitories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dormitory_beds`
--
ALTER TABLE `dormitory_beds`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dormitory_rooms`
--
ALTER TABLE `dormitory_rooms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `grading_scales`
--
ALTER TABLE `grading_scales`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `marks`
--
ALTER TABLE `marks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_mark` (`student_id`,`class_id`,`subject_id`,`term`);

--
-- Indexes for table `matron_activity_stages`
--
ALTER TABLE `matron_activity_stages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stage_activity` (`activity_id`,`school_id`,`holder_id`,`sort_order`,`start_time`);

--
-- Indexes for table `matron_scheduled_activities`
--
ALTER TABLE `matron_scheduled_activities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_matron_date` (`school_id`,`holder_id`,`activity_date`,`start_time`);

--
-- Indexes for table `matron_student_requirement_entries`
--
ALTER TABLE `matron_student_requirement_entries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_matron_entry_welcome` (`welcome_id`,`requirement_id`);

--
-- Indexes for table `matron_term_requirements`
--
ALTER TABLE `matron_term_requirements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_matron_req_term` (`term_id`,`school_id`,`sort_order`,`id`);

--
-- Indexes for table `matron_weekly_schedule`
--
ALTER TABLE `matron_weekly_schedule`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_matron_weekly` (`school_id`,`holder_id`,`start_time`);

--
-- Indexes for table `matron_welcomed_students`
--
ALTER TABLE `matron_welcomed_students`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_matron_welcomed_term` (`term_id`,`school_id`,`id`);

--
-- Indexes for table `matron_welcoming_terms`
--
ALTER TABLE `matron_welcoming_terms`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_matron_term_school` (`school_id`,`is_active`,`id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `message_replies`
--
ALTER TABLE `message_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `message_id` (`message_id`);

--
-- Indexes for table `online_registration_config`
--
ALTER TABLE `online_registration_config`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `school_id` (`school_id`),
  ADD KEY `idx_orc_school` (`school_id`);

--
-- Indexes for table `patron_activity_stages`
--
ALTER TABLE `patron_activity_stages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stage_activity` (`activity_id`,`school_id`,`holder_id`,`sort_order`,`start_time`);

--
-- Indexes for table `patron_scheduled_activities`
--
ALTER TABLE `patron_scheduled_activities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_patron_date` (`school_id`,`holder_id`,`activity_date`,`start_time`);

--
-- Indexes for table `patron_student_requirement_entries`
--
ALTER TABLE `patron_student_requirement_entries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_patron_entry_welcome` (`welcome_id`,`requirement_id`);

--
-- Indexes for table `patron_term_requirements`
--
ALTER TABLE `patron_term_requirements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_patron_req_term` (`term_id`,`school_id`,`sort_order`,`id`);

--
-- Indexes for table `patron_weekly_schedule`
--
ALTER TABLE `patron_weekly_schedule`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_patron_weekly` (`school_id`,`holder_id`,`day_of_week`,`start_time`);

--
-- Indexes for table `patron_welcomed_students`
--
ALTER TABLE `patron_welcomed_students`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_patron_welcomed_term` (`term_id`,`school_id`,`id`);

--
-- Indexes for table `patron_welcoming_terms`
--
ALTER TABLE `patron_welcoming_terms`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_patron_term_school` (`school_id`,`is_active`,`id`);

--
-- Indexes for table `report_decisions`
--
ALTER TABLE `report_decisions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `schools`
--
ALTER TABLE `schools`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_school_code` (`school_code`);

--
-- Indexes for table `school_accounts`
--
ALTER TABLE `school_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `school_id` (`school_id`);

--
-- Indexes for table `school_announcements`
--
ALTER TABLE `school_announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sa_school` (`school_id`),
  ADD KEY `idx_sa_sender` (`sender_type`),
  ADD KEY `idx_sa_created` (`created_at`);

--
-- Indexes for table `school_announcement_holder_reads`
--
ALTER TABLE `school_announcement_holder_reads`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_holder_ann` (`holder_id`,`origin`,`announcement_id`),
  ADD KEY `idx_hahr_holder` (`holder_id`,`school_id`);

--
-- Indexes for table `school_announcement_recipients`
--
ALTER TABLE `school_announcement_recipients`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sar_ann` (`announcement_id`),
  ADD KEY `idx_sar_school` (`school_id`),
  ADD KEY `idx_sar_type` (`recipient_type`),
  ADD KEY `idx_sar_rec` (`recipient_type`,`recipient_id`),
  ADD KEY `idx_sar_read` (`is_read`);

--
-- Indexes for table `school_attendance`
--
ALTER TABLE `school_attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_attendance` (`school_id`,`class_id`,`student_id`,`attendance_date`),
  ADD KEY `idx_date_search` (`school_id`,`attendance_date`);

--
-- Indexes for table `school_events`
--
ALTER TABLE `school_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_date` (`school_id`,`event_date`,`start_time`),
  ADD KEY `idx_school_holder` (`school_id`,`created_by_holder_id`,`event_date`);

--
-- Indexes for table `school_settings`
--
ALTER TABLE `school_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_setting` (`school_id`,`setting_key`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_students_school` (`school_id`),
  ADD KEY `idx_students_class` (`class_id`),
  ADD KEY `idx_students_status` (`school_id`,`status`),
  ADD KEY `idx_students_name` (`school_id`);

--
-- Indexes for table `students_deleted`
--
ALTER TABLE `students_deleted`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_students_school` (`school_id`),
  ADD KEY `idx_students_class` (`class_id`),
  ADD KEY `idx_students_status` (`school_id`,`status`),
  ADD KEY `idx_students_name` (`school_id`);

--
-- Indexes for table `student_decisions`
--
ALTER TABLE `student_decisions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_decision` (`school_id`,`student_id`,`academic_year`);

--
-- Indexes for table `student_promotions`
--
ALTER TABLE `student_promotions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_promo` (`school_id`,`student_id`,`academic_year`),
  ADD KEY `idx_promo_year` (`school_id`,`academic_year`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_subjects_school` (`school_id`),
  ADD KEY `idx_subjects_level` (`school_id`,`level`),
  ADD KEY `idx_subjects_teacher` (`school_id`,`teacher_id`),
  ADD KEY `fk_subjects_teacher` (`teacher_id`),
  ADD KEY `idx_subjects_class` (`school_id`,`class_id`);

--
-- Indexes for table `subject_claims`
--
ALTER TABLE `subject_claims`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_scl_school` (`school_id`),
  ADD KEY `idx_scl_subject` (`subject_id`),
  ADD KEY `idx_scl_teacher` (`teacher_id`);

--
-- Indexes for table `subject_classes`
--
ALTER TABLE `subject_classes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_subject_class` (`subject_id`,`class_id`),
  ADD KEY `idx_sc_school` (`school_id`),
  ADD KEY `idx_sc_subject` (`subject_id`),
  ADD KEY `idx_sc_class` (`class_id`);

--
-- Indexes for table `subject_class_teachers`
--
ALTER TABLE `subject_class_teachers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_subject_class_teacher` (`subject_id`,`class_id`),
  ADD KEY `idx_sct_school` (`school_id`),
  ADD KEY `idx_sct_subject` (`subject_id`),
  ADD KEY `idx_sct_class` (`class_id`),
  ADD KEY `idx_sct_teacher` (`teacher_id`);

--
-- Indexes for table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_teachers_school` (`school_id`),
  ADD KEY `idx_teachers_email` (`school_id`,`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `academic_levels`
--
ALTER TABLE `academic_levels`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `academic_years`
--
ALTER TABLE `academic_years`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=89;

--
-- AUTO_INCREMENT for table `account_holders`
--
ALTER TABLE `account_holders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `admin_announcements`
--
ALTER TABLE `admin_announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `admin_announcement_recipients`
--
ALTER TABLE `admin_announcement_recipients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `admin_events`
--
ALTER TABLE `admin_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `applications`
--
ALTER TABLE `applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `application_intakes`
--
ALTER TABLE `application_intakes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `application_settings`
--
ALTER TABLE `application_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=83;

--
-- AUTO_INCREMENT for table `class_sections`
--
ALTER TABLE `class_sections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `custom_classes`
--
ALTER TABLE `custom_classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `custom_year_of_study`
--
ALTER TABLE `custom_year_of_study`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `dormitories`
--
ALTER TABLE `dormitories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `dormitory_beds`
--
ALTER TABLE `dormitory_beds`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1422;

--
-- AUTO_INCREMENT for table `dormitory_rooms`
--
ALTER TABLE `dormitory_rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `grading_scales`
--
ALTER TABLE `grading_scales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `marks`
--
ALTER TABLE `marks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `matron_activity_stages`
--
ALTER TABLE `matron_activity_stages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `matron_scheduled_activities`
--
ALTER TABLE `matron_scheduled_activities`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `matron_student_requirement_entries`
--
ALTER TABLE `matron_student_requirement_entries`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `matron_term_requirements`
--
ALTER TABLE `matron_term_requirements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `matron_weekly_schedule`
--
ALTER TABLE `matron_weekly_schedule`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `matron_welcomed_students`
--
ALTER TABLE `matron_welcomed_students`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `matron_welcoming_terms`
--
ALTER TABLE `matron_welcoming_terms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `message_replies`
--
ALTER TABLE `message_replies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `online_registration_config`
--
ALTER TABLE `online_registration_config`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `patron_activity_stages`
--
ALTER TABLE `patron_activity_stages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `patron_scheduled_activities`
--
ALTER TABLE `patron_scheduled_activities`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `patron_student_requirement_entries`
--
ALTER TABLE `patron_student_requirement_entries`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `patron_term_requirements`
--
ALTER TABLE `patron_term_requirements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `patron_weekly_schedule`
--
ALTER TABLE `patron_weekly_schedule`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `patron_welcomed_students`
--
ALTER TABLE `patron_welcomed_students`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `patron_welcoming_terms`
--
ALTER TABLE `patron_welcoming_terms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `report_decisions`
--
ALTER TABLE `report_decisions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `schools`
--
ALTER TABLE `schools`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `school_accounts`
--
ALTER TABLE `school_accounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `school_announcements`
--
ALTER TABLE `school_announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=683;

--
-- AUTO_INCREMENT for table `school_announcement_holder_reads`
--
ALTER TABLE `school_announcement_holder_reads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `school_announcement_recipients`
--
ALTER TABLE `school_announcement_recipients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2394;

--
-- AUTO_INCREMENT for table `school_attendance`
--
ALTER TABLE `school_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `school_events`
--
ALTER TABLE `school_events`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `school_settings`
--
ALTER TABLE `school_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=76;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=533;

--
-- AUTO_INCREMENT for table `students_deleted`
--
ALTER TABLE `students_deleted`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=530;

--
-- AUTO_INCREMENT for table `student_decisions`
--
ALTER TABLE `student_decisions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=466;

--
-- AUTO_INCREMENT for table `student_promotions`
--
ALTER TABLE `student_promotions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=545;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `subject_claims`
--
ALTER TABLE `subject_claims`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `subject_classes`
--
ALTER TABLE `subject_classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=698;

--
-- AUTO_INCREMENT for table `subject_class_teachers`
--
ALTER TABLE `subject_class_teachers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT for table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `message_replies`
--
ALTER TABLE `message_replies`
  ADD CONSTRAINT `message_replies_ibfk_1` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `school_accounts`
--
ALTER TABLE `school_accounts`
  ADD CONSTRAINT `fk_school_accounts_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subjects`
--
ALTER TABLE `subjects`
  ADD CONSTRAINT `fk_subjects_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_subjects_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `teachers`
--
ALTER TABLE `teachers`
  ADD CONSTRAINT `fk_teachers_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
