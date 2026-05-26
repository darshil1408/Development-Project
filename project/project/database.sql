-- EduCanvas LMS Database Setup Script

-- Create Database
CREATE DATABASE IF NOT EXISTS `educanvas` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `educanvas`;

-- 1. Faculty Table
CREATE TABLE IF NOT EXISTS `faculty` (
  `fid` INT AUTO_INCREMENT PRIMARY KEY,
  `fname` VARCHAR(100) NOT NULL,
  `femail` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Student Table
CREATE TABLE IF NOT EXISTS `student` (
  `sid` INT AUTO_INCREMENT PRIMARY KEY,
  `sname` VARCHAR(100) NOT NULL,
  `semail` VARCHAR(100) NOT NULL UNIQUE,
  `roll` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Course Table
CREATE TABLE IF NOT EXISTS `course` (
  `cid` INT AUTO_INCREMENT PRIMARY KEY,
  `cname` VARCHAR(100) NOT NULL,
  `credit` INT NOT NULL DEFAULT 3,
  `fid` INT NOT NULL,
  `enrollment_code` VARCHAR(10) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`fid`) REFERENCES `faculty` (`fid`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Enrollment Table (Many-to-Many student join)
CREATE TABLE IF NOT EXISTS `enrollment` (
  `eid` INT AUTO_INCREMENT PRIMARY KEY,
  `cid` INT NOT NULL,
  `sid` INT NOT NULL,
  `enrolled_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `course_student` (`cid`, `sid`),
  FOREIGN KEY (`cid`) REFERENCES `course` (`cid`) ON DELETE CASCADE,
  FOREIGN KEY (`sid`) REFERENCES `student` (`sid`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Assignment Table
CREATE TABLE IF NOT EXISTS `assignment` (
  `aid` INT AUTO_INCREMENT PRIMARY KEY,
  `cid` INT NOT NULL,
  `aname` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL,
  `amarks` INT NOT NULL,
  `duedate` DATETIME NOT NULL,
  `closedate` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`cid`) REFERENCES `course` (`cid`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Assignment Submission Table
CREATE TABLE IF NOT EXISTS `assignment_submission` (
  `asid` INT AUTO_INCREMENT PRIMARY KEY,
  `aid` INT NOT NULL,
  `sid` INT NOT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `submission_text` TEXT DEFAULT NULL,
  `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `marks_obtained` INT DEFAULT NULL,
  `feedback` TEXT DEFAULT NULL,
  `graded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `assignment_student` (`aid`, `sid`),
  FOREIGN KEY (`aid`) REFERENCES `assignment` (`aid`) ON DELETE CASCADE,
  FOREIGN KEY (`sid`) REFERENCES `student` (`sid`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Quiz Table
CREATE TABLE IF NOT EXISTS `quiz` (
  `qid` INT AUTO_INCREMENT PRIMARY KEY,
  `cid` INT NOT NULL,
  `qname` VARCHAR(255) NOT NULL,
  `qmarks` INT NOT NULL,
  `deadline` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`cid`) REFERENCES `course` (`cid`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Quiz Question Table
CREATE TABLE IF NOT EXISTS `quiz_question` (
  `qqid` INT AUTO_INCREMENT PRIMARY KEY,
  `qid` INT NOT NULL,
  `question_text` TEXT NOT NULL,
  `option_a` VARCHAR(255) NOT NULL,
  `option_b` VARCHAR(255) NOT NULL,
  `option_c` VARCHAR(255) NOT NULL,
  `option_d` VARCHAR(255) NOT NULL,
  `correct_option` CHAR(1) NOT NULL, -- 'A', 'B', 'C', or 'D'
  FOREIGN KEY (`qid`) REFERENCES `quiz` (`qid`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. Quiz Submission Table
CREATE TABLE IF NOT EXISTS `quiz_submission` (
  `qsid` INT AUTO_INCREMENT PRIMARY KEY,
  `qid` INT NOT NULL,
  `sid` INT NOT NULL,
  `score` INT NOT NULL,
  `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `quiz_student` (`qid`, `sid`),
  FOREIGN KEY (`qid`) REFERENCES `quiz` (`qid`) ON DELETE CASCADE,
  FOREIGN KEY (`sid`) REFERENCES `student` (`sid`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. Announcement Table
CREATE TABLE IF NOT EXISTS `announcement` (
  `ann_id` INT AUTO_INCREMENT PRIMARY KEY,
  `cid` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `content` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`cid`) REFERENCES `course` (`cid`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- SEED DATA FOR TESTING
-- Default password is 'password123' for all seeded users.
-- Hashed using password_hash('password123', PASSWORD_BCRYPT)
-- --------------------------------------------------------

-- Seed Faculty
INSERT INTO `faculty` (`fid`, `fname`, `femail`, `password`) VALUES
(1, 'Dr. Sarah Connor', 'sarah@educanvas.edu', '$2y$10$8K2pW65aZfX8k3qg7g8Y8eeQJ3/2Tz7m4M3.7uU5M1W2S4eQ21zO6');

-- Seed Student
INSERT INTO `student` (`sid`, `sname`, `semail`, `roll`, `password`) VALUES
(1, 'John Connor', 'john@student.edu', 'CS-2026-007', '$2y$10$8K2pW65aZfX8k3qg7g8Y8eeQJ3/2Tz7m4M3.7uU5M1W2S4eQ21zO6');

-- Seed Course
INSERT INTO `course` (`cid`, `cname`, `credit`, `fid`, `enrollment_code`) VALUES
(1, 'Introduction to Advanced Cybernetics', 4, 1, 'CYBER4');

-- Enroll Student to Course
INSERT INTO `enrollment` (`cid`, `sid`) VALUES
(1, 1);

-- Seed Announcement
INSERT INTO `announcement` (`cid`, `title`, `content`) VALUES
(1, 'Welcome to Advanced Cybernetics!', 'Hello class! I am Sarah Connor, and I will be teaching you this semester. We will explore structural hardware frameworks, microchip architectures, and neural networks. Please make sure to download the first assignment which has been uploaded.');

-- Seed Assignment
INSERT INTO `assignment` (`aid`, `cid`, `aname`, `description`, `amarks`, `duedate`, `closedate`) VALUES
(1, 1, 'T-800 CPU Logic Design', 'Provide a 3-page architectural analysis detailing how the micro-instruction registers map logic transitions inside the core CPU processing unit of a cybernetic chassis. Upload your response as a PDF or submit standard text.', 50, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 5 DAY), DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 6 DAY));

-- Seed Quiz
INSERT INTO `quiz` (`qid`, `cid`, `qname`, `qmarks`, `deadline`) VALUES
(1, 1, 'Cybernetic Systems Quiz 1', 30, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 3 DAY));

-- Seed Quiz Questions
INSERT INTO `quiz_question` (`qid`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`) VALUES
(1, 'What is the neural processor base chip model inside the T-800 series?', '6502 Standard', 'Motorola 68000', 'Cyberdyne Systems Model 101 Neural Net', 'Intel 8086 Core', 'C'),
(1, 'What year does Skynet become self-aware in the primary lore?', '1997', '2026', '2018', '2004', 'A'),
(1, 'What is the main power supply of a standard cybernetic endoskeleton?', 'Lithium Ion Cells', 'Hydrogen Fuel Cells', 'Iridium-95 Batteries', 'Nuclear Fusion Cell', 'D');
