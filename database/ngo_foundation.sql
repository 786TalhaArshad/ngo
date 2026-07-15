-- Mian Asad Bashir Foundation - NGO Database
-- Database: ngo_foundation

CREATE DATABASE IF NOT EXISTS `ngo_foundation` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `ngo_foundation`;

-- Users Table
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Settings Table
CREATE TABLE `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Opening Balances
CREATE TABLE `opening_balances` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `account_type` enum('cash','bank') NOT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `date` date NOT NULL,
  `notes` text,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `account_type` (`account_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Donations (Payment Receiving)
CREATE TABLE `donations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `donor_name` varchar(150) NOT NULL,
  `father_husband_name` varchar(150) DEFAULT NULL,
  `cnic` varchar(20) DEFAULT NULL,
  `address` text,
  `phone` varchar(20) DEFAULT NULL,
  `description` text,
  `amount` decimal(15,2) NOT NULL,
  `method` enum('cash','bank') NOT NULL DEFAULT 'cash',
  `date` date NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `donations_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Disbursements (Payment Giving)
CREATE TABLE `disbursements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `recipient_name` varchar(150) NOT NULL,
  `father_husband_name` varchar(150) DEFAULT NULL,
  `cnic` varchar(20) DEFAULT NULL,
  `address` text,
  `clinic` varchar(150) DEFAULT NULL,
  `description` text,
  `amount` decimal(15,2) NOT NULL,
  `method` enum('cash','bank') NOT NULL DEFAULT 'cash',
  `date` date NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `disbursements_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Registered People (Recipients)
CREATE TABLE `people` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `father_husband_name` varchar(150) DEFAULT NULL,
  `cnic` varchar(20) DEFAULT NULL,
  `address` text,
  `phone` varchar(20) DEFAULT NULL,
  `clinic` varchar(150) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `people_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Expense Categories
CREATE TABLE `expense_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Expenses
CREATE TABLE `expenses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) NOT NULL,
  `description` text,
  `amount` decimal(15,2) NOT NULL,
  `method` enum('cash','bank') NOT NULL DEFAULT 'cash',
  `date` date NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `expense_categories` (`id`),
  CONSTRAINT `expenses_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- SEED DATA
-- ============================================

-- Default Admin User (password: A04785)
INSERT INTO `users` (`username`, `password`, `full_name`, `role`) VALUES
('admin', 'admin123', 'Administrator', 'admin');

-- Organization Settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('org_name', 'Mian Asad Bashir Foundation'),
('org_address', 'Adda Sharee More Arifwala road Sahiwal'),
('org_phone', '03004618301'),
('org_logo', 'logo.png');

-- Opening Balances (set to 0 by default - admin will update)
INSERT INTO `opening_balances` (`account_type`, `amount`, `date`, `notes`) VALUES
('cash', 0.00, CURDATE(), 'Opening balance'),
('bank', 0.00, CURDATE(), 'Opening balance');

-- Default Expense Categories
INSERT INTO `expense_categories` (`name`) VALUES
('Rent'),
('Utilities'),
('Salaries'),
('Medical Supplies'),
('Office Supplies'),
('Transportation'),
('Miscellaneous');
