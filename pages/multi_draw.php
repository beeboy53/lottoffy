<?php
// pages/multi_draw.php
$path_prefix = '../';
include $path_prefix . 'includes/header.php';



$msg = '';
$lottery = null; // Initialize $lottery to null to prevent Undefined Variable warning
$lottery_id = $_GET['lottery_id'] ?? null;

// Validate lottery ID and fetch details
if (!$lottery_id || !is_numeric($lottery_id)) {
    $msg = 'Invalid lottery selected.';
} else {
    $lottery_id = (int)$lottery_id;
    $stmt = $conn->prepare("SELECT * FROM lotteries WHERE id = ? AND status='active'");
    $stmt->bind_param("i", $lottery_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $lottery = $result->fetch_assoc();

    if (!$lottery) {
        $msg = 'Selected draw is not active or does not exist.';
    } else {
        // Handle adding multiple quick picks to cart
        if (isset($_POST['add_bulk_to_cart'])) {
            $num_lines = (int)($_POST['num_lines'] ?? 0);

            if ($num_lines > 0 && $num_lines <= 20) {
                // Generate and add multiple Quick Pick entries to the cart
                // Note: The actual number generation logic is omitted here, 
                // but each loop iteration would create a new 'numbers' string.
                
                $added_count = 0;
                for ($i = 0; $i < $num_lines; $i++) {
                    // *** Mocking the Quick Pick number generation for demonstration ***
                    // In a real app, a function would generate random, valid numbers here.
                    $mock_numbers = 'QP-' . rand(1000, 9999); 
                    
                    $_SESSION['cart'][] = [
                        'lottery_id' => $lottery['id'],
                        'name' => $lottery['name'],
                        'ticket_price' => $lottery['ticket_price'],
                        'numbers' => $mock_numbers, 
                        'type' => 'Quick Pick',
                        'draws' => 1, // Default to 1 draw, multi-draw feature would adjust this
                        'base_price' => $lottery['ticket_price']
                    ];
                    $added_count++;
                }

                if ($added_count > 0) {
                    // Update cart count in session for header.php to reflect immediately
                    $_SESSION['cart_count'] = count($_SESSION['cart']); 
                    $msg = "Successfully added **{$added_count} Quick Pick lines** for {$lottery['name']} to your cart! " . 
                           "<a href=\"{$path_prefix}cart.php\" class=\"font-bold underline ml-2\">Go to Cart</a>";
                    // Clear post data to prevent re-submission
                    unset($_POST['add_bulk_to_cart']);
                }
            } else {
                $msg = 'Please select a valid number of lines (1-20).';
            }
        }
    }
}
?>

<main class="container mx-auto px-4 py-10">
    <div class="max-w-xl mx-auto bg-white p-8 rounded-xl shadow-2xl">
        <h2 class="text-3xl font-extrabold text-blue-800 mb-6 border-b pb-3">
            Multi-Line Quick Pick
        </h2>

        <?php if ($msg): ?>
            <div class="bg-<?= strpos($msg, 'Successfully') !== false ? 'green-100 text-green-700' : 'red-100 text-red-700' ?> p-4 rounded-lg mb-6 text-sm font-medium border border-current">
                <?= $msg ?>
            </div>
        <?php endif; ?>

        <?php if ($lottery): ?>
            <div class="mb-6 p-4 bg-gray-50 rounded-lg border border-gray-200">
                <div class="flex items-center space-x-4">
                    <img src="<?= $path_prefix . htmlspecialchars($lottery['logo_url']) ?>" alt="<?= htmlspecialchars($lottery['name']) ?>" class="w-16 h-16 object-contain rounded-lg">
                    <div>
                        <p class="text-xl font-bold text-gray-800"><?= htmlspecialchars($lottery['name']) ?></p>
                        <p class="text-sm text-gray-600">Ticket Price: **$<?= number_format($lottery['ticket_price'], 2) ?>**</p>
                    </div>
                </div>
                <p class="text-xs text-gray-500 mt-2">
                    Playing for the draw on: **<?= date('l, F jS @ H:i T', strtotime($lottery['draw_date_utc'])) ?> (UTC)**
                </p>
            </div>

            <p class="text-gray-700 mb-6">
                Use this feature to quickly generate and purchase multiple **Quick Pick** lines for this draw.
                Each line will have a unique, randomly generated set of numbers.
            </p>

            <form method="POST" class="space-y-6">
                <input type="hidden" name="lottery_id" value="<?= $lottery_id ?>">
                
                <label for="num_lines" class="block">
                    <span class="text-lg font-semibold text-gray-700 block mb-2">How many Quick Pick lines would you like to buy?</span>
                    <select id="num_lines" name="num_lines" required 
                            class="w-full p-3 border border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 text-lg">
                        <option value="">-- Select Number of Lines --</option>
                        <option value="5">5 Lines (Total: $<?= number_format(5 * $lottery['ticket_price'], 2) ?>)</option>
                        <option value="10">10 Lines (Total: $<?= number_format(10 * $lottery['ticket_price'], 2) ?>)</option>
                        <option value="15">15 Lines (Total: $<?= number_format(15 * $lottery['ticket_price'], 2) ?>)</option>
                        <option value="20">20 Lines (Total: $<?= number_format(20 * $lottery['ticket_price'], 2) ?>)</option>
                    </select>
                </label>

                <div class="pt-4 border-t border-gray-100">
                    <button type="submit" name="add_bulk_to_cart" 
                            class="w-full bg-cyan-500 hover:bg-cyan-600 text-white font-bold py-3 px-4 rounded-xl shadow-lg transition duration-300 transform hover:scale-[1.01]">
                        Add Selected Lines to Cart
                        <i class="fa-solid fa-cart-arrow-down ml-2"></i>
                    </button>
                </div>
            </form>
        <?php else: ?>
            <div class="text-center py-6 bg-red-50 rounded-lg border border-red-200">
                <p class="text-red-600 font-semibold mb-3">Error: Could not load active lottery draw details.</p>
                <p class="text-sm text-gray-600">
                    This page requires a lottery ID in the URL (e.g., <code class="bg-gray-200 p-1 rounded">?lottery_id=1</code>). 
                    Please navigate to an active lottery draw to use this feature.
                </p>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include $path_prefix . 'includes/footer.php'; ?>
