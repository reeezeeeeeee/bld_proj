<?php
$pageTitle = 'Manage Appointments';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
requireAdminLogin();

// Update status
if (isset($_GET['status']) && isset($_GET['id'])) {
    if (!verifyCsrfToken()) { setFlash('danger', 'Invalid request.'); header('Location: /project_blood/admin/appointments.php'); exit; }
    $aid    = (int)$_GET['id'];
    $status = $_GET['status'];
    if (in_array($status, ['Booked','Completed','Cancelled'])) {
        $stmt = $conn->prepare("UPDATE appointments SET status=? WHERE id=?");
        $stmt->bind_param('si', $status, $aid);
        $stmt->execute();

        // If completed, also add to donation history
        if ($status === 'Completed') {
            $appt = $conn->query("SELECT * FROM appointments WHERE id=$aid")->fetch_assoc();
            if ($appt) {
                $s = $conn->prepare("INSERT INTO donation_history (donor_id, donation_date, hospital_name, remarks) VALUES (?,?,?,?)");
                $remark = 'Via appointment #' . $aid;
                $s->bind_param('isss', $appt['donor_id'], $appt['appointment_date'], $appt['hospital_name'], $remark);
                $s->execute();
            }
        }

        // Email donor about status change
        if (in_array($status, ['Completed', 'Cancelled'])) {
            $apptInfo = $conn->query("SELECT a.*, d.email, d.full_name FROM appointments a JOIN donors d ON d.id = a.donor_id WHERE a.id = $aid")->fetch_assoc();
            if ($apptInfo && $apptInfo['email']) {
                sendAppointmentStatusEmail($apptInfo['email'], $apptInfo['full_name'], $apptInfo['hospital_name'], $apptInfo['appointment_date'], $status);
            }
        }

        setFlash('success', 'Appointment status updated.');
        header('Location: /project_blood/admin/appointments.php');
        exit;
    }
}

// Filter
$filterStatus = $_GET['filter_status'] ?? '';
$where = '';
if ($filterStatus && in_array($filterStatus, ['Booked','Completed','Cancelled'])) {
    $where = " WHERE a.status = '" . $conn->real_escape_string($filterStatus) . "'";
}

$appointments = $conn->query("SELECT a.*, d.full_name, d.blood_group, d.phone
                              FROM appointments a
                              JOIN donors d ON d.id = a.donor_id
                              $where
                              ORDER BY a.appointment_date DESC");

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="dashboard">
    <aside class="sidebar">
        <h4>Admin Menu</h4>
        <a href="/project_blood/admin/dashboard.php">&#128202; Dashboard</a>
        <a href="/project_blood/admin/donors.php">&#128100; Manage Donors</a>
        <a href="/project_blood/admin/donations.php">&#128203; Donation History</a>
        <a href="/project_blood/admin/appointments.php" class="active">&#128197; Appointments</a>
        <a href="/project_blood/admin/requests.php">&#128233; Blood Requests</a>
        <a href="/project_blood/admin/blood_banks.php">&#127973; Blood Banks</a>
        <a href="/project_blood/admin/reports.php">&#128200; Reports</a>
        <a href="/project_blood/admin/logout.php">&#128682; Logout</a>
    </aside>

    <main class="main-content">
        <h2 class="mb-3">Manage Appointments</h2>

        <!-- Filter -->
        <div class="card mb-3">
            <form method="GET" style="display:flex;gap:12px;align-items:end;">
                <div class="form-group" style="margin:0;">
                    <label>Status</label>
                    <select name="filter_status" class="form-control">
                        <option value="">All</option>
                        <option value="Booked"    <?= $filterStatus==='Booked'?'selected':'' ?>>Booked</option>
                        <option value="Completed" <?= $filterStatus==='Completed'?'selected':'' ?>>Completed</option>
                        <option value="Cancelled" <?= $filterStatus==='Cancelled'?'selected':'' ?>>Cancelled</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Filter</button>
            </form>
        </div>

        <!-- Table -->
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr><th>ID</th><th>Donor</th><th>Blood</th><th>Phone</th><th>Hospital</th><th>Date</th><th>Time</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if ($appointments && $appointments->num_rows > 0): ?>
                    <?php while ($a = $appointments->fetch_assoc()): ?>
                    <tr>
                        <td><?= $a['id'] ?></td>
                        <td><?= sanitize($a['full_name']) ?></td>
                        <td><?= $a['blood_group'] ?></td>
                        <td><?= sanitize($a['phone']) ?></td>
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
                                <a href="?id=<?= $a['id'] ?>&status=Completed&csrf_token=<?= generateCsrfToken() ?>" class="btn btn-sm btn-success">Complete</a>
                                <a href="?id=<?= $a['id'] ?>&status=Cancelled&csrf_token=<?= generateCsrfToken() ?>" class="btn btn-sm btn-danger">Cancel</a>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="9" class="text-center">No appointments found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
