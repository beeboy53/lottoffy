<?php
// api/add_to_cart.php
session_start();
include_once __DIR__ . '/../config/db.php';

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

$lottery_id = $input['lottery_id'] ?? 0;
$lines = $input['lines'] ?? [];
$price_per_line = floatval($input['price_per_line'] ?? 0);

if (!$lottery_id || empty($lines)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
    exit;
}

// Fetch lottery info from DB
$stmt = $conn->prepare("SELECT * FROM lotteries WHERE id = ?");
$stmt->bind_param("i", $lottery_id);
$stmt->execute();
$result = $stmt->get_result();
$lottery = $result->fetch_assoc();

if (!$lottery) {
    echo json_encode(['status' => 'error', 'message' => 'Lottery not found']);
    exit;
}

// Initialize cart if not already
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// --- NEW LOGIC ---
// Define the reward point rate (1 point per line purchased)
$points_per_line = 1;
// --- END NEW LOGIC ---

// Add each line to cart with full details
foreach ($lines as $line) {
    $_SESSION['cart'][] = [
        'ticket_id' => uniqid('TKT_'),                    // unique ticket ID
        'lottery_id' => $lottery_id,
        'lottery_name' => $lottery['name'],               // from DB
        'logo_url' => $lottery['logo_url'],   // <-- FIX: Removed the extra './' prefix
        'draw_date' => $lottery['draw_date_utc'],        // from DB
        'numbers' => $line,                               // selected numbers
        'price' => $price_per_line,                       // price per line
        'base_price' => $price_per_line,                  // base price
        'draws' => 1,                                     // default draws
        'type' => 'Manual Pick',                          // default type
        'reward_points_earned' => $points_per_line        // Add reward points
    ];
}

// Return success JSON
echo json_encode([
    'status' => 'success',
    'message' => 'Lines added to cart',
    'cart_count' => count($_SESSION['cart'])
]);