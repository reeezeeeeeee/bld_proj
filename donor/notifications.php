<?php
$pageTitle = 'Notifications';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireDonorLogin();

$donor = currentDonor($conn);

// Mark single notification as read
if (isset($_GET['read'])) {
    if (!verifyCsrfToken()) { header('Location: /project_blood/donor/notifications.php'); exit; }
    $nid = (int)$_GET['read'];
    $stmt = $conn->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND donor_id=?");
    $stmt->bind_param('ii', $nid, $donor['id']);
    $stmt->execute();
    header('Location: /project_blood/donor/notifications.php');
    exit;
}

// Mark all as read
if (isset($_GET['read_all'])) {
    if (!verifyCsrfToken()) { header('Location: /project_blood/donor/notifications.php'); exit; }
    $conn->query("UPDATE notifications SET is_read=1 WHERE donor_id={$donor['id']} AND is_read=0");
    setFlash('success', 'All notifications marked as read.');
    header('Location: /project_blood/donor/notifications.php');
    exit;
}

$notifications = $conn->query("SELECT * FROM notifications WHERE donor_id={$donor['id']} ORDER BY created_at DESC");
$unreadCount   = $conn->query("SELECT COUNT(*) AS c FROM notifications WHERE donor_id={$donor['id']} AND is_read=0")->fetch_assoc()['c'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard">
    <aside class="sidebar">
        <h4>Donor Menu</h4>
        <a href="/project_blood/donor/dashboard.php">&#128202; Dashboard</a>
        <a href="/project_blood/donor/profile.php">&#128100; My Profile</a>
        <a href="/project_blood/donor/history.php">&#128203; Donation History</a>
        <a href="/project_blood/donor/appointments.php">&#128197; Appointments</a>
        <a href="/project_blood/donor/book_appointment.php">&#10133; Book Appointment</a>
        <a href="/project_blood/donor/notifications.php" class="active">&#128276; Notifications</a>
        <a href="/project_blood/logout.php">&#128682; Logout</a>
    </aside>

    <main class="main-content">
        <div style="display:flex;justify-content:space-between;align-items:center;" class="mb-3">
            <h2>Notifications <?php if ($unreadCount > 0): ?><span class="badge badge-danger"><?= $unreadCount ?> unread</span><?php endif; ?></h2>
            <?php if ($unreadCount > 0): ?>
                <a href="?read_all=1&csrf_token=<?= generateCsrfToken() ?>" class="btn btn-sm btn-info">Mark All as Read</a>
            <?php endif; ?>
        </div>

        <?php if ($notifications && $notifications->num_rows > 0): ?>
            <?php while ($n = $notifications->fetch_assoc()): ?>
                <div class="card" style="<?= !$n['is_read'] ? 'border-left:4px solid var(--primary);background:#fdf2f2;' : 'opacity:.75;' ?>">
                    <div style="display:flex;justify-content:space-between;align-items:start;">
                        <div>
                            <strong><?= sanitize($n['title']) ?></strong>
                            <p style="margin-top:6px;color:var(--dark);"><?= sanitize($n['message']) ?></p>
                            <small style="color:var(--gray);"><?= date('M d, Y \a\t h:i A', strtotime($n['created_at'])) ?></small>
                        </div>
                        <?php if (!$n['is_read']): ?>
                            <a href="?read=<?= $n['id'] ?>&csrf_token=<?= generateCsrfToken() ?>" class="btn btn-sm btn-success" title="Mark as read">&#10003;</a>
                        <?php else: ?>
                            <span class="badge badge-success">Read</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="card text-center" style="color:var(--gray);">
                <p>No notifications yet.</p>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
