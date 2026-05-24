<?php
session_start();
include '../includes/header.php';
?>

<div class="flex flex-col md:flex-row min-h-screen bg-gray-200 font-sans">

  <!-- Sidebar: Hidden on mobile -->
  <aside class="w-64 bg-gray-100 shadow-md hidden md:flex flex-col">
    <nav class="flex flex-col h-full overflow-y-auto">
      <a href="#" class="flex items-center p-3 bg-gray-700 text-white font-semibold hover:bg-gray-600 transition-colors">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-3" viewBox="0 0 20 20" fill="currentColor">
          <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z" />
        </svg>
        My Account
      </a>

      <!-- Add the rest of the sidebar sections as before -->
    </nav>
  </aside>

  <!-- Main Content -->
  <main class="flex-1 flex flex-col">
    <!-- Account info bar only on desktop -->
    <div class="bg-white shadow-sm p-3 hidden md:block">
      <span class="text-gray-600">Account: <?= $_SESSION['user_name'] ?? 'Guest' ?></span>
    </div>

    <!-- Deposit Form -->
    <div class="flex-1 p-4 md:p-8 bg-white m-4 md:m-6 shadow-lg rounded-md overflow-auto">
      <h2 class="text-2xl md:text-4xl font-light text-gray-800 mb-2">Deposit Funds</h2>
      <p class="text-md md:text-lg text-gray-600 mb-6">Welcome to your Add Funds page</p>

      <form id="depositForm">
        <fieldset>
          <legend class="text-lg font-semibold text-gray-700 mb-4">Select Payment Type:</legend>
          
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <?php
            // Payment options array
            $payments = [
              ['id' => 'payment-card', 'name' => 'Card', 'img' => '/assets/images/visa-mastercard-maestro.png'],
              ['id' => 'payment-crypto', 'name' => 'Crypto Transfer', 'img' => '/assets/images/crypto.png'],
              ['id' => 'payment-paypal', 'name' => 'Paypal', 'img' => '/assets/images/paypal.png']
            ];

            foreach ($payments as $p):
            ?>
            <label for="<?= $p['id'] ?>" class="flex items-center cursor-pointer p-4 border border-gray-300 rounded-md hover:border-blue-500 transition-all payment-option">
              <input type="radio" id="<?= $p['id'] ?>" name="payment_type" class="hidden peer" <?= $p['id']=='payment-crypto'?'checked':'' ?>>
              <span class="w-6 h-6 border-2 border-gray-400 rounded-full mr-4 flex items-center justify-center peer-checked:bg-blue-600 peer-checked:border-blue-600 transition-all">
                <svg class="w-4 h-4 text-white hidden peer-checked:block" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                </svg>
              </span>
              <img src="<?= $p['img'] ?>" alt="<?= $p['name'] ?>" class="h-6 mr-3">
              <span class="text-gray-700 font-medium"><?= $p['name'] ?></span>
            </label>
            <?php endforeach; ?>
          </div>
        </fieldset>

        <!-- Amount -->
        <div class="mt-6 pt-4 border-t border-gray-200">
          <label for="amount" class="block text-lg md:text-xl font-semibold text-gray-700 mb-2">
            Amount to Add:
          </label>
          <div class="flex items-center">
            <span class="text-2xl md:text-3xl font-light text-gray-500 mr-2">$</span>
            <input type="number" id="amount" name="amount" min="1" placeholder="Enter amount" class="w-full md:w-64 p-3 border-2 border-gray-300 rounded-md text-lg md:text-xl focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none">
          </div>
        </div>

        <!-- Buttons -->
        <div class="mt-6 flex flex-col sm:flex-row gap-3">
          <button type="button" class="py-2 px-6 bg-gray-400 text-white font-semibold rounded-md hover:bg-gray-500 transition-colors">
            Quit
          </button>
          <button type="submit" class="flex items-center py-2 px-6 bg-red-600 text-white font-semibold rounded-md hover:bg-red-700 transition-colors">
            <svg class="w-5 h-5 mr-2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
              <path fill-rule="evenodd" d="M4 2a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2V4a2 2 0 00-2-2H4zm11.707 5.293a1 1 0 00-1.414-1.414L8 12.586 5.707 10.293a1 1 0 00-1.414 1.414l3 3a1 1 0 001.414 0l7-7z" clip-rule="evenodd" />
            </svg>
            Confirm
          </button>
        </div>
      </form>
    </div>
  </main>
</div>

<script>
  // Highlight selected payment option visually (optional)
  const options = document.querySelectorAll('.payment-option');
  options.forEach(option => {
    option.addEventListener('click', () => {
      options.forEach(o => o.classList.remove('border-blue-500'));
      option.classList.add('border-blue-500');
    });
  });

  // Handle form submission (placeholder)
  document.getElementById('depositForm').addEventListener('submit', function(e){
    e.preventDefault();
    const amount = document.getElementById('amount').value;
    const paymentType = document.querySelector('input[name="payment_type"]:checked').value;
    if(amount < 1){
      alert('Enter a valid amount');
      return;
    }
    alert(`You selected ${paymentType} to deposit $${amount}`);
  });
</script>

<?php include '../includes/footer.php'; ?>
