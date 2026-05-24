<?php
// includes/footer.php

// Ensure $path_prefix is defined for subdirectory pages
if (!isset($path_prefix)) {
    $path_prefix = ''; 
    if (basename(dirname($_SERVER['SCRIPT_NAME'])) == 'pages') {
        $path_prefix = '../';
    }
}

// --- START: Assume login status is determined here ---
// You will need to replace this with your actual login check mechanism.
// For demonstration, let's assume a function is_logged_in() exists or a session variable.

// Example: Check for a session variable
$is_logged_in = isset($_SESSION['user_id']); 

// If you have a dedicated function:
// $is_logged_in = is_logged_in(); 
// --- END: Assume login status is determined here ---

?>
    </main> <footer class="hidden md:block bg-black text-gray-300 pt-12 pb-8 mt-8">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-2 md:grid-cols-5 gap-8">

                <div>
                    <h5 class="font-bold text-white mb-3">Lotteries</h5>
                    <ul class="space-y-2 text-sm">
                        <li><a href="#" class="hover:text-white">US Mega Millions</a></li>
                        <li><a href="#" class="hover:text-white">US Powerball</a></li>
                        <li><a href="#" class="hover:text-white">EuroMillions</a></li>
                        <li><a href="#" class="hover:text-white">EuroJackpot</a></li>
                        <li><a href="#" class="hover:text-white">View all games</a></li>
                    </ul>
                </div>

                <div>
                    <h5 class="font-bold text-white mb-3">Useful Links</h5>
                    <ul class="space-y-2 text-sm">
                        <li><a href="#" class="hover:text-white">Lottery Blogs</a></li>
                        <li><a href="<?php echo $path_prefix; ?>pages/about.php" class="hover:text-white">About Us</a></li>
                        <li><a href="#" class="hover:text-white">Terms of Use</a></li>
                        <li><a href="#" class="hover:text-white">Privacy Policy</a></li>
                    </ul>
                </div>

                <div>
                    <h5 class="font-bold text-white mb-3">Help & Support</h5>
                    <ul class="space-y-2 text-sm">
                        <li><a href="#" class="hover:text-white"><i class="fa-solid fa-comment-dots w-5"></i> Live Chat</a></li>
                        <li><a href="#" class="hover:text-white"><i class="fa-solid fa-envelope w-5"></i> Email Us</a></li>
                        <li><a href="#" class="hover:text-white"><i class="fa-solid fa-phone w-5"></i> Call Us</a></li>
                        <li><a href="#" class="hover:text-white"><i class="fa-solid fa-pen-to-square w-5"></i> Write Us</a></li>
                        <li><a href="#" class="hover:text-white"><i class="fa-solid fa-circle-question w-5"></i> FAQ</a></li>
                    </ul>
                </div>

                <div>
                    <h5 class="font-bold text-white mb-3">Follow Us</h5>
                    <div class="flex space-x-3">
                        <a href="#" class="text-2xl hover:text-white"><i class="fab fa-facebook-square"></i></a>
                        <a href="#" class="text-2xl hover:text-white"><i class="fab fa-twitter-square"></i></a>
                        <a href="#" class="text-2xl hover:text-white"><i class="fab fa-instagram-square"></i></a>
                    </div>
                </div>

                <div>
                    <h5 class="font-bold text-white mb-3">Payments & Security</h5>
                    <div class="flex flex-wrap gap-2">
                        <span class="text-4xl text-gray-500"><i class="fab fa-cc-visa"></i></span>
                        <span class="text-4xl text-gray-500"><i class="fab fa-cc-mastercard"></i></span>
                    </div>
                </div>
            </div>

            <div class="border-t border-gray-700 mt-8 pt-6 text-center text-xs text-gray-400">
                <p>Owned & Operated by Lottoffy Ventures Limited. Registered in Country & Wales; Company Registered No: 12345678.</p>
                <p>&copy; <?php echo date('Y'); ?> Lottoffy. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <nav class="md:hidden fixed bottom-0 left-0 right-0 bg-black text-gray-400 flex justify-around items-center py-2 border-t border-gray-800 z-50">
        
        <?php if ($is_logged_in): ?>
        <a href="<?php echo $path_prefix; ?>index.php" class="flex flex-col items-center text-center px-3 hover:text-white">
            <i class="fa-solid fa-house text-xl"></i>
            <span class="text-xs mt-1">Home</span>
        </a>
        <?php else: ?>
        <a href="<?php echo $path_prefix; ?>pages/register.php" class="flex flex-col items-center text-center px-3 hover:text-white">
            <i class="fa-solid fa-user-plus text-xl"></i>
            <span class="text-xs mt-1">Register</span>
        </a>
        <?php endif; ?>

        <a href="<?php echo $path_prefix; ?>pages/play.php" class="flex flex-col items-center text-center px-3 hover:text-white">
            <i class="fa-solid fa-ticket text-xl"></i>
            <span class="text-xs mt-1">Lotteries</span>
        </a>
   <a href="<?php echo $path_prefix; ?>pages/my_account.php?page=deposit" class="flex flex-col items-center text-center px-3 hover:text-white">
    <i class="fa-solid fa-credit-card text-xl"></i> 
    <span class="text-xs mt-1">Deposit</span>
</a>
        </a>
        <a href="<?php echo $path_prefix; ?>pages/results.php" class="flex flex-col items-center text-center px-3 hover:text-white">
            <i class="fa-solid fa-pen-to-square text-xl"></i>
            <span class="text-xs mt-1">Results</span>
        </a>
        <a href="<?php echo $path_prefix; ?>pages/my_account.php" class="flex flex-col items-center text-center px-3 hover:text-white">
            <i class="fa-solid fa-bars text-xl"></i>
            <span class="text-xs mt-1">More</span>
        </a>
    </nav>

    <script src="<?php echo $path_prefix; ?>assets/js/main.js"></script>
</body>
</html>