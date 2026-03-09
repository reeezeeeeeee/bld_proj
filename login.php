<?php
$pageTitle = 'Donor Login';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/header.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $errors[] = 'Invalid request. Please try again.';
    } elseif (!checkLoginRateLimit()) {
        $waitMin = ceil(getLoginWaitTime() / 60);
        $errors[] = "Too many login attempts. Please wait $waitMin minute(s).";
    } else {
        $email    = sanitize($_POST['email']    ?? '');
        $password = $_POST['password']          ?? '';

        if (!$email || !$password) {
            $errors[] = 'Please enter email and password.';
        } else {
            $stmt = $conn->prepare("SELECT * FROM donors WHERE email = ?");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $donor = $stmt->get_result()->fetch_assoc();

            if ($donor && password_verify($password, $donor['password'])) {
                session_regenerate_id(true);
                $_SESSION['donor_id']   = $donor['id'];
                $_SESSION['donor_name'] = $donor['full_name'];
                $_SESSION['login_attempts'] = [];
                setFlash('success', 'Welcome back, ' . sanitize($donor['full_name']) . '!');
                header('Location: /project_blood/donor/dashboard.php');
                exit;
            } else {
                recordLoginAttempt();
                $errors[] = 'Invalid email or password.';
            }
        }
    }
}
?>

<section class="container form-wrapper">
    <div class="card">
        <h2 class="text-center mb-3">Donor Login</h2>

        <?php if ($errors): ?>
            <div class="alert alert-danger"><?= implode('<br>', $errors) ?></div>
        <?php endif; ?>

        <form method="POST" data-validate>
            <?= csrfField() ?>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" class="form-control" required
                       value="<?= $email ?? '' ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block mt-2">Login</button>
            <p class="text-center mt-2">Don't have an account? <a href="/project_blood/register.php">Register here</a></p>
            <p class="text-center mt-1"><a href="/project_blood/admin/login.php">Admin Login &rarr;</a></p>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
