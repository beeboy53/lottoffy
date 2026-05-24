<?php
// api/create_payment_intent.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');

// 1. --- LOAD COMPOSER & DB ---
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/db.php';

// 2. --- SECURITY CHECKS ---
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'User not authenticated.']);
    exit;
}
$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);
$amount = (float)($data['amount'] ?? 0);

if ($amount < 5) { // Enforce minimum amount
    echo json_encode(['error' => 'Minimum deposit amount is $5.00.']);
    exit;
}

// 3. --- FETCH STRIPE KEYS FROM DB ---
$stmt = $conn->prepare("SELECT * FROM payment_gateways WHERE name = 'stripe' AND is_active = 1");
$stmt->execute();
$gateway = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$gateway) {
    echo json_encode(['error' => 'Stripe payment gateway is not active.']);
    exit;
}

$secret_key = ($gateway['mode'] == 'test') ? $gateway['test_secret_key'] : $gateway['live_secret_key'];

if (empty($secret_key)) {
    echo json_encode(['error' => 'Stripe secret key is not configured.']);
    exit;
}

// 4. --- INITIALIZE STRIPE & CREATE INTENT ---
try {
    $stripe = new \Stripe\StripeClient($secret_key);
    
    // Amount must be in cents
    $amount_in_cents = (int)($amount * 100);

    $paymentIntent = $stripe->paymentIntents->create([
        'amount' => $amount_in_cents,
        'currency' => 'usd',
        'automatic_payment_methods' => ['enabled' => true],
        'metadata' => [
            'user_id' => $user_id, // Store user_id for tracking
            'username' => $_SESSION['username'] ?? 'unknown'
        ]
    ]);

    // 5. --- RETURN CLIENT SECRET TO JS ---
    echo json_encode([
        'client_secret' => $paymentIntent->client_secret
    ]);

} catch (\Stripe\Exception\ApiErrorException $e) {
    echo json_encode(['error' => $e->getMessage()]);
    exit;
} catch (Exception $e) {
    echo json_encode(['error' => 'An unexpected error occurred.']);
    exit;
}
?>