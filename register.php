<?php
$pageTitle = 'Donor Registration';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/header.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $full_name  = sanitize($_POST['full_name']  ?? '');
        $email      = sanitize($_POST['email']      ?? '');
        $phone      = sanitize($_POST['phone']      ?? '');
        $age        = (int)($_POST['age']           ?? 0);
        $blood_group= $_POST['blood_group']         ?? '';
        $address    = sanitize($_POST['address']     ?? '');
        $city       = sanitize($_POST['city']        ?? '');
        $password   = $_POST['password']             ?? '';
        $confirm    = $_POST['confirm_password']     ?? '';

        // validation
        if (!$full_name) $errors[] = 'Full name is required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if (!$phone)     $errors[] = 'Phone number is required.';
        if ($age < 18 || $age > 65) $errors[] = 'Age must be between 18 and 65.';
        if (!in_array($blood_group, ['A+','A-','B+','B-','AB+','AB-','O+','O-'])) $errors[] = 'Select a valid blood group.';
        if (!$address)   $errors[] = 'Address is required.';
        if (!$city)      $errors[] = 'City is required.';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';

        // duplicate email
        if (empty($errors)) {
            $chk = $conn->prepare("SELECT id FROM donors WHERE email = ?");
            $chk->bind_param('s', $email);
            $chk->execute();
            if ($chk->get_result()->num_rows > 0) $errors[] = 'Email is already registered.';
        }

        if (empty($errors)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO donors (full_name, email, password, phone, age, blood_group, address, city) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->bind_param('ssssisss', $full_name, $email, $hash, $phone, $age, $blood_group, $address, $city);
            if ($stmt->execute()) {
                sendWelcomeEmail($email, $full_name, $blood_group);
                setFlash('success', 'Registration successful! A welcome email has been sent. Please log in.');
                header('Location: /project_blood/login.php');
                exit;
            } else {
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}
?>

<section class="container form-wrapper">
    <div class="card">
        <h2 class="text-center mb-3">Donor Registration</h2>

        <?php if ($errors): ?>
            <div class="alert alert-danger"><?= implode('<br>', $errors) ?></div>
        <?php endif; ?>

        <form method="POST" data-validate>
            <?= csrfField() ?>
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" name="full_name" id="full_name" class="form-control" required
                       value="<?= $full_name ?? '' ?>">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" name="email" id="email" class="form-control" required
                           value="<?= $email ?? '' ?>">
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" name="phone" id="phone" class="form-control" required
                           value="<?= $phone ?? '' ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="age">Age</label>
                    <input type="number" name="age" id="age" class="form-control" min="18" max="65" required
                           value="<?= $age ?? '' ?>">
                </div>
                <div class="form-group">
                    <label for="blood_group">Blood Group</label>
                    <select name="blood_group" id="blood_group" class="form-control" required>
                        <option value="">-- Select --</option>
                        <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg): ?>
                            <option value="<?= $bg ?>" <?= (isset($blood_group) && $blood_group === $bg) ? 'selected' : '' ?>><?= $bg ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="address">Address</label>
                <textarea name="address" id="address" class="form-control" required><?= $address ?? '' ?></textarea>
            </div>

            <div class="form-group">
                <label for="city">City</label>
                <input type="text" name="city" id="city" class="form-control" required
                       value="<?= $city ?? '' ?>">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block mt-2">Register</button>
            <p class="text-center mt-2">Already have an account? <a href="/project_blood/login.php">Login here</a></p>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
