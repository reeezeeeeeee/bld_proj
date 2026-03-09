<?php
/**
 * Database configuration – Blood Donation Tracker
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // change for production
define('DB_NAME', 'blood_donation_tracker');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    error_log('Database connection failed: ' . $conn->connect_error);
    die('A database error occurred. Please try again later.');
}

$conn->set_charset("utf8mb4");
