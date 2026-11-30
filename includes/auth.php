<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check user role
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

// Require login
function requireLogin() {
    global $pdo;
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/index.php');
        exit();
    }

    // Re-check the account on every request so that deactivating a user
    // or changing their role takes effect immediately, not at next login
    $stmt = $pdo->prepare("SELECT role, is_active FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $account = $stmt->fetch();
    if (!$account || !$account['is_active']) {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . APP_URL . '/index.php');
        exit();
    }
    $_SESSION['user_role'] = $account['role'];
}

// Require a specific role (e.g. 'admin'); others are sent to the dashboard
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        header('Location: ' . APP_URL . '/modules/dashboard/?error=access_denied');
        exit();
    }
}

// CSRF protection: one token per session, embedded in forms
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

function verifyCsrf() {
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrfToken(), $sent)) {
        throw new Exception('Your session has expired. Please reload the page and try again.');
    }
}

// Log user activity
function logActivity($user_id, $action, $table_name = null, $record_id = null, $details = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO audit_log (user_id, action, table_name, record_id, details, ip_address) 
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $stmt->execute([$user_id, $action, $table_name, $record_id, $details, $ip]);
    } catch (PDOException $e) {
        error_log("Audit log error: " . $e->getMessage());
    }
}
?>