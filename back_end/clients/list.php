<?php
/*
================================================================
   KHAYATI - Client List API
   Retrieves all clients managed by the logged-in tailor
   All comments in English
================================================================
*/

require_once __DIR__ . '/../includes/init.php';

// Require tailor login
$tailorId = exigerConnexionTailleur();

try {
    $pdo = obtenirConnexionPdo();

    $query = $pdo->prepare('
        SELECT *
        FROM clients
        WHERE tailor_id = :tailor_id
        ORDER BY id DESC
    ');
    $query->execute(['tailor_id' => $tailorId]);
    $clients = $query->fetchAll();

    foreach ($clients as &$client) {
        if (!isset($client['gender'])) {
            $client['gender'] = 'F';
        }

        $measurementText = $client['measurements'] ?? '';
        $labels = [
            'shoulders' => 'Shoulders',
            'chest' => 'Chest',
            'waist' => 'Waist',
            'hips' => 'Hips',
            'sleeves' => 'Sleeves',
            'neck' => 'Neck',
            'total_length' => 'Total Length',
        ];

        foreach ($labels as $field => $label) {
            if (!isset($client[$field])) {
                $client[$field] = '';
            }

            if (empty($client[$field]) && !empty($measurementText)) {
                if (preg_match('/' . preg_quote($label, '/') . ':\s*([^\n,]+)/i', $measurementText, $matches)) {
                    $client[$field] = trim($matches[1]);
                }
            }
        }
    }

    envoyerJson(true, 'Clients loaded successfully.', [
        'clients' => $clients
    ]);

} catch (Exception $e) {
    envoyerJson(false, 'Error loading clients list: ' . $e->getMessage(), [], 500);
}
