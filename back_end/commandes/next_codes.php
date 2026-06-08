<?php
/*
================================================================
   KHAYATI - Preview Next Order Codes API
   Generates upcoming KHY and TRK sequential identifiers
   All comments and responses in English
================================================================
*/

require_once __DIR__ . '/../includes/init.php';

// Require tailor login
$tailorId = exigerConnexionTailleur();

try {
    $pdo = obtenirConnexionPdo();
    $codes = genererCodesCommande($pdo, $tailorId);

    envoyerJson(true, 'Next codes generated successfully.', [
        'order_code' => $codes['order_code'],
        'tracking_code' => $codes['tracking_code']
    ]);

} catch (Exception $e) {
    envoyerJson(false, 'Error generating upcoming order codes: ' . $e->getMessage(), [], 500);
}
