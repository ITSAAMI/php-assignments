<?php
/**
 * db.php
 * PDO connection and reusable JSON REST API helpers (response, JSON body, Bearer token auth).
 */

$db_host = 'localhost';
$db_name = 'php_api_assignment';
$db_user = 'root';
$db_pass = '';
$db_charset = 'utf8mb4';

$dsn = "mysql:host=$db_host;dbname=$db_name;charset=$db_charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    send_json([
        'status'  => 'error',
        'message' => 'Database connection failed: ' . $e->getMessage(),
    ], 500);
}

/**
 * Send a JSON response with an HTTP status code and terminate execution.
 *
 * @param array $data
 * @param int $status_code
 * @return void
 */
function send_json(array $data, int $status_code = 200): void {
    http_response_code($status_code);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Read and decode JSON from the raw HTTP request body.
 * Returns [] for an empty body, or null if JSON syntax is invalid.
 *
 * @return array|null
 */
function get_json_input(): ?array {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
        return null;
    }

    return $decoded;
}

/**
 * Extract the Bearer token from the Authorization HTTP header.
 *
 * @return string|null
 */
function get_bearer_token(): ?string {
    $header = '';

    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        $header = $_SERVER['HTTP_AUTHORIZATION'];
    } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $header = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    } elseif (function_exists('getallheaders')) {
        $headers = getallheaders();
        foreach ($headers as $key => $value) {
            if (strtolower((string) $key) === 'authorization') {
                $header = (string) $value;
                break;
            }
        }
    } elseif (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        foreach ($headers as $key => $value) {
            if (strtolower((string) $key) === 'authorization') {
                $header = (string) $value;
                break;
            }
        }
    }

    if (preg_match('/Bearer\s+(\S+)/i', $header, $matches)) {
        return $matches[1];
    }

    return null;
}

/**
 * Authenticate the current request using its Bearer token.
 * Responds with 401 Unauthorized JSON if the token is missing, invalid, or expired.
 *
 * @param PDO $pdo
 * @return array Authenticated user fields plus 'token'
 */
function require_auth_user(PDO $pdo): array {
    $token = get_bearer_token();

    if ($token === null || $token === '') {
        send_json([
            'status'  => 'error',
            'message' => 'Unauthorized: Missing Authorization Bearer token.',
        ], 401);
    }

    $sql = "SELECT u.id, u.full_name, u.email, u.created_at, t.token, t.expires_at
            FROM api_tokens t
            INNER JOIN api_users u ON u.id = t.user_id
            WHERE t.token = :token AND t.expires_at > NOW()
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':token' => $token]);
    $auth_user = $stmt->fetch();

    if (!$auth_user) {
        send_json([
            'status'  => 'error',
            'message' => 'Unauthorized: Invalid or expired Bearer token.',
        ], 401);
    }

    return $auth_user;
}
?>
