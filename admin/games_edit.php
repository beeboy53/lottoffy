<?php
include_once './includes/header.php'; 
$msg = '';

// Get game ID
if(!isset($_GET['id'])) {
    header("Location: games.php");
    exit;
}
$id = (int)$_GET['id'];

// Fetch game info
$stmt = $conn->prepare("SELECT * FROM lottery_games WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$game = $result->fetch_assoc();
$stmt->close(); // Close the select statement

if(!$game) {
    header("Location: games.php");
    exit;
}

// Handle Update
if(isset($_POST['update_game'])){
    $name = $_POST['name'];
    $image_path = $game['image_path']; // Keep old image by default

    // Handle image upload
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0){
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid('game_') . '.' . $ext;
        $dest_db = 'assets/images/games/' . $filename; 
        $dest_upload = __DIR__ . '/../' . $dest_db;

        // Ensure directory exists
        if (!is_dir(__DIR__ . '/../assets/images/games/')) {
            mkdir(__DIR__ . '/../assets/images/games/', 0755, true);
        }
        
        if(move_uploaded_file($_FILES['image']['tmp_name'], $dest_upload)) {
             // Delete old image
            if(file_exists(__DIR__ . '/../' . $game['image_path'])) {
                unlink(__DIR__ . '/../' . $game['image_path']);
            }
            $image_path = $dest_db; // Set new image path
        } else {
            $msg = "Failed to move uploaded file. Game not updated.";
        }
    }

    // Update database
    if (empty($msg)) { // Only update if no upload error
        $stmt_update = $conn->prepare("UPDATE lottery_games SET name=?, image_path=? WHERE id=?");
        $stmt_update->bind_param("ssi", $name, $image_path, $id);
        
        if ($stmt_update->execute()) {
            $msg = "Game updated successfully!";
            
            // --- FIX ---
            // Re-fetch game info to display updated data
            $stmt_refresh = $conn->prepare("SELECT * FROM lottery_games WHERE id = ?");
            $stmt_refresh->bind_param("i", $id);
            $stmt_refresh->execute();
            $game = $stmt_refresh->get_result()->fetch_assoc();
            $stmt_refresh->close();
            // --- END FIX ---

        } else {
            $msg = "Error updating game: " . $stmt_update->error;
        }
        $stmt_update->close(); // Close the update statement
    }
}
?>

<?php if($msg): ?>
    <div class='mb-4 p-3 <?= str_starts_with($msg, 'Error') ? 'bg-red-200 text-red-800' : 'bg-green-200 text-green-800' ?> rounded'><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="bg-white p-6 rounded-lg shadow-md max-w-lg mx-auto">
    <h2 class="text-2xl font-bold mb-4">Edit Game: <?= htmlspecialchars($game['name']) ?></h2>
    <form method="POST" enctype="multipart/form-data" class="space-y-4">
        <label class="block">
            <span class="text-gray-700">Game Name</span>
            <input type="text" name="name" value="<?= htmlspecialchars($game['name']) ?>" required class="w-full mt-1 p-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
        </label>
        <label class="block">
            <span class="text-gray-700">Current Image</span>
            <img src="../<?= htmlspecialchars($game['image_path']) ?>" alt="<?= htmlspecialchars($game['name']) ?>" class="w-32 h-20 object-cover rounded mb-2 border">
            <input type="file" name="image" class="w-full mt-1 p-2 border rounded-md file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
            <small class="text-gray-500">Upload a new image to replace the current one.</small>
        </label>
        <button type="submit" name="update_game" class="bg-blue-600 text-white px-5 py-2 rounded-md font-semibold hover:bg-blue-700">Update Game</button>
        <a href="games.php" class="text-gray-600 hover:text-blue-600 ml-4">Cancel</a>
    </form>
</div>

<?php include_once './includes/footer.php'; ?>
