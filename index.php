<?php
// index.php
$path_prefix = '';
include 'includes/header.php';

// --- DB queries (using existing $conn mysqli connection) ---
// Fetch all active lotteries for slider and grid (status = 'active')
$lotteriesQuery = $conn->query("SELECT * FROM lotteries WHERE status='active' ORDER BY draw_date_utc ASC");

// Fetch all lottery games for grid (status = 'active')
$gamesQuery = $conn->query("SELECT * FROM lottery_games WHERE status='active' ORDER BY id ASC");

function iso_datetime($dt) {
    // Input expected DB format like "2025-10-31 22:00:00" (UTC)
    if (!$dt) return '';
    $ts = strtotime($dt);
    if ($ts === false) return '';
    // produce an ISO 8601 string in UTC (so JS Date parsing is predictable)
    return gmdate('Y-m-d\TH:i:s\Z', $ts);
}
?>
<style>
body { font-family: 'Montserrat', system-ui, -apple-system, "Segoe UI", Roboto, Arial; background: #f3f4f6; }
/* --- MODIFIED HEIGHT --- */
.slide-img { object-fit: cover; width: 100%; height: 300px; display: block; border-radius: 6px; }
.dot { width:10px;height:10px;border-radius:9999px;background:#cfcfcf;display:inline-block;margin:0 6px;cursor:pointer; }
.dot.active { background:#06b6d4; transform: scale(1.12); box-shadow:0 0 8px rgba(6,182,212,0.35); }
.floating-panel { box-shadow: 0 10px 30px rgba(2,6,23,0.15); border-radius: 6px; }
.countdown { font-weight:700; }
.badge-ended { background:#ef4444; color:white; padding:.25rem .5rem; border-radius:.375rem; font-size:.875rem; }
.badge-live { background:#10b981; color:white; padding:.25rem .5rem; border-radius:.375rem; font-size:.875rem; }
</style>
</head>
<body>

<main class="container mx-auto px-4 py-10">

  <!-- ===== Dual Slider ===== -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start mb-10">
    <!-- LEFT: Banner slider -->
    <div class="lg:col-span-2">
      <div class="relative floating-panel bg-white p-4">
        <!-- --- MODIFIED HEIGHT --- -->
        <div id="leftViewport" class="overflow-hidden rounded" style="height:300px;">
          <div id="leftTrack" class="flex transition-transform duration-500 ease-[cubic-bezier(.22,.9,.37,1)]"></div>
        </div>
        <div class="mt-3 flex items-center justify-center" id="leftDots"></div>
        <button id="leftPrev" class="absolute left-3 top-1/2 -translate-y-1/2 bg-white p-2 rounded-full shadow-md z-10">&#10094;</button>
        <button id="leftNext" class="absolute right-3 top-1/2 -translate-y-1/2 bg-white p-2 rounded-full shadow-md z-10">&#10095;</button>
      </div>
    </div>

    <!-- RIGHT: Syndicate slider -->
    <div>
      <div class="floating-panel bg-white p-4 rounded">
        <!-- --- MODIFIED HEIGHT --- -->
        <div id="rightViewport" class="overflow-hidden rounded" style="height:300px;">
          <div id="rightTrack" class="relative h-full"></div>
        </div>
        <div class="mt-3 flex items-center justify-center" id="rightDots"></div>
        <div class="mt-2 flex justify-center gap-3">
          <button id="bothPrev" class="px-3 py-1 bg-gray-100 rounded shadow">Prev</button>
          <button id="bothNext" class="px-3 py-1 bg-cyan-500 text-white rounded shadow">Next</button>
        </div>
      </div>
    </div>
  </div>

  <!-- ===== Lotteries Grid ===== -->
  <h2 class="text-2xl md:text-3xl font-bold text-gray-800 mb-4">Upcoming Lotteries</h2>
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-10">
    <?php while($lottery = $lotteriesQuery->fetch_assoc()): 
        $draw_iso = iso_datetime($lottery['draw_date_utc']);
        $play_url = "pages/play_lottery.php?id=" . intval($lottery['id']);
        // index.php line 72 (Corrected)
  $img_path = htmlspecialchars($lottery['logo_url']);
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
              <a href="pages/results.php?lottery_id=<?= intval($lottery['id']) ?>" class="mt-2 inline-block px-3 py-1 bg-gray-200 rounded text-sm text-gray-700">View Result</a>
            <?php else: ?>
              <div class="badge-live">Open</div>
              <a href="<?= $play_url ?>" class="mt-2 inline-block px-4 py-2 bg-cyan-500 rounded hover:bg-cyan-600 text-white font-semibold transition play-now-btn" data-id="<?= intval($lottery['id']) ?>">
                 Play Now
              </a>
            <?php endif; ?>
          </div>
        </div>

      </div>
    <?php endwhile; ?>
  </div>

  <!-- ===== Lottery Games Grid ===== -->
  <h2 class="text-2xl md:text-3xl font-bold text-gray-800 mb-4">Choose From The World's Biggest Lotteries</h2>
  <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-6 mb-10">
    <?php
    $gamesQuery->data_seek(0);
    while ($game = $gamesQuery->fetch_assoc()): 
        // index.php line 100 (Corrected)
$gimg = htmlspecialchars($game['image_path']);
    ?>
      <!-- --- MODIFIED LINK --- -->
      <a href="pages/game_lotteries.php?game_id=<?= intval($game['id']) ?>" 
         class="block bg-white rounded-lg shadow-md hover:shadow-lg transition-shadow duration-300">
        <img src="<?= $gimg ?>" 
             alt="<?= htmlspecialchars($game['name']) ?>" 
             class="w-full h-32 object-contain rounded-t-lg" />
        <div class="p-3 text-center text-gray-800 font-semibold"><?= htmlspecialchars($game['name']) ?></div>
      </a>
    <?php endwhile; ?>
  </div>

  <!-- ===== Promotional Section ===== -->
  <section class="py-12 bg-white rounded-lg shadow-md mt-10">
    <div class="max-w-6xl mx-auto px-4">
      <h2 class="text-3xl md:text-4xl font-bold text-gray-800 mb-6 text-center">Buy Lottery Tickets Online</h2>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
        <div>
          <img src="assets/images/lottery.webp" alt="Buy Lottery Online" class="w-full h-64 md:h-full object-cover rounded-lg shadow-lg">
        </div>
        <div class="space-y-4 text-gray-700 leading-relaxed">
          <p>Want to give it a try and win huge? Never has it been easier, more secure, and more convenient to purchase lottery tickets online than with <strong>Lottoffy</strong>.</p>
          <p>Our service provides you with the opportunity to play the world's largest lotteries without ever having to leave your home.</p>
          <p>Whether you're new to lottery play or have years of experience, our platform makes your experience simple, quick, and secure.</p>
        </div>
      </div>
    </div>
  </section>

</main>

<script>
// ===== Slider data built from PHP =====
const sliderData = <?php
  $sliderQuery = $conn->query("SELECT * FROM lotteries WHERE status='active' ORDER BY draw_date_utc ASC");
  $arr = [];
  while($r = $sliderQuery->fetch_assoc()){
    $arr[] = [
      'id' => intval($r['id']),
      'banner' => $r['logo_url'], // This is the image path
      'title' => $r['name'],
      'subtitle' => $r['prize_pool'],
      'drawDate' => '<?= ?>' // placeholder - we'll not use PHP date inside JS object here
    ];
  }
  echo json_encode($arr);
?>;

// Slider building (left & right)
const leftTrack = document.getElementById('leftTrack');
const rightTrack = document.getElementById('rightTrack');
const leftDots = document.getElementById('leftDots');
const rightDots = document.getElementById('rightDots');

// Use server DOM lottery cards as source for slider visuals if sliderData empty
if (sliderData && sliderData.length) {
  sliderData.forEach((s, idx) => {
    const leftSlide = document.createElement('div');
    leftSlide.className = 'min-w-full flex-shrink-0 relative';
    leftSlide.innerHTML = `
      <img src="${s.banner}" class="slide-img rounded" /> <!-- Removed h-96, uses .slide-img style -->
      <div class="absolute left-6 bottom-6 bg-black/50 text-white rounded px-4 py-2">
        <div class="text-lg font-bold">${s.title}</div>
        <div class="text-sm opacity-90">${s.subtitle}</div>
      </div>`;
    leftTrack.appendChild(leftSlide);

    const rightSlide = document.createElement('div');
    // --- MODIFIED RIGHT SLIDE ---
    rightSlide.className = 'absolute inset-0 transition-opacity duration-500 ease-in-out opacity-0';
    rightSlide.innerHTML = `
      <div class="h-full rounded bg-black text-white p-4 flex flex-col justify-between relative overflow-hidden">
        <!-- Background Image -->
        <img src="${s.banner}" class="absolute inset-0 w-full h-full object-cover opacity-30 z-0">
        
        <!-- Content -->
        <div class="relative z-10">
          <div class="text-xs uppercase opacity-80">Lottery</div>
          <div class="text-2xl font-bold mt-2">${s.title}</div>
          <div class="mt-3 text-xs text-gray-200">Jackpot: <strong>${s.subtitle}</strong></div>
        </div>
        <div class="mt-4 bg-black/30 p-3 rounded relative z-10 text-center">
          <button class="bg-cyan-400 hover:bg-cyan-500 px-3 py-2 rounded text-white font-semibold" onclick="location.href='pages/play_lottery.php?id=${s.id}'">Play Now</button>
        </div>
      </div>`;
    rightTrack.appendChild(rightSlide);

    const dot = document.createElement('span'); dot.className = 'dot' + (idx===0? ' active' : ''); dot.dataset.index = idx; leftDots.appendChild(dot);
    const rdot = dot.cloneNode(true); rightDots.appendChild(rdot);
  });
}

const rightSlides = Array.from(rightTrack.children);
let current = 0;
const total = Math.max(1, leftTrack.children.length);
let autoTimer = null;

function updateSlides(index) {
  if (index < 0) index = total - 1;
  if (index >= total) index = 0;
  current = index;
  leftTrack.style.transform = `translateX(-${index * 100}%)`;
  rightSlides.forEach((rs, i) => rs.style.opacity = i === index ? '1' : '0');
  Array.from(leftDots.children).forEach((d,i) => d.classList.toggle('active', i===index));
  Array.from(rightDots.children).forEach((d,i) => d.classList.toggle('active', i===index));
}
function startAuto(){ clearInterval(autoTimer); autoTimer = setInterval(()=> updateSlides(current+1), 4000); }
document.getElementById('leftPrev').onclick = ()=> { updateSlides(current-1); };
document.getElementById('leftNext').onclick = ()=> { updateSlides(current+1); };
document.getElementById('bothPrev').onclick = ()=> { updateSlides(current-1); };
document.getElementById('bothNext').onclick = ()=> { updateSlides(current+1); };
Array.from(leftDots.children).forEach(d => d.addEventListener('click', ()=> updateSlides(Number(d.dataset.index))));
updateSlides(0);
startAuto();

// ===== Countdown logic =====
// For each .countdown element, read data-draw (ISO UTC), update every second.
// When reaches zero, mark the card and attempt an API call to lock lottery.

function pad(n){ return String(n).padStart(2,'0'); }

async function lockLotteryOnServer(lotteryId){
  // POST to api/lock_lottery.php to set status='ended' for that lottery id
  try {
    await fetch('api/lock_lottery.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({ id: lotteryId })
    });
    // no need to process response here; page will show changed UI after reload or manual update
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
      // parse ISO string in UTC
      const target = new Date(drawIso);
      const diff = Math.floor((target.getTime() - now.getTime())/1000); // seconds
      if (diff <= 0) {
        if (!closed) {
          // show closed UI
          el.textContent = 'Draw closed';
          el.classList.add('text-red-600');
          // disable play button for this card (if exists)
          const btn = el.closest('.bg-white')?.querySelector('.play-now-btn');
          if(btn) {
            btn.classList.remove('bg-cyan-500');
            btn.classList.add('bg-gray-300','text-gray-700');
            btn.removeAttribute('href');
            btn.setAttribute('aria-disabled','true');
            btn.textContent = 'Closed';
          }
          // attempt to lock it on server (so DB updates to 'ended')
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

<?php include 'includes/footer.php'; ?>
