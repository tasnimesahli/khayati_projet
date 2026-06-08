<?php
/*
================================================================
   KHAYATI - Logout API
   Destroys active session variables and session cookies
   All comments in English
================================================================
*/

require_once __DIR__ . '/../includes/init.php';

// Clear session variables
$_SESSION = [];

// Delete session cookie if present
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

envoyerJson(true, 'Logged out successfully. Goodbye!');
