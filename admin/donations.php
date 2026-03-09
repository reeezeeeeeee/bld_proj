<?php
$pageTitle = 'Donation History';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();

$errors = [];

// Add donation record
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    if (!verifyCsrfToken()) { setFlash('danger', 'Invalid request.'); header('Location: /project_blood/admin/donations.php'); exit; }
    $donor_id      = (int)($_POST['donor_id']      ?? 0);
    $donation_date = $_POST['donation_date']        ?? '';
    $hospital_name = sanitize($_POST['hospital_name'] ?? '');
    $remarks       = sanitize($_POST['remarks']     ?? '');

    if (!$donor_id) $errors[] = 'Select a donor.';
    if (!$donation_date) $errors[] = 'Date is required.';
    if (!$hospital_name) $errors[] = 'Hospital name is required.';

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO donation_history (donor_id, donation_date, hospital_name, remarks) VALUES (?,?,?,?)");
        $stmt->bind_param('isss', $donor_id, $donation_date, $hospital_name, $remarks);
        $stmt->execute();
        setFlash('success', 'Donation record added.');
        header('Location: /project_blood/admin/donations.php');
        exit;
    }
}

// Delete record
if (isset($_GET['delete'])) {
    if (!verifyCsrfToken()) { setFlash('danger', 'Invalid request.'); header('Location: /project_blood/admin/donations.php'); exit; }
    $rid = (int)$_GET['delete'];
    $conn->query("DELETE FROM donation_history WHERE id = $rid");
    setFlash('success', 'Record deleted.');
    header('Location: /project_blood/admin/donations.php');
    exit;
}

// Fetch all records
$records = $conn->query("SELECT dh.*, d.full_name, d.blood_group
                         FROM donation_history dh
                         JOIN donors d ON d.id = dh.donor_id
                         ORDER BY dh.donation_date DESC");

// Fetch donors for dropdown
$donorsList = $conn->query("SELECT id, full_name, blood_group FROM donors ORDER BY full_name ASC");

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="dashboard">
    <aside class="sidebar">
        <h4>Admin Menu</h4>
        <a href="/project_blood/admin/dashboard.php">&#128202; Dashboard</a>
        <a href="/project_blood/admin/donors.php">&#128100; Manage Donors</a>
        <a href="/project_blood/admin/donations.php" class="active">&#128203; Donation History</a>
        <a href="/project_blood/admin/appointments.php">&#128197; Appointments</a>
        <a href="/project_blood/admin/requests.php">&#128233; Blood Requests</a>
        <a href="/project_blood/admin/blood_banks.php">&#127973; Blood Banks</a>
        <a href="/project_blood/admin/reports.php">&#128200; Reports</a>
        <a href="/project_blood/admin/logout.php">&#128682; Logout</a>
    </aside>

    <main class="main-content">
        <h2 class="mb-3">Donation History</h2>

        <?php if ($errors): ?>
            <div class="alert alert-danger"><?= implode('<br>', $errors) ?></div>
        <?php endif; ?>

        <!-- Add Record -->
        <div class="card mb-3">
            <h3 class="mb-2">Add Donation Record</h3>
            <form method="POST" class="form-row" style="align-items:end;grid-template-columns:2fr 1fr 2fr 2fr auto;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label>Donor</label>
                    <select name="donor_id" class="form-control" required>
                        <option value="">-- Select Donor --</option>
                        <?php while ($dl = $donorsList->fetch_assoc()): ?>
                            <option value="<?= $dl['id'] ?>"><?= sanitize($dl['full_name']) ?> (<?= $dl['blood_group'] ?>)</option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="donation_date" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Hospital</label>
                    <input type="text" name="hospital_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Remarks</label>
                    <input type="text" name="remarks" class="form-control">
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-success">Add</button>
                </div>
            </form>
        </div>

        <!-- Records Table -->
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr><th>ID</th><th>Donor</th><th>Blood Group</th><th>Date</th><th>Hospital</th><th>Remarks</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php if ($records && $records->num_rows > 0): ?>
                    <?php while ($r = $records->fetch_assoc()): ?>
                    <tr>
                        <td><?= $r['id'] ?></td>
                        <td><?= sanitize($r['full_name']) ?></td>
                        <td><?= $r['blood_group'] ?></td>
                        <td><?= date('M d, Y', strtotime($r['donation_date'])) ?></td>
                        <td><?= sanitize($r['hospital_name']) ?></td>
                        <td><?= sanitize($r['remarks'] ?? '—') ?></td>
                        <td>
                            <a href="?delete=<?= $r['id'] ?>&csrf_token=<?= generateCsrfToken() ?>" class="btn btn-sm btn-danger" data-confirm="Delete this record?">Delete</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center">No donation records found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
