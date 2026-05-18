-- Create the database
CREATE DATABASE IF NOT EXISTS `clinic_visits` 
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `clinic_visits`;

-- Table: visits (stores patient visit records)
CREATE TABLE IF NOT EXISTS `visits` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `patient_name` VARCHAR(100) NOT NULL,
    `patient_age` INT(3) NOT NULL,
    `gender` ENUM('Male', 'Female', 'Other') NOT NULL,
    `blood_pressure` VARCHAR(20) DEFAULT NULL,
    `temperature` VARCHAR(10) DEFAULT NULL,
    `heart_rate` VARCHAR(10) DEFAULT NULL,
    `visit_date` DATE NOT NULL,
    `visit_time` VARCHAR(10) DEFAULT NULL,
    `symptoms` TEXT NOT NULL,
    `diagnosis` TEXT DEFAULT NULL,
    `medication` TEXT DEFAULT NULL,
    `follow_up_date` DATE DEFAULT NULL,
    `visit_status` ENUM('Check-up', 'Follow-up', 'Emergency', 'Admitted', 'Discharged') DEFAULT 'Check-up',
    `doctor_name` VARCHAR(100) NOT NULL,
    `staff_name` VARCHAR(100) DEFAULT NULL,
    PRIMARY KEY (`id`),
    INDEX `idx_patient_name` (`patient_name`),
    INDEX `idx_visit_date` (`visit_date`),
    INDEX `idx_doctor_name` (`doctor_name`),
    INDEX `idx_visit_status` (`visit_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: medical_history (stores patients' long-term medical conditions)
CREATE TABLE IF NOT EXISTS `medical_history` (
    `history_id` INT(11) NOT NULL AUTO_INCREMENT,
    `patient_name` VARCHAR(100) NOT NULL,
    `condition_name` VARCHAR(150) NOT NULL,
    `diagnosed_date` DATE DEFAULT NULL,
    `severity` ENUM('Mild', 'Moderate', 'Severe', 'Critical') NOT NULL DEFAULT 'Moderate',
    `status` ENUM('Active', 'Managed', 'Resolved') NOT NULL DEFAULT 'Active',
    `notes` TEXT DEFAULT NULL,
    `recorded_by` VARCHAR(100) DEFAULT NULL,
    PRIMARY KEY (`history_id`),
    INDEX `idx_patient_name` (`patient_name`),
    INDEX `idx_condition` (`condition_name`),
    INDEX `idx_severity` (`severity`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: users (system users: admin, doctors, nurses, staff)
CREATE TABLE IF NOT EXISTS `users` (
    `user_id` INT(11) NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(100) NOT NULL,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('Admin', 'Doctor', 'Nurse', 'Staff') NOT NULL,
    `department` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(20) DEFAULT NULL,
    `employee_id` VARCHAR(50) NOT NULL UNIQUE,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    INDEX `idx_username` (`username`),
    INDEX `idx_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert a default admin user (password: admin123)
-- The password is hashed using BCRYPT. To generate the hash manually, use password_hash('admin123', PASSWORD_BCRYPT)
-- The hash below corresponds to 'admin123'
INSERT INTO `users` (`full_name`, `username`, `email`, `password`, `role`, `department`, `employee_id`, `phone`)
VALUES ('System Administrator', 'admin', 'admin@clinic.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'IT & Administration', 'ADMIN001', '000-000-0000')
ON DUPLICATE KEY UPDATE `user_id` = `user_id`;