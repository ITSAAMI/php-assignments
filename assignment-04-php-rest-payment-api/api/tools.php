<?php
/**
 * api/tools.php
 * Public Utility APIs (Health Check, Currency Converter, Reference Rates).
 *
 * Endpoints:
 *   GET api/tools.php?action=health
 *   GET api/tools.php?action=rates
 *   GET api/tools.php?action=convert&amount=100&from=USD&to=PKR
 */

require_once dirname(__DIR__) . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json(['status' => 'error', 'message' => 'Method Not Allowed. Use GET.'], 405);
}

$action = isset($_GET['action']) ? trim($_GET['action']) : 'health';

// Reference exchange rates relative to 1 USD (for educational offline/XAMPP use)
$usd_rates = [
    'USD' => 1.00,
    'PKR' => 278.50,
    'EUR' => 0.92,
    'GBP' => 0.79,
    'AED' => 3.67,
    'SAR' => 3.75,
];

if ($action === 'health') {
    $db_ok = false;
    try {
        $pdo->query('SELECT 1');
        $db_ok = true;
    } catch (PDOException $e) {
        $db_ok = false;
    }

    send_json([
        'status'      => 'success',
        'service'     => 'PHP REST & Payment API',
        'php_version' => PHP_VERSION,
        'database'    => $db_ok ? 'connected' : 'disconnected',
        'server_time' => date('Y-m-d H:i:s'),
    ], 200);
}

if ($action === 'rates') {
    send_json([
        'status'    => 'success',
        'base'      => 'USD',
        'rates'     => $usd_rates,
        'note'      => 'Static educational reference rates for local XAMPP testing.',
    ], 200);
}

if ($action === 'convert') {
    $raw_amount = isset($_GET['amount']) ? $_GET['amount'] : '';
    $from = isset($_GET['from']) ? strtoupper(trim((string) $_GET['from'])) : 'USD';
    $to = isset($_GET['to']) ? strtoupper(trim((string) $_GET['to'])) : 'PKR';

    if (!is_numeric($raw_amount) || (float) $raw_amount <= 0) {
        send_json([
            'status'  => 'error',
            'message' => 'Please provide a valid positive amount.',
        ], 422);
    }

    if (!isset($usd_rates[$from]) || !isset($usd_rates[$to])) {
        send_json([
            'status'  => 'error',
            'message' => 'Unsupported currency. Allowed: ' . implode(', ', array_keys($usd_rates)),
        ], 422);
    }

    $amount = (float) $raw_amount;
    $amount_in_usd = $amount / $usd_rates[$from];
    $converted = $amount_in_usd * $usd_rates[$to];
    $effective_rate = $usd_rates[$to] / $usd_rates[$from];

    send_json([
        'status'           => 'success',
        'from'             => $from,
        'to'               => $to,
        'amount'           => round($amount, 2),
        'rate'             => round($effective_rate, 6),
        'converted_amount' => round($converted, 2),
        'note'             => 'Converted using educational reference rates.',
    ], 200);
}

send_json([
    'status'  => 'error',
    'message' => 'Unknown tools action. Supported actions: health, rates, convert.',
], 400);
?>
