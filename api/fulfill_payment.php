<?php
session_start();
include_once __DIR__ . '/../config/db.php'; // Your DB connection ($conn)
require_once __DIR__ . '/../vendor/autoload.php';

use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;

// 1. Check user login
if (empty($_SESSION['user_id'])) {
    echo json_encode(['error' => 'User not logged in.']);
    exit;
}
$user_id = $_SESSION['user_id'];

$data = json_decode(file_get_contents('php://input'), true);
$gateway = $data['gateway'] ?? '';

// ==============================
// --- HANDLE STRIPE PAYMENT ---
// ==============================
if ($gateway === 'stripe') {
    // ... (Your existing Stripe logic for payment_intent_id) ...
    // ... (This code is from your old file and should be here) ...
    
    // Example placeholder:
    // $payment_intent_id = $data['payment_intent_id'];
    // $amount = (float)$data['amount'];
    // ... verify intent ...
    // ... if success, update balance and insert transaction ...
    // echo json_encode(['success' => true]);
}

// ===============================
// --- HANDLE RAZORPAY PAYMENT ---
// ===============================
else if ($gateway === 'razorpay') {
    $payment_id = $data['razorpay_payment_id'] ?? null;
    $order_id = $data['razorpay_order_id'] ?? null;
    $signature = $data['razorpay_signature'] ?? null;
    $amount = (float)($data['amount'] ?? 0); // Amount in smallest unit (paisa)

    if (!$payment_id || !$order_id || !$signature || $amount <= 0) {
        echo json_encode(['error' => 'Missing Razorpay payment details.']);
        exit;
    }

    // Get Razorpay keys from DB
    $result = $conn->query("SELECT mode, test_keys, live_keys FROM payment_gateways WHERE name = 'razorpay'");
    $gateway_row = $result->fetch_assoc();
    $keys = json_decode($gateway_row['mode'] == 'test' ? $gateway_row['test_keys'] : $gateway_row['live_keys'], true);
    $key_secret = $keys['key_secret'] ?? null;

    if (!$key_secret) {
        echo json_encode(['error' => 'Razorpay secret key not configured.']);
        exit;
    }

    // Verify signature
    try {
        $api = new Api($keys['key_id'], $key_secret);
        $api->utility->verifyPaymentSignature([
            'razorpay_order_id' => $order_id,
            'razorpay_payment_id' => $payment_id,
            'razorpay_signature' => $signature
        ]);
    } catch (SignatureVerificationError $e) {
        echo json_encode(['error' => 'Invalid payment signature.']);
        exit;
    }

    // --- Signature is VERIFIED. Fulfill Order ---
    $amount_in_usd = $amount / 100; // Convert from paisa to USD
    
    $conn->begin_transaction();
    try {
        // 1. Update user balance
        $update_stmt = $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
        $update_stmt->bind_param("di", $amount_in_usd, $user_id);
        $update_stmt->execute();
        
        // 2. Log transaction
        $type = 'deposit';
        $currency = 'USD'; // Or your order currency
        $method = 'Razorpay';
        $details = json_encode(['order_id' => $order_id]);
        
        $insert_stmt = $conn->prepare(
            "INSERT INTO transactions (user_id, type, amount, currency, status, method, reference_id, details) 
             VALUES (?, ?, ?, ?, 'completed', ?, ?, ?)"
        );
        $insert_stmt->bind_param("isdssss", $user_id, $type, $amount_in_usd, $currency, $method, $payment_id, $details);
        $insert_stmt->execute();
        
        $conn->commit();
        echo json_encode(['success' => true]);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }

} 

// ===================================
// --- HANDLE COINPAYMENTS PENDING ---
// ===================================
else if ($gateway === 'coinpayments_pending') {
    // The user is redirected here immediately after opening the checkout URL.
    // The *actual* fulfillment happens in coinpayments_ipn.php.
    // We just log a 'pending' transaction so the user sees it.
    
    $txn_id = $_SESSION['coinpayments_txn_id'] ?? null;
    $amount = (float)($data['amount'] ?? 0);
    
    if (!$txn_id || $amount <= 0) {
        echo json_encode(['error' => 'No transaction ID found.']);
        exit;
    }
    
    // Log a 'pending' transaction
    $type = 'deposit';
    $currency = 'USD';
    $method = 'CoinPayments';
    $details = json_encode(['txn_id' => $txn_id]);
    
    $insert_stmt = $conn->prepare(
        "INSERT INTO transactions (user_id, type, amount, currency, status, method, reference_id, details) 
         VALUES (?, ?, ?, ?, 'pending', ?, ?, ?)"
    );
    $insert_stmt->bind_param("isdssss", $user_id, $type, $amount, $currency, $method, $txn_id, $details);
    $insert_stmt->execute();
    
    unset($_SESSION['coinpayments_txn_id']); // Clear session
    echo json_encode(['success' => true, 'status' => 'pending']);
}

else {
    echo json_encode(['error' => 'Invalid payment gateway.']);
}
?>