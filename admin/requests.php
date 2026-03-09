<?php
$pageTitle = 'Blood Requests';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
requireAdminLogin();

// Update status
if (isset($_GET['status']) && isset($_GET['id'])) {
    if (!verifyCsrfToken()) { setFlash('danger', 'Invalid request.'); header('Location: /project_blood/admin/requests.php'); exit; }
    $rid    = (int)$_GET['id'];
    $status = $_GET['status'];
    if (in_array($status, ['Open','Fulfilled','Cancelled'])) {
        $stmt = $conn->prepare("UPDATE blood_requests SET status=? WHERE id=?");
        $stmt->bind_param('si', $status, $rid);
        $stmt->execute();

        // Email the requester about status change
        if (in_array($status, ['Fulfilled', 'Cancelled'])) {
            $reqInfo = $conn->query("SELECT * FROM blood_requests WHERE id = $rid")->fetch_assoc();
            if ($reqInfo && $reqInfo['contact_email']) {
                sendRequestStatusEmail($reqInfo['contact_email'], $reqInfo['patient_name'], $reqInfo['blood_group'], $status);
            }
        }

        setFlash('success', 'Request status updated.');
        header('Location: /project_blood/admin/requests.php');
        exit;
    }
}

// Delete
if (isset($_GET['delete'])) {
    if (!verifyCsrfToken()) { setFlash('danger', 'Invalid request.'); header('Location: /project_blood/admin/requests.php'); exit; }
    $rid = (int)$_GET['delete'];
    $conn->query("DELETE FROM blood_requests WHERE id = $rid");
    setFlash('success', 'Request deleted.');
    header('Location: /project_blood/admin/requests.php');
    exit;
}

$filterStatus = $_GET['filter_status'] ?? '';
$where = '';
if ($filterStatus && in_array($filterStatus, ['Open','Fulfilled','Cancelled'])) {
    $where = " WHERE status = '" . $conn->real_escape_string($filterStatus) . "'";
}

$requests = $conn->query("SELECT * FROM blood_requests $where ORDER BY created_at DESC");

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="dashboard">
    <aside class="sidebar">
        <h4>Admin Menu</h4>
        <a href="/project_blood/admin/dashboard.php">&#128202; Dashboard</a>
        <a href="/project_blood/admin/donors.php">&#128100; Manage Donors</a>
        <a href="/project_blood/admin/donations.php">&#128203; Donation History</a>
        <a href="/project_blood/admin/appointments.php">&#128197; Appointments</a>
        <a href="/project_blood/admin/requests.php" class="active">&#128233; Blood Requests</a>
        <a href="/project_blood/admin/blood_banks.php">&#127973; Blood Banks</a>
        <a href="/project_blood/admin/reports.php">&#128200; Reports</a>
        <a href="/project_blood/admin/logout.php">&#128682; Logout</a>
    </aside>

    <main class="main-content">
        <h2 class="mb-3">Blood Requests</h2>

        <!-- Filter -->
        <div class="card mb-3">
            <form method="GET" style="display:flex;gap:12px;align-items:end;">
                <div class="form-group" style="margin:0;">
                    <label>Status</label>
                    <select name="filter_status" class="form-control">
                        <option value="">All</option>
                        <option value="Open"      <?= $filterStatus==='Open'?'selected':'' ?>>Open</option>
                        <option value="Fulfilled"  <?= $filterStatus==='Fulfilled'?'selected':'' ?>>Fulfilled</option>
                        <option value="Cancelled"  <?= $filterStatus==='Cancelled'?'selected':'' ?>>Cancelled</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Filter</button>
            </form>
        </div>

        <!-- Table -->
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr><th>ID</th><th>Patient</th><th>Blood</th><th>Units</th><th>Hospital</th><th>Location</th><th>Phone</th><th>Urgency</th><th>Status</th><th>Date</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if ($requests && $requests->num_rows > 0): ?>
                    <?php while ($r = $requests->fetch_assoc()): ?>
                    <tr>
                        <td><?= $r['id'] ?></td>
                        <td><?= sanitize($r['patient_name']) ?></td>
                        <td><strong><?= $r['blood_group'] ?></strong></td>
                        <td><?= $r['units_needed'] ?></td>
                        <td><?= sanitize($r['hospital_name']) ?></td>
                        <td><?= sanitize($r['location']) ?></td>
                        <td><?= sanitize($r['contact_phone']) ?></td>
                        <td><span class="badge badge-<?= $r['urgency']==='Critical'?'danger':($r['urgency']==='Urgent'?'warning':'info') ?>"><?= $r['urgency'] ?></span></td>
                        <td><span class="badge badge-<?= $r['status']==='Open'?'warning':($r['status']==='Fulfilled'?'success':'danger') ?>"><?= $r['status'] ?></span></td>
                        <td><?= date('M d, Y', strtotime($r['created_at'])) ?></td>
                        <td style="white-space:nowrap;">
                            <?php if ($r['status'] === 'Open'): ?>
                                <a href="?id=<?= $r['id'] ?>&status=Fulfilled&csrf_token=<?= generateCsrfToken() ?>" class="btn btn-sm btn-success">Fulfill</a>
                                <a href="?id=<?= $r['id'] ?>&status=Cancelled&csrf_token=<?= generateCsrfToken() ?>" class="btn btn-sm btn-warning">Cancel</a>
                            <?php endif; ?>
                            <a href="?delete=<?= $r['id'] ?>&csrf_token=<?= generateCsrfToken() ?>" class="btn btn-sm btn-danger" data-confirm="Delete this request?">Del</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="11" class="text-center">No blood requests found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
