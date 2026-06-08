<?php
/*
================================================================
   KHAYATI - Update Client API
   Updates coordinates and measurements of a client (secured)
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
$name = trim($inputData['name'] ?? '');
$phone = trim($inputData['phone'] ?? '');
$email = trim($inputData['email'] ?? '');
$address = trim($inputData['address'] ?? '');
$gender = trim($inputData['gender'] ?? 'F');

// Tailoring measurements
$shoulders = trim($inputData['shoulders'] ?? '');
$chest = trim($inputData['chest'] ?? '');
$waist = trim($inputData['waist'] ?? '');
$hips = trim($inputData['hips'] ?? '');
$sleeves = trim($inputData['sleeves'] ?? '');
$neck = trim($inputData['neck'] ?? '');
$total_length = trim($inputData['total_length'] ?? '');

if ($clientId <= 0) {
    envoyerJson(false, 'Invalid customer ID.');
}

if (empty($name) || empty($phone)) {
    envoyerJson(false, 'Customer name and phone number are required.');
}

try {
    $pdo = obtenirConnexionPdo();

    // Verify ownership (Security)
    if (!clientAppartientAuTailleur($pdo, $clientId, $tailorId)) {
        envoyerJson(false, 'Forbidden. This customer profile does not belong to you.', [], 403);
    }

    $fields = [
        'name = :name',
        'phone = :phone',
    ];

    $values = [
        'name' => $name,
        'phone' => $phone,
    ];

    if (colonneExiste($pdo, 'clients', 'email')) {
        $fields[] = 'email = :email';
        $values['email'] = $email;
    }

    if (colonneExiste($pdo, 'clients', 'address')) {
        $fields[] = 'address = :address';
        $values['address'] = $address;
    }

    if (colonneExiste($pdo, 'clients', 'gender')) {
        $fields[] = 'gender = :gender';
        $values['gender'] = $gender;
    }

    $measurements = [
        'shoulders' => $shoulders,
        'chest' => $chest,
        'waist' => $waist,
        'hips' => $hips,
        'sleeves' => $sleeves,
        'neck' => $neck,
        'total_length' => $total_length,
    ];

    if (colonneExiste($pdo, 'clients', 'measurements')) {
        $measurementLines = [
            'Gender: ' . ($gender === 'M' ? 'Male' : 'Female'),
            'Shoulders: ' . ($shoulders ?: '-'),
            'Chest: ' . ($chest ?: '-'),
            'Waist: ' . ($waist ?: '-'),
            'Hips: ' . ($hips ?: '-'),
            'Sleeves: ' . ($sleeves ?: '-'),
            'Neck: ' . ($neck ?: '-'),
            'Total Length: ' . ($total_length ?: '-'),
        ];

        $fields[] = 'measurements = :measurements';
        $values['measurements'] = implode("\n", $measurementLines);
    }

    foreach ($measurements as $column => $value) {
        if (colonneExiste($pdo, 'clients', $column)) {
            $fields[] = $column . ' = :' . $column;
            $values[$column] = $value;
        }
    }

    $values['id'] = $clientId;
    $values['tailor_id'] = $tailorId;

    $query = $pdo->prepare('
        UPDATE clients
        SET ' . implode(', ', $fields) . '
        WHERE id = :id AND tailor_id = :tailor_id
    ');

    $query->execute($values);

    envoyerJson(true, 'Customer details updated successfully.', [
        'client' => [
            'id' => $clientId,
            'name' => $name
        ]
    ]);

} catch (Exception $e) {
    envoyerJson(false, 'Error updating customer profile: ' . $e->getMessage(), [], 500);
}
