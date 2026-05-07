<?php
// ─────────────────────────────────────────────
//  auth_helper.php
//  Centralized authentication & session utility.
//  Include this at the top of every protected page.
// ─────────────────────────────────────────────

/**
 * Start a hardened PHP session.
 * Call once per request before any output.
 */
function secure_session_start(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,            // Session cookie (expires on browser close)
            'path'     => '/',
            'secure'   => true,         // HTTPS only — set to false for local dev
            'httponly' => true,         // Inaccessible to JavaScript
            'samesite' => 'Strict',     // CSRF mitigation
        ]);
        session_start();
    }
}

/**
 * Require the user to be logged in.
 * Redirects to login.php and terminates if not authenticated.
 */
function require_login(): void {
    secure_session_start();

    if (empty($_SESSION['user']) || empty($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }

    // Session timeout — 30 minutes of inactivity
    $timeout = 1800;
    if (isset($_SESSION['last_active']) && (time() - $_SESSION['last_active']) > $timeout) {
        session_unset();
        session_destroy();
        header("Location: login.php?reason=timeout");
        exit();
    }
    $_SESSION['last_active'] = time();
}

/**
 * Sanitize a string for safe HTML output.
 */
function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Validate and sanitize a plain text input field.
 * Returns the trimmed string or false if empty.
 */
function sanitize_input(string $value): string {
    return trim(strip_tags($value));
}
?>
