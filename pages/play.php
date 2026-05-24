<?php
// pages/play.php
$path_prefix = '../';
include '../includes/header.php';

// Fetch all active lottery games
$gamesQuery = $conn->query("SELECT * FROM lottery_games WHERE status='active' ORDER BY name ASC");
?>

<main class="container mx-auto px-4 py-10">

  <!-- ===== Lottery Games Grid ===== -->
  <h2 class="text-2xl md:text-3xl font-bold text-gray-800 mb-6">Play Your Favorite Lotteries</h2>
  <p class="text-lg text-gray-600 mb-8">Select any game below to see all upcoming draws you can play.</p>
  
  <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-6 mb-10">
    <?php
    if ($gamesQuery && $gamesQuery->num_rows > 0):
      while ($game = $gamesQuery->fetch_assoc()): 
          $gimg = "../".htmlspecialchars($game['image_path']);
      ?>
        <!-- We link to a new page that lists lotteries for this *game* -->
        <a href="game_lotteries.php?game_id=<?= intval($game['id']) ?>" 
           class="block bg-white rounded-lg shadow-md hover:shadow-lg transition-shadow duration-300 group">
          <img src="<?= $gimg ?>" 
               alt="<?= htmlspecialchars($game['name']) ?>" 
               class="w-full h-32 object-contain rounded-t-lg transition-transform duration-300 group-hover:scale-105" />
          <div class="p-3 text-center text-gray-800 font-semibold"><?= htmlspecialchars($game['name']) ?></div>
        </a>
      <?php endwhile; ?>
    <?php else: ?>
        <p class="col-span-full text-center text-gray-500">No active games are available at this time. Please check back later.</p>
    <?php endif; ?>
  </div>

</main>

<?php include '../includes/footer.php'; ?>
