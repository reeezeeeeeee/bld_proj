<?php
$pageTitle = 'Donation History';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireDonorLogin();

$donor = currentDonor($conn);
$eligibility = checkEligibility($conn, $donor['id']);

// Fetch all donation history
$history = $conn->query("SELECT * FROM donation_history WHERE donor_id={$donor['id']} ORDER BY donation_date DESC");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard">
    <aside class="sidebar">
        <h4>Donor Menu</h4>
        <a href="/project_blood/donor/dashboard.php">&#128202; Dashboard</a>
        <a href="/project_blood/donor/profile.php">&#128100; My Profile</a>
        <a href="/project_blood/donor/history.php" class="active">&#128203; Donation History</a>
        <a href="/project_blood/donor/appointments.php">&#128197; Appointments</a>
        <a href="/project_blood/donor/book_appointment.php">&#10133; Book Appointment</a>
        <a href="/project_blood/donor/notifications.php">&#128276; Notifications</a>
        <a href="/project_blood/logout.php">&#128682; Logout</a>
    </aside>

    <main class="main-content">
        <h2 class="mb-3">Donation History</h2>

        <!-- Eligibility Banner -->
        <div class="eligibility-box <?= $eligibility['eligible'] ? 'eligible' : 'ineligible' ?>">
            <?php if ($eligibility['eligible']): ?>
                <h3>&#9989; You are eligible to donate!</h3>
                <?php if ($eligibility['last_date']): ?>
                    <p>Last donation: <?= date('M d, Y', strtotime($eligibility['last_date'])) ?></p>
                <?php else: ?>
                    <p>No donation records found. You can donate anytime!</p>
                <?php endif; ?>
            <?php else: ?>
                <h3>&#9888;&#65039; Not yet eligible to donate</h3>
                <p>Next eligible date: <strong><?= date('M d, Y', strtotime($eligibility['next_date'])) ?></strong>
                   &mdash; <?= $eligibility['days_remaining'] ?> days remaining.</p>
            <?php endif; ?>
        </div>

        <!-- History Table -->
        <?php if ($history && $history->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr><th>#</th><th>Donation Date</th><th>Hospital / Blood Bank</th><th>Remarks</th></tr>
                </thead>
                <tbody>
                <?php $i = 1; while ($row = $history->fetch_assoc()): ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><?= date('M d, Y', strtotime($row['donation_date'])) ?></td>
                        <td><?= sanitize($row['hospital_name']) ?></td>
                        <td><?= sanitize($row['remarks'] ?? '—') ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <div class="card text-center" style="color:var(--gray);">
                <p>No donation records yet.</p>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
