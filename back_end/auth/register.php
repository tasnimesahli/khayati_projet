<?php
/*
================================================================
   KHAYATI - Registration API
   Handles tailor registration, duplicate verification, BCRYPT hashing, and auto-login
   All comments in English
================================================================
*/

require_once __DIR__ . '/../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    envoyerJson(false, 'Method not allowed.', [], 405);
}

$inputData = lireDonneesJson();

$username = trim($inputData['username'] ?? '');
$password = trim($inputData['password'] ?? '');
$fullname = trim($inputData['fullname'] ?? '');
$city = trim($inputData['city'] ?? '');
$specialty = trim($inputData['specialty'] ?? '');
$email = trim($inputData['email'] ?? '');
$phone = trim($inputData['phone'] ?? '');
$shop = trim($inputData['shop'] ?? '');
$description = trim($inputData['description'] ?? '');

// Strict validation of mandatory fields
if (empty($username) || empty($password) || empty($fullname) || empty($city) || empty($specialty) || empty($email) || empty($phone) || empty($shop)) {
    envoyerJson(false, 'Please fill in all required fields.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    envoyerJson(false, 'The email address provided is invalid.');
}

if (strlen($password) < 6) {
    envoyerJson(false, 'The password must be at least 6 characters long.');
}

try {
    $pdo = obtenirConnexionPdo();

    // 1. Verify username uniqueness
    $checkUser = $pdo->prepare('SELECT id FROM tailors WHERE username = :username LIMIT 1');
    $checkUser->execute(['username' => $username]);
    if ($checkUser->fetch()) {
        envoyerJson(false, 'This username is already taken.');
    }

    // 2. Verify email uniqueness
    $checkEmail = $pdo->prepare('SELECT id FROM tailors WHERE email = :email LIMIT 1');
    $checkEmail->execute(['email' => $email]);
    if ($checkEmail->fetch()) {
        envoyerJson(false, 'This email address is already registered.');
    }

    // 3. Create upload directories if they do not exist
    $dirAvatars = __DIR__ . '/../uploads/avatars';
    $dirPortfolio = __DIR__ . '/../uploads/portfolio';
    if (!is_dir($dirAvatars)) {
        mkdir($dirAvatars, 0777, true);
    }
    if (!is_dir($dirPortfolio)) {
        mkdir($dirPortfolio, 0777, true);
    }

    // 4. Hash password securely
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    $defaultAvatar = 'front_end/images/tailor_avatar.jpg';

    // 5. Insert new tailor record
    $query = $pdo->prepare('
        INSERT INTO tailors (username, password, fullname, city, specialty, email, phone, shop, description, avatar)
        VALUES (:username, :password, :fullname, :city, :specialty, :email, :phone, :shop, :description, :avatar)
    ');

    $query->execute([
        'username' => $username,
        'password' => $passwordHash,
        'fullname' => $fullname,
        'city' => $city,
        'specialty' => $specialty,
        'email' => $email,
        'phone' => $phone,
        'shop' => $shop,
        'description' => $description,
        'avatar' => $defaultAvatar,
    ]);

    $tailorId = $pdo->lastInsertId();

    // 6. Log the tailor in automatically
    session_regenerate_id(true);
    $_SESSION['tailor_id'] = $tailorId;
    $_SESSION['tailor_username'] = $username;

    $tailorProfile = obtenirProfilAbrege($pdo, $tailorId);

    envoyerJson(true, 'Registration and auto-login successful!', [
        'logged_in' => true,
        'tailor' => $tailorProfile
    ]);

} catch (Exception $e) {
    envoyerJson(false, 'Error creating account: ' . $e->getMessage(), [], 500);
}
