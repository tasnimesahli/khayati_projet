<?php
/*
================================================================
   KHAYATI - Portfolio Image Upload API
   Handles secure uploading of tailor creations (max 4MB)
   All comments and responses in English
================================================================
*/

require_once __DIR__ . '/../includes/init.php';

// Require tailor login
$tailorId = exigerConnexionTailleur();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    envoyerJson(false, 'Method not allowed.', [], 405);
}

// Verify image file was uploaded
if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    $errorCode = $_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE;
    envoyerJson(false, 'Failed to upload creation photo (Error code: ' . $errorCode . ').');
}

$caption = trim($_POST['caption'] ?? '');
if (empty($caption)) {
    envoyerJson(false, 'Caption is required.');
}

$tmpPath = $_FILES['image']['tmp_name'];
$originalName = $_FILES['image']['name'];
$fileSize = $_FILES['image']['size'];

// 1. Validate size: max 4MB
$maxSize = 4 * 1024 * 1024;
if ($fileSize > $maxSize) {
    envoyerJson(false, 'The image file is too large. Maximum size allowed is 4MB.');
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
    envoyerJson(false, 'Invalid image format. Allowed: JPEG, PNG, GIF, WEBP.');
}

$extension = $allowedTypes[$mimeType];

try {
    $pdo = obtenirConnexionPdo();

    // Create target directory if needed
    $uploadDir = __DIR__ . '/../uploads/portfolio/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // 3. Generate unique filename
    $newFilename = 'creation_' . $tailorId . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $destination = $uploadDir . $newFilename;
    $dbRelativePath = 'back_end/uploads/portfolio/' . $newFilename;

    // 4. Move file to final location
    if (!move_uploaded_file($tmpPath, $destination)) {
        envoyerJson(false, 'Failed to save the creation image on the server.');
    }

    // 5. Insert image record into DB
    $query = $pdo->prepare('
        INSERT INTO portfolio_images (tailor_id, image_path, caption)
        VALUES (:tailor_id, :image_path, :caption)
    ');

    $query->execute([
        'tailor_id' => $tailorId,
        'image_path' => $dbRelativePath,
        'caption' => $caption
    ]);

    $creationId = $pdo->lastInsertId();

    envoyerJson(true, 'Creation added to your portfolio successfully.', [
        'post' => [
            'id' => $creationId,
            'image_path' => $dbRelativePath,
            'caption' => $caption
        ]
    ]);

} catch (Exception $e) {
    envoyerJson(false, 'Server error during creation upload: ' . $e->getMessage(), [], 500);
}
