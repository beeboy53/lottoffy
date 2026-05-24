<?php
// pages/game_lotteries.php
$path_prefix = '../';
include '../includes/header.php';

// --- Helper function from index ---
function iso_datetime($dt) {
    if (!$dt) return '';
    $ts = strtotime($dt);
    if ($ts === false) return '';
    return gmdate('Y-m-d\TH:i:s\Z', $ts);
}

// Get Game ID from URL
$game_id = isset($_GET['game_id']) ? intval($_GET['game_id']) : 0;
$game = null;
$lotteries = [];

if ($game_id > 0) {
    // 1. Fetch the game details
    $stmt = $conn->prepare("SELECT * FROM lottery_games WHERE id = ?");
    $stmt->bind_param("i", $game_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $game = $result->fetch_assoc();
    $stmt->close();

    if ($game) {
        // 2. Fetch all active lotteries for this game by name
        $stmt = $conn->prepare("SELECT * FROM lotteries WHERE name = ? AND status = 'active' ORDER BY draw_date_utc ASC");
        $stmt->bind_param("s", $game['name']);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $lotteries[] = $row;
        }
        $stmt->close();
    }
}

?>
<style>
/* Copied from index for countdowns */
.countdown { font-weight:700; }
.badge-ended { background:#ef4444; color:white; padding:.25rem .5rem; border-radius:.375rem; font-size:.875rem; }
.badge-live { background:#10b981; color:white; padding:.25rem .5rem; border-radius:.375rem; font-size:.875rem; }
</style>

<main class="container mx-auto px-4 py-10">

  <?php if ($game): ?>
    <div class="flex items-center gap-4 mb-6">
        <img src="../<?= htmlspecialchars($game['image_path']) ?>" alt="<?= htmlspecialchars($game['name']) ?>" class="w-24 h-16 object-contain rounded bg-white shadow-sm p-1">
        <div>
            <h2 class="text-2xl md:text-3xl font-bold text-gray-800">Upcoming <?= htmlspecialchars($game['name']) ?> Draws</h2>
            <p class="text-lg text-gray-600">Select a draw below to play.</p>
        </div>
    </div>

    <!-- ===== Lotteries Grid ===== -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-10">
      <?php if (count($lotteries) > 0): ?>
        <?php foreach($lotteries as $lottery): 
            $draw_iso = iso_datetime($lottery['draw_date_utc']);
            // This link correctly goes to play_lottery.php with the LOTTERY ID
            $play_url = "play_lottery.php?id=" . intval($lottery['id']); 
            $img_path = "../".htmlspecialchars($lottery['logo_url']);
        ?>
          <div class="bg-white rounded-lg shadow-md p-4 flex flex-col items-center hover:shadow-lg transition-shadow duration-300">
            <img src="<?= $img_path ?>" 
                 alt="<?= htmlspecialchars($lottery['name']) ?>" 
                 class="w-full h-52 object-contain rounded mb-2">
            <h3 class="font-bold text-center text-lg"><?= htmlspecialchars($lottery['name']) ?></h3>
            <p class="text-gray-700">Jackpot: <?= htmlspecialchars($lottery['prize_pool']) ?></p>
            <p class="text-gray-600">Draw: <?= date('Y-m-d H:i', strtotime($lottery['draw_date_utc'])) ?> UTC</p>

            <div class="mt-3 w-full flex items-center justify-between">
              <div>
                <div class="text-sm text-gray-500">Closes in:</div>
                <div class="countdown text-lg text-gray-800" data-draw="<?= $draw_iso ?>" data-id="<?= intval($lottery['id']) ?>">--:--:--</div>
              </div>

              <div class="text-right">
                <?php if (strtotime($lottery['draw_date_utc']) <= time()): ?>
                  <div class="badge-ended">Draw closed</div>
                  <a href="results.php?lottery_id=<?= intval($lottery['id']) ?>" class="mt-2 inline-block px-3 py-1 bg-gray-200 rounded text-sm text-gray-700">View Result</a>
                <?php else: ?>
                  <div class="badge-live">Open</div>
                  <a href="<?= $play_url ?>" class="mt-2 inline-block px-4 py-2 bg-cyan-500 rounded hover:bg-cyan-600 text-white font-semibold transition play-now-btn" data-id="<?= intval($lottery['id']) ?>">
                     Play Now
                  </a>
                <?php endif; ?>
              </div>
            </div>

          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="col-span-full text-center text-gray-500 text-lg">There are no active draws for <?= htmlspecialchars($game['name']) ?> at this time. Please check back later.</p>
      <?php endif; ?>
    </div>

  <?php else: ?>
    <h2 class="text-2xl md:text-3xl font-bold text-gray-800 mb-4 text-center">Game Not Found</h2>
    <p class="text-lg text-gray-600 mb-8 text-center">We couldn't find the game you were looking for. Please try again.</p>
    <div class="text-center">
        <a href="play.php" class="inline-block px-6 py-2 bg-cyan-500 rounded hover:bg-cyan-600 text-white font-semibold transition">View All Games</a>
    </div>
  <?php endif; ?>

</main>

<script>
// ===== Countdown logic (copied from index.php) =====
function pad(n){ return String(n).padStart(2,'0'); }

async function lockLotteryOnServer(lotteryId){
  try {
    // Note the path prefix
    await fetch('../api/lock_lottery.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({ id: lotteryId })
    });
  } catch (e) {
    console.warn('Lock request failed for', lotteryId, e);
  }
}

function initCountdowns(){
  const els = document.querySelectorAll('.countdown');
  els.forEach(el => {
    const drawIso = el.getAttribute('data-draw');
    const lotteryId = el.getAttribute('data-id');
    if(!drawIso) { el.textContent = '--:--:--'; return; }
    let closed = false;

    function tick(){
      const now = new Date();
      const target = new Date(drawIso);
      const diff = Math.floor((target.getTime() - now.getTime())/1000); // seconds
      if (diff <= 0) {
        if (!closed) {
          el.textContent = 'Draw closed';
          el.classList.add('text-red-600');
          const btn = el.closest('.bg-white')?.querySelector('.play-now-btn');
          if(btn) {
            btn.classList.remove('bg-cyan-500');
            btn.classList.add('bg-gray-300','text-gray-700');
            btn.removeAttribute('href');
            btn.setAttribute('aria-disabled','true');
            btn.textContent = 'Closed';
          }
          if (lotteryId) lockLotteryOnServer(parseInt(lotteryId));
          closed = true;
        }
        return;
      }
      const days = Math.floor(diff / 86400);
      const hours = Math.floor((diff % 86400)/3600);
      const minutes = Math.floor((diff % 3600)/60);
      const seconds = diff % 60;
      el.textContent = `${days}d ${pad(hours)}:${pad(minutes)}:${pad(seconds)}`;
    }
    tick();
    setInterval(tick, 1000);
  });
}
initCountdowns();
</script>

<?php include '../includes/footer.php'; ?>
