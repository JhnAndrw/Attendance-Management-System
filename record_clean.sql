-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 24, 2026 at 01:04 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `record`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `STATUS` varchar(10) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `attended_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Triggers `attendance`
--
DELIMITER $$
CREATE TRIGGER `trg_attendance_ad` AFTER DELETE ON `attendance` FOR EACH ROW BEGIN
  INSERT INTO attendance_backup (action, student_id, status, attended_at)
  VALUES ('DELETE', OLD.student_id, OLD.status, OLD.attended_at);
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_attendance_ai` AFTER INSERT ON `attendance` FOR EACH ROW BEGIN
  INSERT INTO attendance_backup (action, student_id, status, attended_at)
  VALUES ('INSERT', NEW.student_id, NEW.status, NEW.attended_at);
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_attendance_au` AFTER UPDATE ON `attendance` FOR EACH ROW BEGIN
  INSERT INTO attendance_backup (action, student_id, status, attended_at)
  VALUES ('UPDATE', NEW.student_id, NEW.status, NEW.attended_at);
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `attendance_backup`
--

CREATE TABLE `attendance_backup` (
  `backup_id` int(11) NOT NULL,
  `action` varchar(10) NOT NULL,
  `backed_up_at` datetime DEFAULT current_timestamp(),
  `student_id` int(11) DEFAULT NULL,
  `status` varchar(20) DEFAULT NULL,
  `attended_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `att_students`
--

CREATE TABLE `att_students` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `first_name` varchar(50) NOT NULL DEFAULT '',
  `last_name` varchar(50) NOT NULL DEFAULT '',
  `middle_name` varchar(50) NOT NULL DEFAULT '',
  `course` varchar(50) DEFAULT NULL,
  `year_level` varchar(20) DEFAULT NULL,
  `section` varchar(50) NOT NULL,
  `guardian_email` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Triggers `att_students`
--
DELIMITER $$
CREATE TRIGGER `trg_students_ad` AFTER DELETE ON `att_students` FOR EACH ROW BEGIN
  INSERT INTO att_students_backup (action, student_id, first_name, last_name, middle_name, course, year_level, section, guardian_email)
  VALUES ('DELETE', OLD.id, OLD.first_name, OLD.last_name, OLD.middle_name, OLD.course, OLD.year_level, OLD.section, OLD.guardian_email);
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_students_ai` AFTER INSERT ON `att_students` FOR EACH ROW BEGIN
  INSERT INTO att_students_backup (action, student_id, first_name, last_name, middle_name, course, year_level, section, guardian_email)
  VALUES ('INSERT', NEW.id, NEW.first_name, NEW.last_name, NEW.middle_name, NEW.course, NEW.year_level, NEW.section, NEW.guardian_email);
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_students_au` AFTER UPDATE ON `att_students` FOR EACH ROW BEGIN
  INSERT INTO att_students_backup (action, student_id, first_name, last_name, middle_name, course, year_level, section, guardian_email)
  VALUES ('UPDATE', NEW.id, NEW.first_name, NEW.last_name, NEW.middle_name, NEW.course, NEW.year_level, NEW.section, NEW.guardian_email);
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `att_students_backup`
--

CREATE TABLE `att_students_backup` (
  `backup_id` int(11) NOT NULL,
  `action` varchar(10) NOT NULL,
  `backed_up_at` datetime DEFAULT current_timestamp(),
  `student_id` int(11) DEFAULT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `section` varchar(100) DEFAULT NULL,
  `guardian_email` varchar(150) DEFAULT NULL,
  `course` varchar(50) DEFAULT NULL,
  `year_level` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `course_code` varchar(50) NOT NULL,
  `course_name` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `email_logs`
--

CREATE TABLE `email_logs` (
  `id` int(11) NOT NULL,
  `attendance_id` int(11) DEFAULT NULL,
  `student_id` int(11) NOT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `student_name` varchar(150) NOT NULL,
  `guardian_email` varchar(150) NOT NULL,
  `attendance_status` varchar(10) NOT NULL,
  `email_status` varchar(20) NOT NULL,
  `error_message` text DEFAULT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `subject_code` varchar(30) NOT NULL,
  `subject_name` varchar(100) NOT NULL,
  `course` varchar(50) NOT NULL,
  `year_level` varchar(20) NOT NULL,
  `section` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

CREATE TABLE `teachers` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_attendance_report`
-- (See below for the actual view)
--
CREATE TABLE `v_attendance_report` (
`student_id` int(11)
,`full_name` varchar(152)
,`section` varchar(50)
,`status` varchar(10)
,`attended_at` datetime
,`attended_date` date
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_student_summary`
-- (See below for the actual view)
--
CREATE TABLE `v_student_summary` (
`id` int(11)
,`full_name` varchar(152)
,`section` varchar(50)
,`present_count` decimal(23,0)
,`absent_count` decimal(23,0)
);

-- --------------------------------------------------------

--
-- Structure for view `v_attendance_report`
--
DROP TABLE IF EXISTS `v_attendance_report`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_attendance_report`  AS SELECT `a`.`student_id` AS `student_id`, trim(replace(concat(`s`.`first_name`,' ',ifnull(`s`.`middle_name`,''),' ',`s`.`last_name`),'  ',' ')) AS `full_name`, `s`.`section` AS `section`, `a`.`STATUS` AS `status`, `a`.`attended_at` AS `attended_at`, cast(`a`.`attended_at` as date) AS `attended_date` FROM (`attendance` `a` join `att_students` `s` on(`s`.`id` = `a`.`student_id`)) ;

-- --------------------------------------------------------

--
-- Structure for view `v_student_summary`
--
DROP TABLE IF EXISTS `v_student_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_student_summary`  AS SELECT `s`.`id` AS `id`, trim(replace(concat(`s`.`first_name`,' ',ifnull(`s`.`middle_name`,''),' ',`s`.`last_name`),'  ',' ')) AS `full_name`, `s`.`section` AS `section`, coalesce(sum(`a`.`STATUS` = 'present'),0) AS `present_count`, coalesce(sum(`a`.`STATUS` = 'absent'),0) AS `absent_count` FROM (`att_students` `s` left join `attendance` `a` on(`a`.`student_id` = `s`.`id`)) GROUP BY `s`.`id`, `s`.`first_name`, `s`.`middle_name`, `s`.`last_name`, `s`.`section` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `attendance_backup`
--
ALTER TABLE `attendance_backup`
  ADD PRIMARY KEY (`backup_id`);

--
-- Indexes for table `att_students`
--
ALTER TABLE `att_students`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `att_students_backup`
--
ALTER TABLE `att_students_backup`
  ADD PRIMARY KEY (`backup_id`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_teacher_course` (`teacher_id`,`course_code`),
  ADD KEY `idx_teacher_id` (`teacher_id`);

--
-- Indexes for table `email_logs`
--
ALTER TABLE `email_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_teacher_id` (`teacher_id`),
  ADD KEY `idx_student_id` (`student_id`),
  ADD KEY `idx_attendance_id` (`attendance_id`),
  ADD KEY `idx_sent_at` (`sent_at`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_teacher_id` (`teacher_id`),
  ADD KEY `idx_class` (`course`,`year_level`,`section`);

--
-- Indexes for table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attendance_backup`
--
ALTER TABLE `attendance_backup`
  MODIFY `backup_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `att_students`
--
ALTER TABLE `att_students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `att_students_backup`
--
ALTER TABLE `att_students_backup`
  MODIFY `backup_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `email_logs`
--
ALTER TABLE `email_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
