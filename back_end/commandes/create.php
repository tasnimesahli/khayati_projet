<?php
/*
================================================================
   KHAYATI - Create Order API
   Registers a new tailoring order with client measurement snapshots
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

$clientId = (int)($inputData['client_id'] ?? 0);
$clothingType = trim($inputData['clothing_type'] ?? '');
$description = trim($inputData['description'] ?? '');
$status = trim($inputData['status'] ?? 'Pending');
$comment = trim($inputData['comment'] ?? '');
$price = (float)($inputData['price'] ?? 0.00);
$advancePayment = (float)($inputData['advance_payment'] ?? 0.00);
$balance = max($price - $advancePayment, 0);
$deliveryDate = trim($inputData['delivery_date'] ?? null);

// Validate status is one of the allowed interface values
$allowedStatuses = ['Pending', 'In Progress', 'Completed', 'Delivered'];
if (!in_array($status, $allowedStatuses)) {
    $status = 'Pending';
}

if ($clientId <= 0 || empty($clothingType)) {
    envoyerJson(false, 'Customer and clothing type are required.');
}

try {
    $pdo = obtenirConnexionPdo();

    // 1. Verify customer belongs to the connected tailor
    $measurementColumns = ['shoulders', 'chest', 'waist', 'hips', 'sleeves', 'neck', 'total_length'];
    $existingMeasurements = [];

    if (colonneExiste($pdo, 'clients', 'measurements')) {
        $existingMeasurements[] = 'measurements';
    }

    foreach ($measurementColumns as $column) {
        if (colonneExiste($pdo, 'clients', $column)) {
            $existingMeasurements[] = $column;
        }
    }

    $selectColumns = empty($existingMeasurements) ? 'id' : implode(', ', $existingMeasurements);

    $queryClient = $pdo->prepare('
        SELECT ' . $selectColumns . '
        FROM clients
        WHERE id = :id AND tailor_id = :tailor_id
        LIMIT 1
    ');
    $queryClient->execute([
        'id' => $clientId,
        'tailor_id' => $tailorId
    ]);
    $client = $queryClient->fetch();

    if (!$client) {
        envoyerJson(false, 'Unauthorized. This customer profile does not belong to you or does not exist.', [], 403);
    }

    // 2. Format a snapshot of the client's current measurements in English
    $measurementLabels = [
        'measurements' => 'Measurements',
        'shoulders' => 'Shoulders',
        'chest' => 'Chest',
        'waist' => 'Waist',
        'hips' => 'Hips',
        'sleeves' => 'Sleeves',
        'neck' => 'Neck',
        'total_length' => 'Total Length',
    ];

    $snapshotParts = [];
    foreach ($existingMeasurements as $column) {
        $value = empty($client[$column]) ? '-' : $client[$column];
        if ($column === 'measurements') {
            $snapshotParts[] = $value;
        } else {
            $snapshotParts[] = $measurementLabels[$column] . ': ' . $value;
        }
    }

    $measurementsSnapshot = empty($snapshotParts) ? '' : implode(', ', $snapshotParts);

    // 3. Automatically generate order and tracking codes
    $codes = genererCodesCommande($pdo, $tailorId);
    $orderCode = $codes['order_code'];
    $trackingCode = $codes['tracking_code'];

    // 4. Save order record using only columns that exist in the database
    $columns = ['tailor_id', 'client_id', 'order_code', 'tracking_code', 'clothing_type'];
    $values = [
        'tailor_id' => $tailorId,
        'client_id' => $clientId,
        'order_code' => $orderCode,
        'tracking_code' => $trackingCode,
        'clothing_type' => $clothingType,
    ];

    $optionalValues = [
        'description' => $description,
        'measurements' => $measurementsSnapshot,
        'status' => statutCommandeVersBase($status),
        'comment' => $comment,
        'price' => $price,
        'advance_payment' => $advancePayment,
        'balance' => $balance,
        'delivery_date' => empty($deliveryDate) ? null : $deliveryDate,
    ];

    foreach ($optionalValues as $column => $value) {
        if (colonneExiste($pdo, 'commandes', $column)) {
            $columns[] = $column;
            $values[$column] = $value;
        }
    }

    $placeholders = array_map(function ($column) {
        return ':' . $column;
    }, $columns);

    $queryInsert = $pdo->prepare('
        INSERT INTO commandes (' . implode(', ', $columns) . ')
        VALUES (' . implode(', ', $placeholders) . ')
    ');

    $queryInsert->execute($values);

    $orderId = $pdo->lastInsertId();

    envoyerJson(true, 'Order created successfully!', [
        'commande' => [
            'id' => $orderId,
            'order_code' => $orderCode,
            'tracking_code' => $trackingCode,
            'clothing_type' => $clothingType
        ]
    ]);

} catch (Exception $e) {
    envoyerJson(false, 'Server error during order registration: ' . $e->getMessage(), [], 500);
}
