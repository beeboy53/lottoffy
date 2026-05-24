<?php
// includes/home-results.php
require_once __DIR__ . '/../config/db.php';

// Fetch latest 5 results
$stmt = $conn->prepare("SELECT id, lottery_name, logo_url, banner_url, draw_no, draw_date, main_numbers, bonus_numbers, jackpot_amount 
                        FROM lottery_results 
                        ORDER BY draw_date DESC 
                        LIMIT 5");
$stmt->execute();
$results = $stmt->get_result();
?>

<style>
/* === LATEST RESULTS STYLE (same as results.php) === */
#home-results-mobile { display: none; }
@media screen and (max-width: 767px) {
  #home-results-desktop { display: none !important; }
  #home-results-mobile { display: block !important; }
}
.result-ball {
  display:inline-flex;align-items:center;justify-content:center;
  width:40px;height:40px;border-radius:9999px;
  background:#fff;border:2px solid #ddd;font-weight:700;margin-right:6px;
}
.result-ball.bonus {
  background:#06b6d4;color:#fff;border-color:transparent;
}
</style>

<section class="py-12 bg-gray-50 rounded-lg mt-10">
  <div class="max-w-6xl mx-auto px-4">
    <h2 class="text-3xl font-bold text-center text-gray-800 mb-8">🎯 Latest Lottery Results</h2>

    <!-- DESKTOP SLIDER -->
    <div id="home-results-desktop" class="relative overflow-hidden rounded-lg shadow-2xl bg-white">
      <div id="home-slider-wrapper" class="relative w-full h-[420px] overflow-hidden">
        <?php if ($results->num_rows > 0): ?>
          <?php while ($row = $results->fetch_assoc()):
            $main = json_decode($row['main_numbers'], true) ?? [];
            $bonus = json_decode($row['bonus_numbers'], true) ?? [];
          ?>
          <div class="home-slide absolute inset-0 opacity-0 transition-opacity duration-700 ease-in-out">
            <div class="flex flex-col md:flex-row items-center h-full gap-6 p-6">
              <div class="flex-shrink-0 w-full md:w-1/2 h-60 rounded-lg overflow-hidden">
                <img src="<?php echo htmlspecialchars($row['banner_url'] ?: $row['logo_url']); ?>" 
                     alt="<?php echo htmlspecialchars($row['lottery_name']); ?>" 
                     class="w-full h-full object-cover">
              </div>

              <div class="w-full md:w-1/2">
                <h3 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($row['lottery_name']); ?></h3>
                <p class="text-sm text-gray-500 mb-2">
                  Draw #<?php echo htmlspecialchars($row['draw_no']); ?> — 
                  <?php echo date("M d, Y", strtotime($row['draw_date'])); ?>
                </p>

                <div class="mt-4">
                  <p class="text-sm text-gray-700 mb-2">Winning Numbers:</p>
                  <div class="flex flex-wrap">
                    <?php foreach ($main as $num): ?>
                      <span class="result-ball"><?php echo htmlspecialchars($num); ?></span>
                    <?php endforeach; ?>
                    <?php foreach ($bonus as $num): ?>
                      <span class="result-ball bonus"><?php echo htmlspecialchars($num); ?></span>
                    <?php endforeach; ?>
                  </div>
                </div>

                <p class="mt-4 text-gray-700">
                  Jackpot: <span class="font-bold text-green-600"><?php echo htmlspecialchars($row['jackpot_amount']); ?></span>
                </p>
              </div>
            </div>
          </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="text-center py-12 text-gray-500">No results available.</div>
        <?php endif; ?>
      </div>

      <button id="home-prev" class="absolute top-1/2 left-4 -translate-y-1/2 bg-black/50 text-white rounded-full h-10 w-10 flex items-center justify-center text-lg hover:bg-black/75 z-20">
        <i class="fa-solid fa-chevron-left"></i>
      </button>
      <button id="home-next" class="absolute top-1/2 right-4 -translate-y-1/2 bg-black/50 text-white rounded-full h-10 w-10 flex items-center justify-center text-lg hover:bg-black/75 z-20">
        <i class="fa-solid fa-chevron-right"></i>
      </button>
    </div>

    <!-- MOBILE DROPDOWN -->
    <div id="home-results-mobile">
      <select id="mobile-selector" class="w-full p-3 border border-gray-300 rounded-md text-lg shadow-sm mb-4">
        <?php
        mysqli_data_seek($results, 0);
        if ($results->num_rows > 0):
          while ($row = $results->fetch_assoc()): ?>
            <option value="<?php echo $row['id']; ?>">
              <?php echo htmlspecialchars($row['lottery_name']); ?> — 
              <?php echo date("M d, Y", strtotime($row['draw_date'])); ?>
            </option>
          <?php endwhile;
        else: ?>
          <option>No results available</option>
        <?php endif; ?>
      </select>

      <div id="mobile-display" class="bg-white rounded-lg p-4 shadow-md text-center">
        <p class="text-gray-500">Select a result to view details</p>
      </div>
    </div>

    <div class="text-center mt-8">
      <a href="pages/results.php" class="inline-block bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition">
        View All Results
      </a>
    </div>
  </div>
</section>

<script>
// === Simple Auto Slider for Desktop ===
const slides = document.querySelectorAll('.home-slide');
let current = 0;
if (slides.length) {
  slides[0].style.opacity = 1;
  function showSlide(i) {
    slides.forEach((s, idx) => s.style.opacity = idx === i ? 1 : 0);
  }
  document.getElementById('home-next').onclick = () => { current = (current+1)%slides.length; showSlide(current); };
  document.getElementById('home-prev').onclick = () => { current = (current-1+slides.length)%slides.length; showSlide(current); };
  setInterval(() => { current = (current+1)%slides.length; showSlide(current); }, 5000);
}
</script>
