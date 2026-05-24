<?php
// pages/play_lottery.php
include '../includes/header.php';
include_once __DIR__ . '/../config/db.php';

// Get the lottery ID from the URL
$lottery_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch the selected lottery
$stmt = $conn->prepare("SELECT * FROM lotteries WHERE id = ?");
$stmt->bind_param("i", $lottery_id);
$stmt->execute();
$result = $stmt->get_result();
$lottery = $result->fetch_assoc();

if (!$lottery) {
    die("<div class='text-center p-10'>Lottery not found. <a href='../index.php' class='text-blue-600'>Go back</a></div>");
}

// Fallback / defaults if DB columns missing
$ticket_price = isset($lottery['ticket_price']) && is_numeric($lottery['ticket_price']) ? floatval($lottery['ticket_price']) : 2.57;
$numbers_per_line = isset($lottery['numbers_per_line']) && intval($lottery['numbers_per_line'])>0 ? intval($lottery['numbers_per_line']) : 5;
$max_number = isset($lottery['max_number']) && intval($lottery['max_number'])>0 ? intval($lottery['max_number']) : 39;
$lot_name = htmlspecialchars($lottery['name']);
$lot_logo = '../' . htmlspecialchars($lottery['logo_url']); // Use the correct column name
$draw_date = htmlspecialchars($lottery['draw_date_utc']);
$prize_pool = htmlspecialchars($lottery['prize_pool']);
?>

<div class="bg-gray-100 p-4 md:p-8">
  <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-2 gap-8">

    <!-- LEFT SIDE: Number Picker -->
    <div>
      <div class="bg-gradient-to-b from-blue-500 to-blue-600 p-4 rounded-t-lg shadow-md text-center text-white">
        <p class="text-lg font-semibold mb-1">Select your numbers</p>
        <p class="text-sm opacity-90">Pick <strong id="numbers-per-line"><?= $numbers_per_line ?></strong> numbers per line.</p>
      </div>

      <div class="bg-white p-4 sm:p-6 rounded-b-lg shadow-lg">
        <div class="flex gap-2 mb-4">
          <button id="lucky-btn" class="bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600">Lucky Pick</button>
          <button id="reset-btn" class="bg-gray-200 px-3 py-1 rounded hover:bg-gray-300">Reset</button>
        </div>

        <!-- Single number grid -->
        <div id="lines-container" class="grid grid-cols-10 gap-1 mb-2"></div>

        <!-- Confirm selection button (hidden initially) -->
        <button id="confirm-line-btn" class="bg-green-600 text-white py-2 px-4 rounded hover:bg-green-700 hidden mb-4">Confirm Selection</button>

        <!-- Saved lines summary -->
        <div id="lines-summary" class="space-y-1"></div>
      </div>
    </div>

    <!-- RIGHT SIDE: Lottery Info & summary -->
    <div class="space-y-6">
      <div class="bg-white p-6 rounded-lg shadow-lg">
        <div class="flex justify-between items-start">
          <img src="<?= $lot_logo ?>" alt="<?= $lot_name ?>" class="w-24 h-24 object-contain">
          <div class="text-right">
            <h2 class="text-xl font-bold text-gray-800"><?= $lot_name ?></h2>
            <p class="text-sm text-gray-600 mt-1">Next Draw: <span class="font-semibold"><?= $draw_date ?></span></p>
            <p class="text-sm text-gray-600 mt-1">Jackpot: <span class="font-semibold"><?= $prize_pool ?></span></p>
            <p class="text-sm text-gray-600 mt-1">Price per line: <span class="font-semibold">$<span id="price-per-line"><?= number_format($ticket_price,2) ?></span></span></p>
          </div>
        </div>
      </div>

      <div class="bg-white p-6 rounded-lg shadow-lg">
        <div class="flex justify-between items-center text-lg text-gray-700 mb-2">
          <span>Lines</span>
          <span id="lines-count-display" class="font-semibold">0</span>
        </div>

        <div class="flex justify-between items-center text-2xl font-bold text-gray-800 border-t border-b py-4 my-4">
          <span>Total Price</span>
          <span id="total-price">$0.00</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <button id="add-cart-btn" class="bg-blue-600 text-white py-3 rounded-lg font-bold hover:bg-blue-700">Add to Cart</button>
          <button id="checkout-btn" class="bg-red-600 text-white py-3 rounded-lg font-bold hover:bg-red-700">Check Out</button>
        </div>
      </div>
    </div>

  </div>
</div>

<style>
.number-cell { user-select: none; cursor: pointer; }
.number-cell.active { background-color: #0ea5a4; color: white; border-color: rgba(0,0,0,0.08); }
</style>

<script>
/* ==== Config ==== */
const lotteryId = <?= $lottery_id ?>;
const ticketPrice = <?= json_encode(floatval($ticket_price)) ?>;
const numbersPerLine = <?= intval($numbers_per_line) ?>;
const maxNumber = <?= intval($max_number) ?>;
let lines = []; // confirmed lines
let currentLineNumbers = [];

/* ==== Elements ==== */
const gridContainer = document.getElementById('lines-container');
const confirmBtn = document.getElementById('confirm-line-btn');
const summaryContainer = document.getElementById('lines-summary');

/* ==== Helpers ==== */
function fmt(n){ return String(n).padStart(2,'0'); }

/* Create number grid */
function createNumberGrid(){
  gridContainer.innerHTML = '';
  for(let i=1;i<=maxNumber;i++){
    const cell = document.createElement('div');
    cell.className = 'number-cell w-full aspect-square flex items-center justify-center border rounded text-sm';
    cell.textContent = fmt(i);
    cell.addEventListener('click', ()=> toggleNumber(i, cell));
    gridContainer.appendChild(cell);
  }
  updateConfirmBtn();
}

/* Toggle number selection */
function toggleNumber(num, cell){
  const idx = currentLineNumbers.indexOf(num);
  if(idx !== -1){
    currentLineNumbers.splice(idx,1);
    cell.classList.remove('active');
  } else {
    if(currentLineNumbers.length >= numbersPerLine) return;
    currentLineNumbers.push(num);
    cell.classList.add('active');
  }
  updateConfirmBtn();
}

/* Update Confirm button visibility */
function updateConfirmBtn(){
  if(currentLineNumbers.length === numbersPerLine){
    confirmBtn.classList.remove('hidden');
  } else {
    confirmBtn.classList.add('hidden');
  }
}

/* Lucky Pick */
document.getElementById('lucky-btn').addEventListener('click', ()=>{
  currentLineNumbers = [];
  const chosen = [];
  while(chosen.length < numbersPerLine){
    const r = Math.floor(Math.random()*maxNumber)+1;
    if(!chosen.includes(r)) chosen.push(r);
  }
  Array.from(gridContainer.children).forEach(c=>{
    const val = parseInt(c.textContent);
    if(chosen.includes(val)){
      c.classList.add('active');
      currentLineNumbers.push(val);
    } else {
      c.classList.remove('active');
    }
  });
  updateConfirmBtn();
});

/* Reset grid */
document.getElementById('reset-btn').addEventListener('click', ()=>{
  currentLineNumbers = [];
  Array.from(gridContainer.children).forEach(c=> c.classList.remove('active'));
  updateConfirmBtn();
});

/* Confirm selection */
confirmBtn.addEventListener('click', ()=>{
  if(currentLineNumbers.length !== numbersPerLine) return;
  lines.push([...currentLineNumbers]);
  currentLineNumbers = [];
  Array.from(gridContainer.children).forEach(c=> c.classList.remove('active'));
  confirmBtn.classList.add('hidden');
  refreshLinesSummary();
  refreshUI();
});

/* Refresh lines summary */
function refreshLinesSummary(){
  summaryContainer.innerHTML = '';
  lines.forEach((l,i)=>{
    const div = document.createElement('div');
    div.className = 'flex justify-between items-center bg-gray-100 p-2 rounded mb-1';
    div.innerHTML = `<span>Line ${i+1}: ${l.map(fmt).join(', ')}</span>
                     <button class="remove-line text-red-600">Remove</button>`;
    div.querySelector('.remove-line').addEventListener('click', ()=>{
      lines.splice(i,1);
      refreshLinesSummary();
      refreshUI();
    });
    summaryContainer.appendChild(div);
  });
}

/* Refresh UI totals */
function refreshUI(){
  document.getElementById('lines-count-display').textContent = lines.length;
  const totalPrice = lines.length * ticketPrice;
  document.getElementById('total-price').textContent = `$${totalPrice.toFixed(2)}`;
}

/* Add to cart */
async function addToCart(){
  if(lines.length === 0){
    alert('Please select at least one line.');
    return;
  }
  const payload = {
    lottery_id: lotteryId,
    lines: lines,
    price_per_line: ticketPrice
  };
  try {
    const res = await fetch('../api/add_to_cart.php',{
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if(data.status==='success'){
      if(window.updateCartBadge) window.updateCartBadge(data.cart_count);
      alert(data.message || 'Added to cart!');
    } else alert(data.message || 'Unable to add to cart');
  } catch(e){
    console.error(e);
    alert('Network error while adding to cart');
  }
}

/* Event bindings */
document.getElementById('add-cart-btn').addEventListener('click', addToCart);
document.getElementById('checkout-btn').addEventListener('click', ()=> window.location.href='../cart.php');

/* Initialize */
createNumberGrid();
</script>

<?php include '../includes/footer.php'; ?>
