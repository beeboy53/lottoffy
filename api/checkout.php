<?php
// api/checkout.php
session_start();
header('Content-Type: application/json');
include_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'You must be logged in.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$cart = $_SESSION['cart'] ?? [];

if (empty($cart)) {
    echo json_encode(['status' => 'error', 'message' => 'Your cart is empty.']);
    exit;
}

// --- UPDATED LOGIC ---
// Calculate totals for price and reward points
$total_amount = 0;
$total_reward_points = 0;
if (is_array($cart)) {
    foreach ($cart as $item) {
        if (isset($item['price'])) {
            $total_amount += (float)$item['price'];
        }
        if (isset($item['reward_points_earned'])) {
            $total_reward_points += (int)$item['reward_points_earned'];
        }
    }
}
// --- END UPDATED LOGIC ---

// Get user balance
$stmt = $conn->prepare("SELECT balance FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    echo json_encode(['status' => 'error', 'message' => 'User not found.']);
    exit;
}

if ($user['balance'] < $total_amount) {
    echo json_encode(['status' => 'error', 'message' => 'Insufficient balance.']);
    exit;
}

// Begin transaction
$conn->begin_transaction();

try {
    // 1. Deduct balance
    $new_balance = $user['balance'] - $total_amount;
    $update_balance = $conn->prepare("UPDATE users SET balance = ? WHERE id = ?");
    $update_balance->bind_param("di", $new_balance, $user_id);
    $update_balance->execute();
    $update_balance->close();

    // 2. Add reward points (NEW STEP)
    if ($total_reward_points > 0) {
        $update_points = $conn->prepare("UPDATE users SET reward_points = reward_points + ? WHERE id = ?");
        $update_points->bind_param("ii", $total_reward_points, $user_id);
        $update_points->execute();
        $update_points->close();
    }

    // 3. Prepare statements for BOTH tables
    $purchase_stmt = $conn->prepare(
        "INSERT INTO purchases (user_id, ticket_id, lottery_name, numbers, draw_date, price) 
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    
    $user_play_stmt = $conn->prepare(
        "INSERT INTO user_plays (user_id, lottery_id, ticket_id, numbers, status) 
         VALUES (?, ?, ?, ?, 'pending')"
    );

    // 4. Loop through cart and insert into both tables
    foreach ($cart as $item) {
        $numbers_str = implode(',', $item['numbers'] ?? []);
        $numbers_json = json_encode($item['numbers'] ?? []);
        $draw_date = $item['draw_date'] ?? date('Y-m-d H:i:s');
        $lottery_id = (int)$item['lottery_id'];

        // Insert into purchases
        $purchase_stmt->bind_param(
            "issssd", 
            $user_id, 
            $item['ticket_id'], 
            $item['lottery_name'], 
            $numbers_str, 
            $draw_date, 
            $item['price']
        );
        $purchase_stmt->execute();

        // Insert into user_plays
        $user_play_stmt->bind_param(
            "iiss",
            $user_id,
            $lottery_id,
            $item['ticket_id'],
            $numbers_json
        );
        $user_play_stmt->execute();
    }

    // 5. Commit and clear cart
    $conn->commit();
    unset($_SESSION['cart']);

    // Update session balance
    $_SESSION['balance'] = $new_balance;

    echo json_encode([
        'status' => 'success', 
        'message' => 'Checkout successful! Your plays are now active.', 
        'new_balance' => $new_balance,
        'points_earned' => $total_reward_points // Send points back to UI
    ]);

} catch (Exception $e) {
    $conn->rollback();
    error_log("Checkout Error: " . $e->getMessage()); // Log error for debugging
    echo json_encode(['status' => 'error', 'message' => 'An error occurred during checkout. Please try again.']);
}

// Close statements
$stmt->close();
$purchase_stmt->close();
$user_play_stmt->close();
$conn->close();
?>
