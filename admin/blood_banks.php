<?php
$pageTitle = 'Manage Blood Banks';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();

// ── Delete ──
if (isset($_GET['delete'])) {
    if (!verifyCsrfToken()) { setFlash('danger', 'Invalid request.'); header('Location: /project_blood/admin/blood_banks.php'); exit; }
    $bid = (int)$_GET['delete'];
    $conn->query("DELETE FROM blood_banks WHERE id = $bid");
    setFlash('success', 'Blood bank deleted.');
    header('Location: /project_blood/admin/blood_banks.php');
    exit;
}

// ── Toggle status ──
if (isset($_GET['toggle'])) {
    if (!verifyCsrfToken()) { setFlash('danger', 'Invalid request.'); header('Location: /project_blood/admin/blood_banks.php'); exit; }
    $bid = (int)$_GET['toggle'];
    $conn->query("UPDATE blood_banks SET status = IF(status='Active','Inactive','Active') WHERE id = $bid");
    setFlash('success', 'Status updated.');
    header('Location: /project_blood/admin/blood_banks.php');
    exit;
}

// ── Add / Edit ──
$editBank = null;
if (isset($_GET['edit'])) {
    $bid = (int)$_GET['edit'];
    $editBank = $conn->query("SELECT * FROM blood_banks WHERE id = $bid")->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) { setFlash('danger', 'Invalid request.'); header('Location: /project_blood/admin/blood_banks.php'); exit; }
    $name   = sanitize($_POST['name'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $city   = sanitize($_POST['city'] ?? '');
    $phone  = sanitize($_POST['phone'] ?? '');
    $email  = sanitize($_POST['email'] ?? '');
    $hours  = sanitize($_POST['operating_hours'] ?? '9:00 AM - 5:00 PM');
    $lat    = floatval($_POST['latitude'] ?? 0);
    $lng    = floatval($_POST['longitude'] ?? 0);
    $latVal = $lat != 0 ? $lat : null;
    $lngVal = $lng != 0 ? $lng : null;

    if (!$name || !$address || !$city || !$phone) {
        setFlash('danger', 'Name, Address, City, and Phone are required.');
    } else {
        if (!empty($_POST['edit_id'])) {
            // Update
            $eid = (int)$_POST['edit_id'];
            if ($latVal !== null && $lngVal !== null) {
                $stmt = $conn->prepare("UPDATE blood_banks SET name=?, address=?, city=?, phone=?, email=?, operating_hours=?, latitude=?, longitude=? WHERE id=?");
                $stmt->bind_param('ssssssddi', $name, $address, $city, $phone, $email, $hours, $latVal, $lngVal, $eid);
            } else {
                $stmt = $conn->prepare("UPDATE blood_banks SET name=?, address=?, city=?, phone=?, email=?, operating_hours=?, latitude=NULL, longitude=NULL WHERE id=?");
                $stmt->bind_param('ssssssi', $name, $address, $city, $phone, $email, $hours, $eid);
            }
            $stmt->execute();
            setFlash('success', 'Blood bank updated.');
        } else {
            // Insert
            if ($latVal !== null && $lngVal !== null) {
                $stmt = $conn->prepare("INSERT INTO blood_banks (name, address, city, phone, email, operating_hours, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param('ssssssdd', $name, $address, $city, $phone, $email, $hours, $latVal, $lngVal);
            } else {
                $stmt = $conn->prepare("INSERT INTO blood_banks (name, address, city, phone, email, operating_hours) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param('ssssss', $name, $address, $city, $phone, $email, $hours);
            }
            $stmt->execute();
            setFlash('success', 'Blood bank added.');
        }
        header('Location: /project_blood/admin/blood_banks.php');
        exit;
    }
}

// ── List ──
$filterCity = sanitize($_GET['city'] ?? '');
$where = '';
if ($filterCity) {
    $where = " WHERE city LIKE '%" . $conn->real_escape_string($filterCity) . "%'";
}
$banks = $conn->query("SELECT * FROM blood_banks $where ORDER BY name");

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="dashboard">
    <aside class="sidebar">
        <h4>Admin Menu</h4>
        <a href="/project_blood/admin/dashboard.php">&#128202; Dashboard</a>
        <a href="/project_blood/admin/donors.php">&#128100; Manage Donors</a>
        <a href="/project_blood/admin/donations.php">&#128203; Donation History</a>
        <a href="/project_blood/admin/appointments.php">&#128197; Appointments</a>
        <a href="/project_blood/admin/requests.php">&#128233; Blood Requests</a>
        <a href="/project_blood/admin/blood_banks.php" class="active">&#127973; Blood Banks</a>
        <a href="/project_blood/admin/reports.php">&#128200; Reports</a>
        <a href="/project_blood/admin/logout.php">&#128682; Logout</a>
    </aside>

    <main class="main-content">
        <h2><?= $editBank ? 'Edit Blood Bank' : 'Manage Blood Banks' ?></h2>

        <!-- Add / Edit Form -->
        <div class="card mt-2">
            <h3><?= $editBank ? 'Edit: ' . sanitize($editBank['name']) : 'Add New Blood Bank' ?></h3>
            <form method="POST">
                <?= csrfField() ?>
                <?php if ($editBank): ?>
                    <input type="hidden" name="edit_id" value="<?= $editBank['id'] ?>">
                <?php endif; ?>

                <div class="form-row">
                    <div class="form-group">
                        <label>Name *</label>
                        <input type="text" name="name" class="form-control" required value="<?= sanitize($editBank['name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>City *</label>
                        <input type="text" name="city" class="form-control" required value="<?= sanitize($editBank['city'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Address *</label>
                    <textarea name="address" class="form-control" required><?= sanitize($editBank['address'] ?? '') ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Phone *</label>
                        <input type="text" name="phone" class="form-control" required value="<?= sanitize($editBank['phone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" value="<?= sanitize($editBank['email'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Operating Hours</label>
                    <input type="text" name="operating_hours" class="form-control" value="<?= sanitize($editBank['operating_hours'] ?? '9:00 AM - 5:00 PM') ?>" placeholder="e.g. 9:00 AM - 5:00 PM">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Latitude</label>
                        <input type="number" step="0.0000001" name="latitude" class="form-control" value="<?= $editBank['latitude'] ?? '' ?>" placeholder="e.g. 28.6139">
                    </div>
                    <div class="form-group">
                        <label>Longitude</label>
                        <input type="number" step="0.0000001" name="longitude" class="form-control" value="<?= $editBank['longitude'] ?? '' ?>" placeholder="e.g. 77.2090">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary"><?= $editBank ? 'Update Blood Bank' : 'Add Blood Bank' ?></button>
                <?php if ($editBank): ?>
                    <a href="/project_blood/admin/blood_banks.php" class="btn btn-info">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Filter -->
        <form method="GET" class="mt-3 mb-2" style="display:flex;gap:10px;align-items:center;">
            <input type="text" name="city" class="form-control" style="max-width:250px;" placeholder="Filter by city..." value="<?= sanitize($filterCity) ?>">
            <button type="submit" class="btn btn-sm btn-primary">Filter</button>
            <?php if ($filterCity): ?>
                <a href="/project_blood/admin/blood_banks.php" class="btn btn-sm btn-info">Clear</a>
            <?php endif; ?>
        </form>

        <!-- Listing -->
        <div class="table-responsive mt-2">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>City</th>
                        <th>Phone</th>
                        <th>Hours</th>
                        <th>Coordinates</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($banks->num_rows === 0): ?>
                        <tr><td colspan="8" class="text-center" style="padding:20px;">No blood banks found.</td></tr>
                    <?php else: ?>
                        <?php $i = 1; while ($b = $banks->fetch_assoc()): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><?= sanitize($b['name']) ?></td>
                            <td><?= sanitize($b['city']) ?></td>
                            <td><?= sanitize($b['phone']) ?></td>
                            <td><?= sanitize($b['operating_hours']) ?></td>
                            <td>
                                <?php if ($b['latitude'] && $b['longitude']): ?>
                                    <?= $b['latitude'] ?>, <?= $b['longitude'] ?>
                                <?php else: ?>
                                    <span style="color:var(--gray)">Not set</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-<?= $b['status'] === 'Active' ? 'success' : 'danger' ?>">
                                    <?= $b['status'] ?>
                                </span>
                            </td>
                            <td>
                                <a href="?edit=<?= $b['id'] ?>" class="btn btn-sm btn-info">Edit</a>
                                <a href="?toggle=<?= $b['id'] ?>&csrf_token=<?= generateCsrfToken() ?>" class="btn btn-sm btn-warning"><?= $b['status'] === 'Active' ? 'Deactivate' : 'Activate' ?></a>
                                <a href="?delete=<?= $b['id'] ?>&csrf_token=<?= generateCsrfToken() ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this blood bank?')">Delete</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
