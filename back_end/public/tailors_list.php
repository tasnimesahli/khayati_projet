<?php
/*
================================================================
   KHAYATI - Public Tailors Directory API
   Lists all registered tailors and shop details
   All comments in English
================================================================
*/

require_once __DIR__ . '/../includes/init.php';

try {
    $pdo = obtenirConnexionPdo();

    // Fetch tailors (excluding password hash hashes for security)
    $query = $pdo->prepare('
        SELECT id, username, fullname, city, specialty, email, phone, shop, description, avatar, created_at
        FROM tailors
        ORDER BY id DESC
    ');
    $query->execute();
    $tailors = $query->fetchAll();

    // Enforce default avatar if empty
    foreach ($tailors as &$tailor) {
        if (empty($tailor['avatar'])) {
            $tailor['avatar'] = 'front_end/images/tailor_avatar.jpg';
        }
    }

    envoyerJson(true, 'Artisan directory retrieved successfully.', [
        'tailors' => $tailors
    ]);

} catch (Exception $e) {
    envoyerJson(false, 'Server error while loading tailors list: ' . $e->getMessage(), [], 500);
}
