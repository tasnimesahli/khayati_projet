<?php
/*
================================================================
   KHAYATI - Global Backend Bootstrap File
   Manages CORS headers, OPTIONS requests, and debug logs
   All comments in English
================================================================
*/

// Set error reporting parameters (disable rendering HTML warnings to prevent JSON pollution)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Configure CORS headers for local server access
header("Access-Control-Allow-Origin: http://localhost");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS, DELETE");

// Process CORS preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Load global includes
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/session.php';
