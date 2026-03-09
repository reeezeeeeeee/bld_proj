<?php
$pageTitle = 'My Profile';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireDonorLogin();

$donor  = currentDonor($conn);
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $full_name  = sanitize($_POST['full_name']  ?? '');
        $email_new  = sanitize($_POST['email']       ?? '');
        $phone      = sanitize($_POST['phone']      ?? '');
        $age        = (int)($_POST['age']           ?? 0);
        $address    = sanitize($_POST['address']     ?? '');
        $city       = sanitize($_POST['city']        ?? '');
        $status     = ($_POST['status'] === 'Inactive') ? 'Inactive' : 'Active';

        if (!$full_name) $errors[] = 'Name is required.';
        if (!$email_new || !filter_var($email_new, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
        if ($age < 18 || $age > 65) $errors[] = 'Age must be between 18 and 65.';

        // Check for duplicate email if changed
        if ($email_new && $email_new !== $donor['email']) {
            $dup = $conn->prepare("SELECT id FROM donors WHERE email = ? AND id != ?");
            $dup->bind_param('si', $email_new, $donor['id']);
            $dup->execute();
            if ($dup->get_result()->num_rows > 0) {
                $errors[] = 'That email is already in use by another donor.';
            }
        }

        if (empty($errors)) {
            $stmt = $conn->prepare("UPDATE donors SET full_name=?, email=?, phone=?, age=?, address=?, city=?, status=? WHERE id=?");
            $stmt->bind_param('sssisssi', $full_name, $email_new, $phone, $age, $address, $city, $status, $donor['id']);
            $stmt->execute();
            $donor = currentDonor($conn); // refresh
            $success = true;
        }
    }

    if ($action === 'change_password') {
        $current  = $_POST['current_password'] ?? '';
        $newpw    = $_POST['new_password']     ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $donor['password'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($newpw) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        } elseif ($newpw !== $confirm) {
            $errors[] = 'Passwords do not match.';
        } else {
            $hash = password_hash($newpw, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE donors SET password=? WHERE id=?");
            $stmt->bind_param('si', $hash, $donor['id']);
            $stmt->execute();
            $success = true;
        }
    }
    } // end CSRF else
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard">
    <aside class="sidebar">
        <h4>Donor Menu</h4>
        <a href="/project_blood/donor/dashboard.php">&#128202; Dashboard</a>
        <a href="/project_blood/donor/profile.php" class="active">&#128100; My Profile</a>
        <a href="/project_blood/donor/history.php">&#128203; Donation History</a>
        <a href="/project_blood/donor/appointments.php">&#128197; Appointments</a>
        <a href="/project_blood/donor/book_appointment.php">&#10133; Book Appointment</a>
        <a href="/project_blood/donor/notifications.php">&#128276; Notifications</a>
        <a href="/project_blood/logout.php">&#128682; Logout</a>
    </aside>

    <main class="main-content">
        <h2 class="mb-3">My Profile</h2>

        <?php if ($success): ?>
            <div class="alert alert-success">Profile updated successfully!</div>
        <?php endif; ?>
        <?php if ($errors): ?>
            <div class="alert alert-danger"><?= implode('<br>', $errors) ?></div>
        <?php endif; ?>

        <!-- Profile Form -->
        <div class="card">
            <h3>Personal Details</h3>
            <form method="POST" data-validate>
                <input type="hidden" name="action" value="update_profile">
                <?= csrfField() ?>

                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" class="form-control" required value="<?= sanitize($donor['full_name']) ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" required value="<?= sanitize($donor['email']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" class="form-control" required value="<?= sanitize($donor['phone']) ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Age</label>
                        <input type="number" name="age" class="form-control" min="18" max="65" required value="<?= $donor['age'] ?>">
                    </div>
                    <div class="form-group">
                        <label>Blood Group <small>(cannot change)</small></label>
                        <input type="text" class="form-control" value="<?= $donor['blood_group'] ?>" disabled>
                    </div>
                </div>

                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" class="form-control" required><?= sanitize($donor['address']) ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>City</label>
                        <input type="text" name="city" class="form-control" required value="<?= sanitize($donor['city']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Availability Status</label>
                        <select name="status" class="form-control">
                            <option value="Active"   <?= $donor['status']==='Active'   ? 'selected' : '' ?>>Active</option>
                            <option value="Inactive" <?= $donor['status']==='Inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary mt-2">Save Changes</button>
            </form>
        </div>

        <!-- Change Password -->
        <div class="card mt-3">
            <h3>Change Password</h3>
            <form method="POST" data-validate>
                <input type="hidden" name="action" value="change_password">
                <?= csrfField() ?>
                <div class="form-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-warning mt-2">Change Password</button>
            </form>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
