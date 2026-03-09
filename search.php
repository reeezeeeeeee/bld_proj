<?php
$pageTitle = 'Find Donors';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/header.php';

$bloodFilter = $_GET['blood_group'] ?? '';
$cityFilter  = trim($_GET['city'] ?? '');
$results     = null;

if ($bloodFilter || $cityFilter) {
    $where = ["d.status = 'Active'"];
    $params = [];
    $types  = '';

    if ($bloodFilter && in_array($bloodFilter, ['A+','A-','B+','B-','AB+','AB-','O+','O-'])) {
        $where[] = "d.blood_group = ?";
        $params[] = $bloodFilter;
        $types .= 's';
    }
    if ($cityFilter) {
        $where[] = "d.city LIKE ?";
        $params[] = "%$cityFilter%";
        $types .= 's';
    }

    $sql = "SELECT d.*,
                   (SELECT MAX(donation_date) FROM donation_history WHERE donor_id = d.id) AS last_donation
            FROM donors d
            WHERE " . implode(' AND ', $where) . "
            ORDER BY d.full_name";

    $stmt = $conn->prepare($sql);
    if ($types) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $results = $stmt->get_result();
}
?>

<section class="container mt-4 mb-3">
    <h2 class="text-center mb-3">Find Blood Donors</h2>

    <!-- Search Form -->
    <div class="card" style="max-width:700px;margin:0 auto 30px;">
        <form method="GET" class="form-row" style="align-items:end;">
            <div class="form-group">
                <label>Blood Group</label>
                <select name="blood_group" class="form-control">
                    <option value="">All Groups</option>
                    <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg): ?>
                        <option value="<?= $bg ?>" <?= $bloodFilter===$bg?'selected':'' ?>><?= $bg ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>City / Location</label>
                <input type="text" name="city" class="form-control" placeholder="Enter city" value="<?= sanitize($cityFilter) ?>">
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary btn-block">Search</button>
            </div>
        </form>
    </div>

    <!-- Results -->
    <?php if ($results !== null): ?>
        <?php if ($results->num_rows > 0): ?>
            <?php
            // Pre-filter to count only eligible donors
            $eligibleRows = [];
            while ($d = $results->fetch_assoc()) {
                $elig = checkEligibility($conn, $d['id']);
                if ($elig['eligible']) $eligibleRows[] = $d;
            }
            ?>
            <?php if (count($eligibleRows) > 0): ?>
            <p class="text-center mb-2"><strong><?= count($eligibleRows) ?></strong> eligible donor(s) found.</p>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr><th>Name</th><th>Blood Group</th><th>City</th><th>Phone</th><th>Eligible</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($eligibleRows as $d): ?>
                        <tr>
                            <td><?= sanitize($d['full_name']) ?></td>
                            <td><strong><?= $d['blood_group'] ?></strong></td>
                            <td><?= sanitize($d['city']) ?></td>
                            <td><?= sanitize($d['phone']) ?></td>
                            <td><span class="badge badge-success">Eligible</span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <p class="text-center" style="color:var(--gray);">Matching donors found but none are currently eligible.</p>
            <?php endif; ?>
        <?php else: ?>
            <p class="text-center" style="color:var(--gray);">No active donors found matching your criteria.</p>
        <?php endif; ?>
    <?php else: ?>
        <p class="text-center" style="color:var(--gray);">Use the form above to search for available donors.</p>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
