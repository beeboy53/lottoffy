<?php
session_start();
include 'includes/header.php';
include_once __DIR__ . '/config/db.php';

// Redirect to login if user is not logged in (using JS)
if (empty($_SESSION['user_id'])) {
    echo '<script>window.location.href = "/pages/login.php";</script>';
    exit;
}


$user_id = $_SESSION['user_id'];

// Fetch user info
$stmtUser = $conn->prepare("SELECT first_name, last_name, balance FROM users WHERE id = ?");
$stmtUser->bind_param("i", $user_id);
$stmtUser->execute();
$user = $stmtUser->get_result()->fetch_assoc();

// Fetch purchases
$stmt = $conn->prepare("SELECT * FROM purchases WHERE user_id = ? ORDER BY purchased_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$purchases = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Wallet & Transactions - Lottoffy</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col">

<!-- Header -->
<header class="bg-blue-600 text-white p-4 shadow-md flex justify-between items-center">
    <h1 class="text-xl font-bold">💰 My Wallet</h1>
    <a href="index.php" class="text-sm bg-white text-blue-600 px-3 py-1 rounded hover:bg-blue-50">← Back to Home</a>
</header>

<main class="flex-1 container mx-auto p-6 flex flex-col md:flex-row gap-6">

    <!-- Sidebar: Account Info -->
    <aside class="w-full md:w-64 bg-white shadow rounded-lg p-4 hidden md:block">
        <h2 class="text-lg font-semibold text-gray-700 mb-4">Account</h2>
        <p class="text-gray-600 mb-2"><strong>Name:</strong> <?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></p>
        <p class="text-gray-600 mb-2"><strong>Balance:</strong> $<?= number_format($user['balance'], 2) ?></p>
        <div class="mt-4 space-y-2">
            <a href="deposit.php" class="block px-3 py-2 bg-green-600 text-white rounded hover:bg-green-700">Deposit Funds</a>
            <a href="#" class="block px-3 py-2 bg-red-600 text-white rounded hover:bg-red-700">Withdraw Funds</a>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col bg-white shadow-lg rounded-lg p-6">
        <h2 class="text-2xl font-semibold text-gray-800 mb-4">Transactions</h2>

        <!-- Filters -->
        <div class="flex flex-col md:flex-row justify-between mb-6 gap-4">
            <input type="date" id="filterFrom" class="border px-3 py-2 rounded" placeholder="From">
            <input type="date" id="filterTo" class="border px-3 py-2 rounded" placeholder="To">
            <button onclick="filterTransactions()" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Filter</button>
        </div>

        <!-- Transactions Table -->
        <?php if (empty($purchases)): ?>
            <div class="text-center mt-20">
                <p class="text-lg text-gray-700">No transactions found.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full table-auto border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b">
                            <th class="p-3 text-left text-gray-600">Lottery</th>
                            <th class="p-3 text-left text-gray-600">Numbers</th>
                            <th class="p-3 text-left text-gray-600">Draw Date</th>
                            <th class="p-3 text-right text-gray-600">Price</th>
                            <th class="p-3 text-left text-gray-600">Purchased At</th>
                        </tr>
                    </thead>
                    <tbody id="transactionsTable">
                        <?php foreach ($purchases as $purchase): ?>
                        <tr class="border-b hover:bg-gray-50 transition">
                            <td class="p-3 font-semibold"><?= htmlspecialchars($purchase['lottery_name']) ?></td>
                            <td class="p-3 text-gray-700"><?= htmlspecialchars($purchase['numbers']) ?></td>
                            <td class="p-3 text-gray-700"><?= date('M d, Y H:i', strtotime($purchase['draw_date'])) ?></td>
                            <td class="p-3 text-right font-semibold">$<?= number_format($purchase['price'], 2) ?></td>
                            <td class="p-3 text-gray-500"><?= date('M d, Y H:i', strtotime($purchase['purchased_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</main>

<script>
// Filter transactions by date
function filterTransactions() {
    const from = document.getElementById('filterFrom').value;
    const to = document.getElementById('filterTo').value;

    const rows = document.querySelectorAll('#transactionsTable tr');

    rows.forEach(row => {
        const purchasedAt = row.cells[4].innerText;
        const purchasedDate = new Date(purchasedAt);

        const fromDate = from ? new Date(from) : null;
        const toDate = to ? new Date(to) : null;

        let show = true;

        if (fromDate && purchasedDate < fromDate) show = false;
        if (toDate && purchasedDate > toDate) show = false;

        row.style.display = show ? '' : 'none';
    });
}
</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>
