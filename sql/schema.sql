-- Blood Donation Tracker - Database Schema
-- Run this file to set up the MySQL database

CREATE DATABASE IF NOT EXISTS blood_donation_tracker
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE blood_donation_tracker;

-- ─────────────────────────────────────────────
-- Admin accounts
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS admins (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(100) NOT NULL,
    created_at  DATETIME     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- NOTE: Run setup.php after importing this schema to create the admin account
-- with a proper bcrypt-hashed password.

-- ─────────────────────────────────────────────
-- Donors
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS donors (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(100)  NOT NULL,
    email           VARCHAR(100)  NOT NULL UNIQUE,
    password        VARCHAR(255)  NOT NULL,
    phone           VARCHAR(20)   NOT NULL,
    age             INT           NOT NULL,
    blood_group     ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    address         TEXT          NOT NULL,
    city            VARCHAR(100)  NOT NULL,
    status          ENUM('Active','Inactive') DEFAULT 'Active',
    created_at      DATETIME      DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─────────────────────────────────────────────
-- Donation history
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS donation_history (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    donor_id        INT           NOT NULL,
    donation_date   DATE          NOT NULL,
    hospital_name   VARCHAR(200)  NOT NULL,
    remarks         TEXT,
    created_at      DATETIME      DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (donor_id) REFERENCES donors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─────────────────────────────────────────────
-- Appointments
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS appointments (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    donor_id        INT           NOT NULL,
    hospital_name   VARCHAR(200)  NOT NULL,
    appointment_date DATE         NOT NULL,
    time_slot       VARCHAR(50)   NOT NULL,
    status          ENUM('Booked','Completed','Cancelled') DEFAULT 'Booked',
    created_at      DATETIME      DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (donor_id) REFERENCES donors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─────────────────────────────────────────────
-- Blood requests
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS blood_requests (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    patient_name    VARCHAR(100)  NOT NULL,
    blood_group     ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    units_needed    INT           NOT NULL DEFAULT 1,
    hospital_name   VARCHAR(200)  NOT NULL,
    contact_phone   VARCHAR(20)   NOT NULL,
    contact_email   VARCHAR(100),
    location        VARCHAR(200)  NOT NULL,
    urgency         ENUM('Normal','Urgent','Critical') DEFAULT 'Normal',
    status          ENUM('Open','Fulfilled','Cancelled') DEFAULT 'Open',
    remarks         TEXT,
    created_at      DATETIME      DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─────────────────────────────────────────────
-- Blood banks
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS blood_banks (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(200)  NOT NULL,
    address         TEXT          NOT NULL,
    city            VARCHAR(100)  NOT NULL,
    phone           VARCHAR(20)   NOT NULL,
    email           VARCHAR(100),
    operating_hours VARCHAR(100)  DEFAULT '9:00 AM - 5:00 PM',
    latitude        DECIMAL(10,7),
    longitude       DECIMAL(10,7),
    status          ENUM('Active','Inactive') DEFAULT 'Active',
    created_at      DATETIME      DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─────────────────────────────────────────────
-- Notifications
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS notifications (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    donor_id    INT           NOT NULL,
    title       VARCHAR(200)  NOT NULL,
    message     TEXT          NOT NULL,
    is_read     TINYINT(1)    DEFAULT 0,
    created_at  DATETIME      DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (donor_id) REFERENCES donors(id) ON DELETE CASCADE
) ENGINE=InnoDB;
