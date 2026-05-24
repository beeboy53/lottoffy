<?php
include_once './includes/header.php'; 
$msg = '';

// Handle Add Game
if(isset($_POST['add_game'])){
    $name = $_POST['name'];
    
    // Handle image upload
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0){
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid('game_') . '.' . $ext;
        // Correct path relative to root
        $dest_db = 'assets/images/games/' . $filename; 
        $dest_upload = __DIR__ . '/../' . $dest_db; // Full server path for move_uploaded_file

        // Ensure directory exists
        if (!is_dir(__DIR__ . '/../assets/images/games/')) {
            mkdir(__DIR__ . '/../assets/images/games/', 0755, true);
        }

        if (move_uploaded_file($_FILES['image']['tmp_name'], $dest_upload)) {
            $stmt = $conn->prepare("INSERT INTO lottery_games (name, image_path) VALUES (?, ?)");
            $stmt->bind_param("ss", $name, $dest_db);
            if ($stmt->execute()) {
                $msg = "Game added successfully!";
            } else {
                $msg = "Error adding game: " . $stmt->error;
            }
        } else {
            $msg = "Failed to move uploaded file.";
        }
    } else {
        $msg = "Image upload failed or no image selected.";
    }
}

// Handle Delete Game
if(isset($_GET['delete'])){
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM lottery_games WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $msg = "Game deleted!";
    } else {
        $msg = "Error deleting game: " . $stmt->error;
    }
}

// Fetch all games
$games_result = $conn->query("SELECT * FROM lottery_games ORDER BY name ASC");
$games = $games_result->fetch_all(MYSQLI_ASSOC);
?>

<?php if($msg): ?>
    <div class='mb-4 p-3 <?= str_starts_with($msg, 'Error') ? 'bg-red-200 text-red-800' : 'bg-green-200 text-green-800' ?> rounded'><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<!-- Add Game Form -->
<div class="bg-white p-6 rounded-lg shadow-md mb-6 max-w-lg mx-auto">
    <h2 class="text-2xl font-bold mb-4">Add New Game</h2>
    <form method="POST" enctype="multipart/form-data" class="space-y-4">
        <label class="block">
            <span class="text-gray-700">Game Name</span>
            <input type="text" name="name" placeholder="e.g., Power Ball" required class="w-full mt-1 p-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
        </label>
        <label class="block">
            <span class="text-gray-700">Game Image</span>
            <input type="file" name="image" required class="w-full mt-1 p-2 border rounded-md file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
        </label>
        <button type="submit" name="add_game" class="bg-blue-600 text-white px-5 py-2 rounded-md font-semibold hover:bg-blue-700">Add Game</button>
    </form>
</div>

<!-- Existing Games Table -->
<div class="bg-white p-6 rounded-lg shadow-md">
    <h2 class="text-2xl font-bold mb-4">Existing Games</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full table-auto">
            <thead class="bg-gray-50">
                <tr class="border-b">
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Image</th>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Name</th>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Image Path</th>
                    <th class="p-3 text-center text-sm font-semibold text-gray-600">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <?php foreach($games as $game): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="p-3">
                            <img src="../<?= htmlspecialchars($game['image_path']) ?>" alt="<?= htmlspecialchars($game['name']) ?>" class="w-24 h-14 object-cover rounded">
                        </td>
                        <td class="p-3 text-gray-800 font-semibold"><?= htmlspecialchars($game['name']) ?></td>
                        <td class="p-3 text-gray-600 font-mono text-sm"><?= htmlspecialchars($game['image_path']) ?></td>
                        <td class="p-3 text-center space-x-2">
                            <a href="games_edit.php?id=<?= $game['id'] ?>" class="bg-yellow-500 text-white px-3 py-1 rounded-md text-sm font-semibold hover:bg-yellow-600">Edit</a>
                            <a href="?delete=<?= $game['id'] ?>" onclick="return confirm('Delete this game? This cannot be undone.')" class="bg-red-500 text-white px-3 py-1 rounded-md text-sm font-semibold hover:bg-red-600">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if(count($games) == 0): ?>
                    <tr>
                        <td colspan="4" class="p-3 text-center text-gray-500">No games found. Add one above.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once './includes/footer.php'; ?>
