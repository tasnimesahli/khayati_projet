<?php
/*
================================================================
   KHAYATI - Delete Client API
   Permanently deletes a customer profile and associated orders
   All comments and responses in English
================================================================
*/

require_once __DIR__ . '/../includes/init.php';

// Require tailor login
$tailorId = exigerConnexionTailleur();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    envoyerJson(false, 'Method not allowed.', [], 405);
}

$inputData = lireDonneesJson();
$clientId = (int)($inputData['id'] ?? 0);

if ($clientId <= 0) {
    envoyerJson(false, 'Invalid customer ID.');
}

try {
    $pdo = obtenirConnexionPdo();

    // Verify ownership (Security)
    if (!clientAppartientAuTailleur($pdo, $clientId, $tailorId)) {
        envoyerJson(false, 'Forbidden. This customer profile does not belong to you.', [], 403);
    }

    $query = $pdo->prepare('DELETE FROM clients WHERE id = :id AND tailor_id = :tailor_id');
    $query->execute([
        'id' => $clientId,
        'tailor_id' => $tailorId
    ]);

    envoyerJson(true, 'Customer and all associated orders have been permanently deleted.');

} catch (Exception $e) {
    envoyerJson(false, 'Error deleting customer: ' . $e->getMessage(), [], 500);
}
