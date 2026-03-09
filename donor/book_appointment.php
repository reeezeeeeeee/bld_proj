<?php
$pageTitle = 'Book Appointment';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
requireDonorLogin();

$donor  = currentDonor($conn);
$eligibility = checkEligibility($conn, $donor['id']);
$errors = [];

// Block ineligible donors from booking
if (!$eligibility['eligible']) {
    setFlash('danger', 'You are not eligible to donate yet. Next eligible date: ' . date('M d, Y', strtotime($eligibility['next_date'])) . ' (' . $eligibility['days_remaining'] . ' days remaining).');
    header('Location: /project_blood/donor/dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
    $hospital = sanitize($_POST['hospital_name']    ?? '');
    $date     = $_POST['appointment_date']          ?? '';
    $time     = sanitize($_POST['time_slot']        ?? '');

    if (!$hospital) $errors[] = 'Hospital name is required.';
    if (!$date)     $errors[] = 'Appointment date is required.';
    if (!$time)     $errors[] = 'Select a time slot.';
    if ($date && $date < date('Y-m-d')) $errors[] = 'Date cannot be in the past.';

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO appointments (donor_id, hospital_name, appointment_date, time_slot) VALUES (?,?,?,?)");
        $stmt->bind_param('isss', $donor['id'], $hospital, $date, $time);
        if ($stmt->execute()) {
            sendAppointmentBookedEmail($donor['email'], $donor['full_name'], $hospital, $date, $time);
            setFlash('success', 'Appointment booked successfully! A confirmation email has been sent.');
            header('Location: /project_blood/donor/appointments.php');
            exit;
        } else {
            $errors[] = 'Booking failed. Please try again.';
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
        <a href="/project_blood/donor/profile.php">&#128100; My Profile</a>
        <a href="/project_blood/donor/history.php">&#128203; Donation History</a>
        <a href="/project_blood/donor/appointments.php">&#128197; Appointments</a>
        <a href="/project_blood/donor/book_appointment.php" class="active">&#10133; Book Appointment</a>
        <a href="/project_blood/donor/notifications.php">&#128276; Notifications</a>
        <a href="/project_blood/logout.php">&#128682; Logout</a>
    </aside>

    <main class="main-content">
        <h2 class="mb-3">Book a Donation Appointment</h2>

        <?php if ($errors): ?>
            <div class="alert alert-danger"><?= implode('<br>', $errors) ?></div>
        <?php endif; ?>

        <div class="card" style="max-width:600px;">
            <form method="POST" data-validate>
                <?= csrfField() ?>
                <div class="form-group">
                    <label for="hospital_name">Hospital / Blood Bank</label>
                    <input type="text" name="hospital_name" id="hospital_name" class="form-control" required
                           placeholder="e.g. City General Hospital" value="<?= $hospital ?? '' ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="appointment_date">Preferred Date</label>
                        <input type="date" name="appointment_date" id="appointment_date"
                               class="form-control future-only" required value="<?= $date ?? '' ?>">
                    </div>
                    <div class="form-group">
                        <label for="time_slot">Time Slot</label>
                        <select name="time_slot" id="time_slot" class="form-control" required>
                            <option value="">-- Select --</option>
                            <option value="08:00 - 09:00" <?= (isset($time) && $time==='08:00 - 09:00')?'selected':'' ?>>08:00 – 09:00</option>
                            <option value="09:00 - 10:00" <?= (isset($time) && $time==='09:00 - 10:00')?'selected':'' ?>>09:00 – 10:00</option>
                            <option value="10:00 - 11:00" <?= (isset($time) && $time==='10:00 - 11:00')?'selected':'' ?>>10:00 – 11:00</option>
                            <option value="11:00 - 12:00" <?= (isset($time) && $time==='11:00 - 12:00')?'selected':'' ?>>11:00 – 12:00</option>
                            <option value="12:00 - 13:00" <?= (isset($time) && $time==='12:00 - 13:00')?'selected':'' ?>>12:00 – 13:00</option>
                            <option value="14:00 - 15:00" <?= (isset($time) && $time==='14:00 - 15:00')?'selected':'' ?>>14:00 – 15:00</option>
                            <option value="15:00 - 16:00" <?= (isset($time) && $time==='15:00 - 16:00')?'selected':'' ?>>15:00 – 16:00</option>
                            <option value="16:00 - 17:00" <?= (isset($time) && $time==='16:00 - 17:00')?'selected':'' ?>>16:00 – 17:00</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary mt-2">Book Appointment</button>
            </form>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
