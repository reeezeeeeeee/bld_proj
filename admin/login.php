<?php
$pageTitle = 'Admin Login';
require_once __DIR__ . '/../config/database.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/auth.php';

// Redirect if already logged in
if (!empty($_SESSION['admin_id'])) {
    header('Location: /project_blood/admin/dashboard.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $errors[] = 'Invalid request. Please try again.';
    } elseif (!checkLoginRateLimit()) {
        $waitMin = ceil(getLoginWaitTime() / 60);
        $errors[] = "Too many login attempts. Please wait $waitMin minute(s).";
    } else {
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password']          ?? '';

        if (!$username || !$password) {
            $errors[] = 'Please enter username and password.';
        } else {
            $stmt = $conn->prepare("SELECT * FROM admins WHERE username = ?");
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $admin = $stmt->get_result()->fetch_assoc();

            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id']   = $admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['login_attempts'] = [];
                header('Location: /project_blood/admin/dashboard.php');
                exit;
            } else {
                recordLoginAttempt();
                $errors[] = 'Invalid credentials.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Blood Tracker</title>
    <link rel="stylesheet" href="/project_blood/assets/css/style.css">
</head>
<body>
<section class="container form-wrapper" style="margin-top:80px;">
    <div class="card">
        <h2 class="text-center mb-3">&#128274; Admin Login</h2>

        <?php if ($errors): ?>
            <div class="alert alert-danger"><?= implode('<br>', $errors) ?></div>
        <?php endif; ?>

        <form method="POST" data-validate>
            <?= csrfField() ?>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" name="username" id="username" class="form-control" required
                       value="<?= $username ?? '' ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block mt-2">Login</button>
            <p class="text-center mt-2"><a href="/project_blood/login.php">&larr; Donor Login</a></p>
        </form>
    </div>
</section>
<script src="/project_blood/assets/js/main.js"></script>
</body>
</html>
