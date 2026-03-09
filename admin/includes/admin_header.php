<?php
/**
 * Shared admin header
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
$pageTitle = $pageTitle ?? 'Admin Panel';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($pageTitle) ?> | Blood Tracker Admin</title>
    <link rel="stylesheet" href="/project_blood/assets/css/style.css">
</head>
<body>

<!-- Admin Navbar -->
<nav class="navbar" style="background:var(--dark);">
    <div class="container">
        <a href="/project_blood/admin/dashboard.php" class="navbar-brand" style="color:#fff;">
            Blood<span style="color:var(--accent);">Tracker</span> <small style="opacity:.6;font-size:.75rem;margin-left:6px;">ADMIN</small>
        </a>
        <ul class="nav-links">
            <li><a href="/project_blood/index.php" style="color:rgba(255,255,255,.7);">View Site</a></li>
            <li><a href="/project_blood/admin/logout.php" class="btn btn-sm btn-danger">Logout</a></li>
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
