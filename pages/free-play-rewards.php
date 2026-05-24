<?php
// pages/free-play-rewards.php
$path_prefix = '../';
include $path_prefix . 'includes/header.php';



// User data is available from header.php: $reward_points, $free_play

$redeem_rate = 100; // 100 points per free play
$next_free_play_points = $redeem_rate - ($reward_points % $redeem_rate);
?>

<main class="container mx-auto px-4 py-10">
    <div class="max-w-4xl mx-auto bg-white p-8 rounded-xl shadow-2xl">
        <h2 class="text-3xl font-extrabold text-blue-800 mb-8 border-b pb-4 flex items-center">
            <i class="fa-solid fa-gift mr-3 text-cyan-500"></i>
            Your Free Play & Rewards Status
        </h2>

        <!-- Current Status -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-10">
            
            <!-- Reward Points Card -->
            <div class="bg-gradient-to-r from-blue-500 to-indigo-600 text-white p-6 rounded-xl shadow-xl">
                <div class="text-sm font-semibold opacity-80">Current Reward Points</div>
                <div class="text-5xl font-bold mt-2 flex items-baseline">
                    <?= number_format($reward_points) ?>
                    <span class="text-xl ml-2">pts</span>
                </div>
                <p class="mt-3 text-sm opacity-90">
                    You earn points with every purchase!
                </p>
            </div>

            <!-- Free Play Card -->
            <div class="bg-gradient-to-r from-cyan-500 to-teal-500 text-white p-6 rounded-xl shadow-xl">
                <div class="text-sm font-semibold opacity-80">Available Free Plays</div>
                <div class="text-5xl font-bold mt-2 flex items-baseline">
                    <?= number_format($free_play) ?>
                    <span class="text-xl ml-2">tickets</span>
                </div>
                <p class="mt-3 text-sm opacity-90">
                    Use these to play any lottery draw for free!
                </p>
            </div>
        </div>

        <!-- Redemption Section -->
        <div class="bg-gray-50 p-6 rounded-xl shadow-inner mb-10 border border-gray-200">
            <h3 class="text-2xl font-bold text-gray-800 mb-4 flex items-center">
                <i class="fa-solid fa-star mr-2 text-yellow-500"></i>
                Redeem Rewards
            </h3>
            <p class="text-lg text-gray-700 mb-4">
                Redemption Rate: **<?= $redeem_rate ?> Reward Points** = **1 Free Play Ticket**.
            </p>
            
            <?php if ($reward_points >= $redeem_rate): 
                $redeemable_plays = floor($reward_points / $redeem_rate);
            ?>
                <div class="p-4 bg-yellow-100 border-l-4 border-yellow-500 text-yellow-800 mb-4">
                    <p class="font-semibold">You can redeem up to **<?= number_format($redeemable_plays) ?>** Free Play Ticket<?= $redeemable_plays > 1 ? 's' : '' ?> right now!</p>
                </div>
                <button 
                    onclick="alert('Redemption logic not yet implemented. This would call a backend endpoint to convert <?= $redeem_rate ?> points per free play ticket.')"
                    class="bg-yellow-500 hover:bg-yellow-600 text-white font-bold py-3 px-6 rounded-lg transition duration-300 shadow-md">
                    Redeem Your Points Now
                </button>
            <?php else: ?>
                <div class="p-4 bg-blue-100 border-l-4 border-blue-500 text-blue-800">
                    <p class="font-semibold">Need **<?= number_format($next_free_play_points) ?>** more points for your next Free Play!</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- How it Works -->
        <div class="space-y-6">
            <h3 class="text-2xl font-bold text-gray-800 mb-4 border-b pb-2">How the Rewards Program Works</h3>
            
            <div>
                <h4 class="text-xl font-semibold text-gray-700">Earning Points</h4>
                <ul class="list-disc list-inside text-gray-600 ml-4 space-y-1">
                    <li>You earn **1 point** for every **$1.00** spent on tickets.</li>
                    <li>Points are credited immediately after a successful ticket purchase.</li>
                    <li>Look out for special promotions to earn bonus points!</li>
                </ul>
            </div>

            <div>
                <h4 class="text-xl font-semibold text-gray-700">Using Free Plays</h4>
                <ul class="list-disc list-inside text-gray-600 ml-4 space-y-1">
                    <li>Free Play tickets can be used to pay for a **single line** on any available lottery draw.</li>
                    <li>Select the "Use Free Play" option during checkout to apply your balance.</li>
                    <li>Free Plays do not expire and have no cash value.</li>
                </ul>
            </div>
        </div>

    </div>
</main>

<?php include $path_prefix . 'includes/footer.php'; ?>
