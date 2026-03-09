<?php
$pageTitle = 'Blood Donation Tracker – Home';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/header.php';

// Stats
$totalDonors   = $conn->query("SELECT COUNT(*) AS c FROM donors WHERE status='Active'")->fetch_assoc()['c'];
$totalDonations= $conn->query("SELECT COUNT(*) AS c FROM donation_history")->fetch_assoc()['c'];
$openRequests  = $conn->query("SELECT COUNT(*) AS c FROM blood_requests WHERE status='Open'")->fetch_assoc()['c'];
?>

<!-- Hero -->
<section class="hero">
    <div class="container">
        <h1>Save Lives — Donate Blood</h1>
        <p>Register as a blood donor, track your donation history, check your eligibility, and schedule your next appointment. Every drop counts.</p>
        <a href="/project_blood/register.php" class="btn btn-outline" style="margin-right:12px;">Become a Donor</a>
        <a href="/project_blood/search.php" class="btn btn-primary">Find a Donor</a>
    </div>
</section>

<!-- Quick Stats -->
<section class="container mt-4">
    <div class="stat-grid">
        <div class="stat-card">
            <div class="number"><?= $totalDonors ?></div>
            <div class="label">Active Donors</div>
        </div>
        <div class="stat-card">
            <div class="number"><?= $totalDonations ?></div>
            <div class="label">Donations Made</div>
        </div>
        <div class="stat-card">
            <div class="number"><?= $openRequests ?></div>
            <div class="label">Blood Requests</div>
        </div>
        <div class="stat-card">
            <div class="number">8</div>
            <div class="label">Blood Groups Covered</div>
        </div>
    </div>
</section>

<!-- Features -->
<section class="container">
    <h2 class="text-center mt-4 mb-3">How It Works</h2>
    <div class="features">
        <div class="feature-card">
            <div class="icon">&#128221;</div>
            <h3>Register</h3>
            <p>Sign up with your blood group and personal details to join our donor network.</p>
        </div>
        <div class="feature-card">
            <div class="icon">&#128197;</div>
            <h3>Schedule</h3>
            <p>Book an appointment at a hospital or blood bank at your convenience.</p>
        </div>
        <div class="feature-card">
            <div class="icon">&#9989;</div>
            <h3>Check Eligibility</h3>
            <p>Automatically know when you're eligible for your next donation (90-day rule).</p>
        </div>
        <div class="feature-card">
            <div class="icon">&#128270;</div>
            <h3>Find Donors</h3>
            <p>Search for available donors by blood group and location when blood is needed.</p>
        </div>
    </div>
</section>

<!-- Recent Blood Requests -->
<section class="container mt-4 mb-3">
    <h2 class="text-center mb-3">Recent Blood Requests</h2>
    <?php
    $requests = $conn->query("SELECT * FROM blood_requests ORDER BY created_at DESC LIMIT 5");
    if ($requests && $requests->num_rows > 0): ?>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr><th>Patient</th><th>Blood Group</th><th>Hospital</th><th>Location</th><th>Urgency</th><th>Status</th><th>Date</th></tr>
            </thead>
            <tbody>
            <?php while ($r = $requests->fetch_assoc()): ?>
                <tr>
                    <td><?= sanitize($r['patient_name']) ?></td>
                    <td><strong><?= $r['blood_group'] ?></strong></td>
                    <td><?= sanitize($r['hospital_name']) ?></td>
                    <td><?= sanitize($r['location']) ?></td>
                    <td>
                        <span class="badge badge-<?= $r['urgency']==='Critical'?'danger':($r['urgency']==='Urgent'?'warning':'info') ?>">
                            <?= $r['urgency'] ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge badge-<?= $r['status']==='Open'?'warning':($r['status']==='Fulfilled'?'success':'danger') ?>">
                            <?= $r['status'] ?>
                        </span>
                    </td>
                    <td><?= date('M d, Y', strtotime($r['created_at'])) ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <p class="text-center" style="color:var(--gray);">No open blood requests right now.</p>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
