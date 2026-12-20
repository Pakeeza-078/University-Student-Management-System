-- University Student Management System (USMS) Database Schema
-- Compatible with MySQL 5.7+ / 8.0+ / MariaDB
-- Character Set: utf8mb4 / utf8mb4_unicode_ci

CREATE DATABASE IF NOT EXISTS `university_student_management` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `university_student_management`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `results`;
DROP TABLE IF EXISTS `attendance`;
DROP TABLE IF EXISTS `enrollments`;
DROP TABLE IF EXISTS `courses`;
DROP TABLE IF EXISTS `academic_sessions`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `faculty`;
DROP TABLE IF EXISTS `departments`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users Table (RBAC Authentication)
CREATE TABLE `users` (
  `user_id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(60) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'faculty', 'student') NOT NULL,
  `status` ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
  `last_login` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_role` (`role`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Departments Table
CREATE TABLE `departments` (
  `department_id` INT AUTO_INCREMENT PRIMARY KEY,
  `department_code` VARCHAR(20) NOT NULL UNIQUE,
  `department_name` VARCHAR(100) NOT NULL,
  `head_of_department` VARCHAR(100) NULL,
  `contact_email` VARCHAR(100) NULL,
  `contact_phone` VARCHAR(30) NULL,
  `description` TEXT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Faculty Table
CREATE TABLE `faculty` (
  `faculty_id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `department_id` INT NOT NULL,
  `faculty_code` VARCHAR(30) NOT NULL UNIQUE,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `phone` VARCHAR(30) NULL,
  `designation` VARCHAR(80) NOT NULL,
  `qualification` VARCHAR(100) NULL,
  `joining_date` DATE NULL,
  `status` ENUM('active', 'on_leave', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`department_id`) ON DELETE RESTRICT,
  INDEX `idx_faculty_dept` (`department_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Students Table
CREATE TABLE `students` (
  `student_id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `department_id` INT NOT NULL,
  `student_reg_no` VARCHAR(40) NOT NULL UNIQUE,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `phone` VARCHAR(30) NULL,
  `date_of_birth` DATE NULL,
  `gender` ENUM('Male', 'Female', 'Other') DEFAULT 'Male',
  `admission_date` DATE NOT NULL,
  `current_semester` TINYINT UNSIGNED DEFAULT 1,
  `address` TEXT NULL,
  `guardian_name` VARCHAR(100) NULL,
  `guardian_phone` VARCHAR(30) NULL,
  `status` ENUM('active', 'graduated', 'suspended', 'dropped') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`department_id`) ON DELETE RESTRICT,
  INDEX `idx_student_reg` (`student_reg_no`),
  INDEX `idx_student_dept` (`department_id`),
  INDEX `idx_student_sem` (`current_semester`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Academic Sessions Table
CREATE TABLE `academic_sessions` (
  `session_id` INT AUTO_INCREMENT PRIMARY KEY,
  `session_name` VARCHAR(50) NOT NULL UNIQUE,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `is_current` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Courses Table
CREATE TABLE `courses` (
  `course_id` INT AUTO_INCREMENT PRIMARY KEY,
  `department_id` INT NOT NULL,
  `faculty_id` INT NULL,
  `course_code` VARCHAR(20) NOT NULL UNIQUE,
  `course_title` VARCHAR(100) NOT NULL,
  `credit_hours` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `description` TEXT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`department_id`) ON DELETE RESTRICT,
  FOREIGN KEY (`faculty_id`) REFERENCES `faculty`(`faculty_id`) ON DELETE SET NULL,
  INDEX `idx_course_dept` (`department_id`),
  INDEX `idx_course_faculty` (`faculty_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Enrollments Table (Unique registration per student, course & session)
CREATE TABLE `enrollments` (
  `enrollment_id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `course_id` INT NOT NULL,
  `session_id` INT NOT NULL,
  `enrollment_date` DATE NOT NULL,
  `status` ENUM('enrolled', 'completed', 'dropped') DEFAULT 'enrolled',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_student_course_session` (`student_id`, `course_id`, `session_id`),
  FOREIGN KEY (`student_id`) REFERENCES `students`(`student_id`) ON DELETE CASCADE,
  FOREIGN KEY (`course_id`) REFERENCES `courses`(`course_id`) ON DELETE RESTRICT,
  FOREIGN KEY (`session_id`) REFERENCES `academic_sessions`(`session_id`) ON DELETE RESTRICT,
  INDEX `idx_enroll_student` (`student_id`),
  INDEX `idx_enroll_course` (`course_id`),
  INDEX `idx_enroll_session` (`session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Attendance Table (Unique attendance per enrollment per date)
CREATE TABLE `attendance` (
  `attendance_id` INT AUTO_INCREMENT PRIMARY KEY,
  `enrollment_id` INT NOT NULL,
  `attendance_date` DATE NOT NULL,
  `status` ENUM('Present', 'Absent', 'Late', 'Excused') NOT NULL DEFAULT 'Present',
  `remarks` VARCHAR(255) NULL,
  `marked_by` INT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_enrollment_date` (`enrollment_id`, `attendance_date`),
  FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments`(`enrollment_id`) ON DELETE CASCADE,
  FOREIGN KEY (`marked_by`) REFERENCES `faculty`(`faculty_id`) ON DELETE SET NULL,
  INDEX `idx_att_date` (`attendance_date`),
  INDEX `idx_att_enroll` (`enrollment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Results Table (Grading per enrollment per exam_type)
CREATE TABLE `results` (
  `result_id` INT AUTO_INCREMENT PRIMARY KEY,
  `enrollment_id` INT NOT NULL,
  `exam_type` ENUM('Overall', 'Midterm', 'Final', 'Quiz', 'Assignment') NOT NULL DEFAULT 'Overall',
  `total_marks` DECIMAL(5,2) NOT NULL DEFAULT 100.00,
  `obtained_marks` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `percentage` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `grade` VARCHAR(5) NOT NULL DEFAULT 'F',
  `gpa_point` DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  `remarks` VARCHAR(255) NULL,
  `is_published` TINYINT(1) DEFAULT 1,
  `evaluated_by` INT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_enrollment_exam` (`enrollment_id`, `exam_type`),
  FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments`(`enrollment_id`) ON DELETE CASCADE,
  FOREIGN KEY (`evaluated_by`) REFERENCES `faculty`(`faculty_id`) ON DELETE SET NULL,
  INDEX `idx_result_enroll` (`enrollment_id`),
  INDEX `idx_result_exam` (`exam_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================================
-- SEED DATA
-- Default password for all seed accounts: "Password@123"
-- Bcrypt Hash: $2y$10$wT8m98v5b9HkH1jK.x81CeWc1lT1mU74kO8X0p9Nq8jE67YwD7y2e
-- ========================================================================

-- Seed Users
INSERT INTO `users` (`user_id`, `username`, `email`, `password_hash`, `role`, `status`) VALUES
(1, 'admin', 'admin@usms.edu', '$2y$10$wT8m98v5b9HkH1jK.x81CeWc1lT1mU74kO8X0p9Nq8jE67YwD7y2e', 'admin', 'active'),
(2, 'dr.bilal', 'bilal.umar@usms.edu', '$2y$10$wT8m98v5b9HkH1jK.x81CeWc1lT1mU74kO8X0p9Nq8jE67YwD7y2e', 'faculty', 'active'),
(3, 'faculty', 'faculty@usms.edu', '$2y$10$wT8m98v5b9HkH1jK.x81CeWc1lT1mU74kO8X0p9Nq8jE67YwD7y2e', 'faculty', 'active'),
(4, 'student', 'student@usms.edu', '$2y$10$wT8m98v5b9HkH1jK.x81CeWc1lT1mU74kO8X0p9Nq8jE67YwD7y2e', 'student', 'active'),
(5, 'mahnoor', 'mahnoor@student.usms.edu', '$2y$10$wT8m98v5b9HkH1jK.x81CeWc1lT1mU74kO8X0p9Nq8jE67YwD7y2e', 'student', 'active'),
(6, 'pakeeza.saqlain', 'pakeeza@student.usms.edu', '$2y$10$wT8m98v5b9HkH1jK.x81CeWc1lT1mU74kO8X0p9Nq8jE67YwD7y2e', 'student', 'active'),
(7, 'komal.naveed', 'komal@student.usms.edu', '$2y$10$wT8m98v5b9HkH1jK.x81CeWc1lT1mU74kO8X0p9Nq8jE67YwD7y2e', 'student', 'active'),
(8, 'aisal.batool', 'aisal@student.usms.edu', '$2y$10$wT8m98v5b9HkH1jK.x81CeWc1lT1mU74kO8X0p9Nq8jE67YwD7y2e', 'student', 'active'),
(9, 'rimsha.naz', 'rimsha@student.usms.edu', '$2y$10$wT8m98v5b9HkH1jK.x81CeWc1lT1mU74kO8X0p9Nq8jE67YwD7y2e', 'student', 'active'),
(10, 'amina.komal', 'amina@student.usms.edu', '$2y$10$wT8m98v5b9HkH1jK.x81CeWc1lT1mU74kO8X0p9Nq8jE67YwD7y2e', 'student', 'active'),
(11, 'ramla.gul', 'ramla@student.usms.edu', '$2y$10$wT8m98v5b9HkH1jK.x81CeWc1lT1mU74kO8X0p9Nq8jE67YwD7y2e', 'student', 'active');

-- Seed Departments
INSERT INTO `departments` (`department_id`, `department_code`, `department_name`, `head_of_department`, `contact_email`, `contact_phone`, `description`, `status`) VALUES
(1, 'CS', 'Department of Computer Science', 'Dr. Tariq Mahmood', 'cs@usms.edu', '+92 51 9290001', 'Focuses on fundamental algorithms, artificial intelligence, and computing systems.', 'active'),
(2, 'IT', 'Department of Information Technology', 'Mr. Bilal Umar', 'it@usms.edu', '+92 51 9290002', 'Specializes in software engineering, enterprise web systems, networks, and cloud computing.', 'active'),
(3, 'SE', 'Department of Software Engineering', 'Dr. Nadia Rasheed', 'se@usms.edu', '+92 51 9290003', 'Focuses on scalable software architectures, agile engineering, and QA.', 'active'),
(4, 'BBA', 'Faculty of Management Sciences', 'Dr. Farhan Ali', 'bba@usms.edu', '+92 51 9290004', 'Business administration, digital marketing, and financial management.', 'active');

-- Seed Faculty
INSERT INTO `faculty` (`faculty_id`, `user_id`, `department_id`, `faculty_code`, `first_name`, `last_name`, `email`, `phone`, `designation`, `qualification`, `joining_date`, `status`) VALUES
(1, 2, 2, 'FAC-IT-001', 'Bilal', 'Umar', 'bilal.umar@usms.edu', '+92 300 1234567', 'Assistant Professor & Course Instructor', 'MS in Information Technology', '2019-08-15', 'active'),
(2, 3, 1, 'FAC-CS-002', 'Ahmed', 'Hassan', 'faculty@usms.edu', '+92 301 7654321', 'Senior Lecturer', 'MS in Computer Science', '2020-02-01', 'active');

-- Seed Academic Sessions
INSERT INTO `academic_sessions` (`session_id`, `session_name`, `start_date`, `end_date`, `is_current`) VALUES
(1, 'Fall 2024', '2024-09-01', '2025-01-31', 0),
(2, 'Spring 2025', '2025-02-01', '2025-06-30', 1),
(3, 'Fall 2025', '2025-09-01', '2026-01-31', 0);

-- Seed Courses
INSERT INTO `courses` (`course_id`, `department_id`, `faculty_id`, `course_code`, `course_title`, `credit_hours`, `semester`, `description`, `status`) VALUES
(1, 2, 1, 'IT-301', 'Web Technologies & Application Frameworks', 4, 5, 'Modern full-stack web engineering, PHP, relational databases, MVC, and web security.', 'active'),
(2, 2, 1, 'IT-302', 'Database Administration & Architecture', 3, 5, 'Relational schema design, normalization, query optimization, indexing, and transactions.', 'active'),
(3, 1, 2, 'CS-201', 'Data Structures & Algorithms', 4, 3, 'Fundamental data structures, computational complexity, graphs, and dynamic programming.', 'active'),
(4, 3, 1, 'SE-305', 'Software Quality Assurance & Testing', 3, 6, 'Verification, validation, automated unit testing, CI/CD, and defect prevention.', 'active'),
(5, 2, 1, 'IT-401', 'Cloud Computing & DevOps', 3, 7, 'Containerization, microservices, cloud storage, virtualization, and deployment.', 'active');

-- Seed Students
INSERT INTO `students` (`student_id`, `user_id`, `department_id`, `student_reg_no`, `first_name`, `last_name`, `email`, `phone`, `date_of_birth`, `gender`, `admission_date`, `current_semester`, `address`, `status`) VALUES
(1, 4, 2, 'UOC-ITEF2025-001', 'Demo', 'Student', 'student@usms.edu', '+92 312 9000001', '2003-05-10', 'Male', '2022-09-15', 5, 'University Hostel Block A, Rawalpindi', 'active'),
(2, 5, 2, 'UOC-ITEF2025-075', 'Mahnoor', 'Fatima', 'mahnoor@student.usms.edu', '+92 312 9000002', '2003-08-14', 'Female', '2022-09-15', 5, 'Chaklala Scheme III, Rawalpindi', 'active'),
(3, 6, 2, 'UOC-ITEF2025-078', 'Pakeeza', 'Saqlain', 'pakeeza@student.usms.edu', '+92 312 9000003', '2004-01-20', 'Female', '2022-09-15', 5, 'Satellite Town, Rawalpindi', 'active'),
(4, 7, 2, 'UOC-ITEF2025-073', 'Komal', 'Naveed', 'komal@student.usms.edu', '+92 312 9000004', '2003-11-05', 'Female', '2022-09-15', 5, 'Westridge, Rawalpindi', 'active'),
(5, 8, 2, 'UOC-ITEF2025-088', 'Aisal', 'Batool', 'aisal@student.usms.edu', '+92 312 9000005', '2003-04-12', 'Female', '2022-09-15', 5, 'Bahria Town Phase 4, Islamabad', 'active'),
(6, 9, 2, 'UOC-ITEF2025-099', 'Rimsha', 'Naz', 'rimsha@student.usms.edu', '+92 312 9000006', '2004-02-18', 'Female', '2022-09-15', 5, 'G-11/3, Islamabad', 'active'),
(7, 10, 2, 'UOC-ITEF2025-079', 'Amina', 'Komal', 'amina@student.usms.edu', '+92 312 9000007', '2003-09-25', 'Female', '2022-09-15', 5, 'Saddar, Rawalpindi', 'active'),
(8, 11, 2, 'UOC-ITEF2025-094', 'Ramla', 'Gul', 'ramla@student.usms.edu', '+92 312 9000008', '2004-03-30', 'Female', '2022-09-15', 5, 'F-8/2, Islamabad', 'active');

-- Seed Enrollments (Spring 2025, Session ID 2)
INSERT INTO `enrollments` (`enrollment_id`, `student_id`, `course_id`, `session_id`, `enrollment_date`, `status`) VALUES
(1, 1, 1, 2, '2025-02-05', 'enrolled'),
(2, 1, 2, 2, '2025-02-05', 'enrolled'),
(3, 2, 1, 2, '2025-02-05', 'enrolled'),
(4, 2, 2, 2, '2025-02-05', 'enrolled'),
(5, 3, 1, 2, '2025-02-05', 'enrolled'),
(6, 4, 1, 2, '2025-02-05', 'enrolled'),
(7, 5, 1, 2, '2025-02-05', 'enrolled'),
(8, 6, 1, 2, '2025-02-05', 'enrolled'),
(9, 7, 1, 2, '2025-02-05', 'enrolled'),
(10, 8, 1, 2, '2025-02-05', 'enrolled');

-- Seed Attendance Records
INSERT INTO `attendance` (`enrollment_id`, `attendance_date`, `status`, `remarks`, `marked_by`) VALUES
(1, '2025-02-10', 'Present', 'Attentive in class', 1),
(1, '2025-02-12', 'Present', 'On time', 1),
(1, '2025-02-17', 'Absent', 'Medical leave submitted', 1),
(1, '2025-02-19', 'Present', 'Active participation', 1),
(2, '2025-02-11', 'Present', 'On time', 1),
(2, '2025-02-13', 'Present', 'Lab completed', 1),
(3, '2025-02-10', 'Present', 'On time', 1),
(3, '2025-02-12', 'Present', 'On time', 1),
(3, '2025-02-17', 'Present', 'On time', 1),
(3, '2025-02-19', 'Present', 'On time', 1),
(5, '2025-02-10', 'Present', 'On time', 1),
(5, '2025-02-12', 'Late', 'Late by 10 mins', 1),
(6, '2025-02-10', 'Present', 'On time', 1),
(7, '2025-02-10', 'Present', 'On time', 1),
(8, '2025-02-10', 'Present', 'On time', 1),
(9, '2025-02-10', 'Present', 'On time', 1),
(10, '2025-02-10', 'Present', 'On time', 1);

-- Seed Results
INSERT INTO `results` (`enrollment_id`, `exam_type`, `total_marks`, `obtained_marks`, `percentage`, `grade`, `gpa_point`, `remarks`, `is_published`, `evaluated_by`) VALUES
(1, 'Overall', 100.00, 88.50, 88.50, 'A', 4.00, 'Excellent performance', 1, 1),
(1, 'Midterm', 30.00, 26.50, 88.33, 'A', 4.00, 'Strong grasp of fundamentals', 1, 1),
(2, 'Overall', 100.00, 81.00, 81.00, 'B+', 3.30, 'Good work in SQL & indexing', 1, 1),
(3, 'Overall', 100.00, 93.00, 93.00, 'A', 4.00, 'Outstanding analytical skills', 1, 1),
(4, 'Overall', 100.00, 86.00, 86.00, 'A', 4.00, 'Consistent high quality', 1, 1),
(5, 'Overall', 100.00, 78.50, 78.50, 'B', 3.00, 'Solid performance', 1, 1),
(6, 'Overall', 100.00, 84.00, 84.00, 'B+', 3.30, 'Very good participation', 1, 1),
(7, 'Overall', 100.00, 91.50, 91.50, 'A', 4.00, 'Top tier submissions', 1, 1),
(8, 'Overall', 100.00, 87.00, 87.00, 'A', 4.00, 'High quality code', 1, 1),
(9, 'Overall', 100.00, 82.50, 82.50, 'B+', 3.30, 'Good practical grasp', 1, 1),
(10, 'Overall', 100.00, 89.00, 89.00, 'A', 4.00, 'Excellent lab work', 1, 1);
