<?php
/*
================================================================
   KHAYATI - Delete Creation API
   Deletes DB record and unlinks the image file from disk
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

if ($postId <= 0) {
    envoyerJson(false, 'Invalid creation ID.');
}

try {
    $pdo = obtenirConnexionPdo();

    // 1. Verify ownership and get image path
    $checkQuery = $pdo->prepare('SELECT image_path FROM portfolio_images WHERE id = :id AND tailor_id = :tailor_id LIMIT 1');
    $checkQuery->execute([
        'id' => $postId,
        'tailor_id' => $tailorId
    ]);
    $creation = $checkQuery->fetch();

    if (!$creation) {
        envoyerJson(false, 'Unauthorized. This creation does not belong to you or does not exist.', [], 403);
    }

    $imagePath = $creation['image_path'];

    // 2. Delete physical image file from disk
    if (!empty($imagePath) && strpos($imagePath, 'demo_') === false) {
        $physicalPath = __DIR__ . '/../../' . $imagePath;
        if (file_exists($physicalPath)) {
            unlink($physicalPath);
        }
    }

    // 3. Delete DB record
    $deleteQuery = $pdo->prepare('DELETE FROM portfolio_images WHERE id = :id');
    $deleteQuery->execute(['id' => $postId]);

    envoyerJson(true, 'Creation removed from your portfolio successfully.', [
        'id' => $postId
    ]);

} catch (Exception $e) {
    envoyerJson(false, 'Server error during creation deletion: ' . $e->getMessage(), [], 500);
}
