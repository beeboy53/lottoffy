<?php
// cart.php
// Set the path prefix for includes
$path_prefix = '';
if (file_exists('includes/header.php')) {
    $path_prefix = '';
} else if (file_exists('../includes/header.php')) {
    $path_prefix = '../';
}

session_start();
include $path_prefix . 'includes/header.php';
// db connection is now handled in header.php

// Redirect to login if user is not logged in
if (empty($_SESSION['user_id'])) {
    echo '<script>window.location.href = "' . $path_prefix . 'pages/login.php";</script>';
    exit;
}

$user_id = $_SESSION['user_id'];
$cart = $_SESSION['cart'] ?? [];

// Get user balance (already in session from header.php)
$user_balance = $_SESSION['balance'] ?? 0.00;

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
?>

<!-- Main content for cart -->
<div class="max-w-4xl mx-auto">
<?php if (empty($cart)): ?>
    <div class="text-center mt-20 bg-white p-10 rounded-lg shadow-md">
        <i class="fa-solid fa-cart-arrow-down text-6xl text-gray-300 mb-4"></i>
        <h2 class="text-2xl font-semibold text-gray-700">Your cart is currently empty.</h2>
        <p class="text-gray-500 mt-2">Looks like you haven't added any tickets yet.</p>
        <a href="<?php echo $path_prefix; ?>index.php" class="inline-block mt-6 bg-blue-600 text-white px-6 py-3 rounded-md font-semibold hover:bg-blue-700 transition-colors">
            Browse Lotteries
        </a>
    </div>
<?php else: ?>
    <div class="bg-white shadow-lg rounded-lg p-4 sm:p-6 overflow-x-auto">
        <h1 class="text-3xl font-bold text-gray-800 mb-6">Your Cart</h1>
        <table class="min-w-full table-auto">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-200">
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Lottery</th>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Numbers</th>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Draw Date</th>
                    <th class="p-3 text-right text-sm font-semibold text-gray-600">Points</th>
                    <th class="p-3 text-right text-sm font-semibold text-gray-600">Price</th>
                    <th class="p-3 text-center text-sm font-semibold text-gray-600">Action</th>
                </tr>
            </thead>
            <tbody id="cartBody">
                <?php foreach ($cart as $index => $item): ?>
                <tr class="border-b border-gray-200 hover:bg-gray-50 transition">
                    <td class="p-3 align-middle">
                        <div class="flex items-center gap-3">
                            <!-- === FIX: Added echo and corrected alt tag/classes === -->
                            <img src="<?php echo htmlspecialchars($item['logo_url'] ?? 'assets/images/default_lottery.png'); ?>" 
                                 alt="<?= htmlspecialchars($item['lottery_name'] ?? 'Unknown') ?>"
                                 class="w-16 h-10 object-contain rounded border border-gray-200">
                            <!-- === END FIX === -->
                            <div>
                                <p class="font-semibold text-gray-800"><?= htmlspecialchars($item['lottery_name'] ?? 'Unknown Lottery') ?></p>
                                <small class="text-gray-500 block truncate" style="max-width: 100px;">ID: <?= htmlspecialchars($item['ticket_id'] ?? 'N/A') ?></small>
                            </div>
                        </div>
                    </td>
                    <td class="p-3 text-gray-700 font-mono align-middle"><?= implode(', ', $item['numbers'] ?? []) ?></td>
                    <td class="p-3 text-gray-700 align-middle"><?= isset($item['draw_date']) ? date('M d, Y H:i', strtotime($item['draw_date'])) : 'N/A' ?></td>
                    <td class="p-3 text-right text-blue-600 font-semibold align-middle"><?= htmlspecialchars($item['reward_points_earned'] ?? 0) ?></td>
                    <td class="p-3 text-right font-semibold text-gray-800 align-middle">$<?= number_format($item['price'] ?? 0, 2) ?></td>
                    <td class="p-3 text-center align-middle">
                        <button 
                            onclick="removeTicket('<?= $item['ticket_id'] ?? '' ?>')" 
                            class="text-red-500 hover:text-red-700 font-semibold text-sm">
                            <i class="fa-solid fa-trash-can"></i> Remove
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mt-6 gap-4">
        <button 
            onclick="clearCart()" 
            class="bg-gray-200 hover:bg-gray-300 text-gray-800 px-5 py-2 rounded-md font-semibold transition-colors">
            <i class="fa-solid fa-times"></i> Clear Cart
        </button>

        <div class="bg-white p-4 rounded-lg shadow-md w-full md:w-auto">
            <div class="text-right">
                <p class="text-gray-600">Your Balance: <span class="font-semibold text-green-600">$<?= number_format((float)$user_balance, 2) ?></span></p>
                <p class="text-gray-600">Points to Earn: <span class="font-semibold text-blue-600"><?= $total_reward_points ?></span></p>
                <p class="text-2xl font-bold text-gray-800 my-2">Total: <span id="cartTotal">$<?= number_format($total_amount, 2) ?></span></p>
                
                <?php if ((float)$user_balance < $total_amount): ?>
                    <div class="text-red-600 font-semibold mb-2">
                        <i class="fa-solid fa-warning"></i> Insufficient Balance
                    </div>
                    <a href="<?php echo $path_prefix; ?>pages/my_account.php?page=deposit" class="w-full text-center bg-blue-600 text-white px-6 py-3 rounded-md font-bold hover:bg-blue-700 transition-colors">
                        Deposit Funds
                    </a>
                <?php else: ?>
                    <button id="checkoutBtn"
                        onclick="checkout()" 
                        class="w-full bg-green-600 text-white px-8 py-3 rounded-md font-bold text-lg hover:bg-green-700 transition-colors">
                        <i class="fa-solid fa-lock"></i> Proceed to Checkout
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>
</div>

<script>
// We need to know the path prefix for API calls
const API_PATH_PREFIX = '<?php echo $path_prefix; ?>';

// Remove single ticket
function removeTicket(ticketId) {
    // This script should be at `api/remove_ticket.php`
    fetch(`${API_PATH_PREFIX}api/remove_ticket.php`, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ ticket_id: ticketId })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') location.reload();
        else alert(data.message || 'Failed to remove ticket.');
    })
    .catch(err => { console.error(err); alert('Network error.'); });
}

// Clear entire cart
function clearCart() {
    if (!confirm('Are you sure you want to clear your cart?')) return;
    // This script should be at `api/clear_cart.php`
    fetch(`${API_PATH_PREFIX}api/clear_cart.php`, { method: 'POST' })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') location.reload();
        else alert(data.message || 'Failed to clear cart.');
    })
    .catch(err => { console.error(err); alert('Network error.'); });
}

// Checkout function
function checkout() {
    if (!confirm('Are you sure you want to checkout and purchase these tickets?')) return;

    const checkoutBtn = document.querySelector('#checkoutBtn');
    checkoutBtn.disabled = true;
    checkoutBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing...';

    // This script is at `api/checkout.php`
    fetch(`${API_PATH_PREFIX}api/checkout.php`, { method: 'POST', headers: { 'Content-Type': 'application/json' } })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            let successMsg = data.message;
            successMsg += "\nNew Balance: $" + parseFloat(data.new_balance).toFixed(2);
            if(data.points_earned > 0) {
                successMsg += "\nPoints Earned: " + data.points_earned;
            }
            alert(successMsg);
            window.location.href = `${API_PATH_PREFIX}index.php`; // Go to homepage on success
        } else {
            alert(data.message || 'Checkout failed.');
            checkoutBtn.disabled = false;
            checkoutBtn.innerHTML = '<i class="fa-solid fa-lock"></i> Proceed to Checkout';
        }
    })
    .catch(err => {
        console.error('Network error:', err);
        alert('Network error during checkout.');
        checkoutBtn.disabled = false;
        checkoutBtn.innerHTML = '<i class="fa-solid fa-lock"></i> Proceed to Checkout';
    });
}
</script>

<?php include $path_prefix . 'includes/footer.php'; ?>