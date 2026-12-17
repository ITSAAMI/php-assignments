<?php
/**
 * api/auth.php
 * JSON REST Authentication / Login API.
 *
 * Endpoints:
 *   POST api/auth.php?action=register  -> Register user & issue Bearer token
 *   POST api/auth.php?action=login     -> Verify credentials & issue Bearer token
 *   GET  api/auth.php?action=me        -> Get authenticated user profile (Bearer token required)
 *   POST api/auth.php?action=logout    -> Revoke active Bearer token (Bearer token required)
 */

require_once dirname(__DIR__) . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? trim($_GET['action']) : '';

/**
 * Helper to generate and store a 24-hour Bearer token for a user.
 */
function create_user_token(PDO $pdo, int $user_id): array {
    $token = bin2hex(random_bytes(32));
    $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));

    $stmt = $pdo->prepare("INSERT INTO api_tokens (user_id, token, expires_at) VALUES (:user_id, :token, :expires_at)");
    $stmt->execute([
        ':user_id'    => $user_id,
        ':token'      => $token,
        ':expires_at' => $expires_at,
    ]);

    return [
        'token'      => $token,
        'expires_at' => $expires_at,
    ];
}

if ($action === 'register') {
    if ($method !== 'POST') {
        send_json(['status' => 'error', 'message' => 'Method Not Allowed. Use POST.'], 405);
    }

    $input = get_json_input();
    if ($input === null) {
        send_json(['status' => 'error', 'message' => 'Invalid JSON request body.'], 400);
    }

    $full_name = isset($input['full_name']) ? trim((string) $input['full_name']) : '';
    $email = isset($input['email']) ? trim((string) $input['email']) : '';
    $password = isset($input['password']) ? (string) $input['password'] : '';

    $errors = [];
    if ($full_name === '' || strlen($full_name) < 2 || strlen($full_name) > 100) {
        $errors[] = 'Full name must be between 2 and 100 characters.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = 'Please provide a valid email address (max 150 characters).';
    }
    if ($password === '' || strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }

    if (!empty($errors)) {
        send_json([
            'status'  => 'error',
            'message' => 'Validation failed.',
            'errors'  => $errors,
        ], 422);
    }

    try {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO api_users (full_name, email, password) VALUES (:full_name, :email, :password)");
        $stmt->execute([
            ':full_name' => $full_name,
            ':email'     => $email,
            ':password'  => $hashed_password,
        ]);

        $user_id = (int) $pdo->lastInsertId();
        $token_data = create_user_token($pdo, $user_id);

        send_json([
            'status'     => 'success',
            'message'    => 'User registered successfully.',
            'token'      => $token_data['token'],
            'token_type' => 'Bearer',
            'expires_at' => $token_data['expires_at'],
            'user'       => [
                'id'        => $user_id,
                'full_name' => $full_name,
                'email'     => $email,
            ],
        ], 201);
    } catch (PDOException $e) {
        if ((string) $e->getCode() === '23000') {
            send_json([
                'status'  => 'error',
                'message' => 'An account with this email address already exists.',
            ], 409);
        }

        send_json([
            'status'  => 'error',
            'message' => 'Failed to register user.',
        ], 500);
    }
}

if ($action === 'login') {
    if ($method !== 'POST') {
        send_json(['status' => 'error', 'message' => 'Method Not Allowed. Use POST.'], 405);
    }

    $input = get_json_input();
    if ($input === null) {
        send_json(['status' => 'error', 'message' => 'Invalid JSON request body.'], 400);
    }

    $email = isset($input['email']) ? trim((string) $input['email']) : '';
    $password = isset($input['password']) ? (string) $input['password'] : '';

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        send_json([
            'status'  => 'error',
            'message' => 'Valid email and password are required.',
        ], 422);
    }

    $stmt = $pdo->prepare("SELECT id, full_name, email, password, created_at FROM api_users WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        send_json([
            'status'  => 'error',
            'message' => 'Invalid email or password.',
        ], 401);
    }

    $token_data = create_user_token($pdo, (int) $user['id']);

    send_json([
        'status'     => 'success',
        'message'    => 'Login successful.',
        'token'      => $token_data['token'],
        'token_type' => 'Bearer',
        'expires_at' => $token_data['expires_at'],
        'user'       => [
            'id'         => (int) $user['id'],
            'full_name'  => $user['full_name'],
            'email'      => $user['email'],
            'created_at' => $user['created_at'],
        ],
    ], 200);
}

if ($action === 'me') {
    if ($method !== 'GET') {
        send_json(['status' => 'error', 'message' => 'Method Not Allowed. Use GET.'], 405);
    }

    $auth_user = require_auth_user($pdo);

    send_json([
        'status' => 'success',
        'user'   => [
            'id'         => (int) $auth_user['id'],
            'full_name'  => $auth_user['full_name'],
            'email'      => $auth_user['email'],
            'created_at' => $auth_user['created_at'],
        ],
        'token_expires_at' => $auth_user['expires_at'],
    ], 200);
}

if ($action === 'logout') {
    if ($method !== 'POST') {
        send_json(['status' => 'error', 'message' => 'Method Not Allowed. Use POST.'], 405);
    }

    $auth_user = require_auth_user($pdo);

    $stmt = $pdo->prepare("DELETE FROM api_tokens WHERE token = :token");
    $stmt->execute([':token' => $auth_user['token']]);

    send_json([
        'status'  => 'success',
        'message' => 'Logged out successfully. Bearer token revoked.',
    ], 200);
}

send_json([
    'status'  => 'error',
    'message' => 'Unknown auth action. Supported actions: register, login, me, logout.',
], 400);
?>
