<?php
/*
================================================================
   KHAYATI - Global Helper Functions Library
   PDO connections, JSON responses, inputs, and ownership validation
   All comments in English
================================================================
*/

require_once __DIR__ . '/../config/database.php';

/**
 * Singleton database connection helper.
 * Returns a single active PDO connection instance.
 * 
 * @return PDO
 */
function obtenirConnexionPdo()
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false, // Uses native MySQL prepared statements
            ]);
        } catch (PDOException $e) {
            envoyerJson(false, 'Database connection error: ' . $e->getMessage(), [], 500);
        }
    }

    return $pdo;
}

/**
 * Escapes characters for HTML output to prevent XSS.
 * 
 * @param string|null $text
 * @return string
 */
function echapperHtml($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

/**
 * Outputs a standard JSON response with an HTTP status code.
 * 
 * @param bool $success - Operation result status
 * @param string $message - User readable explanation message
 * @param array|object $data - Payload data
 * @param int $httpCode - Response status code
 */
function envoyerJson($success, $message, $data = [], $httpCode = 200)
{
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data,
    ]);
    exit;
}

/**
 * Reads and decodes JSON POST bodies.
 * 
 * @return array
 */
function lireDonneesJson()
{
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);
    return is_array($data) ? $data : [];
}

/**
 * Checks if a column exists in the current database table.
 *
 * @param PDO $pdo
 * @param string $table
 * @param string $column
 * @return bool
 */
function colonneExiste($pdo, $table, $column)
{
    $query = $pdo->prepare('
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = :table_name
          AND COLUMN_NAME = :column_name
    ');
    $query->execute([
        'table_name' => $table,
        'column_name' => $column,
    ]);

    return (int)$query->fetchColumn() > 0;
}

function statutCommandeVersBase($status)
{
    $map = [
        'Pending' => 'A faire',
        'In Progress' => 'En cours',
        'Completed' => 'Termine',
        'Delivered' => 'Termine',
    ];

    return $map[$status] ?? $status;
}

function statutCommandeVersInterface($status)
{
    $map = [
        'A faire' => 'Pending',
        'En cours' => 'In Progress',
        'Termine' => 'Completed',
    ];

    return $map[$status] ?? $status;
}

/**
 * Returns simple public tailor profile data.
 * 
 * @param PDO $pdo
 * @param int $tailorId
 * @return array|null
 */
function obtenirProfilAbrege($pdo, $tailorId)
{
    $query = $pdo->prepare('SELECT id, username, fullname, city, specialty, email, phone, shop, avatar FROM tailors WHERE id = :id LIMIT 1');
    $query->execute(['id' => $tailorId]);
    $tailor = $query->fetch();

    if ($tailor) {
        if (empty($tailor['avatar'])) {
            $tailor['avatar'] = 'front_end/images/tailor_avatar.jpg';
        }
    }
    return $tailor ? $tailor : null;
}

/**
 * Generates unique sequential codes for new orders (e.g. KHY-1004 and TRK-1004).
 * 
 * @param PDO $pdo
 * @param int $tailorId
 * @return array
 */
function genererCodesCommande($pdo, $tailorId)
{
    $query = $pdo->prepare('SELECT order_code FROM commandes ORDER BY id DESC LIMIT 1');
    $query->execute();
    $lastOrder = $query->fetch();

    $lastNumber = 1000; // Base index
    if ($lastOrder) {
        if (preg_match('/(\d+)/', $lastOrder['order_code'], $matches)) {
            $lastNumber = (int)$matches[1];
        }
    }

    $newNumber = $lastNumber + 1;

    return [
        'order_code' => 'KHY-' . $newNumber,
        'tracking_code' => 'TRK-' . $newNumber,
    ];
}

/**
 * Validates that a client belongs to the logged-in tailor.
 * 
 * @param PDO $pdo
 * @param int $clientId
 * @param int $tailorId
 * @return bool
 */
function clientAppartientAuTailleur($pdo, $clientId, $tailorId)
{
    $query = $pdo->prepare('SELECT id FROM clients WHERE id = :client_id AND tailor_id = :tailor_id LIMIT 1');
    $query->execute([
        'client_id' => $clientId,
        'tailor_id' => $tailorId,
    ]);
    return (bool)$query->fetch();
}

/**
 * Validates that an order belongs to the logged-in tailor.
 * 
 * @param PDO $pdo
 * @param int $orderId
 * @param int $tailorId
 * @return bool
 */
function commandeAppartientAuTailleur($pdo, $orderId, $tailorId)
{
    $query = $pdo->prepare('SELECT id FROM commandes WHERE id = :order_id AND tailor_id = :tailor_id LIMIT 1');
    $query->execute([
        'order_id' => $orderId,
        'tailor_id' => $tailorId,
    ]);
    return (bool)$query->fetch();
}
