<?php
/*
================================================================
   KHAYATI - Update Avatar API
   Handles image file upload, checks mime-type, and unlinks older avatars
   All comments in English
================================================================
*/

require_once __DIR__ . '/../includes/init.php';

// Require tailor login
$tailorId = exigerConnexionTailleur();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    envoyerJson(false, 'Method not allowed.', [], 405);
}

// Verify file was uploaded
if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    $errorCode = $_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE;
    envoyerJson(false, 'Failed to upload profile picture (Error code: ' . $errorCode . ').');
}

$tmpPath = $_FILES['avatar']['tmp_name'];
$originalName = $_FILES['avatar']['name'];
$fileSize = $_FILES['avatar']['size'];

// 1. Validate size: max 2MB
$maxSize = 2 * 1024 * 1024;
if ($fileSize > $maxSize) {
    envoyerJson(false, 'The file is too large. Maximum size allowed is 2MB.');
}

// 2. Validate MIME type
$allowedTypes = [
    'image/jpeg' => 'jpg',
    'image/jpg'  => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp'
];

$fileInfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($fileInfo, $tmpPath);
finfo_close($fileInfo);

if (!array_key_exists($mimeType, $allowedTypes)) {
    envoyerJson(false, 'Invalid file type. Allowed formats: JPEG, PNG, GIF, WEBP.');
}

$extension = $allowedTypes[$mimeType];

try {
    $pdo = obtenirConnexionPdo();

    // 3. Fetch old avatar path to unlink from disk
    $queryOld = $pdo->prepare('SELECT avatar FROM tailors WHERE id = :id LIMIT 1');
    $queryOld->execute(['id' => $tailorId]);
    $tailor = $queryOld->fetch();

    $oldAvatarPath = $tailor['avatar'] ?? '';

    // Create target directory if needed
    $uploadDir = __DIR__ . '/../uploads/avatars/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // 4. Generate unique filename
    $newFilename = 'avatar_' . $tailorId . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $destination = $uploadDir . $newFilename;
    $dbRelativePath = 'back_end/uploads/avatars/' . $newFilename;

    // 5. Move file to final location
    if (!move_uploaded_file($tmpPath, $destination)) {
        envoyerJson(false, 'Failed to save the uploaded image on the server.');
    }

    // 6. Update database record
    $queryUpdate = $pdo->prepare('UPDATE tailors SET avatar = :avatar WHERE id = :id');
    $queryUpdate->execute([
        'avatar' => $dbRelativePath,
        'id' => $tailorId
    ]);

    // 7. Delete previous custom avatar file from disk
    if (!empty($oldAvatarPath) && strpos($oldAvatarPath, 'demo_') === false && strpos($oldAvatarPath, 'tailor_avatar.jpg') === false) {
        // Resolve absolute path from project root
        $oldFilePhysicalPath = __DIR__ . '/../../' . $oldAvatarPath;
        if (file_exists($oldFilePhysicalPath)) {
            unlink($oldFilePhysicalPath);
        }
    }

    $updatedProfile = obtenirProfilAbrege($pdo, $tailorId);

    envoyerJson(true, 'Profile picture updated successfully.', [
        'tailor' => $updatedProfile
    ]);

} catch (Exception $e) {
    envoyerJson(false, 'Error processing profile avatar: ' . $e->getMessage(), [], 500);
}
