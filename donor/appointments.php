<?php
$pageTitle = 'My Appointments';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireDonorLogin();

$donor = currentDonor($conn);
$errors = [];

// Cancel appointment
if (isset($_GET['cancel'])) {
    if (!verifyCsrfToken()) { setFlash('danger', 'Invalid request.'); header('Location: /project_blood/donor/appointments.php'); exit; }
    $aid = (int)$_GET['cancel'];
    $stmt = $conn->prepare("UPDATE appointments SET status='Cancelled' WHERE id=? AND donor_id=? AND status='Booked'");
    $stmt->bind_param('ii', $aid, $donor['id']);
    $stmt->execute();
    setFlash('warning', 'Appointment cancelled.');
    header('Location: /project_blood/donor/appointments.php');
    exit;
}

// Edit appointment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    if (!verifyCsrfToken()) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
    $aid      = (int)($_POST['appointment_id'] ?? 0);
    $hospital = sanitize($_POST['hospital_name'] ?? '');
    $date     = $_POST['appointment_date'] ?? '';
    $time     = sanitize($_POST['time_slot'] ?? '');

    if (!$hospital) $errors[] = 'Hospital name is required.';
    if (!$date)     $errors[] = 'Appointment date is required.';
    if (!$time)     $errors[] = 'Select a time slot.';
    if ($date && $date < date('Y-m-d')) $errors[] = 'Date cannot be in the past.';

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE appointments SET hospital_name=?, appointment_date=?, time_slot=? WHERE id=? AND donor_id=? AND status='Booked'");
        $stmt->bind_param('sssii', $hospital, $date, $time, $aid, $donor['id']);
        $stmt->execute();
        setFlash('success', 'Appointment updated successfully.');
        header('Location: /project_blood/donor/appointments.php');
        exit;
    }
    } // end CSRF else
}

// Fetch appointment for editing
$editAppt = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM appointments WHERE id=? AND donor_id=? AND status='Booked'");
    $stmt->bind_param('ii', $eid, $donor['id']);
    $stmt->execute();
    $editAppt = $stmt->get_result()->fetch_assoc();
}

$appointments = $conn->query("SELECT * FROM appointments WHERE donor_id={$donor['id']} ORDER BY appointment_date DESC");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard">
    <aside class="sidebar">
        <h4>Donor Menu</h4>
        <a href="/project_blood/donor/dashboard.php">&#128202; Dashboard</a>
        <a href="/project_blood/donor/profile.php">&#128100; My Profile</a>
        <a href="/project_blood/donor/history.php">&#128203; Donation History</a>
        <a href="/project_blood/donor/appointments.php" class="active">&#128197; Appointments</a>
        <a href="/project_blood/donor/book_appointment.php">&#10133; Book Appointment</a>
        <a href="/project_blood/donor/notifications.php">&#128276; Notifications</a>
        <a href="/project_blood/logout.php">&#128682; Logout</a>
    </aside>

    <main class="main-content">
        <h2 class="mb-3">My Appointments</h2>

        <?php if ($errors): ?>
            <div class="alert alert-danger"><?= implode('<br>', $errors) ?></div>
        <?php endif; ?>

        <a href="/project_blood/donor/book_appointment.php" class="btn btn-primary mb-3">&#10133; Book New Appointment</a>

        <?php if ($editAppt): ?>
        <!-- Edit Appointment Form -->
        <div class="card mb-3">
            <h3 class="mb-2">Edit Appointment #<?= $editAppt['id'] ?></h3>
            <form method="POST" data-validate>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="appointment_id" value="<?= $editAppt['id'] ?>">
                <?= csrfField() ?>
                <div class="form-group">
                    <label>Hospital / Blood Bank</label>
                    <input type="text" name="hospital_name" class="form-control" required
                           value="<?= sanitize($editAppt['hospital_name']) ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Preferred Date</label>
                        <input type="date" name="appointment_date" class="form-control future-only" required
                               value="<?= $editAppt['appointment_date'] ?>">
                    </div>
                    <div class="form-group">
                        <label>Time Slot</label>
                        <select name="time_slot" class="form-control" required>
                            <?php foreach (['08:00 - 09:00','09:00 - 10:00','10:00 - 11:00','11:00 - 12:00','12:00 - 13:00','14:00 - 15:00','15:00 - 16:00','16:00 - 17:00'] as $ts): ?>
                                <option value="<?= $ts ?>" <?= $editAppt['time_slot']===$ts?'selected':'' ?>><?= $ts ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-success mt-2">Save Changes</button>
                <a href="/project_blood/donor/appointments.php" class="btn btn-info mt-2">Cancel</a>
            </form>
        </div>
        <?php endif; ?>

        <?php if ($appointments && $appointments->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr><th>#</th><th>Hospital</th><th>Date</th><th>Time Slot</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php $i = 1; while ($a = $appointments->fetch_assoc()): ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><?= sanitize($a['hospital_name']) ?></td>
                        <td><?= date('M d, Y', strtotime($a['appointment_date'])) ?></td>
                        <td><?= sanitize($a['time_slot']) ?></td>
                        <td>
                            <?php
                            $bc = 'info';
                            if ($a['status'] === 'Completed') $bc = 'success';
                            if ($a['status'] === 'Cancelled') $bc = 'danger';
                            ?>
                            <span class="badge badge-<?= $bc ?>"><?= $a['status'] ?></span>
                        </td>
                        <td style="white-space:nowrap;">
                            <?php if ($a['status'] === 'Booked'): ?>
                                <a href="?edit=<?= $a['id'] ?>" class="btn btn-sm btn-info">Edit</a>
                                <a href="?cancel=<?= $a['id'] ?>&csrf_token=<?= generateCsrfToken() ?>" class="btn btn-sm btn-danger"
                                   data-confirm="Cancel this appointment?">Cancel</a>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <div class="card text-center" style="color:var(--gray);">
                <p>No appointments found.</p>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
