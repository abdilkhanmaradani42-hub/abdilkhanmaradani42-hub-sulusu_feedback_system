<?php
/**
 * logout.php — End session and redirect
 */
require_once __DIR__ . '/includes/auth.php';

logout();

// Start a fresh session only to carry the flash message
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
set_flash('success', 'You have been signed out successfully.');
redirect(APP_URL . '/login.php');