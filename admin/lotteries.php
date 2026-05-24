<?php
include_once './includes/header.php'; 
$msg = '';

// --- ADDED DELETE LOGIC ---
if(isset($_GET['delete'])){
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM lotteries WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $msg = "Lottery draw deleted successfully!";
    } else {
        $msg = "Error deleting lottery draw: " . $stmt->error;
    }
    $stmt->close();
}
// --- END DELETE LOGIC ---

// Fetch all games for dropdown
$games_result = $conn->query("SELECT * FROM lottery_games ORDER BY name ASC");
$games = $games_result->fetch_all(MYSQLI_ASSOC);

// Handle Add Lottery
if(isset($_POST['add_lottery'])){
    $game_id = $_POST['game_id'];
    $draw_date = $_POST['draw_date'];
    $draw_time = $_POST['draw_time'];
    $jackpot = $_POST['jackpot'];
    $ticket_price = $_POST['ticket_price'];

    $stmt = $conn->prepare("SELECT * FROM lottery_games WHERE id = ?");
    $stmt->bind_param("i", $game_id);
    $stmt->execute();
    $game = $stmt->get_result()->fetch_assoc();

    if(!$game){
        $msg = "Error: Selected game not found!";
    } else {
        $logo_url = $game['image_path'];
        $draw_datetime = $draw_date.' '.$draw_time;

        $stmt = $conn->prepare("INSERT INTO lotteries (name, prize_pool, draw_date_utc, logo_url, ticket_price, status) VALUES (?, ?, ?, ?, ?, 'active')");
        $stmt->bind_param("ssssd", $game['name'], $jackpot, $draw_datetime, $logo_url, $ticket_price);
        
        if($stmt->execute()) {
            $msg = "Lottery draw added successfully!";
        } else {
            $msg = "Error: " . $stmt->error;
        }
    }
}

// Fetch all lotteries and separate them
$all_lotteries = $conn->query("SELECT * FROM lotteries ORDER BY draw_date_utc DESC");
$active_lotteries = [];
$ended_lotteries = [];

if ($all_lotteries) {
    while ($lot = $all_lotteries->fetch_assoc()) {
        if ($lot['status'] === 'active') {
            // Check if draw date has passed, if so, mark as ended
            if (new DateTime() > new DateTime($lot['draw_date_utc'])) {
                $conn->query("UPDATE lotteries SET status = 'ended' WHERE id = " . $lot['id']);
                $ended_lotteries[] = $lot;
            } else {
                $active_lotteries[] = $lot;
            }
        } else {
            $ended_lotteries[] = $lot;
        }
    }
}
?>

<?php if($msg): ?>
    <div class='mb-4 p-3 <?= str_starts_with($msg, 'Error') ? 'bg-red-200 text-red-800' : 'bg-green-200 text-green-800' ?> rounded'><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<!-- Add Lottery Form (from your old file) -->
<div class="bg-white p-6 rounded-lg shadow-md mb-6 max-w-2xl mx-auto">
    <h2 class="text-2xl font-bold mb-4">Add New Lottery Draw</h2>
    <form method="POST" class="space-y-4">
        <label class="block">
            <span class="text-gray-700">Select Game</span>
            <select name="game_id" id="game_select" required class="w-full p-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">-- Select Game --</option>
                <?php foreach($games as $game): ?>
                    <option value="<?= $game['id'] ?>" data-image="../<?= htmlspecialchars($game['image_path']) ?>"><?= htmlspecialchars($game['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        
        <!-- Live Preview -->
        <div id="game_preview" class="mb-2 hidden">
            <span class="text-gray-600">Selected Game:</span>
            <img src="" alt="Game Preview" class="w-32 h-20 object-cover rounded mt-1 border" id="preview_img">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <label class="block">
                <span class="text-gray-700">Draw Date</span>
                <input type="date" name="draw_date" required class="w-full mt-1 p-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </label>
            <label class="block">
                <span class="text-gray-700">Draw Time (UTC)</span>
                <input type="time" name="draw_time" required class="w-full mt-1 p-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </label>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <label class="block">
                <span class="text-gray-700">Ticket Price (USD)</span>
                <input type="number" step="0.01" name="ticket_price" value="1.00" required class="w-full mt-1 p-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </label>
            <label class="block">
                <span class="text-gray-700">Estimated Jackpot</span>
                <input type="text" name="jackpot" placeholder="e.g., $150,000,000" required class="w-full mt-1 p-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </label>
        </div>
        <button type="submit" name="add_lottery" class="bg-blue-600 text-white px-5 py-2 rounded-md font-semibold hover:bg-blue-700">Add Draw</button>
    </form>
</div>

<!-- Active Lotteries -->
<div class="bg-white p-6 rounded-lg shadow-md mb-6">
    <h2 class="text-2xl font-bold mb-4">Active Lotteries</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full table-auto">
            <thead class="border-b bg-gray-50">
                <tr>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Lottery</th>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Jackpot</th>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Ticket Price</th>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Draw Date (UTC)</th>
                    <th class="p-3 text-center text-sm font-semibold text-gray-600">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <?php foreach($active_lotteries as $lot): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="p-3 text-gray-800 font-semibold"><?= htmlspecialchars($lot['name']) ?></td>
                        <td class="p-3 text-gray-800"><?= htmlspecialchars($lot['prize_pool']) ?></td>
                        <td class="p-3 text-gray-800">$<?= number_format($lot['ticket_price'], 2) ?></td>
                        <td class="p-3 text-gray-800"><?= htmlspecialchars($lot['draw_date_utc']) ?></td>
                        <td class="p-3 text-center space-x-2">
                            <a href="lotteries_edit.php?id=<?= $lot['id'] ?>" class="bg-yellow-500 text-white px-3 py-1 rounded-md text-sm font-semibold hover:bg-yellow-600">Edit</a>
                            <a href="?delete=<?= $lot['id'] ?>" class="bg-red-500 text-white px-3 py-1 rounded-md text-sm font-semibold hover:bg-red-600" onclick="return confirm('Delete this draw?')">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if(count($active_lotteries) === 0): ?>
                    <tr><td colspan="5" class="p-3 text-center text-gray-500">No active lotteries.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Ended Lotteries -->
<div class="bg-white p-6 rounded-lg shadow-md">
    <h2 class="text-2xl font-bold mb-4">Ended Lotteries</h2>
    <div class="overflow-x-auto">
       <table class="min-w-full table-auto">
            <thead class="border-b bg-gray-50">
                <tr>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Lottery</th>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Jackpot</th>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Draw Date (UTC)</th>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Result</th>
                    <th class="p-3 text-center text-sm font-semibold text-gray-600">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <?php foreach($ended_lotteries as $lot): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="p-3 text-gray-800 font-semibold"><?= htmlspecialchars($lot['name']) ?></td>
                        <td class="p-3 text-gray-800"><?= htmlspecialchars($lot['prize_pool']) ?></td>
                        <td class="p-3 text-gray-800"><?= htmlspecialchars($lot['draw_date_utc']) ?></td>
                        <td class="p-3 text-gray-800 font-mono text-sm">
                            <?php
                                if ($lot['result']) {
                                    $res = json_decode($lot['result'], true);
                                    $main = $res['main_numbers'] ? implode(', ', $res['main_numbers']) : 'N/A';
                                    $bonus = $res['bonus_numbers'] ? implode(', ', $res['bonus_numbers']) : 'N/A';
                                    echo "<b>Main:</b> $main <br> <b>Bonus:</b> $bonus";
                                } else {
                                    echo "<i>Awaiting results...</i>";
                                }
                            ?>
                        </td>
                        <td class="p-3 text-center">
                            <a href="?delete=<?= $lot['id'] ?>" class="bg-red-500 text-white px-3 py-1 rounded-md text-sm font-semibold hover:bg-red-600" onclick="return confirm('Delete this draw?')">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                 <?php if(count($ended_lotteries) === 0): ?>
                    <tr><td colspan="5" class="p-3 text-center text-gray-500">No ended lotteries.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</main>

<script>
// Live preview for selected game
document.getElementById('game_select').addEventListener('change', function(){
    const preview = document.getElementById('game_preview');
    const img = document.getElementById('preview_img');
    const selected = this.options[this.selectedIndex];
    
    if(!selected.value) {
        preview.classList.add('hidden');
        img.src = '';
        return;
    }
    
    const img_url = selected.getAttribute('data-image');
    if(img_url){
        preview.classList.remove('hidden');
        // Assuming admin is one level deep, image path is relative to root
        img.src = img_url; 
    } else {
        preview.classList.add('hidden');
        img.src = '';
    }
});
</script>

<?php include_once './includes/footer.php'; ?>

