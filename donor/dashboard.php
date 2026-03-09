<?php
$pageTitle = 'Donor Dashboard';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireDonorLogin();

$donor = currentDonor($conn);
$eligibility = checkEligibility($conn, $donor['id']);

// Stats
$totalDonations = $conn->query("SELECT COUNT(*) AS c FROM donation_history WHERE donor_id={$donor['id']}")->fetch_assoc()['c'];
$upcomingAppts  = $conn->query("SELECT COUNT(*) AS c FROM appointments WHERE donor_id={$donor['id']} AND status='Booked' AND appointment_date >= CURDATE()")->fetch_assoc()['c'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard">
    <!-- Sidebar -->
    <aside class="sidebar">
        <h4>Donor Menu</h4>
        <a href="/project_blood/donor/dashboard.php" class="active">&#128202; Dashboard</a>
        <a href="/project_blood/donor/profile.php">&#128100; My Profile</a>
        <a href="/project_blood/donor/history.php">&#128203; Donation History</a>
        <a href="/project_blood/donor/appointments.php">&#128197; Appointments</a>
        <a href="/project_blood/donor/book_appointment.php">&#10133; Book Appointment</a>
        <a href="/project_blood/donor/notifications.php">&#128276; Notifications</a>
        <a href="/project_blood/logout.php">&#128682; Logout</a>
    </aside>

    <main class="main-content">
        <h2>Welcome, <?= sanitize($donor['full_name']) ?>!</h2>
        <p style="color:var(--gray);">Blood Group: <strong><?= $donor['blood_group'] ?></strong> &nbsp;|&nbsp; Status:
            <span class="badge badge-<?= $donor['status']==='Active'?'success':'danger' ?>"><?= $donor['status'] ?></span>
        </p>

        <!-- Eligibility -->
        <div class="eligibility-box <?= $eligibility['eligible'] ? 'eligible' : 'ineligible' ?> mt-3">
            <?php if ($eligibility['eligible']): ?>
                <h3>&#9989; You are eligible to donate blood!</h3>
                <p>Your last donation was on <?= $eligibility['last_date'] ? date('M d, Y', strtotime($eligibility['last_date'])) : 'N/A (no records)' ?>.</p>
            <?php else: ?>
                <h3>&#9888;&#65039; Not yet eligible</h3>
                <p>Next eligible date: <strong><?= date('M d, Y', strtotime($eligibility['next_date'])) ?></strong>
                   (<?= $eligibility['days_remaining'] ?> days remaining)</p>
            <?php endif; ?>
        </div>

        <!-- Stat cards -->
        <div class="stat-grid">
            <div class="stat-card">
                <div class="number"><?= $totalDonations ?></div>
                <div class="label">Total Donations</div>
            </div>
            <div class="stat-card">
                <div class="number"><?= $upcomingAppts ?></div>
                <div class="label">Upcoming Appointments</div>
            </div>
            <div class="stat-card">
                <div class="number"><?= $eligibility['days_remaining'] ?></div>
                <div class="label">Days Until Eligible</div>
            </div>
        </div>

        <!-- Upcoming Appointments -->
        <h3 class="mt-3 mb-2">Upcoming Appointments</h3>
        <?php
        $appts = $conn->query("SELECT * FROM appointments WHERE donor_id={$donor['id']} AND status='Booked' AND appointment_date >= CURDATE() ORDER BY appointment_date ASC LIMIT 5");
        if ($appts && $appts->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Hospital</th><th>Date</th><th>Time Slot</th><th>Status</th></tr></thead>
                <tbody>
                <?php while ($a = $appts->fetch_assoc()): ?>
                    <tr>
                        <td><?= sanitize($a['hospital_name']) ?></td>
                        <td><?= date('M d, Y', strtotime($a['appointment_date'])) ?></td>
                        <td><?= sanitize($a['time_slot']) ?></td>
                        <td><span class="badge badge-info"><?= $a['status'] ?></span></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <p style="color:var(--gray);">No upcoming appointments. <a href="/project_blood/donor/book_appointment.php">Book one now</a>.</p>
        <?php endif; ?>

        <!-- Recent Blood Requests -->
        <h3 class="mt-3 mb-2">Recent Blood Requests</h3>
        <?php
        $recentRequests = $conn->query("SELECT * FROM blood_requests ORDER BY created_at DESC LIMIT 5");
        if ($recentRequests && $recentRequests->num_rows > 0): ?>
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
        <?php else: ?>
            <p style="color:var(--gray);">No blood requests found.</p>
        <?php endif; ?>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
