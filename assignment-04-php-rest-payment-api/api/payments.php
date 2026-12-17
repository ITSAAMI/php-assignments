<?php
/**
 * api/payments.php
 * JSON REST Payment Gateway API (requires Bearer token authentication).
 *
 * Endpoints:
 *   GET  api/payments.php                 -> List authenticated user's transactions + totals
 *   POST api/payments.php                 -> Process a simulated payment charge (succeeded / failed)
 *   POST api/payments.php?action=refund   -> Refund a previously succeeded transaction
 */

require_once dirname(__DIR__) . '/db.php';

$auth_user = require_auth_user($pdo);
$user_id = (int) $auth_user['id'];
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? trim($_GET['action']) : '';

// GET: List user's payment transactions and summary
if ($method === 'GET' && ($action === '' || $action === 'list')) {
    $stmt = $pdo->prepare(
        "SELECT id, transaction_id, amount, currency, payment_method, card_last4, description, status, created_at
         FROM payments
         WHERE user_id = :user_id
         ORDER BY id DESC"
    );
    $stmt->execute([':user_id' => $user_id]);
    $transactions = $stmt->fetchAll();

    $succeeded_amount = 0.0;
    $refunded_amount = 0.0;
    foreach ($transactions as $txn) {
        if ($txn['status'] === 'succeeded') {
            $succeeded_amount += (float) $txn['amount'];
        } elseif ($txn['status'] === 'refunded') {
            $refunded_amount += (float) $txn['amount'];
        }
    }

    send_json([
        'status'  => 'success',
        'summary' => [
            'total_count'      => count($transactions),
            'succeeded_amount' => number_format($succeeded_amount, 2, '.', ''),
            'refunded_amount'  => number_format($refunded_amount, 2, '.', ''),
        ],
        'transactions' => $transactions,
    ], 200);
}

// POST ?action=refund: Refund an existing succeeded transaction
if ($method === 'POST' && $action === 'refund') {
    $input = get_json_input();
    if ($input === null) {
        send_json(['status' => 'error', 'message' => 'Invalid JSON request body.'], 400);
    }

    $transaction_id = isset($input['transaction_id']) ? trim((string) $input['transaction_id']) : '';
    if ($transaction_id === '') {
        send_json(['status' => 'error', 'message' => 'transaction_id is required.'], 422);
    }

    $stmt = $pdo->prepare(
        "SELECT id, transaction_id, amount, currency, payment_method, card_last4, description, status, created_at
         FROM payments
         WHERE transaction_id = :transaction_id AND user_id = :user_id
         LIMIT 1"
    );
    $stmt->execute([
        ':transaction_id' => $transaction_id,
        ':user_id'        => $user_id,
    ]);
    $payment = $stmt->fetch();

    if (!$payment) {
        send_json(['status' => 'error', 'message' => 'Transaction not found for your account.'], 404);
    }

    if ($payment['status'] !== 'succeeded') {
        send_json([
            'status'  => 'error',
            'message' => 'Only succeeded transactions can be refunded. Current status: ' . $payment['status'],
        ], 400);
    }

    $update = $pdo->prepare("UPDATE payments SET status = 'refunded' WHERE id = :id AND user_id = :user_id");
    $update->execute([
        ':id'      => $payment['id'],
        ':user_id' => $user_id,
    ]);

    $payment['status'] = 'refunded';

    send_json([
        'status'      => 'success',
        'message'     => 'Transaction refunded successfully.',
        'transaction' => $payment,
    ], 200);
}

// POST (default or ?action=charge): Process a new simulated payment
if ($method === 'POST' && ($action === '' || $action === 'charge')) {
    $input = get_json_input();
    if ($input === null) {
        send_json(['status' => 'error', 'message' => 'Invalid JSON request body.'], 400);
    }

    $raw_amount = isset($input['amount']) ? $input['amount'] : '';
    $currency = isset($input['currency']) ? strtoupper(trim((string) $input['currency'])) : 'USD';
    $payment_method = isset($input['payment_method']) ? strtolower(trim((string) $input['payment_method'])) : 'card';
    $card_last4 = isset($input['card_last4']) ? trim((string) $input['card_last4']) : '';
    $description = isset($input['description']) ? trim((string) $input['description']) : '';
    $simulate_status = isset($input['simulate_status']) ? strtolower(trim((string) $input['simulate_status'])) : 'succeeded';

    $allowed_currencies = ['USD', 'PKR', 'EUR', 'GBP'];
    $allowed_methods = ['card', 'jazzcash', 'easypaisa', 'bank_transfer'];
    $allowed_statuses = ['succeeded', 'failed'];

    $errors = [];
    if (!is_numeric($raw_amount) || (float) $raw_amount <= 0 || (float) $raw_amount > 100000) {
        $errors[] = 'Amount must be a number greater than 0 and up to 100,000.';
    }
    if (!in_array($currency, $allowed_currencies, true)) {
        $errors[] = 'Currency must be one of: USD, PKR, EUR, GBP.';
    }
    if (!in_array($payment_method, $allowed_methods, true)) {
        $errors[] = 'Payment method must be one of: card, jazzcash, easypaisa, bank_transfer.';
    }
    if ($payment_method === 'card') {
        if ($card_last4 === '') {
            $card_last4 = '4242';
        } elseif (!preg_match('/^\d{4}$/', $card_last4)) {
            $errors[] = 'Card last 4 digits must be exactly 4 numbers (e.g., 4242).';
        }
    } else {
        $card_last4 = null;
    }
    if ($description === '' || strlen($description) > 255) {
        $errors[] = 'Description is required (max 255 characters).';
    }
    if (!in_array($simulate_status, $allowed_statuses, true)) {
        $errors[] = 'simulate_status must be succeeded or failed.';
    }

    if (!empty($errors)) {
        send_json([
            'status'  => 'error',
            'message' => 'Payment validation failed.',
            'errors'  => $errors,
        ], 422);
    }

    $amount = number_format((float) $raw_amount, 2, '.', '');
    $transaction_id = 'TXN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

    $insert = $pdo->prepare(
        "INSERT INTO payments (user_id, transaction_id, amount, currency, payment_method, card_last4, description, status)
         VALUES (:user_id, :transaction_id, :amount, :currency, :payment_method, :card_last4, :description, :status)"
    );
    $insert->execute([
        ':user_id'        => $user_id,
        ':transaction_id' => $transaction_id,
        ':amount'         => $amount,
        ':currency'       => $currency,
        ':payment_method' => $payment_method,
        ':card_last4'     => $card_last4,
        ':description'    => $description,
        ':status'         => $simulate_status,
    ]);

    $payment_id = (int) $pdo->lastInsertId();
    $fetch = $pdo->prepare(
        "SELECT id, transaction_id, amount, currency, payment_method, card_last4, description, status, created_at
         FROM payments WHERE id = :id LIMIT 1"
    );
    $fetch->execute([':id' => $payment_id]);
    $transaction = $fetch->fetch();

    if ($simulate_status === 'failed') {
        send_json([
            'status'      => 'error',
            'message'     => 'Payment declined by simulated gateway (card/account declined).',
            'transaction' => $transaction,
        ], 402);
    }

    send_json([
        'status'      => 'success',
        'message'     => 'Payment processed successfully.',
        'transaction' => $transaction,
    ], 201);
}

send_json([
    'status'  => 'error',
    'message' => 'Unsupported method or action. Use GET, POST, or POST ?action=refund.',
], 405);
?>
