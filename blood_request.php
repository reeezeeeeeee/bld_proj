<?php
$pageTitle = 'Request Blood';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/header.php';

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
    $patient_name  = sanitize($_POST['patient_name']  ?? '');
    $blood_group   = $_POST['blood_group']             ?? '';
    $units_needed  = (int)($_POST['units_needed']      ?? 1);
    $hospital_name = sanitize($_POST['hospital_name']  ?? '');
    $contact_phone = sanitize($_POST['contact_phone']  ?? '');
    $contact_email = sanitize($_POST['contact_email']  ?? '');
    $location      = sanitize($_POST['location']       ?? '');
    $urgency       = $_POST['urgency']                 ?? 'Normal';
    $remarks       = sanitize($_POST['remarks']        ?? '');

    if (!$patient_name) $errors[] = 'Patient name is required.';
    if (!in_array($blood_group, ['A+','A-','B+','B-','AB+','AB-','O+','O-'])) $errors[] = 'Select a valid blood group.';
    if ($units_needed < 1) $errors[] = 'At least 1 unit is required.';
    if (!$hospital_name) $errors[] = 'Hospital name is required.';
    if (!$contact_phone) $errors[] = 'Contact phone is required.';
    if (!$location) $errors[] = 'Location is required.';
    if (!in_array($urgency, ['Normal','Urgent','Critical'])) $urgency = 'Normal';

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO blood_requests (patient_name, blood_group, units_needed, hospital_name, contact_phone, contact_email, location, urgency, remarks) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param('ssissssss', $patient_name, $blood_group, $units_needed, $hospital_name, $contact_phone, $contact_email, $location, $urgency, $remarks);
        if ($stmt->execute()) {
            $success = true;

            // Send push notifications to matching active donors
            $notifMsg = sanitize($patient_name) . ' urgently needs ' . $blood_group . ' blood (' . $units_needed . ' unit(s)) at ' . sanitize($hospital_name) . ', ' . sanitize($location) . '. Urgency: ' . $urgency . '.';
            $matchDonors = $conn->prepare("SELECT id, full_name, email FROM donors WHERE blood_group = ? AND status = 'Active'");
            $matchDonors->bind_param('s', $blood_group);
            $matchDonors->execute();
            $matchResult = $matchDonors->get_result();
            $notifStmt = $conn->prepare("INSERT INTO notifications (donor_id, title, message) VALUES (?, ?, ?)");
            $notifTitle = 'Blood Request: ' . $blood_group . ' needed!';
            while ($md = $matchResult->fetch_assoc()) {
                $notifStmt->bind_param('iss', $md['id'], $notifTitle, $notifMsg);
                $notifStmt->execute();
                // Send email notification
                sendBloodRequestEmail($md['email'], $md['full_name'], $patient_name, $blood_group, $units_needed, $hospital_name, $location, $urgency);
            }
        } else {
            $errors[] = 'Submission failed. Please try again.';
        }
    }
    } // end CSRF else
}
?>

<section class="container form-wrapper">
    <div class="card">
        <h2 class="text-center mb-3">Submit a Blood Request</h2>

        <?php if ($success): ?>
            <div class="alert alert-success">Blood request submitted successfully! Matching donors will be notified.</div>
        <?php endif; ?>
        <?php if ($errors): ?>
            <div class="alert alert-danger"><?= implode('<br>', $errors) ?></div>
        <?php endif; ?>

        <form method="POST" data-validate>
            <?= csrfField() ?>
            <div class="form-group">
                <label for="patient_name">Patient Name</label>
                <input type="text" name="patient_name" id="patient_name" class="form-control" required
                       value="<?= $patient_name ?? '' ?>">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="blood_group">Blood Group Needed</label>
                    <select name="blood_group" id="blood_group" class="form-control" required>
                        <option value="">-- Select --</option>
                        <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg): ?>
                            <option value="<?= $bg ?>" <?= (isset($blood_group) && $blood_group===$bg)?'selected':'' ?>><?= $bg ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="units_needed">Units Needed</label>
                    <input type="number" name="units_needed" id="units_needed" class="form-control" min="1" max="20" required
                           value="<?= $units_needed ?? 1 ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="hospital_name">Hospital / Blood Bank</label>
                <input type="text" name="hospital_name" id="hospital_name" class="form-control" required
                       value="<?= $hospital_name ?? '' ?>">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="contact_phone">Contact Phone</label>
                    <input type="text" name="contact_phone" id="contact_phone" class="form-control" required
                           value="<?= $contact_phone ?? '' ?>">
                </div>
                <div class="form-group">
                    <label for="contact_email">Contact Email <small>(optional)</small></label>
                    <input type="email" name="contact_email" id="contact_email" class="form-control"
                           value="<?= $contact_email ?? '' ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="location">Location</label>
                    <input type="text" name="location" id="location" class="form-control" required
                           placeholder="City or area" value="<?= $location ?? '' ?>">
                </div>
                <div class="form-group">
                    <label for="urgency">Urgency</label>
                    <select name="urgency" id="urgency" class="form-control">
                        <option value="Normal"   <?= (isset($urgency) && $urgency==='Normal')?'selected':'' ?>>Normal</option>
                        <option value="Urgent"   <?= (isset($urgency) && $urgency==='Urgent')?'selected':'' ?>>Urgent</option>
                        <option value="Critical" <?= (isset($urgency) && $urgency==='Critical')?'selected':'' ?>>Critical</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="remarks">Remarks <small>(optional)</small></label>
                <textarea name="remarks" id="remarks" class="form-control"><?= $remarks ?? '' ?></textarea>
            </div>

            <button type="submit" class="btn btn-danger btn-block mt-2">Submit Blood Request</button>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
