<?php
/*
================================================================
   KHAYATI - Login API
   Handles username or email lookup, password verify, and session startup
   All comments in English
================================================================
*/

require_once __DIR__ . '/../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    envoyerJson(false, 'Method not allowed.', [], 405);
}

$inputData = lireDonneesJson();
$loginInput = trim($inputData['username'] ?? ''); // Holds username OR email input
$passwordInput = trim($inputData['password'] ?? '');

if (empty($loginInput) || empty($passwordInput)) {
    envoyerJson(false, 'Please provide both your email/username and password.');
}

try {
    $pdo = obtenirConnexionPdo();

    // Query tailors by username OR email. Use separate placeholders to satisfy native prepared constraints.
    $query = $pdo->prepare('SELECT * FROM tailors WHERE username = :username OR email = :email LIMIT 1');
    $query->execute([
        'username' => $loginInput,
        'email' => $loginInput
    ]);
    $tailor = $query->fetch();

    if (!$tailor) {
        envoyerJson(false, 'Invalid username/email or password.');
    }

    // Verify hashed password
    $passwordIsValid = false;
    if (password_verify($passwordInput, $tailor['password'])) {
        $passwordIsValid = true;
    } elseif ($passwordInput === $tailor['password']) {
        // Fallback for plain-text password test entries
        $passwordIsValid = true;
        
        // Upgrade password hash to secure BCRYPT
        $newHash = password_hash($passwordInput, PASSWORD_BCRYPT);
        $upgradeQuery = $pdo->prepare('UPDATE tailors SET password = :password WHERE id = :id');
        $upgradeQuery->execute([
            'password' => $newHash,
            'id' => $tailor['id']
        ]);
    }

    if (!$passwordIsValid) {
        envoyerJson(false, 'Invalid username/email or password.');
    }

    // Regenerate session ID to prevent session fixation attacks
    session_regenerate_id(true);

    // Save tailor credentials to session
    $_SESSION['tailor_id'] = $tailor['id'];
    $_SESSION['tailor_username'] = $tailor['username'];

    $tailorProfile = obtenirProfilAbrege($pdo, $tailor['id']);

    envoyerJson(true, 'Login successful! Welcome back.', [
        'logged_in' => true,
        'tailor' => $tailorProfile
    ]);

} catch (Exception $e) {
    envoyerJson(false, 'Server error during login: ' . $e->getMessage(), [], 500);
}
