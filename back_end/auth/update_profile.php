<?php
/*
================================================================
   KHAYATI - Update Profile API
   Updates textual storefront information of the logged-in tailor
   All comments in English
================================================================
*/

require_once __DIR__ . '/../includes/init.php';

// Require tailor login
$tailorId = exigerConnexionTailleur();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    envoyerJson(false, 'Method not allowed.', [], 405);
}

$inputData = lireDonneesJson();

$fullname = trim($inputData['fullname'] ?? '');
$city = trim($inputData['city'] ?? '');
$specialty = trim($inputData['specialty'] ?? '');
$email = trim($inputData['email'] ?? '');
$phone = trim($inputData['phone'] ?? '');
$shop = trim($inputData['shop'] ?? '');
$description = trim($inputData['description'] ?? '');

// Verify required fields
if (empty($fullname) || empty($city) || empty($specialty) || empty($email) || empty($phone) || empty($shop)) {
    envoyerJson(false, 'Please fill in all required fields.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    envoyerJson(false, 'The email address provided is invalid.');
}

try {
    $pdo = obtenirConnexionPdo();

    // Verify email uniqueness (excluding self)
    $checkEmail = $pdo->prepare('SELECT id FROM tailors WHERE email = :email AND id != :id LIMIT 1');
    $checkEmail->execute([
        'email' => $email,
        'id' => $tailorId
    ]);
    if ($checkEmail->fetch()) {
        envoyerJson(false, 'This email address is already used by another account.');
    }

    // Update profile
    $query = $pdo->prepare('
        UPDATE tailors
        SET fullname = :fullname,
            city = :city,
            specialty = :specialty,
            email = :email,
            phone = :phone,
            shop = :shop,
            description = :description
        WHERE id = :id
    ');

    $query->execute([
        'fullname' => $fullname,
        'city' => $city,
        'specialty' => $specialty,
        'email' => $email,
        'phone' => $phone,
        'shop' => $shop,
        'description' => $description,
        'id' => $tailorId,
    ]);

    $updatedProfile = obtenirProfilAbrege($pdo, $tailorId);

    envoyerJson(true, 'Profile information updated successfully.', [
        'tailor' => $updatedProfile
    ]);

} catch (Exception $e) {
    envoyerJson(false, 'Server error during profile update: ' . $e->getMessage(), [], 500);
}
