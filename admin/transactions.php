<?php
// admin/transactions.php
include_once 'includes/header.php'; // session_start + $conn

// --- Pagination Setup ---
$limit = 5; // Rows per page (changed from 25 to 5)
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// --- Handle filtering/search ---
$filter = $_GET['filter'] ?? 'all'; // all, deposits, withdrawals, wins, losses
$search = trim($_GET['search'] ?? '');

// --- Build query conditions ---
$where = [];
$having = [];

// Base condition: User must have at least one transaction OR one play
$where[] = "(t.id IS NOT NULL OR up.id IS NOT NULL)";

if ($filter === 'deposits') $where[] = "t.type='deposit'";
elseif ($filter === 'withdrawals') $where[] = "t.type='withdrawal'";
elseif ($filter === 'wins') $where[] = "up.status='won'";
elseif ($filter === 'losses') $where[] = "up.status='lost'";

if ($search) {
    $searchEsc = $conn->real_escape_string($search);
    $where[] = "(u.username LIKE '%$searchEsc%' OR u.email LIKE '%$searchEsc%')";
}

$whereSQL = $where ? "WHERE " . implode(" AND ", $where) : "";

// --- Get total count for pagination ---
// We need to count unique users who match the criteria
$total_result = $conn->query("
    SELECT COUNT(DISTINCT u.id) AS total
    FROM users u
    LEFT JOIN transactions t ON t.user_id = u.id
    LEFT JOIN user_plays up ON up.user_id = u.id
    $whereSQL
");
$total_rows = $total_result->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total_rows / $limit);

// --- Fetch paginated data ---
// This query now fetches user-centric data, summarizing their transactions and plays
$query = "
    SELECT 
        u.id AS user_id,
        u.username,
        u.email,
        u.balance,
        u.created_at AS user_since,
        (SELECT COUNT(id) FROM transactions WHERE user_id = u.id AND type = 'deposit' AND status = 'completed') AS total_deposits,
        (SELECT COUNT(id) FROM transactions WHERE user_id = u.id AND type = 'withdrawal' AND status = 'completed') AS total_withdrawals,
        (SELECT COUNT(id) FROM user_plays WHERE user_id = u.id AND status = 'won') AS total_wins,
        (SELECT COUNT(id) FROM user_plays WHERE user_id = u.id AND status = 'lost') AS total_losses
    FROM users u
    LEFT JOIN transactions t ON t.user_id = u.id
    LEFT JOIN user_plays up ON up.user_id = u.id
    $whereSQL
    GROUP BY u.id
    ORDER BY u.created_at DESC
    LIMIT $limit OFFSET $offset
";
$result = $conn->query($query);
?>

<div class="flex justify-between items-center mb-4">
    <h2 class="text-2xl font-bold">User Activity Summary</h2>
</div>

<!-- Tabs -->
<div class="flex flex-wrap mb-4 gap-2">
    <?php
    $tabs = ['all' => 'All Users', 'deposits' => 'Depositors', 'withdrawals' => 'Withdrawers', 'wins' => 'Winners', 'losses' => 'Losers'];
    foreach ($tabs as $key => $label) :
        $active = $filter === $key ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300';
    ?>
        <a href="?filter=<?= $key ?>" class="px-4 py-2 rounded <?= $active ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>

<!-- Search -->
<form method="get" class="mb-4 flex flex-wrap gap-2">
    <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
    <input type="text" name="search" placeholder="Search by username or email" value="<?= htmlspecialchars($search) ?>" class="border px-3 py-2 rounded w-full sm:w-auto flex-1">
    <button type="submit" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded">Search</button>
</form>

<div class="overflow-x-auto">
    <table class="min-w-full bg-white border rounded-lg shadow-md">
        <thead class="bg-gray-100 text-gray-700 uppercase text-sm">
            <tr>
                <th class="py-3 px-4 border-b">User (ID)</th>
                <th class="py-3 px-4 border-b">Email</th>
                <th class="py-3 px-4 border-b">Balance</th>
                <th class="py-3 px-4 border-b">Deposits</th>
                <th class="py-3 px-4 border-b">Withdrawals</th>
                <th class="py-3 px-4 border-b">Wins</th>
                <th class="py-3 px-4 border-b">Losses</th>
                <th class="py-3 px-4 border-b">User Since</th>
                <th class="py-3 px-4 border-b">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0) : ?>
                <?php while ($row = $result->fetch_assoc()) : ?>
                    <tr class="hover:bg-gray-50">
                        <td class="py-2 px-4 border-b"><?= htmlspecialchars($row['username']) ?> (<?= $row['user_id'] ?>)</td>
                        <td class="py-2 px-4 border-b"><?= htmlspecialchars($row['email']) ?></td>
                        <td class="py-2 px-4 border-b">₦<?= number_format($row['balance'], 2) ?></td>
                        <td class="py-2 px-4 border-b"><?= $row['total_deposits'] ?></td>
                        <td class="py-2 px-4 border-b"><?= $row['total_withdrawals'] ?></td>
                        <td class="py-2 px-4 border-b"><?= $row['total_wins'] ?></td>
                        <td class="py-2 px-4 border-b"><?= $row['total_losses'] ?></td>
                        <td class="py-2 px-4 border-b"><?= date('Y-m-d', strtotime($row['user_since'])) ?></td>
                        <td class="py-2 px-4 border-b">
                            <!-- We can link to a user detail page later -->
                            <a href="user_details.php?user_id=<?= $row['user_id'] ?>" class="text-blue-500 hover:text-blue-700">Details</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else : ?>
                <tr>
                    <td colspan="9" class="text-center py-4">No users found matching criteria</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<div class="flex justify-center mt-6 space-x-2">
    <?php if ($page > 1) : ?>
        <a href="?filter=<?= $filter ?>&search=<?= urlencode($search) ?>&page=<?= $page - 1 ?>" class="px-3 py-1 bg-gray-200 rounded hover:bg-gray-300">&laquo; Prev</a>
    <?php endif; ?>
    <?php
    // Simple pagination (max 7 links)
    $start = max(1, $page - 3);
    $end = min($total_pages, $page + 3);

    if ($start > 1) echo '<a href="?filter='.$filter.'&search='.urlencode($search).'&page=1" class="px-3 py-1 rounded bg-gray-200 hover:bg-gray-300">1</a><span class="px-3 py-1">...</span>';

    for ($i = $start; $i <= $end; $i++) : ?>
        <a href="?filter=<?= $filter ?>&search=<?= urlencode($search) ?>&page=<?= $i ?>" class="px-3 py-1 rounded <?= $i == $page ? 'bg-blue-500 text-white' : 'bg-gray-200 hover:bg-gray-300' ?>"><?= $i ?></a>
    <?php endfor; ?>
    
    <?php if ($end < $total_pages) echo '<span class="px-3 py-1">...</span><a href="?filter='.$filter.'&search='.urlencode($search).'&page='.$total_pages.'" class="px-3 py-1 rounded bg-gray-200 hover:bg-gray-300">'.$total_pages.'</a>';
    ?>

    <?php if ($page < $total_pages) : ?>
        <a href="?filter=<?= $filter ?>&search=<?= urlencode($search) ?>&page=<?= $page + 1 ?>" class="px-3 py-1 bg-gray-200 rounded hover:bg-gray-300">Next &raquo;</a>
    <?php endif; ?>
</div>

<?php include_once 'includes/footer.php'; ?>