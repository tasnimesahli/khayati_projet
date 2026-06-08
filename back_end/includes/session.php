<?php
/*
================================================================
   KHAYATI - Session Management & Security Filters
   All comments in English
================================================================
*/

// Set secure session cookie parameters
ini_set('session.cookie_httponly', 1); // Prevents JS script access to session cookie (anti-XSS)
ini_set('session.use_only_cookies', 1); // Disallows session ID transmission in URLs
ini_set('session.cookie_samesite', 'Lax'); // Basic CSRF defense

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Checks if the tailor is logged in.
 * Responds with a 401 JSON error if unauthorized, otherwise returns the session ID.
 * 
 * @return int - Logged-in tailor's ID
 */
function exigerConnexionTailleur()
{
    if (!isset($_SESSION['tailor_id'])) {
        envoyerJson(false, 'Access denied. Please log in to perform this action.', [], 401);
    }
    return (int)$_SESSION['tailor_id'];
}
