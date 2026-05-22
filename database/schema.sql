CREATE DATABASE IF NOT EXISTS `pet_management` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `pet_management`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'staff', 'user') DEFAULT 'user',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `pet_information` (
  `PetID` VARCHAR(20) PRIMARY KEY,
  `PetName` VARCHAR(100) NOT NULL,
  `Age` INT NOT NULL,
  `Breed` VARCHAR(100) NOT NULL,
  `Status` ENUM('available', 'adopted') DEFAULT 'available',
  `photo` VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `adoption` (
  `AdoptionID` VARCHAR(20) PRIMARY KEY,
  `PetID` VARCHAR(20) NOT NULL,
  `AdopterName` VARCHAR(100) NOT NULL,
  `Contact` VARCHAR(20) NOT NULL,
  `Address` TEXT,
  `Reason` TEXT,
  `AdoptionDate` DATE NOT NULL,
  `user_id` INT DEFAULT NULL,
  FOREIGN KEY (`PetID`) REFERENCES `pet_information`(`PetID`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `doctor_information` (
  `DoctorID` VARCHAR(20) PRIMARY KEY,
  `Name` VARCHAR(100) NOT NULL,
  `Specialization` VARCHAR(100) NOT NULL,
  `Contact` VARCHAR(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `medicine_information` (
  `MedicineID` VARCHAR(20) PRIMARY KEY,
  `Name` VARCHAR(100) NOT NULL,
  `Description` TEXT,
  `Price` DECIMAL(10, 2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `appointment_information` (
  `AppointmentID` VARCHAR(20) PRIMARY KEY,
  `PetID` VARCHAR(20) NOT NULL,
  `DoctorID` VARCHAR(20) NOT NULL,
  `Date` DATE NOT NULL,
  `Reason` TEXT NOT NULL,
  `status` ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
  `user_id` INT DEFAULT NULL,
  FOREIGN KEY (`PetID`) REFERENCES `pet_information`(`PetID`),
  FOREIGN KEY (`DoctorID`) REFERENCES `doctor_information`(`DoctorID`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('info', 'success', 'warning', 'danger') DEFAULT 'info',
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `action` VARCHAR(100) NOT NULL,
  `table_name` VARCHAR(100) NOT NULL,
  `record_id` VARCHAR(100),
  `details` TEXT,
  `ip_address` VARCHAR(45),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
