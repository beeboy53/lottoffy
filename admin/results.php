<?php
include_once './includes/header.php'; // Use new header

$msg = "";
$msg_type = "success";

// Fetch all lotteries for the dropdown, now including 'result'
$lotteries_result = $conn->query("SELECT id, name, draw_date_utc, status, result FROM lotteries ORDER BY draw_date_utc DESC");
$lotteries = $lotteries_result->fetch_all(MYSQLI_ASSOC);

// Handle result submission
if (isset($_POST['submit_result'])) {
    $lottery_id = (int)$_POST['lottery_id'];
    $winning_numbers_str = $_POST['winning_numbers']; // e.g., "5,12,23,34,45"
    $bonus_numbers_str = $_POST['bonus_numbers'] ?? '';
    
    // 1. Fetch Lottery Details
    $stmt = $conn->prepare("SELECT * FROM lotteries WHERE id = ?");
    $stmt->bind_param("i", $lottery_id);
    $stmt->execute();
    $lottery = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$lottery) {
        $msg = "Lottery not found!";
        $msg_type = "error";
    } else {
        // Check draw time
        $now = new DateTime();
        $draw_time = new DateTime($lottery['draw_date_utc']);

        // Only block if draw is in the future
        if ($now < $draw_time && $lottery['status'] == 'active') {
            $msg = "Cannot submit results yet. Draw ends at " . $draw_time->format('Y-m-d H:i') . ' UTC';
            $msg_type = "error";
        } else {
            // 3. Process numbers and save to `lotteries` table
            $main_numbers_arr = array_map('trim', explode(',', $winning_numbers_str));
            sort($main_numbers_arr, SORT_NUMERIC);
            $main_numbers_json = json_encode($main_numbers_arr);
            
            $bonus_numbers_arr = [];
            if (!empty($bonus_numbers_str)) {
                $bonus_numbers_arr = array_map('trim', explode(',', $bonus_numbers_str));
                sort($bonus_numbers_arr, SORT_NUMERIC);
            }

            $result_json = json_encode([
                'main_numbers' => $main_numbers_arr,
                'bonus_numbers' => $bonus_numbers_arr
            ]);

            $stmt = $conn->prepare("UPDATE lotteries SET result = ?, status = 'ended' WHERE id = ?");
            $stmt->bind_param("si", $result_json, $lottery_id);
            $stmt->execute();
            $stmt->close();

            // 4. Fetch all PENDING user plays for this lottery
            $stmt = $conn->prepare("SELECT * FROM user_plays WHERE lottery_id = ? AND status = 'pending'");
            $stmt->bind_param("i", $lottery_id);
            $stmt->execute();
            $plays = $stmt->get_result();

            $winners_found = 0;
            $losers_found = 0;

            while ($play = $plays->fetch_assoc()) {
                $user_numbers_arr = json_decode($play['numbers'], true);
                sort($user_numbers_arr, SORT_NUMERIC); 

                // --- FIX: Normalize both arrays to integers for safe comparison ---
                // Admin numbers are strings from explode(), user numbers are ints from json_decode()
                $user_numbers_int = array_map('intval', $user_numbers_arr);
                $main_numbers_int = array_map('intval', $main_numbers_arr);
                // --- End Fix ---

                // 5. Check for a WIN (Exact match on main numbers)
                if ($user_numbers_int === $main_numbers_int) { // Compare the integer arrays
                    // WINNER!
                    $winners_found++;
                    
                    // Clean prize_pool string to get float
                    $jackpot_amount = (float)preg_replace("/[^0-9.]/", "", $lottery['prize_pool']);
                    
                    // Update user_plays record
                    $stmt_win = $conn->prepare("UPDATE user_plays SET status = 'won', matched = 1, prize_amount = ?, matched_numbers = ? WHERE id = ?");
                    $stmt_win->bind_param("dsi", $jackpot_amount, $main_numbers_json, $play['id']);
                    $stmt_win->execute();
                    $stmt_win->close();

                    // Update user's balance
                    $stmt_balance = $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                    $stmt_balance->bind_param("di", $jackpot_amount, $play['user_id']);
                    $stmt_balance->execute();
                    $stmt_balance->close();

                } else {
                    // LOSER
                    $losers_found++;
                    
                    // Update user_plays record
                    $stmt_lose = $conn->prepare("UPDATE user_plays SET status = 'lost', matched = 0 WHERE id = ?");
                    $stmt_lose->bind_param("i", $play['id']);
                    $stmt_lose->execute();
                    $stmt_lose->close();
                }
            }
            $stmt->close();
            
            $msg = "Results submitted! Processed $winners_found winners and $losers_found losers.";
            $msg_type = "success";
            
            // Refresh lottery list
            $lotteries_result = $conn->query("SELECT id, name, draw_date_utc, status, result FROM lotteries ORDER BY draw_date_utc DESC");
            $lotteries = $lotteries_result->fetch_all(MYSQLI_ASSOC);
        }
    }
}
?>
<!-- The page content starts here, after the header -->

<?php if ($msg): ?>
    <div class="mb-4 p-3 <?= $msg_type == 'error' ? 'bg-red-200 text-red-800' : 'bg-green-200 text-green-800' ?> rounded-lg shadow-md"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="bg-white p-6 rounded-lg shadow-md max-w-xl mx-auto">
    <h2 class="text-2xl font-bold mb-4">Submit Lottery Results</h2>
    <form method="POST" class="space-y-4">
        <label class="block">
            <span class="text-gray-700">Select Lottery Draw</span>
            <select name="lottery_id" id="lottery-select" required class="w-full mt-1 p-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">-- Select a Draw --</option>
                <?php foreach($lotteries as $lot): ?>
                    <option value="<?= $lot['id'] ?>" 
                            data-draw-time="<?= $lot['draw_date_utc'] ?>" 
                            data-status="<?= $lot['status'] ?>"
                            data-result-submitted="<?= !empty($lot['result']) ? '1' : '0' ?>"> <!-- BUG FIX: Check if result exists -->
                        <?= htmlspecialchars($lot['name']) ?> (Draw: <?= date('M d, Y H:i', strtotime($lot['draw_date_utc'])) ?>) - [<?= ucfirst($lot['status']) ?>]
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        
        <p id="countdown" class="text-lg font-semibold"></p>

        <label class="block">
            <span class="text-gray-700">Winning Numbers (comma-separated)</span>
            <input type="text" name="winning_numbers" placeholder="e.g., 5,12,23,34,45" required class="w-full mt-1 p-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" disabled>
        </label>
        
        <label class="block">
            <span class="text-gray-700">Bonus Numbers (optional, comma-separated)</span>
            <input type="text" name="bonus_numbers" placeholder="e.g., 2,8" class="w-full mt-1 p-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" disabled>
        </label>

        <button type="submit" name="submit_result" id="submit-btn" class="w-full bg-blue-600 text-white px-5 py-3 rounded-md font-semibold hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed" disabled>
            Submit Results & Process Plays
        </button>
    </form>
</div>

<script>
const selectEl = document.getElementById('lottery-select');
const countdownEl = document.getElementById('countdown');
const submitBtn = document.getElementById('submit-btn');
const inputs = document.querySelectorAll('input[name="winning_numbers"], input[name="bonus_numbers"]');
let countdownInterval = null;

function startCountdown(drawTimeUTC, el) {
    if (countdownInterval) clearInterval(countdownInterval);

    function updateCountdown() {
        const now = new Date().getTime();
        // Create date object from UTC string
        const drawTimestamp = new Date(drawTimeUTC.replace(/-/g, '/') + ' UTC').getTime();
        const distance = drawTimestamp - now;

        if (distance <= 0) {
            clearInterval(countdownInterval);
            el.innerHTML = `<span class="text-red-600">Draw has ended. You can submit results.</span>`;
            submitBtn.disabled = false;
            inputs.forEach(input => input.disabled = false);
            return;
        }

        const days = Math.floor(distance / (1000 * 60 * 60 * 24));
        const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((distance % (1000 * 60)) / 1000);

        el.innerHTML = `<span class="text-green-600">Draw active. Time left: ${days}d ${hours}h ${minutes}m ${seconds}s</span>`;
    }

    updateCountdown();
    countdownInterval = setInterval(updateCountdown, 1000);
}

function updateForm() {
    const selected = selectEl.options[selectEl.selectedIndex];
    if (!selected.value) {
        if (countdownInterval) clearInterval(countdownInterval);
        countdownEl.innerHTML = "";
        submitBtn.disabled = true;
        inputs.forEach(input => input.disabled = true);
        return;
    }

    const status = selected.dataset.status;
    const drawTime = selected.dataset.drawTime;
    const resultSubmitted = selected.dataset.resultSubmitted === '1'; // BUG FIX: Check if result is submitted

    if (status === 'ended' && resultSubmitted) { // FIX: Check both
        if (countdownInterval) clearInterval(countdownInterval);
        countdownEl.innerHTML = `<span class="text-gray-500">This draw's results have already been submitted.</span>`;
        submitBtn.disabled = true;
        inputs.forEach(input => input.disabled = true);
    } else if (status === 'ended' && !resultSubmitted) { // FIX: Ended but no results
        if (countdownInterval) clearInterval(countdownInterval);
        countdownEl.innerHTML = `<span class="text-red-600">Draw has ended. You can submit results.</span>`;
        submitBtn.disabled = false;
        inputs.forEach(input => input.disabled = false);
    } else {
        // Status is 'active', start countdown
        startCountdown(drawTime, countdownEl);
        submitBtn.disabled = true; // Disabled until countdown finishes
        inputs.forEach(input => input.disabled = true); // Disabled until countdown finishes
    }
}

selectEl.addEventListener('change', updateForm);
// Run on page load
updateForm();
</script>

<?php include_once './includes/footer.php'; // Use new footer ?>

