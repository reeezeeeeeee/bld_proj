<?php
$pageTitle = 'Reports';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();

// ── Report data ──

// 1. Donors by blood group
$bgReport = $conn->query("SELECT blood_group, COUNT(*) AS total,
                           SUM(status='Active') AS active,
                           SUM(status='Inactive') AS inactive
                           FROM donors GROUP BY blood_group ORDER BY total DESC");

// 2. Monthly donations (last 12 months)
$monthlyDonations = $conn->query("SELECT DATE_FORMAT(donation_date, '%Y-%m') AS month,
                                         COUNT(*) AS total
                                  FROM donation_history
                                  WHERE donation_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                                  GROUP BY month
                                  ORDER BY month DESC");

// 3. Appointment stats
$apptStats = $conn->query("SELECT status, COUNT(*) AS total FROM appointments GROUP BY status");

// 4. Blood request stats
$reqStats = $conn->query("SELECT status, COUNT(*) AS total FROM blood_requests GROUP BY status");

// 5. Top hospitals
$topHospitals = $conn->query("SELECT hospital_name, COUNT(*) AS total
                              FROM donation_history
                              GROUP BY hospital_name
                              ORDER BY total DESC LIMIT 10");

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
        <a href="/project_blood/admin/blood_banks.php">&#127973; Blood Banks</a>
        <a href="/project_blood/admin/reports.php" class="active">&#128200; Reports</a>
        <a href="/project_blood/admin/logout.php">&#128682; Logout</a>
    </aside>

    <main class="main-content">
        <h2 class="mb-3">Reports</h2>

        <!-- Blood Group Distribution -->
        <div class="card mb-3">
            <h3 class="mb-2">Donors by Blood Group</h3>
            <?php if ($bgReport && $bgReport->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Blood Group</th><th>Total</th><th>Active</th><th>Inactive</th></tr></thead>
                    <tbody>
                    <?php while ($row = $bgReport->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= $row['blood_group'] ?></strong></td>
                            <td><?= $row['total'] ?></td>
                            <td><span class="badge badge-success"><?= $row['active'] ?></span></td>
                            <td><span class="badge badge-danger"><?= $row['inactive'] ?></span></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <p style="color:var(--gray);">No donor data.</p>
            <?php endif; ?>
        </div>

        <!-- Monthly Donations -->
        <div class="card mb-3">
            <h3 class="mb-2">Monthly Donations (Last 12 Months)</h3>
            <?php if ($monthlyDonations && $monthlyDonations->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Month</th><th>Donations</th></tr></thead>
                    <tbody>
                    <?php while ($row = $monthlyDonations->fetch_assoc()): ?>
                        <tr>
                            <td><?= date('F Y', strtotime($row['month'] . '-01')) ?></td>
                            <td><?= $row['total'] ?></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <p style="color:var(--gray);">No donation data.</p>
            <?php endif; ?>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
            <!-- Appointment Stats -->
            <div class="card">
                <h3 class="mb-2">Appointment Summary</h3>
                <?php if ($apptStats && $apptStats->num_rows > 0): ?>
                    <?php while ($row = $apptStats->fetch_assoc()):
                        $bc = 'info';
                        if ($row['status'] === 'Completed') $bc = 'success';
                        if ($row['status'] === 'Cancelled') $bc = 'danger';
                    ?>
                        <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--gray-lt);">
                            <span class="badge badge-<?= $bc ?>"><?= $row['status'] ?></span>
                            <strong><?= $row['total'] ?></strong>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color:var(--gray);">No data.</p>
                <?php endif; ?>
            </div>

            <!-- Request Stats -->
            <div class="card">
                <h3 class="mb-2">Blood Request Summary</h3>
                <?php if ($reqStats && $reqStats->num_rows > 0): ?>
                    <?php while ($row = $reqStats->fetch_assoc()):
                        $bc = 'warning';
                        if ($row['status'] === 'Fulfilled') $bc = 'success';
                        if ($row['status'] === 'Cancelled') $bc = 'danger';
                    ?>
                        <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--gray-lt);">
                            <span class="badge badge-<?= $bc ?>"><?= $row['status'] ?></span>
                            <strong><?= $row['total'] ?></strong>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color:var(--gray);">No data.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Top Hospitals -->
        <div class="card mt-3">
            <h3 class="mb-2">Top Hospitals (by Donations)</h3>
            <?php if ($topHospitals && $topHospitals->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>#</th><th>Hospital</th><th>Donations</th></tr></thead>
                    <tbody>
                    <?php $i=1; while ($row = $topHospitals->fetch_assoc()): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><?= sanitize($row['hospital_name']) ?></td>
                            <td><?= $row['total'] ?></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <p style="color:var(--gray);">No donation data.</p>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
