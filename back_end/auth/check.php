<?php
/*
================================================================
   KHAYATI - Session Verification API
   Allows the frontend to verify if a tailor is authenticated
   All comments in English
================================================================
*/

require_once __DIR__ . '/../includes/init.php';

try {
    $pdo = obtenirConnexionPdo();

    if (isset($_SESSION['tailor_id'])) {
        $tailorId = (int)$_SESSION['tailor_id'];
        $tailorProfile = obtenirProfilAbrege($pdo, $tailorId);

        if ($tailorProfile) {
            envoyerJson(true, 'Active session found.', [
                'logged_in' => true,
                'tailor' => $tailorProfile
            ]);
        } else {
            // Clean up session if tailor no longer exists in DB
            $_SESSION = [];
            session_destroy();
            envoyerJson(true, 'No active session found.', ['logged_in' => false]);
        }
    } else {
        envoyerJson(true, 'No active session found.', ['logged_in' => false]);
    }
} catch (Exception $e) {
    envoyerJson(false, 'Error during session verification: ' . $e->getMessage(), ['logged_in' => false], 500);
}
