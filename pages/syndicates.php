<?php
// pages/syndicates.php
$path_prefix = '../';
include $path_prefix . 'includes/header.php';
?>

<!-- 
  This is a new placeholder page for Syndicates.
  It uses the main site's header and footer.
-->
<div class="bg-white p-6 rounded-lg shadow-md max-w-4xl mx-auto text-center my-10">
    <i class="fa-solid fa-users text-8xl text-blue-300 mb-6"></i>
    
    <h1 class="text-4xl font-bold text-gray-800 mb-4">Syndicates</h1>
    
    <p class="text-lg text-gray-600 mb-6">
        Play as a team, win as a team! Syndicates let you buy shares of multiple tickets,
        massively increasing your chances of winning a prize.
    </p>

    <p class="text-2xl font-semibold text-gray-700">
        This feature is coming soon!
    </p>
    <p class="text-gray-500 mt-2">
        We're busy setting up the best group play experience for you.
    </p>

    <a href="<?= $path_prefix ?>index.php" class="inline-block mt-8 bg-blue-600 text-white font-bold px-6 py-3 rounded-md text-center hover:bg-blue-700">
        Back to Lotteries
    </a>
</div>

<?php
include $path_prefix . 'includes/footer.php';
?>