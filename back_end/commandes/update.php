<?php
/*
================================================================
   KHAYATI - Update Order API
   Updates order details, milestones, pricing, and deadlines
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
$clothingType = trim($inputData['clothing_type'] ?? '');
$description = trim($inputData['description'] ?? '');
$status = trim($inputData['status'] ?? 'Pending');
$comment = trim($inputData['comment'] ?? '');
$price = (float)($inputData['price'] ?? 0.00);
$advancePayment = (float)($inputData['advance_payment'] ?? 0.00);
$balance = max($price - $advancePayment, 0);
$deliveryDate = trim($inputData['delivery_date'] ?? null);

// Validate status
$allowedStatuses = ['Pending', 'In Progress', 'Completed', 'Delivered'];
if (!in_array($status, $allowedStatuses)) {
    $status = 'Pending';
}

if ($orderId <= 0 || empty($clothingType)) {
    envoyerJson(false, 'Order ID and clothing type are required.');
}

try {
    $pdo = obtenirConnexionPdo();

    // Verify ownership (Security)
    if (!commandeAppartientAuTailleur($pdo, $orderId, $tailorId)) {
        envoyerJson(false, 'Forbidden. This order does not belong to you.', [], 403);
    }

    $fields = ['clothing_type = :clothing_type'];
    $values = [
        'clothing_type' => $clothingType,
    ];

    $optionalValues = [
        'description' => $description,
        'status' => statutCommandeVersBase($status),
        'comment' => $comment,
        'price' => $price,
        'advance_payment' => $advancePayment,
        'balance' => $balance,
        'delivery_date' => empty($deliveryDate) ? null : $deliveryDate,
    ];

    foreach ($optionalValues as $column => $value) {
        if (colonneExiste($pdo, 'commandes', $column)) {
            $fields[] = $column . ' = :' . $column;
            $values[$column] = $value;
        }
    }

    $values['id'] = $orderId;
    $values['tailor_id'] = $tailorId;

    $query = $pdo->prepare('
        UPDATE commandes
        SET ' . implode(', ', $fields) . '
        WHERE id = :id AND tailor_id = :tailor_id
    ');

    $query->execute($values);

    envoyerJson(true, 'Order updated successfully.', [
        'commande' => [
            'id' => $orderId,
            'clothing_type' => $clothingType,
            'status' => $status
        ]
    ]);

} catch (Exception $e) {
    envoyerJson(false, 'Error updating order: ' . $e->getMessage(), [], 500);
}
