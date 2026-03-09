<?php
/**
 * Auth helper – session management & access control
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly'  => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Redirect if donor is NOT logged in.
 */
function requireDonorLogin(): void {
    if (empty($_SESSION['donor_id'])) {
        header('Location: /project_blood/login.php');
        exit;
    }
}

/**
 * Redirect if admin is NOT logged in.
 */
function requireAdminLogin(): void {
    if (empty($_SESSION['admin_id'])) {
        header('Location: /project_blood/admin/login.php');
        exit;
    }
}

/**
 * Return the currently logged-in donor row or null.
 */
function currentDonor(mysqli $conn): ?array {
    if (empty($_SESSION['donor_id'])) return null;
    $id = (int) $_SESSION['donor_id'];
    $stmt = $conn->prepare("SELECT * FROM donors WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $r = $stmt->get_result();
    return $r ? $r->fetch_assoc() : null;
}

/**
 * Flash message helpers.
 */
function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/**
 * Sanitize user input for HTML output.
 */
function sanitize(string $val): string {
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}

/**
 * CSRF token helpers.
 */
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . generateCsrfToken() . '">';
}

function verifyCsrfToken(): bool {
    $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

/**
 * Login rate limiting (per session).
 */
function checkLoginRateLimit(): bool {
    $now = time();
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }
    // Keep only attempts from last 15 minutes
    $_SESSION['login_attempts'] = array_filter(
        $_SESSION['login_attempts'],
        fn($t) => ($now - $t) < 900
    );
    return count($_SESSION['login_attempts']) < 5;
}

function recordLoginAttempt(): void {
    $_SESSION['login_attempts'][] = time();
}

function getLoginWaitTime(): int {
    if (empty($_SESSION['login_attempts'])) return 0;
    $oldest = min($_SESSION['login_attempts']);
    return max(0, 900 - (time() - $oldest));
}

/**
 * Check donor eligibility (90 days since last donation).
 * Returns [eligible => bool, next_date => string|null, days_remaining => int]
 */
function checkEligibility(mysqli $conn, int $donorId): array {
    $stmt = $conn->prepare("SELECT donation_date FROM donation_history WHERE donor_id = ? ORDER BY donation_date DESC LIMIT 1");
    $stmt->bind_param('i', $donorId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $lastDate  = new DateTime($row['donation_date']);
        $nextDate  = (clone $lastDate)->modify('+90 days');
        $today     = new DateTime('today');
        $diff      = $today->diff($nextDate);
        $eligible  = $today >= $nextDate;
        return [
            'eligible'       => $eligible,
            'last_date'      => $row['donation_date'],
            'next_date'      => $nextDate->format('Y-m-d'),
            'days_remaining' => $eligible ? 0 : (int)$diff->format('%a'),
        ];
    }
    // No donation history → eligible
    return ['eligible' => true, 'last_date' => null, 'next_date' => null, 'days_remaining' => 0];
}
