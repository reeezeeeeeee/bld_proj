<?php
/**
 * Email helper – sends HTML email notifications.
 * Uses PHP's built-in mail() function.
 * 
 * For production, configure SMTP in php.ini or replace
 * the sendEmail() body with PHPMailer / SendGrid / etc.
 */

define('SITE_NAME', 'Blood Donation Tracker');
define('SITE_EMAIL', 'noreply@bloodtracker.com');
define('SITE_URL', '/project_blood');

/**
 * Send an HTML email.
 *
 * @param string $to      Recipient email
 * @param string $subject Email subject
 * @param string $body    HTML body content (will be wrapped in template)
 * @return bool
 */
function sendEmail(string $to, string $subject, string $body): bool {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $htmlBody = emailTemplate($subject, $body);

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . SITE_NAME . " <" . SITE_EMAIL . ">\r\n";
    $headers .= "Reply-To: " . SITE_EMAIL . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

    return @mail($to, $subject, $htmlBody, $headers);
}

/**
 * Wrap email content in a styled HTML template.
 */
function emailTemplate(string $title, string $content): string {
    return '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f5f6fa;font-family:Segoe UI,Tahoma,Geneva,Verdana,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f5f6fa;padding:30px 0;">
<tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,0.08);overflow:hidden;">
    <!-- Header -->
    <tr><td style="background:#c0392b;padding:24px 30px;text-align:center;">
        <h1 style="margin:0;color:#ffffff;font-size:22px;">&#128169; ' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1>
    </td></tr>
    <!-- Body -->
    <tr><td style="padding:30px;">
        ' . $content . '
    </td></tr>
    <!-- Footer -->
    <tr><td style="background:#2c3e50;padding:16px 30px;text-align:center;color:rgba(255,255,255,0.7);font-size:13px;">
        &copy; ' . date('Y') . ' ' . SITE_NAME . '. All rights reserved.
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>';
}

// ──────────────────────────────────────────────────────────
// Pre-built email senders for common events
// ──────────────────────────────────────────────────────────

/**
 * Welcome email after donor registration.
 */
function sendWelcomeEmail(string $email, string $name, string $bloodGroup): bool {
    $body = '
        <h2 style="color:#2c3e50;margin-top:0;">Welcome, ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '!</h2>
        <p style="color:#555;line-height:1.6;">Thank you for registering as a blood donor on <strong>' . SITE_NAME . '</strong>.</p>
        <p style="color:#555;line-height:1.6;">Your blood group: <strong style="color:#c0392b;font-size:18px;">' . htmlspecialchars($bloodGroup, ENT_QUOTES, 'UTF-8') . '</strong></p>
        <p style="color:#555;line-height:1.6;">You can now:</p>
        <ul style="color:#555;line-height:1.8;">
            <li>Book donation appointments</li>
            <li>Track your donation history</li>
            <li>Receive notifications for blood requests matching your type</li>
            <li>Find nearby blood banks</li>
        </ul>
        <p style="text-align:center;margin-top:24px;">
            <a href="' . SITE_URL . '/login.php" style="background:#c0392b;color:#fff;padding:12px 30px;border-radius:6px;text-decoration:none;font-weight:600;">Log In to Your Account</a>
        </p>';
    return sendEmail($email, 'Welcome to ' . SITE_NAME, $body);
}

/**
 * Appointment booked confirmation.
 */
function sendAppointmentBookedEmail(string $email, string $name, string $hospital, string $date, string $timeSlot): bool {
    $formattedDate = date('F d, Y', strtotime($date));
    $body = '
        <h2 style="color:#2c3e50;margin-top:0;">Appointment Confirmed!</h2>
        <p style="color:#555;line-height:1.6;">Hi <strong>' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</strong>, your donation appointment has been booked:</p>
        <table style="width:100%;border-collapse:collapse;margin:20px 0;">
            <tr><td style="padding:10px;border-bottom:1px solid #eee;color:#888;width:140px;">Hospital</td><td style="padding:10px;border-bottom:1px solid #eee;font-weight:600;">' . htmlspecialchars($hospital, ENT_QUOTES, 'UTF-8') . '</td></tr>
            <tr><td style="padding:10px;border-bottom:1px solid #eee;color:#888;">Date</td><td style="padding:10px;border-bottom:1px solid #eee;font-weight:600;">' . $formattedDate . '</td></tr>
            <tr><td style="padding:10px;border-bottom:1px solid #eee;color:#888;">Time Slot</td><td style="padding:10px;border-bottom:1px solid #eee;font-weight:600;">' . htmlspecialchars($timeSlot, ENT_QUOTES, 'UTF-8') . '</td></tr>
        </table>
        <p style="color:#555;line-height:1.6;">Please arrive 15 minutes before your scheduled time. Bring a valid ID.</p>
        <p style="text-align:center;margin-top:24px;">
            <a href="' . SITE_URL . '/donor/appointments.php" style="background:#27ae60;color:#fff;padding:12px 30px;border-radius:6px;text-decoration:none;font-weight:600;">View My Appointments</a>
        </p>';
    return sendEmail($email, 'Appointment Booked – ' . $formattedDate, $body);
}

/**
 * Appointment status changed (completed / cancelled by admin).
 */
function sendAppointmentStatusEmail(string $email, string $name, string $hospital, string $date, string $status): bool {
    $formattedDate = date('F d, Y', strtotime($date));
    $statusColor = $status === 'Completed' ? '#27ae60' : '#e74c3c';
    $statusMsg   = $status === 'Completed'
        ? 'Your donation has been successfully completed. Thank you for saving lives!'
        : 'Your appointment has been cancelled. You can book a new one anytime.';

    $body = '
        <h2 style="color:#2c3e50;margin-top:0;">Appointment ' . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . '</h2>
        <p style="color:#555;line-height:1.6;">Hi <strong>' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</strong>,</p>
        <table style="width:100%;border-collapse:collapse;margin:20px 0;">
            <tr><td style="padding:10px;border-bottom:1px solid #eee;color:#888;width:140px;">Hospital</td><td style="padding:10px;border-bottom:1px solid #eee;">' . htmlspecialchars($hospital, ENT_QUOTES, 'UTF-8') . '</td></tr>
            <tr><td style="padding:10px;border-bottom:1px solid #eee;color:#888;">Date</td><td style="padding:10px;border-bottom:1px solid #eee;">' . $formattedDate . '</td></tr>
            <tr><td style="padding:10px;border-bottom:1px solid #eee;color:#888;">Status</td><td style="padding:10px;border-bottom:1px solid #eee;font-weight:700;color:' . $statusColor . ';">' . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . '</td></tr>
        </table>
        <p style="color:#555;line-height:1.6;">' . $statusMsg . '</p>';
    return sendEmail($email, 'Appointment ' . $status . ' – ' . $formattedDate, $body);
}

/**
 * Blood request notification to matching donors.
 */
function sendBloodRequestEmail(string $email, string $donorName, string $patientName, string $bloodGroup, int $units, string $hospital, string $location, string $urgency): bool {
    $urgencyColor = ['Normal' => '#27ae60', 'Urgent' => '#f39c12', 'Critical' => '#e74c3c'];
    $color = $urgencyColor[$urgency] ?? '#555';

    $body = '
        <h2 style="color:#c0392b;margin-top:0;">&#128680; Blood Request Alert</h2>
        <p style="color:#555;line-height:1.6;">Hi <strong>' . htmlspecialchars($donorName, ENT_QUOTES, 'UTF-8') . '</strong>, someone needs your blood type!</p>
        <table style="width:100%;border-collapse:collapse;margin:20px 0;">
            <tr><td style="padding:10px;border-bottom:1px solid #eee;color:#888;width:140px;">Patient</td><td style="padding:10px;border-bottom:1px solid #eee;">' . htmlspecialchars($patientName, ENT_QUOTES, 'UTF-8') . '</td></tr>
            <tr><td style="padding:10px;border-bottom:1px solid #eee;color:#888;">Blood Group</td><td style="padding:10px;border-bottom:1px solid #eee;font-weight:700;color:#c0392b;font-size:18px;">' . htmlspecialchars($bloodGroup, ENT_QUOTES, 'UTF-8') . '</td></tr>
            <tr><td style="padding:10px;border-bottom:1px solid #eee;color:#888;">Units Needed</td><td style="padding:10px;border-bottom:1px solid #eee;">' . $units . '</td></tr>
            <tr><td style="padding:10px;border-bottom:1px solid #eee;color:#888;">Hospital</td><td style="padding:10px;border-bottom:1px solid #eee;">' . htmlspecialchars($hospital, ENT_QUOTES, 'UTF-8') . '</td></tr>
            <tr><td style="padding:10px;border-bottom:1px solid #eee;color:#888;">Location</td><td style="padding:10px;border-bottom:1px solid #eee;">' . htmlspecialchars($location, ENT_QUOTES, 'UTF-8') . '</td></tr>
            <tr><td style="padding:10px;border-bottom:1px solid #eee;color:#888;">Urgency</td><td style="padding:10px;border-bottom:1px solid #eee;font-weight:700;color:' . $color . ';">' . htmlspecialchars($urgency, ENT_QUOTES, 'UTF-8') . '</td></tr>
        </table>
        <p style="color:#555;line-height:1.6;">If you are available and eligible, please consider donating. Every drop counts!</p>
        <p style="text-align:center;margin-top:24px;">
            <a href="' . SITE_URL . '/donor/dashboard.php" style="background:#c0392b;color:#fff;padding:12px 30px;border-radius:6px;text-decoration:none;font-weight:600;">Go to Dashboard</a>
        </p>';
    return sendEmail($email, 'Urgent: ' . $bloodGroup . ' Blood Needed!', $body);
}

/**
 * Blood request status update to requester.
 */
function sendRequestStatusEmail(string $email, string $patientName, string $bloodGroup, string $status): bool {
    $statusColor = $status === 'Fulfilled' ? '#27ae60' : '#e74c3c';
    $statusMsg   = $status === 'Fulfilled'
        ? 'Your blood request has been fulfilled. We hope the patient recovers well!'
        : 'Your blood request has been cancelled by the admin.';

    $body = '
        <h2 style="color:#2c3e50;margin-top:0;">Request ' . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . '</h2>
        <p style="color:#555;line-height:1.6;">' . $statusMsg . '</p>
        <table style="width:100%;border-collapse:collapse;margin:20px 0;">
            <tr><td style="padding:10px;border-bottom:1px solid #eee;color:#888;width:140px;">Patient</td><td style="padding:10px;border-bottom:1px solid #eee;">' . htmlspecialchars($patientName, ENT_QUOTES, 'UTF-8') . '</td></tr>
            <tr><td style="padding:10px;border-bottom:1px solid #eee;color:#888;">Blood Group</td><td style="padding:10px;border-bottom:1px solid #eee;font-weight:700;">' . htmlspecialchars($bloodGroup, ENT_QUOTES, 'UTF-8') . '</td></tr>
            <tr><td style="padding:10px;border-bottom:1px solid #eee;color:#888;">Status</td><td style="padding:10px;border-bottom:1px solid #eee;font-weight:700;color:' . $statusColor . ';">' . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . '</td></tr>
        </table>';
    return sendEmail($email, 'Blood Request ' . $status . ' – ' . $bloodGroup, $body);
}
