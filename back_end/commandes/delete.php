<?php
/*
================================================================
   KHAYATI - Delete Order API
   Permanently removes an order from the database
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
$orderId = (int)($inputData['id'] ?? 0);

if ($orderId <= 0) {
    envoyerJson(false, 'Invalid order ID.');
}

try {
    $pdo = obtenirConnexionPdo();

    // Verify ownership (Security)
    if (!commandeAppartientAuTailleur($pdo, $orderId, $tailorId)) {
        envoyerJson(false, 'Forbidden. This order does not belong to you.', [], 403);
    }

    $query = $pdo->prepare('DELETE FROM commandes WHERE id = :id AND tailor_id = :tailor_id');
    $query->execute([
        'id' => $orderId,
        'tailor_id' => $tailorId
    ]);

    envoyerJson(true, 'Order deleted successfully.');

} catch (Exception $e) {
    envoyerJson(false, 'Error deleting order: ' . $e->getMessage(), [], 500);
}
