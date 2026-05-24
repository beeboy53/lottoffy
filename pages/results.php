<?php
// pages/results.php - Public facing page to view official lottery results

// Set path prefix relative to the root for includes
$path_prefix = '../';
// Assuming header.php handles the database connection ($conn) and basic HTML/Tailwind setup
include $path_prefix . 'includes/header.php';

// Check if a user is logged in (assuming $user_id is set in header.php if logged in)
$is_logged_in = isset($user_id) && $user_id > 0;
$current_user_id = $is_logged_in ? (int)$user_id : null;

// --- Utility Functions ---

/**
 * Formats the UTC draw date string into a readable format.
 */
function format_draw_date($dt_utc) {
    if (!$dt_utc) return 'N/A';
    try {
        // Create DateTime object from UTC string
        $dt = new DateTime($dt_utc, new DateTimeZone('UTC'));
        // Convert to a more readable format, keeping it clear it's UTC time
        return $dt->format('F j, Y, h:i A') . ' UTC';
    } catch (Exception $e) {
        return 'Invalid Date';
    }
}

/**
 * Parses the JSON result string and generates the HTML for the lottery balls.
 * @param array $numbers_arr Array of numbers (main or bonus)
 * @param string $color_class Tailwind class for background color
 * @return string HTML span elements for the numbers
 */
function generate_balls_html(array $numbers_arr, $color_class, $ring_class) {
    $html = '';
    foreach ($numbers_arr as $number) {
        $html .= '<span class="' . $color_class . ' text-white font-bold h-10 w-10 flex items-center justify-center rounded-full shadow-lg text-lg ring-2 ' . $ring_class . ' select-none transition duration-150">' . htmlspecialchars($number) . '</span>';
    }
    return $html;
}

/**
 * Parses the JSON result string and generates the HTML for the lottery balls.
 */
function display_numbers($result_json) {
    $result = json_decode($result_json, true);
    if (!$result || !isset($result['main_numbers'])) {
        return '<span class="text-red-500 font-semibold">Result not found or invalid format.</span>';
    }

    $html = '<div class="flex flex-wrap items-center gap-2">';
    
    // Main Numbers (Blue Balls)
    $html .= generate_balls_html($result['main_numbers'], 'bg-blue-600', 'ring-blue-400');

    // Bonus Numbers (Yellow Balls, if they exist)
    if (!empty($result['bonus_numbers'])) {
        $html .= '<span class="text-gray-600 font-semibold ml-4 hidden md:inline">Bonus:</span>';
        $html .= generate_balls_html($result['bonus_numbers'], 'bg-yellow-400 text-gray-900', 'ring-yellow-300');
    }

    $html .= '</div>';
    return $html;
}

// --- DB Queries ---

// 1. Fetch all lotteries that have ended and have a result posted
// FIX: Using LEFT JOIN to ensure we get all lotteries even if the game_id is missing,
// but we will still only display lotteries with results.
$query = "
    SELECT 
        l.*, 
        lg.id as game_id,
        lg.name as game_name_from_games
    FROM lotteries l
    LEFT JOIN lottery_games lg ON l.name = lg.name
    WHERE l.status = 'ended' AND l.result IS NOT NULL 
    ORDER BY l.draw_date_utc DESC
";
$results_data = $conn->query($query);
$past_results = $results_data->fetch_all(MYSQLI_ASSOC);

// 2. Fetch all unique lottery games for the filter dropdown
// FIX: Using LEFT JOIN here as well to be robust. Group by game name is safer if IDs are null.
$game_filter_query = "
    SELECT DISTINCT lg.id, lg.name 
    FROM lottery_games lg
    LEFT JOIN lotteries l ON l.name = lg.name
    WHERE l.status = 'ended' AND l.result IS NOT NULL 
    ORDER BY lg.name ASC
";
$game_filter_result = $conn->query($game_filter_query);
$game_filters = $game_filter_result->fetch_all(MYSQLI_ASSOC);

// 3. Fetch user plays for the ticket checker, if logged in
$user_plays = [];
// Store all results in a map for easy lookup by the ticket checker
$results_map = [];
foreach ($past_results as $result) {
    $results_map[$result['id']] = $result;
}

if ($is_logged_in) {
    // Only fetch plays for lotteries that have results
    $play_query = "
        SELECT 
            up.id, up.numbers, up.status, up.lottery_id, l.name as lottery_name
        FROM user_plays up
        JOIN lotteries l ON up.lottery_id = l.id
        WHERE up.user_id = ? AND l.status = 'ended' AND l.result IS NOT NULL
        ORDER BY l.draw_date_utc DESC
    ";
    $stmt = $conn->prepare($play_query);
    $stmt->bind_param("i", $current_user_id);
    $stmt->execute();
    $user_plays = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

?>

<div class="container mx-auto px-4 py-8 max-w-7xl">
    <h1 class="text-4xl font-extrabold text-gray-800 mb-2 border-b-4 border-blue-600 pb-3">
        Official Lottery Results
    </h1>
    <p class="text-xl text-gray-600 mb-6">
        Check the winning numbers from all past draws and see if your tickets matched!
    </p>

    <!-- Filter and Ticket Checker Container -->
    <div class="bg-white p-6 rounded-xl shadow-lg mb-8 grid grid-cols-1 md:grid-cols-3 gap-6 items-end">
        
        <!-- Game Filter -->
        <div class="col-span-1">
            <label for="game-filter" class="block text-sm font-medium text-gray-700 mb-2">
                <i class="fa-solid fa-filter text-blue-600 mr-1"></i> Filter by Game
            </label>
            <select id="game-filter" class="w-full p-3 border border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500">
                <option value="all">Show All Games (<?= count($past_results) ?> Results)</option>
                <?php foreach ($game_filters as $game): ?>
                    <option value="<?= htmlspecialchars($game['id'] ?? $game['name']) ?>"><?= htmlspecialchars($game['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Ticket Checker -->
        <div class="col-span-1 md:col-span-2">
            <?php if ($is_logged_in): ?>
                <label for="ticket-checker" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fa-solid fa-ticket-simple text-green-600 mr-1"></i> Check Your Ticket
                </label>
                <select id="ticket-checker" class="w-full p-3 border border-gray-300 rounded-lg shadow-sm focus:ring-green-500 focus:border-green-500">
                    <option value="">-- Select Your Ticket to Check --</option>
                    <?php if (empty($user_plays)): ?>
                        <option value="" disabled>No played tickets found for draws with results.</option>
                    <?php endif; ?>
                    <?php foreach ($user_plays as $play): ?>
                        <?php
                            $numbers = json_decode($play['numbers'], true);
                            $number_list = is_array($numbers) ? implode(', ', $numbers) : 'N/A';
                            $status_color = $play['status'] == 'won' ? 'text-green-600' : ($play['status'] == 'lost' ? 'text-red-600' : 'text-gray-500');
                        ?>
                        <option 
                            value="<?= htmlspecialchars(json_encode([
                                'numbers' => $numbers, 
                                'lottery_id' => $play['lottery_id']
                            ])) ?>"
                            data-lottery-id="<?= $play['lottery_id'] ?>"
                        >
                            [ID: <?= $play['id'] ?>] <?= htmlspecialchars($play['lottery_name']) ?>: <?= $number_list ?> (<span class="<?= $status_color ?>"><?= ucfirst($play['status']) ?></span>)
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php else: ?>
                <div class="p-4 bg-blue-50 rounded-lg text-blue-700 text-sm font-medium h-full flex items-center">
                    <i class="fa-solid fa-user-lock mr-2"></i> Log in to use the Ticket Checker feature!
                </div>
            <?php endif; ?>
        </div>
        
    </div>
    
    <!-- Ticket Checker Results Display -->
    <div id="check-results" class="hidden bg-yellow-50 border-l-4 border-yellow-500 text-yellow-800 p-4 rounded-lg shadow-inner mb-8 transition-opacity duration-300">
        <p id="check-message" class="font-bold"></p>
        <p id="check-comparison" class="text-sm mt-2"></p>
    </div>

    <!-- Main Results List -->
    <?php if (empty($past_results)): ?>
        <!-- No Results Message -->
        <div class="bg-white p-10 rounded-xl shadow-lg text-center border-t-4 border-yellow-500">
            <i class="fa-solid fa-cloud-question text-6xl text-yellow-500 mb-4"></i>
            <h2 class="text-2xl font-bold text-gray-700">No Results Posted Yet</h2>
            <p class="text-gray-500 mt-2">The administrator has not yet finalized and posted any official draw results.</p>
        </div>
    <?php else: ?>
        <div class="space-y-8" id="results-list">
            <?php 
            // Encode the PHP results map to a JSON string for use in JavaScript
            $results_map_json = json_encode($results_map); 
            ?>
            <script>
                // This variable holds all the winning numbers indexed by lottery_id, 
                // which allows the ticket checker to work even if a card is hidden by the filter.
                const WINNING_RESULTS_MAP = <?= $results_map_json ?>;
            </script>

            <?php foreach ($past_results as $result): ?>
                <?php
                    // Use game_id from JOIN, fall back to lottery name if game_id is null (for filtering robustness)
                    $filter_id = htmlspecialchars($result['game_id'] ?? $result['name']); 
                ?>
                <!-- Individual Result Card -->
                <div class="result-card bg-white p-6 md:p-8 rounded-xl shadow-2xl border-l-8 border-blue-600 transition-transform duration-300 hover:scale-[1.01] hover:shadow-3xl" 
                    data-game-id="<?= $filter_id ?>"
                    data-lottery-id="<?= $result['id'] ?>"
                    data-winning-numbers="<?= htmlspecialchars($result['result']) ?>">

                    <div class="flex flex-col md:flex-row md:items-start mb-4 border-b pb-4">
                        
                        <!-- Logo and Name -->
                        <div class="flex items-center mb-4 md:mb-0 md:mr-6 flex-grow">
                            <img src="<?= htmlspecialchars($path_prefix . $result['logo_url']) ?>" 
                                 alt="<?= htmlspecialchars($result['name']) ?> Logo" 
                                 class="w-16 h-16 object-cover rounded-full shadow-md mr-4 border-2 border-blue-100"
                                 onerror="this.onerror=null;this.src='https://placehold.co/64x64/E0F2FE/3B82F6?text=Loto'">

                            <div>
                                <h2 class="text-2xl md:text-3xl font-bold text-gray-900 mb-0">
                                    <?= htmlspecialchars($result['name']) ?>
                                </h2>
                                <p class="text-sm font-medium text-gray-500">
                                    Draw Date: 
                                    <span class="font-semibold text-gray-700"><?= format_draw_date($result['draw_date_utc']) ?></span>
                                </p>
                            </div>
                        </div>
                        
                        <!-- Status Badge -->
                        <div class="ml-0 md:ml-auto text-left md:text-right">
                             <span class="inline-block px-4 py-1 text-sm font-bold rounded-full bg-green-100 text-green-800 shadow-md">
                                DRAW ENDED
                            </span>
                        </div>
                    </div>

                    <!-- Winning Numbers Display -->
                    <div class="mb-6">
                        <h3 class="text-xl font-semibold text-gray-700 mb-3 flex items-center">
                            <i class="fa-solid fa-trophy text-yellow-500 mr-2"></i>
                            Winning Numbers
                        </h3>
                        <?= display_numbers($result['result']) ?>
                    </div>

                    <!-- Prize Details -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 pt-4 border-t border-gray-100">
                        <div class="flex items-center p-3 bg-gray-50 rounded-lg">
                            <i class="fa-solid fa-sack-dollar text-2xl text-yellow-600 mr-3"></i>
                            <div>
                                <p class="text-sm text-gray-500">Jackpot Prize Pool</p>
                                <p class="text-xl font-bold text-green-600"><?= htmlspecialchars($result['prize_pool']) ?></p>
                            </div>
                        </div>
                        <div class="flex items-center p-3 bg-gray-50 rounded-lg">
                            <i class="fa-solid fa-ticket-simple text-2xl text-blue-600 mr-3"></i>
                            <div>
                                <p class="text-sm text-gray-500">Ticket Price</p>
                                <p class="text-xl font-bold text-gray-700">$<?= number_format($result['ticket_price'] ?? 1.00, 2) ?></p>
                            </div>
                        </div>
                         <div class="flex items-center p-3 bg-gray-50 rounded-lg sm:col-span-2 md:col-span-1">
                            <i class="fa-solid fa-calendar-check text-2xl text-purple-600 mr-3"></i>
                            <div>
                                <p class="text-sm text-gray-500">Draw Completed</p>
                                <p class="text-xl font-bold text-gray-700"><?= date('h:i A', strtotime($result['draw_date_utc'])) ?> UTC</p>
                            </div>
                        </div>
                    </div>

                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
// --- JavaScript for Filtering and Ticket Checking ---

document.addEventListener('DOMContentLoaded', () => {
    const gameFilter = document.getElementById('game-filter');
    const ticketChecker = document.getElementById('ticket-checker');
    const resultsList = document.getElementById('results-list');
    const resultCards = document.querySelectorAll('.result-card');
    const checkResultsEl = document.getElementById('check-results');
    const checkMessageEl = document.getElementById('check-message');
    const checkComparisonEl = document.getElementById('check-comparison');

    /**
     * Handles the Game Filter logic
     */
    gameFilter?.addEventListener('change', (e) => {
        const selectedGameId = e.target.value;
        let count = 0;

        resultCards.forEach(card => {
            const cardGameId = card.dataset.gameId;

            if (selectedGameId === 'all' || cardGameId === selectedGameId) {
                card.style.display = 'block';
                count++;
            } else {
                card.style.display = 'none';
            }
        });
        
        // Update the 'Show All' option count dynamically if needed (optional, left out for simplicity)
    });

    /**
     * Handles the Ticket Checker logic
     */
    ticketChecker?.addEventListener('change', (e) => {
        const playDataString = e.target.value;
        
        if (!playDataString) {
            checkResultsEl.classList.add('hidden');
            return;
        }

        try {
            const playData = JSON.parse(playDataString);
            const userNumbers = playData.numbers.map(n => parseInt(n));
            const lotteryId = playData.lottery_id;

            // 1. Get winning numbers directly from the global map created by PHP
            const winningLotteryData = WINNING_RESULTS_MAP[lotteryId];
            
            if (!winningLotteryData) {
                // FIX: This error message is now much more unlikely since the map contains ALL results.
                checkMessageEl.textContent = 'Error: Winning numbers for this draw could not be found.';
                checkResultsEl.className = 'bg-red-100 border-l-4 border-red-500 text-red-800 p-4 rounded-lg shadow-inner mb-8';
                checkResultsEl.classList.remove('hidden');
                return;
            }

            const winningResult = JSON.parse(winningLotteryData.result);
            
            const mainWinners = winningResult.main_numbers.map(n => parseInt(n));
            const bonusWinners = winningResult.bonus_numbers ? winningResult.bonus_numbers.map(n => parseInt(n)) : [];

            // 2. Locate the corresponding result card on the page (it might be hidden by filter)
            const resultCard = document.querySelector(`.result-card[data-lottery-id="${lotteryId}"]`);
            if(resultCard) {
                // Highlight the winning card temporarily
                resultCard.style.boxShadow = '0 0 0 4px #10B981'; // Green ring
                setTimeout(() => {
                    resultCard.style.boxShadow = '';
                }, 3000);
            }

            // 3. Compare numbers
            // We use Set intersection to find matches easily
            const userSet = new Set(userNumbers);
            const mainWinnersSet = new Set(mainWinners);
            
            const matchedMain = [...userSet].filter(num => mainWinnersSet.has(num));
            // Bonus numbers in user play must be checked against bonus winning numbers
            // Assuming userNumbers contains both main and bonus numbers if a bonus was picked.
            // This is a simplification; a true lotto checker would need to know which of the user's numbers were meant for the bonus ball.
            // Since the user play JSON `up.numbers` is just a list, we check if any of the numbers match the winning bonus numbers.
            const bonusWinnersSet = new Set(bonusWinners);
            const matchedBonus = [...userSet].filter(num => bonusWinnersSet.has(num));
            
            // Filter the matchedBonus list to ensure they are unique matches
            const uniqueMatchedBonus = matchedBonus.filter(num => !mainWinnersSet.has(num));
            
            const totalMatches = matchedMain.length;
            const hasBonusMatch = uniqueMatchedBonus.length > 0;
            
            // 4. Update UI message
            let message = '';
            let comparisonHtml = `<span class="font-semibold">Your Numbers:</span> ${userNumbers.join(', ')}<br>`;
            
            if (totalMatches === mainWinners.length && (bonusWinners.length === 0 || uniqueMatchedBonus.length === bonusWinners.length)) {
                // Exact Jackpot match
                message = '🎉 CONGRATULATIONS! You won the Jackpot!';
                checkResultsEl.className = 'bg-green-100 border-l-4 border-green-500 text-green-800 p-4 rounded-lg shadow-inner mb-8';
            } else if (totalMatches > 0 || hasBonusMatch) {
                message = `Partial Match Found! You matched ${totalMatches} main numbers.`;
                if (hasBonusMatch) {
                    message += ` Plus, you matched ${uniqueMatchedBonus.length} bonus number(s)!`;
                }
                checkResultsEl.className = 'bg-yellow-100 border-l-4 border-yellow-500 text-yellow-800 p-4 rounded-lg shadow-inner mb-8';
            } else {
                message = 'Keep trying! You did not match any of the main winning numbers this time.';
                checkResultsEl.className = 'bg-red-100 border-l-4 border-red-500 text-red-800 p-4 rounded-lg shadow-inner mb-8';
            }
            
            comparisonHtml += `<span class="font-semibold">Matched Main:</span> ${matchedMain.join(', ') || 'None'}<br>`;
            if (bonusWinners.length > 0) {
                comparisonHtml += `<span class="font-semibold">Matched Bonus:</span> ${uniqueMatchedBonus.join(', ') || 'None'}`;
            }

            checkMessageEl.textContent = message;
            checkComparisonEl.innerHTML = comparisonHtml;
            checkResultsEl.classList.remove('hidden');

        } catch (error) {
            console.error("Error checking ticket:", error);
            checkMessageEl.textContent = 'An internal error occurred while processing your ticket.';
            checkResultsEl.className = 'bg-red-100 border-l-4 border-red-500 text-red-800 p-4 rounded-lg shadow-inner mb-8';
            checkResultsEl.classList.remove('hidden');
        }
    });

});
</script>

<?php 
// Assuming footer.php closes the body and html tags
include $path_prefix . 'includes/footer.php'; 
?>
