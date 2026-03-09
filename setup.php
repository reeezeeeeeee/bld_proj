<?php
/**
 * Setup helper – run once to create admin account with proper bcrypt hash.
 * Visit: http://localhost/project_blood/setup.php
 * This file auto-disables after first successful run.
 */

// Check if setup was already completed
$lockFile = __DIR__ . '/config/.setup_done';
if (file_exists($lockFile)) {
    die('Setup has already been completed. Delete config/.setup_done to re-run.');
}

require_once __DIR__ . '/config/database.php';

$username = 'admin';
$password = 'admin123';
$hash     = password_hash($password, PASSWORD_DEFAULT);

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Setup</title>";
echo "<link rel='stylesheet' href='/project_blood/assets/css/style.css'>";
echo "</head><body>";
echo "<section class='container form-wrapper' style='margin-top:60px;'><div class='card'>";
echo "<h2 class='text-center mb-3'>Blood Donation Tracker &ndash; Setup</h2>";

// Delete any existing admin row to avoid hash mismatch issues
$conn->query("DELETE FROM admins WHERE username = '" . $conn->real_escape_string($username) . "'");

// Insert fresh admin with a real bcrypt hash
$stmt = $conn->prepare("INSERT INTO admins (username, password, full_name, email) VALUES (?, ?, 'System Admin', 'admin@bloodtracker.com')");
$stmt->bind_param('ss', $username, $hash);

if ($stmt->execute()) {
    // Create lock file to prevent re-running
    file_put_contents($lockFile, date('Y-m-d H:i:s'));
    echo "<div class='alert alert-success'>Admin account created successfully!</div>";
    echo "<p><strong>Username:</strong> " . htmlspecialchars($username) . "</p>";
    echo "<p><strong>Password:</strong> " . htmlspecialchars($password) . "</p>";
} else {
    echo "<div class='alert alert-danger'>Setup failed: " . htmlspecialchars($stmt->error) . "</div>";
}

echo "<p style='color:var(--danger);margin-top:16px;'>&#9888; Delete this file (setup.php) after running it!</p>";
echo "<a href='/project_blood/admin/login.php' class='btn btn-primary btn-block mt-2'>Go to Admin Login &rarr;</a>";
echo "</div></section></body></html>";
