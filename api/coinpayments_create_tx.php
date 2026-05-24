<?php
session_start();
include_once __DIR__ . '/../config/db.php'; // Your DB connection ($conn)
require_once __DIR__ . '/../vendor/autoload.php';

use CoinPayments\CoinpaymentsAPI;

// 1. Check user login
if (empty($_SESSION['user_id'])) {
    echo json_encode(['error' => 'User not logged in.']);
    exit;
}
$user_id = $_SESSION['user_id'];
$user_email = $_SESSION['email'] ?? 'user@example.com'; // Get email from session

// 2. Get amount from POST
$data = json_decode(file_get_contents('php://input'), true);
$amount = (float)($data['amount'] ?? 0);

if ($amount < 1) {
    echo json_encode(['error' => 'Invalid amount.']);
    exit;
}

// 3. Get CoinPayments keys from DB
$result = $conn->query("SELECT mode, test_keys, live_keys FROM payment_gateways WHERE name = 'coinpayments'");
if (!$result || $result->num_rows === 0) {
    echo json_encode(['error' => 'CoinPayments gateway not found.']);
    exit;
}
$gateway = $result->fetch_assoc();
$keys = json_decode($gateway['mode'] === 'test' ? $gateway['test_keys'] : $gateway['live_keys'], true);

$public_key = $keys['public_key'] ?? null;
$private_key = $keys['private_key'] ?? null;
$ipn_secret = $keys['ipn_secret'] ?? null;

if (!$public_key || !$private_key || !$ipn_secret) {
    echo json_encode(['error' => 'CoinPayments keys not configured.']);
    exit;
}

// 4. Create CoinPayments Transaction
try {
    $api = new CoinpaymentsAPI($private_key, $public_key);

    // Ensure $path_prefix is defined, or set empty if not used
    $path_prefix = $path_prefix ?? '/';

    $ipn_url = (isset($_SERVER['HTTPS']) ? "https" : "http") . "://{$_SERVER['HTTP_HOST']}" . $path_prefix . "api/coinpayments_ipn.php";

    $req = [
        'amount' => $amount,
        'currency1' => 'USD', // Base currency
        'currency2' => $gateway['mode'] === 'live' ? 'BTC' : 'LTCT', // Live or test coin
        'buyer_email' => $user_email,
        'item_name' => 'Lottoffy Wallet Deposit',
        'custom' => $user_id,
        'ipn_url' => $ipn_url,
        'success_url' => (isset($_SERVER['HTTPS']) ? "https" : "http") . "://{$_SERVER['HTTP_HOST']}" . $path_prefix . "pages/my_account.php?page=dashboard&payment=pending",
        'cancel_url' => (isset($_SERVER['HTTPS']) ? "https" : "http") . "://{$_SERVER['HTTP_HOST']}" . $path_prefix . "pages/my_account.php?page=deposit&payment=cancelled",
    ];

    $response = $api->CreateTransaction($req);

    if (isset($response['result']['checkout_url']) && !empty($response['result']['checkout_url'])) {
        // Store txn_id for IPN verification
        $_SESSION['coinpayments_txn_id'] = $response['result']['txn_id'];

        echo json_encode([
            'success' => true,
            'checkout_url' => $response['result']['checkout_url']
        ]);
    } else {
        echo json_encode(['error' => $response['error'] ?? 'Failed to create transaction.']);
    }

} catch (Exception $e) {
    echo json_encode(['error' => 'CoinPayments API Error: ' . $e->getMessage()]);
    exit;
}
