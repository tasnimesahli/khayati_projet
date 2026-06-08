<?php
/*
================================================================
   KHAYATI - Create Client API
   Registers a new customer profile with coordinates and measurements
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

if (empty($name) || empty($phone)) {
    envoyerJson(false, 'Customer name and phone number are required.');
}

try {
    $pdo = obtenirConnexionPdo();

    $columns = ['tailor_id', 'name', 'phone'];
    $values = [
        'tailor_id' => $tailorId,
        'name' => $name,
        'phone' => $phone,
    ];

    if (colonneExiste($pdo, 'clients', 'email')) {
        $columns[] = 'email';
        $values['email'] = $email;
    }

    if (colonneExiste($pdo, 'clients', 'address')) {
        $columns[] = 'address';
        $values['address'] = $address;
    }

    if (colonneExiste($pdo, 'clients', 'gender')) {
        $columns[] = 'gender';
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

        $columns[] = 'measurements';
        $values['measurements'] = implode("\n", $measurementLines);
    }

    foreach ($measurements as $column => $value) {
        if (colonneExiste($pdo, 'clients', $column)) {
            $columns[] = $column;
            $values[$column] = $value;
        }
    }

    $placeholders = array_map(function ($column) {
        return ':' . $column;
    }, $columns);

    $query = $pdo->prepare('
        INSERT INTO clients (' . implode(', ', $columns) . ')
        VALUES (' . implode(', ', $placeholders) . ')
    ');

    $query->execute($values);

    $clientId = $pdo->lastInsertId();

    envoyerJson(true, 'Customer added successfully.', [
        'client' => [
            'id' => $clientId,
            'name' => $name,
            'phone' => $phone
        ]
    ]);

} catch (Exception $e) {
    envoyerJson(false, 'Error creating customer file: ' . $e->getMessage(), [], 500);
}
