<?php
$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();

// Statistics
$totalDonors     = $conn->query("SELECT COUNT(*) AS c FROM donors")->fetch_assoc()['c'];
$activeDonors    = $conn->query("SELECT COUNT(*) AS c FROM donors WHERE status='Active'")->fetch_assoc()['c'];
$totalDonations  = $conn->query("SELECT COUNT(*) AS c FROM donation_history")->fetch_assoc()['c'];
$openRequests    = $conn->query("SELECT COUNT(*) AS c FROM blood_requests WHERE status='Open'")->fetch_assoc()['c'];
$bookedAppts     = $conn->query("SELECT COUNT(*) AS c FROM appointments WHERE status='Booked'")->fetch_assoc()['c'];
$inactiveDonors  = $totalDonors - $activeDonors;

// Blood group distribution
$bgDist = $conn->query("SELECT blood_group, COUNT(*) AS cnt FROM donors GROUP BY blood_group ORDER BY cnt DESC");

// Recent donors
$recentDonors = $conn->query("SELECT * FROM donors ORDER BY created_at DESC LIMIT 5");

// Recent requests
$recentRequests = $conn->query("SELECT * FROM blood_requests ORDER BY created_at DESC LIMIT 5");

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="dashboard">
    <aside class="sidebar">
        <h4>Admin Menu</h4>
        <a href="/project_blood/admin/dashboard.php" class="active">&#128202; Dashboard</a>
        <a href="/project_blood/admin/donors.php">&#128100; Manage Donors</a>
        <a href="/project_blood/admin/donations.php">&#128203; Donation History</a>
        <a href="/project_blood/admin/appointments.php">&#128197; Appointments</a>
        <a href="/project_blood/admin/requests.php">&#128233; Blood Requests</a>
        <a href="/project_blood/admin/blood_banks.php">&#127973; Blood Banks</a>
        <a href="/project_blood/admin/reports.php">&#128200; Reports</a>
        <a href="/project_blood/admin/logout.php">&#128682; Logout</a>
    </aside>

    <main class="main-content">
        <h2>Admin Dashboard</h2>
        <p style="color:var(--gray);">Welcome, <?= sanitize($_SESSION['admin_name'] ?? 'Admin') ?></p>

        <!-- Stat Cards -->
        <div class="stat-grid mt-3">
            <div class="stat-card">
                <div class="number"><?= $totalDonors ?></div>
                <div class="label">Total Donors</div>
            </div>
            <div class="stat-card">
                <div class="number"><?= $activeDonors ?></div>
                <div class="label">Active Donors</div>
            </div>
            <div class="stat-card">
                <div class="number"><?= $totalDonations ?></div>
                <div class="label">Donations Recorded</div>
            </div>
            <div class="stat-card">
                <div class="number"><?= $openRequests ?></div>
                <div class="label">Open Blood Requests</div>
            </div>
            <div class="stat-card">
                <div class="number"><?= $bookedAppts ?></div>
                <div class="label">Booked Appointments</div>
            </div>
            <div class="stat-card">
                <div class="number"><?= $inactiveDonors ?></div>
                <div class="label">Inactive Donors</div>
            </div>
        </div>

        <!-- Blood Group Distribution -->
        <div class="card mt-3">
            <h3 class="mb-2">Blood Group Distribution</h3>
            <?php if ($bgDist && $bgDist->num_rows > 0): ?>
                <div style="display:flex;flex-wrap:wrap;gap:12px;">
                <?php while ($bg = $bgDist->fetch_assoc()): ?>
                    <div style="background:var(--gray-lt);padding:12px 20px;border-radius:var(--radius);text-align:center;min-width:90px;">
                        <strong style="color:var(--primary);font-size:1.2rem;"><?= $bg['blood_group'] ?></strong><br>
                        <span style="color:var(--gray);font-size:.85rem;"><?= $bg['cnt'] ?> donors</span>
                    </div>
                <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p style="color:var(--gray);">No donor data yet.</p>
            <?php endif; ?>
        </div>

        <!-- Recent Donors -->
        <h3 class="mt-3 mb-2">Recent Registrations</h3>
        <?php if ($recentDonors && $recentDonors->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Name</th><th>Blood Group</th><th>City</th><th>Status</th><th>Registered</th></tr></thead>
                <tbody>
                <?php while ($d = $recentDonors->fetch_assoc()): ?>
                <tr>
                    <td><?= sanitize($d['full_name']) ?></td>
                    <td><?= $d['blood_group'] ?></td>
                    <td><?= sanitize($d['city']) ?></td>
                    <td><span class="badge badge-<?= $d['status']==='Active'?'success':'danger' ?>"><?= $d['status'] ?></span></td>
                    <td><?= date('M d, Y', strtotime($d['created_at'])) ?></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Recent Requests -->
        <h3 class="mt-3 mb-2">Recent Blood Requests</h3>
        <?php if ($recentRequests && $recentRequests->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Patient</th><th>Blood Group</th><th>Hospital</th><th>Urgency</th><th>Status</th></tr></thead>
                <tbody>
                <?php while ($r = $recentRequests->fetch_assoc()): ?>
                <tr>
                    <td><?= sanitize($r['patient_name']) ?></td>
                    <td><?= $r['blood_group'] ?></td>
                    <td><?= sanitize($r['hospital_name']) ?></td>
                    <td><span class="badge badge-<?= $r['urgency']==='Critical'?'danger':($r['urgency']==='Urgent'?'warning':'info') ?>"><?= $r['urgency'] ?></span></td>
                    <td><span class="badge badge-<?= $r['status']==='Open'?'warning':($r['status']==='Fulfilled'?'success':'danger') ?>"><?= $r['status'] ?></span></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </main>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
