<?php
/**
 * curl_client_example.php
 * Demonstrates how PHP calls external or local REST APIs using cURL.
 *
 * Run in browser: http://localhost/assignment-04-php-rest-payment-api/curl_client_example.php
 * Or run in CLI:  php curl_client_example.php
 */

/**
 * Helper function to call a JSON REST API using PHP cURL.
 *
 * @param string $method HTTP method (GET, POST, etc.)
 * @param string $url Target API endpoint URL
 * @param array|null $payload Optional request body array (encoded as JSON)
 * @param string|null $token Optional Bearer token for protected endpoints
 * @return array Contains 'status_code' and decoded 'body'
 */
function call_json_api(string $method, string $url, ?array $payload = null, ?string $token = null): array {
    $ch = curl_init($url);

    $headers = [
        'Accept: application/json',
        'Content-Type: application/json',
    ];

    if ($token !== null && $token !== '') {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }

    $response = curl_exec($ch);
    $http_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        return [
            'status_code' => 0,
            'body'        => ['status' => 'error', 'message' => 'cURL Error: ' . $error],
        ];
    }

    curl_close($ch);

    return [
        'status_code' => $http_code,
        'body'        => json_decode($response, true),
    ];
}

// Base URL of our Assignment 04 API in XAMPP
$base_url = 'http://localhost/assignment-04-php-rest-payment-api/api';

// Example 1: Call the Public Health Check API (GET)
$health = call_json_api('GET', $base_url . '/tools.php?action=health');

// Example 2: Call the Currency Converter API (GET)
$conversion = call_json_api('GET', $base_url . '/tools.php?action=convert&amount=100&from=USD&to=PKR');

// Display results cleanly
header('Content-Type: application/json; charset=UTF-8');
echo json_encode([
    'demo' => 'PHP cURL Client Example calling Assignment 04 Utility APIs',
    'health_check_response' => $health,
    'currency_convert_response' => $conversion,
    'how_to_call_protected_payment_api' => [
        'step_1' => 'POST ' . $base_url . '/auth.php?action=login with email & password to receive $token',
        'step_2' => 'call_json_api("POST", "' . $base_url . '/payments.php", ["amount" => 25, "currency" => "USD", "payment_method" => "card", "description" => "Course Fee"], $token)',
    ],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
?>
