<?php
/*
================================================================
   KHAYATI - Delete Account API
   Permanently deletes the tailor account, unlinks disk uploads,
   and destroys active session data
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
$passwordInput = $inputData['password'] ?? '';

if (empty($passwordInput)) {
    envoyerJson(false, 'Password confirmation is required to delete your account.');
}

try {
    $pdo = obtenirConnexionPdo();

    // 1. Retrieve hashed password and avatar path from DB
    $queryProfil = $pdo->prepare('SELECT password, avatar FROM tailors WHERE id = :id LIMIT 1');
    $queryProfil->execute(['id' => $tailorId]);
    $tailor = $queryProfil->fetch();

    if (!$tailor) {
        envoyerJson(false, 'Tailor profile not found.');
    }

    // 2. Validate password
    if (!password_verify($passwordInput, $tailor['password']) && $passwordInput !== $tailor['password']) {
        envoyerJson(false, 'Incorrect password. Account deletion canceled.');
    }

    // 3. Retrieve and physically delete all portfolio images from disk
    $queryPortfolio = $pdo->prepare('SELECT image_path FROM portfolio_images WHERE tailor_id = :tailor_id');
    $queryPortfolio->execute(['tailor_id' => $tailorId]);
    $creations = $queryPortfolio->fetchAll();

    foreach ($creations as $creation) {
        $imgPath = $creation['image_path'];
        if (!empty($imgPath) && strpos($imgPath, 'demo_') === false) {
            $physicalPath = __DIR__ . '/../../' . $imgPath;
            if (file_exists($physicalPath)) {
                unlink($physicalPath);
            }
        }
    }

    // 4. Delete avatar image from disk
    $avatarPath = $tailor['avatar'];
    if (!empty($avatarPath) && strpos($avatarPath, 'demo_') === false && strpos($avatarPath, 'tailor_avatar.jpg') === false) {
        $physicalAvatarPath = __DIR__ . '/../../' . $avatarPath;
        if (file_exists($physicalAvatarPath)) {
            unlink($physicalAvatarPath);
        }
    }

    // 5. Delete tailor account from DB (MySQL CASCADE deletes clients, orders, and portfolio records)
    $queryDelete = $pdo->prepare('DELETE FROM tailors WHERE id = :id');
    $queryDelete->execute(['id' => $tailorId]);

    // 6. Destroy PHP session and clean cookies
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();

    envoyerJson(true, 'Your account and all associated data have been permanently deleted.');

} catch (Exception $e) {
    envoyerJson(false, 'Server error during account closure: ' . $e->getMessage(), [], 500);
}
