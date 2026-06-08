<?php
/*
================================================================
   KHAYATI - Public Order Tracking Search API
   Pulls order details and shop coordinates via TRK-XXXX code
   All comments and responses in English
================================================================
*/

require_once __DIR__ . '/../includes/init.php';

$trackingCode = trim($_GET['code'] ?? '');

if (empty($trackingCode)) {
    envoyerJson(false, 'Tracking code (TRK-XXXX) is required.');
}

try {
    $pdo = obtenirConnexionPdo();

    $orderColumns = ['id', 'order_code', 'tracking_code', 'clothing_type', 'description', 'measurements', 'status', 'comment', 'price', 'advance_payment', 'delivery_date', 'created_at'];
    $selectParts = [];

    foreach ($orderColumns as $column) {
        if (colonneExiste($pdo, 'commandes', $column)) {
            $selectParts[] = 'c.' . $column;
        }
    }

    // Query order and join tailor and client info
    $query = $pdo->prepare('
        SELECT ' . implode(', ', $selectParts) . ',
               t.fullname AS tailor_name, t.shop AS tailor_shop, t.phone AS tailor_phone, t.email AS tailor_email, t.city AS tailor_city,
               cl.name AS client_name
        FROM commandes c
        JOIN tailors t ON c.tailor_id = t.id
        JOIN clients cl ON c.client_id = cl.id
        WHERE c.tracking_code = :tracking_code
        LIMIT 1
    ');
    
    $query->execute(['tracking_code' => $trackingCode]);
    $order = $query->fetch();

    if (!$order) {
        envoyerJson(false, 'No order found with the provided tracking code.', [], 404);
    }

    $order['status'] = statutCommandeVersInterface($order['status'] ?? 'Pending');
    $order['price'] = $order['price'] ?? 0;
    $order['advance_payment'] = $order['advance_payment'] ?? 0;
    $order['delivery_date'] = $order['delivery_date'] ?? null;

    envoyerJson(true, 'Order found.', $order);

} catch (Exception $e) {
    envoyerJson(false, 'Server error during tracking search: ' . $e->getMessage(), [], 500);
}
