<?php
include_once './includes/header.php'; // Use new header

// Get filter
$status_filter = $_GET['filter'] ?? 'all';
$where_clause_sql = '';
if ($status_filter != 'all') {
    // FIX: Build the WHERE clause as a string first
    $where_clause_sql = "WHERE up.status = ?";
}

// Fetch plays with user and lottery info
// FIX: Concatenate the SQL string
$sql = "SELECT up.*, u.username, l.name AS lottery_name
        FROM user_plays up
        JOIN users u ON up.user_id = u.id
        JOIN lotteries l ON up.lottery_id = l.id " .
       $where_clause_sql .
       " ORDER BY up.created_at DESC";

// Prepare the statement
$stmt = $conn->prepare($sql);

if ($status_filter != 'all') {
    // Bind the parameter only if the clause exists
    $stmt->bind_param("s", $status_filter);
}

$stmt->execute();
$plays_result = $stmt->get_result();

?>
<!-- The page content starts here, after the header -->

<h2 class="text-2xl font-bold mb-4">All User Plays</h2>

<!-- Filter Links -->
<div class="flex space-x-4 mb-4">
    <a href="plays.php?filter=all" class="<?= $status_filter == 'all' ? 'font-bold text-blue-600 border-b-2 border-blue-600' : 'text-gray-600' ?>">All</a>
    <a href="plays.php?filter=pending" class="<?= $status_filter == 'pending' ? 'font-bold text-blue-600 border-b-2 border-blue-600' : 'text-gray-600' ?>">Pending</a>
    <a href="plays.php?filter=won" class="<?= $status_filter == 'won' ? 'font-bold text-blue-600 border-b-2 border-blue-600' : 'text-gray-600' ?>">Won</a>
    <a href="plays.php?filter=lost" class="<?= $status_filter == 'lost' ? 'font-bold text-blue-600 border-b-2 border-blue-600' : 'text-gray-600' ?>">Lost</a>
</div>

<div class="overflow-x-auto bg-white shadow-lg rounded-lg">
    <table class="min-w-full table-auto">
        <thead class="bg-gray-50">
            <tr class="border-b border-gray-200">
                <th class="p-3 text-left text-sm font-semibold text-gray-600">User</th>
                <th class="p-3 text-left text-sm font-semibold text-gray-600">Lottery</th>
                <th class="p-3 text-left text-sm font-semibold text-gray-600">Ticket ID</th>
                <th class="p-3 text-left text-sm font-semibold text-gray-600">Numbers</th>
                <th class="p-3 text-left text-sm font-semibold text-gray-600">Status</th>
                <th class="p-3 text-right text-sm font-semibold text-gray-600">Prize</th>
                <th class="p-3 text-left text-sm font-semibold text-gray-600">Date Played</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            <?php if ($plays_result->num_rows > 0): ?>
                <?php while ($play = $plays_result->fetch_assoc()): 
                    $status_color = 'text-gray-600';
                    if ($play['status'] == 'won') $status_color = 'text-green-600 font-bold';
                    if ($play['status'] == 'lost') $status_color = 'text-red-600';
                    if ($play['status'] == 'pending') $status_color = 'text-yellow-600';
                ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="p-3 text-sm text-gray-800"><?= htmlspecialchars($play['username']) ?></td>
                    <td class="p-3 text-sm text-gray-800"><?= htmlspecialchars($play['lottery_name']) ?></td>
                    <td class="p-3 text-sm text-gray-500 font-mono"><?= htmlspecialchars($play['ticket_id']) ?></td>
                    <td class="p-3 text-sm text-gray-800 font-mono">
                        <?php 
                        $numbers = json_decode($play['numbers']);
                        echo is_array($numbers) ? htmlspecialchars(implode(', ', $numbers)) : 'Invalid Data';
                        ?>
                    </td>
                    <td class="p-3 text-sm <?= $status_color ?>"><?= ucfirst(htmlspecialchars($play['status'])) ?></td>
                    <td class="p-3 text-right text-sm font-semibold <?= $play['prize_amount'] > 0 ? 'text-green-600' : 'text-gray-500' ?>">
                        $<?= number_format($play['prize_amount'], 2) ?>
                    </td>
                    <td class="p-3 text-sm text-gray-500"><?= date('M d, Y H:i', strtotime($play['created_at'])) ?></td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="text-center p-6 text-gray-500">No plays found for this filter.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include_once './includes/footer.php'; // Use new footer ?>

