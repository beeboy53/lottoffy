<?php
include_once './includes/header.php'; // session_start + $conn

// --- Basic stats ---
$users_count = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
$games_count = $conn->query("SELECT COUNT(*) FROM lottery_games")->fetch_row()[0];
$active_lotteries_count = $conn->query("SELECT COUNT(*) FROM lotteries WHERE status='active'")->fetch_row()[0];
$pending_plays_count = $conn->query("SELECT COUNT(*) FROM user_plays WHERE status='pending'")->fetch_row()[0];

// --- Purchases / Tickets ---
$purchases_stats = $conn->query("
    SELECT 
        COUNT(*) AS total_tickets,
        SUM(price) AS total_spent
    FROM purchases
")->fetch_assoc();

$total_tickets = $purchases_stats['total_tickets'] ?? 0;
$total_spent = $purchases_stats['total_spent'] ?? 0;

// --- Transactions ---
$transactions_stats = $conn->query("
    SELECT
        SUM(CASE WHEN type='deposit' AND status='completed' THEN amount ELSE 0 END) AS total_deposit,
        SUM(CASE WHEN type='withdrawal' AND status='completed' THEN amount ELSE 0 END) AS total_withdrawal
    FROM transactions
")->fetch_assoc();

$total_deposit = $transactions_stats['total_deposit'] ?? 0;
$total_withdrawal = $transactions_stats['total_withdrawal'] ?? 0;

// --- User plays summary (won, lost, pending) ---
$user_plays_stats = $conn->query("
    SELECT
        SUM(CASE WHEN status='won' THEN 1 ELSE 0 END) AS total_won,
        SUM(CASE WHEN status='lost' THEN 1 ELSE 0 END) AS total_lost,
        SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) AS total_pending,
        SUM(prize_amount) AS total_prize
    FROM user_plays
")->fetch_assoc();

$total_won = $user_plays_stats['total_won'] ?? 0;
$total_lost = $user_plays_stats['total_lost'] ?? 0;
$total_pending = $user_plays_stats['total_pending'] ?? 0;
$total_prize = $user_plays_stats['total_prize'] ?? 0;
?>

<h2 class="text-2xl font-bold mb-6">Admin Dashboard</h2>

<!-- Basic Stats -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
    <div class="bg-white p-6 rounded-lg shadow-md flex items-center gap-4">
        <i class="fa-solid fa-users text-3xl text-blue-500"></i>
        <div>
            <div class="text-gray-600">Total Users</div>
            <div class="text-3xl font-bold"><?= $users_count ?></div>
        </div>
    </div>

    <div class="bg-white p-6 rounded-lg shadow-md flex items-center gap-4">
        <i class="fa-solid fa-gamepad text-3xl text-green-500"></i>
        <div>
            <div class="text-gray-600">Total Games</div>
            <div class="text-3xl font-bold"><?= $games_count ?></div>
        </div>
    </div>

    <div class="bg-white p-6 rounded-lg shadow-md flex items-center gap-4">
        <i class="fa-solid fa-ticket text-3xl text-yellow-500"></i>
        <div>
            <div class="text-gray-600">Active Lotteries</div>
            <div class="text-3xl font-bold"><?= $active_lotteries_count ?></div>
        </div>
    </div>

    <div class="bg-white p-6 rounded-lg shadow-md flex items-center gap-4">
        <i class="fa-solid fa-hourglass-half text-3xl text-red-500"></i>
        <div>
            <div class="text-gray-600">Pending Plays</div>
            <div class="text-3xl font-bold"><?= $pending_plays_count ?></div>
        </div>
    </div>
</div>

<!-- Purchases / Tickets Summary -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white p-6 rounded-lg shadow-md text-center">
        <div class="text-gray-600">Total Tickets Purchased</div>
        <div class="text-3xl font-bold text-yellow-500"><?= $total_tickets ?></div>
    </div>

    <div class="bg-white p-6 rounded-lg shadow-md text-center">
        <div class="text-gray-600">Total Amount Spent</div>
        <div class="text-3xl font-bold text-green-600">$<?= number_format($total_spent, 2) ?></div>
    </div>
</div>

<!-- Transactions Summary -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white p-6 rounded-lg shadow-md text-center">
        <div class="text-gray-600">Total Deposits</div>
        <div class="text-3xl font-bold text-blue-500">$<?= number_format($total_deposit, 2) ?></div>
    </div>

    <div class="bg-white p-6 rounded-lg shadow-md text-center">
        <div class="text-gray-600">Total Withdrawals</div>
        <div class="text-3xl font-bold text-red-500">$<?= number_format($total_withdrawal, 2) ?></div>
    </div>
</div>

<!-- User Plays Summary -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
    <div class="bg-white p-6 rounded-lg shadow-md text-center">
        <div class="text-gray-600">Won Tickets</div>
        <div class="text-3xl font-bold text-green-600"><?= $total_won ?></div>
    </div>

    <div class="bg-white p-6 rounded-lg shadow-md text-center">
        <div class="text-gray-600">Lost Tickets</div>
        <div class="text-3xl font-bold text-red-500"><?= $total_lost ?></div>
    </div>

    <div class="bg-white p-6 rounded-lg shadow-md text-center">
        <div class="text-gray-600">Pending Tickets</div>
        <div class="text-3xl font-bold text-yellow-500"><?= $total_pending ?></div>
    </div>

    <div class="bg-white p-6 rounded-lg shadow-md text-center">
        <div class="text-gray-600">Total Prize Paid</div>
        <div class="text-3xl font-bold text-green-700">$<?= number_format($total_prize, 2) ?></div>
    </div>
</div>

<?php include_once './includes/footer.php'; ?>
