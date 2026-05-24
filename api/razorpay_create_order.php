<?php
session_start();
include_once __DIR__ . '/../config/db.php'; // Your DB connection ($conn)
require_once __DIR__ . '/../vendor/autoload.php';

use Razorpay\Api\Api;

// 1. Check user login
if (empty($_SESSION['user_id'])) {
    echo json_encode(['error' => 'User not logged in.']);
    exit;
}
$user_id = $_SESSION['user_id'];

// 2. Get amount from POST
$data = json_decode(file_get_contents('php://input'), true);
$amount = isset($data['amount']) ? floatval($data['amount']) : 0;

if ($amount < 1) { // Razorpay smallest unit (e.g., 1 USD)
    echo json_encode(['error' => 'Invalid amount.']);
    exit;
}

// 3. Get Razorpay keys from DB
$result = $conn->query("SELECT mode, test_keys, live_keys FROM payment_gateways WHERE name = 'razorpay'");
if (!$result || $result->num_rows === 0) {
    echo json_encode(['error' => 'Razorpay gateway not found.']);
    exit;
}
$gateway = $result->fetch_assoc();
$keys = json_decode($gateway['mode'] === 'test' ? $gateway['test_keys'] : $gateway['live_keys'], true);

$key_id = $keys['key_id'] ?? null;
$key_secret = $keys['key_secret'] ?? null;

if (!$key_id || !$key_secret) {
    echo json_encode(['error' => 'Razorpay keys not configured.']);
    exit;
}

// 4. Create Razorpay Order
try {
    $api = new Api($key_id, $key_secret);

    $orderData = [
        'receipt'  => 'rcptid_' . $user_id . '_' . time(),
        'amount'   => (int)($amount * 100), // convert to smallest currency unit
        'currency' => 'USD', // Change to INR if needed
        'notes'    => [
            'user_id' => $user_id,
            'source'  => 'lottoffy_deposit'
        ]
    ];

    $razorpayOrder = $api->order->create($orderData);

    echo json_encode([
        'success'  => true,
        'order_id' => $razorpayOrder['id'],
        'key_id'   => $key_id,
        'amount'   => $razorpayOrder['amount'],
        'currency' => $razorpayOrder['currency']
    ]);

} catch (Exception $e) {
    echo json_encode(['error' => 'Razorpay API Error: ' . $e->getMessage()]);
    exit;
}
