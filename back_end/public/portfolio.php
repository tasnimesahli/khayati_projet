<?php
/*
================================================================
   KHAYATI - Public Portfolio Gallery API
   Retrieves all portfolio creations for a specific tailor ID
   All comments and responses in English
================================================================
*/

require_once __DIR__ . '/../includes/init.php';

$tailorId = (int)($_GET['tailor_id'] ?? 0);

if ($tailorId <= 0) {
    envoyerJson(false, 'Invalid tailor ID.');
}

try {
    $pdo = obtenirConnexionPdo();

    // Fetch portfolio creations in descending order
    $query = $pdo->prepare('
        SELECT id, image_path, caption
        FROM portfolio_images
        WHERE tailor_id = :tailor_id
        ORDER BY id DESC
    ');
    
    $query->execute(['tailor_id' => $tailorId]);
    $portfolio = $query->fetchAll();

    envoyerJson(true, 'Portfolio creations retrieved successfully.', [
        'portfolio' => $portfolio,
    ]);
    
} catch (Exception $e) {
    envoyerJson(false, 'Server error while fetching portfolio: ' . $e->getMessage(), [], 500);
}
