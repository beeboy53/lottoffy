<?php
include_once './includes/header.php'; 
$msg = '';

// Get lottery ID
if(!isset($_GET['id'])) {
    header("Location: lotteries.php");
    exit;
}
$id = (int)$_GET['id'];

// Fetch lottery draw
$stmt = $conn->prepare("SELECT * FROM lotteries WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$lot = $stmt->get_result()->fetch_assoc();
if(!$lot) {
    header("Location: lotteries.php");
    exit;
}

// Fetch all games for dropdown
$games_result = $conn->query("SELECT * FROM lottery_games ORDER BY name ASC");
$games = $games_result->fetch_all(MYSQLI_ASSOC);

// Handle update
if(isset($_POST['update_lottery'])){
    $game_id = $_POST['game_id'];
    $draw_date = $_POST['draw_date'];
    $draw_time = $_POST['draw_time'];
    $jackpot = $_POST['jackpot'];
    $ticket_price = $_POST['ticket_price'] ?? 1.00;

    // Get selected game
    $stmt = $conn->prepare("SELECT * FROM lottery_games WHERE id=?");
    $stmt->bind_param("i", $game_id);
    $stmt->execute();
    $game = $stmt->get_result()->fetch_assoc();

    if(!$game){
        $msg = "Selected game not found!";
    } else {
        $draw_datetime = $draw_date.' '.$draw_time;
        
        // Use game name and image path
        $logo_url = $game['image_path'];
        $name = $game['name'];

        // Update lottery
        $stmt = $conn->prepare("UPDATE lotteries SET name=?, prize_pool=?, draw_date_utc=?, logo_url=?, ticket_price=? WHERE id=?");
        $stmt->bind_param("ssssdi", $name, $jackpot, $draw_datetime, $logo_url, $ticket_price, $id);

        if($stmt->execute()) {
            $msg = "Lottery draw updated successfully!";
            // Refresh
            $stmt = $conn->prepare("SELECT * FROM lotteries WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $lot = $stmt->get_result()->fetch_assoc();
        } else {
             $msg = "Error updating: " . $stmt->error;
        }
    }
}
?>

<?php if($msg): ?>
    <div class='mb-4 p-3 <?= str_starts_with($msg, 'Error') ? 'bg-red-200 text-red-800' : 'bg-green-200 text-green-800' ?> rounded'><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="bg-white p-6 rounded-lg shadow-md max-w-xl mx-auto">
    <h2 class="text-2xl font-bold mb-4">Edit Lottery Draw: <?= htmlspecialchars($lot['name']) ?></h2>
    <form method="POST" enctype="multipart/form-data" class="space-y-4">
        <label class="block">
            <span class="text-gray-700">Select Game</span>
            <select name="game_id" id="game_select" required class="w-full p-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">-- Select Game --</option>
                <?php foreach($games as $game): ?>
                    <option value="<?= $game['id'] ?>" data-image="../<?= htmlspecialchars($game['image_path']) ?>" <?= $game['name']==$lot['name'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($game['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        
        <!-- Live Preview -->
        <div id="game_preview" class="mb-2">
            <span class="text-gray-600">Selected Game:</span>
            <img src="../<?= htmlspecialchars($lot['logo_url']) ?>" alt="Game Preview" class="w-32 h-20 object-cover rounded mt-1 border" id="preview_img">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <label class="block">
                <span class="text-gray-700">Draw Date</span>
                <input type="date" name="draw_date" value="<?= date('Y-m-d', strtotime($lot['draw_date_utc'])) ?>" required class="w-full mt-1 p-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </label>
            <label class="block">
                <span class="text-gray-700">Draw Time (UTC)</span>
                <input type="time" name="draw_time" value="<?= date('H:i', strtotime($lot['draw_date_utc'])) ?>" required class="w-full mt-1 p-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </label>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <label class="block">
                <span class="text-gray-700">Ticket Price (USD)</span>
                <input type="number" step="0.01" name="ticket_price" value="<?= htmlspecialchars($lot['ticket_price'] ?? 1.00) ?>" required class="w-full mt-1 p-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </label>
            <label class="block">
                <span class="text-gray-700">Estimated Jackpot</span>
                <input type="text" name="jackpot" value="<?= htmlspecialchars($lot['prize_pool']) ?>" required class="w-full mt-1 p-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </label>
        </div>
        <button type="submit" name="update_lottery" class="bg-blue-600 text-white px-5 py-2 rounded-md font-semibold hover:bg-blue-700">Update Lottery Draw</button>
        <a href="lotteries.php" class="text-gray-600 hover:text-blue-600 ml-4">Cancel</a>
    </form>
</div>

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
        img.src = img_url; 
    } else {
        preview.classList.add('hidden');
        img.src = '';
    }
});
</script>

<?php include_once './includes/footer.php'; ?>
