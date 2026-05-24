<?php
// includes/header.php

// This $path_prefix variable is set by the page including this file (e.g., index.php or pages/results.php)
// It ensures all links work correctly from any page.
if (!isset($path_prefix)) {
    // Default to root if not set
    $path_prefix = ''; 
    
    // Auto-detect if we're in a subdirectory like /pages/
    if (basename(dirname($_SERVER['SCRIPT_NAME'])) == 'pages') {
        $path_prefix = '../';
    }
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Use $path_prefix to find the config file
include_once $path_prefix . 'config/db.php';

// --- NEW: Fetch top 5 active lottery games for dropdowns ---
// This assumes 'lottery_games' is the table storing game types (e.g., Powerball, EuroMillions).
// We limit the result set to 5 as requested for the navigation dropdowns.
$games_for_nav_query = $conn->query("SELECT id, name FROM lottery_games WHERE status='active' ORDER BY name ASC LIMIT 5");
$nav_games = $games_for_nav_query->fetch_all(MYSQLI_ASSOC);
// -----------------------------------------------------------

$logged_in = isset($_SESSION['user_id']);
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

if ($logged_in) {
    // ... (Your existing logged-in user logic) ...
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT username, balance, reward_points, free_play FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user) {
        $username = htmlspecialchars($user['username']);
        $balance = number_format($user['balance'], 2);
        $reward_points = (int)$user['reward_points'];
        $free_play = (int)$user['free_play'];

        // ... (rest of your reward logic) ...
    }
    $stmt->close();
} else {
    $username = '';
    $balance = '0.00';
    $reward_points = 0;
    $free_play = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lotoffy - Play The World</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <!-- FIXED PATH -->
    <link rel="stylesheet" href="<?php echo $path_prefix; ?>assets/css/style.css">
</head>
<body class="bg-gray-100 font-sans">

<!-- HEADER -->
<header class="text-white sticky top-0 z-50 shadow-lg">

    <!-- DESKTOP HEADER -->
    <div class="hidden md:block bg-black py-3">
        <div class="container mx-auto px-4 flex justify-between items-center">

            <!-- Logo (FIXED PATH) -->
            <a href="<?php echo $path_prefix; ?>index.php" class="text-white">
                <div class="text-5xl font-bold flex items-center tracking-tighter">
                    <span>lott</span>
                    <i class="fa-solid fa-heart text-blue-400 mx-1 text-4xl"></i>
                    <span>ffy</span>
                </div>
                <span class="text-sm font-light tracking-widest">Play The World</span>
            </a>

            <?php if ($logged_in): ?>
                <!-- LOGGED IN USER (FIXED PATHS) -->
                <div class="flex items-center space-x-6 text-sm">
                    <!-- ... (user info) ... -->
                    <div class="flex space-x-4">
                        <div class="text-xs">
                            <div>Free Play: <span class="font-bold text-yellow-400"><?php echo $free_play; ?></span></div>
                            <div>Reward Points: 
                                <span class="font-bold text-yellow-400"><?php echo $reward_points; ?></span>
                                <span class="text-gray-400"> / 25</span>
                            </div>
                        </div>
                        <div class="text-xs border-l border-gray-700 pl-4">
                            <div>Welcome: <span class="font-bold"><?php echo $username; ?></span></div>
                            <div>Balance: <span class="font-bold text-green-400">$<?php echo $balance; ?></span></div>
                        </div>
                    </div>
                    <!-- BUTTONS (FIXED PATHS) -->
                    <div class="flex items-center space-x-2">
                        <a href="<?php echo $path_prefix; ?>cart.php" class="relative bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-md flex items-center space-x-2 text-xs font-bold">
                            <i class="fa-solid fa-cart-shopping"></i>
                            <span>Cart</span>
                            <span class="absolute -top-2 -right-2 bg-red-600 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center border-2 border-black"><?php echo $cart_count; ?></span>
                        </a>
                        <a href="<?php echo $path_prefix; ?>pages/my_account.php?page=deposit" class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-md font-bold text-xs flex items-center space-x-1.5">
                            <i class="fa-solid fa-dollar-sign"></i> <span>Deposit</span>
                        </a>
                        <a href="<?php echo $path_prefix; ?>auth/logout.php" class="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-md text-xs font-bold flex items-center space-x-1.5">
                            <i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span>
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <!-- LOGGED OUT (FIXED PATHS) -->
                <div class="flex items-center space-x-2 text-sm">
                    <form action="<?php echo $path_prefix; ?>auth/login_process.php" method="POST" class="flex items-center space-x-2">
                        <input type="text" name="username" placeholder="enter email or username" class="bg-gray-800 text-white px-3 py-2 rounded-md text-xs focus:outline-none focus:ring-2 focus:ring-blue-500 border border-gray-700">
                        <input type="password" name="password" placeholder="password" class="bg-gray-800 text-white px-3 py-2 rounded-md text-xs focus:outline-none focus:ring-2 focus:ring-blue-500 border border-gray-700">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-md font-bold text-xs flex items-center space-x-1.5">
                            <i class="fa-solid fa-lock"></i> <span>Login</span>
                        </button>
                    </form>
                    <a href="<?php echo $path_prefix; ?>pages/register.php" class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-md font-bold text-xs flex items-center space-x-1.5">
                        <i class="fa-solid fa-user-plus"></i> <span>Join Now</span>
                    </a>
                    <a href="<?php echo $path_prefix; ?>cart.php" class="relative bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-md flex items-center space-x-2 text-xs font-bold">
                        <i class="fa-solid fa-cart-shopping"></i>
                        <span>Cart</span>
                        <span class="absolute -top-2 -right-2 bg-red-600 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center border-2 border-black"><?php echo $cart_count; ?></span>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- DESKTOP NAVIGATION -->
    <nav class="hidden md:block bg-lotto-nav shadow-md border-t border-gray-900" style="background-color: #464646;"> 
        <div class="container mx-auto"> 
            <div class="flex items-center justify-center font-medium text-sm"> 
                <a href="<?php echo $path_prefix; ?>index.php" class="text-white hover:bg-gray-800 py-3 px-6 border-r border-l border-lotto-nav-border">Home</a> 
                
                <!-- Play Lotteries Dropdown (DYNAMICALLY POPULATED) --> 
                <div class="group relative"> 
                    <a href="<?php echo $path_prefix; ?>pages/play.php" class="text-white group-hover:bg-gray-800 py-3 px-6 border-r border-lotto-nav-border flex items-center"> 
                        Play Lotteries <i class="fa-solid fa-caret-down text-xs ml-1"></i>
                    </a> 
                    <div class="absolute left-0 top-full bg-white text-black shadow-lg rounded-b-md w-56 hidden group-hover:block z-50"> 
                        <?php foreach($nav_games as $game): ?>
                        <!-- Link to the lotteries page filtered by this specific game -->
                        <a href="<?php echo $path_prefix; ?>pages/game_lotteries.php?game_id=<?php echo $game['id']; ?>" class="block px-4 py-2 hover:bg-gray-100"><?php echo htmlspecialchars($game['name']); ?></a> 
                        <?php endforeach; ?>
                        <!-- View All Link -->
                        <a href="<?php echo $path_prefix; ?>pages/play.php" class="block px-4 py-2 hover:bg-gray-100 text-blue-600 font-bold">View all Lotteries</a> 
                    </div> 
                </div> 
                
                
                
                <!-- Promotions Dropdown --> 
                <div class="group relative"> 
                    <a href="<?php echo $path_prefix; ?>pages/promotions.php" class="text-white group-hover:bg-gray-800 py-3 px-6 border-r border-lotto-nav-border flex items-center"> 
                        Promotions <i class="fa-solid fa-caret-down text-xs ml-1"></i> 
                    </a> 
                    <div class="absolute left-0 top-full bg-white text-black shadow-lg rounded-b-md w-56 hidden group-hover:block z-50"> 
                        <a href="<?php echo $path_prefix; ?>pages/multi_draw.php" class="block px-4 py-2 hover:bg-gray-100">Multi Draw Discount</a> 
                        <a href="<?php echo $path_prefix; ?>pages/free-play-rewards.php" class="block px-4 py-2 hover:bg-gray-100">Free Play Rewards</a> 
                    </div> 
                </div> 
                
                <!-- Results Dropdown (DYNAMICALLY POPULATED) --> 
                <div class="group relative"> 
                    <a href="<?php echo $path_prefix; ?>pages/results.php" class="text-white group-hover:bg-gray-800 py-3 px-6 border-r border-lotto-nav-border flex items-center"> 
                        Results <i class="fa-solid fa-caret-down text-xs ml-1"></i> 
                    </a> 
                    <div class="absolute left-0 top-full bg-white text-black shadow-lg rounded-b-md w-56 hidden group-hover:block z-50"> 
                        <?php foreach($nav_games as $game): ?>
                        <!-- Link to the results page filtered by this specific game -->
                        <a href="<?php echo $path_prefix; ?>pages/results.php?game_id=<?php echo $game['id']; ?>" class="block px-4 py-2 hover:bg-gray-100"><?php echo htmlspecialchars($game['name']); ?></a> 
                        <?php endforeach; ?>
                        <!-- View All Link -->
                        <a href="<?php echo $path_prefix; ?>pages/results.php" class="block px-4 py-2 hover:bg-gray-100 text-blue-600 font-bold">View all Results</a> 
                    </div> 
                </div> 
                
                <!-- Support Dropdown --> 
                <div class="group relative"> 
                    <a href="<?php echo $path_prefix; ?>pages/support.php" class="text-white group-hover:bg-gray-800 py-3 px-6 border-r border-lotto-nav-border flex items-center"> 
                        Support <i class="fa-solid fa-caret-down text-xs ml-1"></i> 
                    </a> 
                    <div class="absolute left-0 top-full bg-white text-black shadow-lg rounded-b-md w-56 hidden group-hover:block z-50"> 
                        <a href="#" class="block px-4 py-2 hover:bg-gray-100">Lottery Blogs</a> 
                        <a href="#" class="block px-4 py-2 hover:bg-gray-100">Contact Us</a> 
                        <a href="#" class="block px-4 py-2 hover:bg-gray-100">About Us</a> 
                        <a href="#" class="block px-4 py-2 hover:bg-gray-100">How it Works</a> 
                        <a href="#" class="block px-4 py-2 hover:bg-gray-100">Terms of Use</a> 
                        <a href="#" class="block px-4 py-2 hover:bg-gray-100">FAQ</a> 
                        <a href="#" class="block px-4 py-2 hover:bg-gray-100">Safe Sender</a> 
                        <a href="#" class="block px-4 py-2 hover:bg-gray-100">Lottery Information</a> 
                    </div> 
                </div>
                 <!-- Support Dropdown --> 
                <div class="group relative"> 
                    <a href="<?php echo $path_prefix; ?>pages/my_account.php" class="text-white group-hover:bg-gray-800 py-3 px-6 border-r border-lotto-nav-border flex items-center"> 
                        Account </i> 
                    </a> 
                </div>
            </div> 
        </div>
    </nav>

    <!-- MOBILE HEADER (FIXED PATHS) -->
    <div class="md:hidden flex justify-between items-center p-3 bg-black">
        <a href="<?php echo $path_prefix; ?>index.php" class="text-white">
            <div class="text-3xl font-bold flex items-center tracking-tighter">
                <span>lott</span>
                <i class="fa-solid fa-heart text-blue-400 mx-1 text-2xl"></i>
                <span>ffy</span>
            </div>
        </a>
        <div class="flex items-center space-x-3">
            <?php if ($logged_in): ?>
                <!-- ... (logged in mobile view) ... -->
                 <div class="text-sm text-right">
                    <div>Hi, <span class="font-bold"><?php echo explode(' ', $username)[0]; ?></span></div>
                    <div class="font-bold text-green-400">Balance $<?php echo $balance; ?></div>
                </div>
            <?php else: ?>
                <a href="<?php echo $path_prefix; ?>pages/login.php" class="bg-blue-600 text-white px-3 py-1.5 rounded-md text-sm font-bold">
                    Login / Signup
                </a>
            <?php endif; ?>
            <!-- Cart (FIXED PATH) -->
            <a href="<?php echo $path_prefix; ?>cart.php" class="relative text-white text-2xl">
                <i class="fa-solid fa-cart-shopping"></i>
                <span class="absolute -top-2 -right-3 bg-red-600 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center border-2 border-black"><?php echo $cart_count; ?></span>
            </a>
        </div>
    </div>
</header>

<main class="container mx-auto p-4 mb-20 md:mb-0">
