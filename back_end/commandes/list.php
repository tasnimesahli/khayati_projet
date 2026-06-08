<?php
/*
================================================================
   KHAYATI - Order List API
   Retrieves all sewing orders with customer details
   All comments in English
================================================================
*/

require_once __DIR__ . '/../includes/init.php';

// Require tailor login
$tailorId = exigerConnexionTailleur();

try {
    $pdo = obtenirConnexionPdo();

    // Query orders and join customer name and phone
    $query = $pdo->prepare('
        SELECT c.*, cl.name AS client_name, cl.phone AS client_phone
        FROM commandes c
        JOIN clients cl ON c.client_id = cl.id
        WHERE c.tailor_id = :tailor_id
        ORDER BY c.id DESC
    ');
    $query->execute(['tailor_id' => $tailorId]);
    $orders = $query->fetchAll();

    foreach ($orders as &$order) {
        $order['status'] = statutCommandeVersInterface($order['status'] ?? 'Pending');

        if (!isset($order['price'])) {
            $order['price'] = 0;
        }
        if (!isset($order['advance_payment'])) {
            $order['advance_payment'] = 0;
        }
        if (!isset($order['delivery_date'])) {
            $order['delivery_date'] = null;
        }
    }

    envoyerJson(true, 'Orders loaded successfully.', [
        'commandes' => $orders
    ]);

} catch (Exception $e) {
    envoyerJson(false, 'Error loading orders list: ' . $e->getMessage(), [], 500);
}
