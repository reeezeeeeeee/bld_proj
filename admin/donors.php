<?php
$pageTitle = 'Manage Donors';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();

// Toggle status
if (isset($_GET['toggle'])) {
    if (!verifyCsrfToken()) { setFlash('danger', 'Invalid request.'); header('Location: /project_blood/admin/donors.php'); exit; }
    $did = (int)$_GET['toggle'];
    $conn->query("UPDATE donors SET status = IF(status='Active','Inactive','Active') WHERE id = $did");
    setFlash('success', 'Donor status updated.');
    header('Location: /project_blood/admin/donors.php');
    exit;
}

// Delete
if (isset($_GET['delete'])) {
    if (!verifyCsrfToken()) { setFlash('danger', 'Invalid request.'); header('Location: /project_blood/admin/donors.php'); exit; }
    $did = (int)$_GET['delete'];
    $conn->query("DELETE FROM donors WHERE id = $did");
    setFlash('success', 'Donor deleted.');
    header('Location: /project_blood/admin/donors.php');
    exit;
}

// Filter
$filterBg   = $_GET['blood_group'] ?? '';
$filterCity  = sanitize($_GET['city'] ?? '');
$filterStatus= $_GET['status'] ?? '';

$where = [];
$params = [];
$types  = '';

if ($filterBg && in_array($filterBg, ['A+','A-','B+','B-','AB+','AB-','O+','O-'])) {
    $where[] = "blood_group = ?"; $params[] = $filterBg; $types .= 's';
}
if ($filterCity) {
    $where[] = "city LIKE ?"; $params[] = "%$filterCity%"; $types .= 's';
}
if ($filterStatus && in_array($filterStatus, ['Active','Inactive'])) {
    $where[] = "status = ?"; $params[] = $filterStatus; $types .= 's';
}

$sql = "SELECT * FROM donors" . ($where ? " WHERE " . implode(' AND ', $where) : "") . " ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$donors = $stmt->get_result();

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="dashboard">
    <aside class="sidebar">
        <h4>Admin Menu</h4>
        <a href="/project_blood/admin/dashboard.php">&#128202; Dashboard</a>
        <a href="/project_blood/admin/donors.php" class="active">&#128100; Manage Donors</a>
        <a href="/project_blood/admin/donations.php">&#128203; Donation History</a>
        <a href="/project_blood/admin/appointments.php">&#128197; Appointments</a>
        <a href="/project_blood/admin/requests.php">&#128233; Blood Requests</a>
        <a href="/project_blood/admin/blood_banks.php">&#127973; Blood Banks</a>
        <a href="/project_blood/admin/reports.php">&#128200; Reports</a>
        <a href="/project_blood/admin/logout.php">&#128682; Logout</a>
    </aside>

    <main class="main-content">
        <h2 class="mb-3">Manage Donors</h2>

        <!-- Filters -->
        <div class="card mb-3">
            <form method="GET" class="form-row" style="align-items:end;grid-template-columns:repeat(4,1fr);">
                <div class="form-group">
                    <label>Blood Group</label>
                    <select name="blood_group" class="form-control">
                        <option value="">All</option>
                        <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg): ?>
                            <option value="<?= $bg ?>" <?= $filterBg===$bg?'selected':'' ?>><?= $bg ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>City</label>
                    <input type="text" name="city" class="form-control" value="<?= $filterCity ?>">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="">All</option>
                        <option value="Active" <?= $filterStatus==='Active'?'selected':'' ?>>Active</option>
                        <option value="Inactive" <?= $filterStatus==='Inactive'?'selected':'' ?>>Inactive</option>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block">Filter</button>
                </div>
            </form>
        </div>

        <!-- Donor Table -->
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Blood</th><th>City</th><th>Age</th><th>Status</th><th>Registered</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if ($donors->num_rows > 0): ?>
                    <?php while ($d = $donors->fetch_assoc()): ?>
                    <tr>
                        <td><?= $d['id'] ?></td>
                        <td><?= sanitize($d['full_name']) ?></td>
                        <td><?= sanitize($d['email']) ?></td>
                        <td><?= sanitize($d['phone']) ?></td>
                        <td><strong><?= $d['blood_group'] ?></strong></td>
                        <td><?= sanitize($d['city']) ?></td>
                        <td><?= $d['age'] ?></td>
                        <td><span class="badge badge-<?= $d['status']==='Active'?'success':'danger' ?>"><?= $d['status'] ?></span></td>
                        <td><?= date('M d, Y', strtotime($d['created_at'])) ?></td>
                        <td style="white-space:nowrap;">
                            <a href="?toggle=<?= $d['id'] ?>&csrf_token=<?= generateCsrfToken() ?>" class="btn btn-sm btn-<?= $d['status']==='Active'?'warning':'success' ?>">
                                <?= $d['status']==='Active'?'Deactivate':'Activate' ?>
                            </a>
                            <a href="?delete=<?= $d['id'] ?>&csrf_token=<?= generateCsrfToken() ?>" class="btn btn-sm btn-danger" data-confirm="Delete this donor permanently?">Delete</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="10" class="text-center">No donors found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
