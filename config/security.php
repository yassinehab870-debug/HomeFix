<?php
/**
 * HomeFix Security Helper
 * CSRF token generation / verification and shared security utilities.
 */

/**
 * Generate or retrieve a CSRF token for the current session.
 */
function csrf_token(): string {
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

/**
 * Output a hidden input field containing the CSRF token.
 */
function csrf_field(): string {
    return '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

/**
 * Verify the submitted CSRF token matches the session token.
 * Returns true when valid.
 */
function csrf_verify(): bool {
    $token = $_POST['_csrf_token'] ?? '';
    return !empty($token) && hash_equals($_SESSION['_csrf_token'] ?? '', $token);
}

/**
 * Regenerate session ID on authentication events (login).
 */
function secure_session_regenerate(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

/**
 * Validate an Egyptian mobile phone number (11 digits starting with 01).
 */
function validate_egypt_phone(string $phone): bool {
    return (bool) preg_match('/^01[0-9]{9}$/', $phone);
}

/**
 * Validate password strength.
 * Requirements: min 8 chars, at least 1 uppercase, 1 lowercase, 1 digit, 1 special character.
 * Returns an error message string, or empty string if valid.
 */
function validate_password_strength(string $password): string {
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters long.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must contain at least one uppercase letter (A-Z).';
    }
    if (!preg_match('/[a-z]/', $password)) {
        return 'Password must contain at least one lowercase letter (a-z).';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Password must contain at least one digit (0-9).';
    }
    if (!preg_match('/[\W_]/', $password)) {
        return 'Password must contain at least one special character (e.g. @, #, !, $).';
    }
    return '';
}

/**
 * Validate a person's full name.
 * Allows letters (including Arabic-safe via Unicode), spaces, hyphens, and periods.
 * Length: 2–100 characters.
 * Returns an error message string, or empty string if valid.
 */
function validate_full_name(string $name): string {
    $len = mb_strlen($name);
    if ($len < 2) {
        return 'Full name must be at least 2 characters long.';
    }
    if ($len > 100) {
        return 'Full name must not exceed 100 characters.';
    }
    if (!preg_match('/^[\p{L}\s\-\.\']+$/u', $name)) {
        return 'Full name may only contain letters, spaces, hyphens, and periods.';
    }
    return '';
}

/**
 * Create an in-app notification.
 */
function create_notification(mysqli $conn, string $role, int $user_id, string $message, string $link = ''): void {
    $stmt = $conn->prepare("INSERT INTO notifications (user_role, user_id, message, link) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('siss', $role, $user_id, $message, $link);
    $stmt->execute();
    $stmt->close();
}

/**
 * Fetch unread notification count for a user.
 */
function unread_notification_count(mysqli $conn, string $role, int $user_id): int {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_role = ? AND user_id = ? AND is_read = 0");
    $stmt->bind_param('si', $role, $user_id);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    $stmt->close();
    return (int) $count;
}

/**
 * Fetch notifications for a user (most recent first, limit 20).
 */
function fetch_notifications(mysqli $conn, string $role, int $user_id, int $limit = 20): array {
    $stmt = $conn->prepare("SELECT id, message, link, is_read, created_at FROM notifications WHERE user_role = ? AND user_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->bind_param('sii', $role, $user_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $stmt->close();
    return $rows;
}

/**
 * Map internal status to display label.
 */
function status_display_label(string $status): string {
    return match ($status) {
        'pending' => 'Open',
        'accepted' => 'Assigned',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'expired' => 'Expired',
        default => ucfirst($status),
    };
}

/**
 * CSS class suffix for status badges.
 */
function status_badge_class(string $status): string {
    return match ($status) {
        'pending' => 'pending',
        'accepted' => 'accepted',
        'in_progress' => 'in_progress',
        'completed' => 'completed',
        'cancelled' => 'cancelled',
        'expired' => 'cancelled',
        default => 'pending',
    };
}
?>
