<?php
/**
 * Shared header
 * Variables expected (optional): $pageTitle, $bodyClass
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/auth.php';
$pageTitle = $pageTitle ?? 'Blood Donation Tracker';
$bodyClass = $bodyClass ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($pageTitle) ?></title>
    <link rel="stylesheet" href="/project_blood/assets/css/style.css">
</head>
<body class="<?= $bodyClass ?>">

<!-- Navbar -->
<nav class="navbar">
    <div class="container">
        <a href="/project_blood/index.php" class="navbar-brand">
            Blood<span>Tracker</span>
        </a>
        <button class="nav-toggle" aria-label="Toggle navigation">&#9776;</button>
        <ul class="nav-links">
            <li><a href="/project_blood/index.php">Home</a></li>
            <li><a href="/project_blood/search.php">Find Donors</a></li>
            <li><a href="/project_blood/blood_request.php">Request Blood</a></li>
            <li><a href="/project_blood/blood_banks.php">Blood Banks</a></li>
            <?php if (!empty($_SESSION['donor_id'])): ?>
                <li><a href="/project_blood/donor/dashboard.php">Dashboard</a></li>
                <li><a href="/project_blood/donor/notifications.php">Notifications<?php
                    // Show unread count
                    if (isset($conn)) {
                        $nCount = $conn->query("SELECT COUNT(*) AS c FROM notifications WHERE donor_id={$_SESSION['donor_id']} AND is_read=0")->fetch_assoc()['c'];
                        if ($nCount > 0) echo ' <span class="badge badge-danger">' . $nCount . '</span>';
                    }
                ?></a></li>
                <li><a href="/project_blood/logout.php" class="btn btn-sm btn-danger">Logout</a></li>
            <?php else: ?>
                <li><a href="/project_blood/login.php">Login</a></li>
                <li><a href="/project_blood/register.php" class="btn btn-sm btn-primary">Register</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>

<?php
$flash = getFlash();
if ($flash): ?>
<div class="container mt-2">
    <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['msg'] ?></div>
</div>
<?php endif; ?>
