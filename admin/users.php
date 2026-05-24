<?php
include_once './includes/header.php'; // Includes session_start and db connection

// Fetch all users based on your table structure
$result = $conn->query("SELECT id, first_name, last_name, username, email, balance, role, created_at FROM users ORDER BY created_at DESC");
$users = $result->fetch_all(MYSQLI_ASSOC);
?>

<h2 class="text-2xl font-bold mb-4">Manage Users</h2>

<div class="bg-white p-6 rounded-lg shadow-md">
    <h3 class="text-xl font-semibold mb-4">All Registered Users</h3>
    <div class="overflow-x-auto">
        <table class="min-w-full table-auto">
            <thead class="bg-gray-50">
                <tr class="border-b">
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">User</th>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Contact</th>
                    <th class="p-3 text-right text-sm font-semibold text-gray-600">Balance</th>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Role</th>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Joined</th>
                    <th class="p-3 text-center text-sm font-semibold text-gray-600">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <?php if (count($users) > 0): ?>
                    <?php foreach ($users as $user): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="p-3">
                                <div class="font-semibold text-gray-800"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></div>
                                <div class="text-sm text-gray-600">@<?= htmlspecialchars($user['username']) ?></div>
                            </td>
                            <td class="p-3 text-sm text-gray-700"><?= htmlspecialchars($user['email']) ?></td>
                            <td class="p-3 text-right text-gray-800 font-semibold">$<?= number_format($user['balance'], 2) ?></td>
                            <td class="p-3 text-sm">
                                <?php if($user['role'] == 'admin'): ?>
                                    <span class="px-2 py-1 text-xs font-semibold bg-blue-100 text-blue-700 rounded-full">Admin</span>
                                <?php else: ?>
                                    <span class="px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded-full">User</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-3 text-sm text-gray-600"><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                            <td class="p-3 text-center">
                                <a href="#" class="bg-blue-500 text-white px-3 py-1 rounded-md text-sm font-semibold hover:bg-blue-600 opacity-50 cursor-not-allowed" aria-disabled="true">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="p-3 text-center text-gray-500">No users found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once './includes/footer.php'; ?>

