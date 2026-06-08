<?php
/*
================================================================
   KHAYATI - Update Creation Caption API
   Validates ownership and updates the caption description of a post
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
$postId = (int)($inputData['id'] ?? 0);
$newCaption = trim($inputData['caption'] ?? '');

if ($postId <= 0) {
    envoyerJson(false, 'Invalid creation ID.');
}

if (empty($newCaption)) {
    envoyerJson(false, 'Caption cannot be empty.');
}

try {
    $pdo = obtenirConnexionPdo();

    // 1. Verify post exists and belongs to the connected tailor
    $checkQuery = $pdo->prepare('SELECT id FROM portfolio_images WHERE id = :id AND tailor_id = :tailor_id LIMIT 1');
    $checkQuery->execute([
        'id' => $postId,
        'tailor_id' => $tailorId
    ]);

    if (!$checkQuery->fetch()) {
        envoyerJson(false, 'Unauthorized. This creation does not belong to you or does not exist.', [], 403);
    }

    // 2. Update caption in DB
    $updateQuery = $pdo->prepare('UPDATE portfolio_images SET caption = :caption WHERE id = :id');
    $updateQuery->execute([
        'caption' => $newCaption,
        'id' => $postId
    ]);

    envoyerJson(true, 'Creation description updated successfully.', [
        'post' => [
            'id' => $postId,
            'caption' => $newCaption
        ]
    ]);

} catch (Exception $e) {
    envoyerJson(false, 'Error updating creation description: ' . $e->getMessage(), [], 500);
}
