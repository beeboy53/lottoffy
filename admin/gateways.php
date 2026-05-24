<?php
include_once './includes/header.php'; // Includes session_start and $conn
$msg = '';

// Handle Update
if (isset($_POST['action']) && $_POST['action'] == 'update_gateway') {
    $id = (int)$_POST['id'];
    $display_name = $_POST['display_name'];
    $is_active = (int)$_POST['is_active'];
    $mode = $_POST['mode'];
    
    // Encode keys as JSON
    $test_keys = json_encode([
        'key_id' => $_POST['test_key_id'] ?? '',
        'key_secret' => $_POST['test_key_secret'] ?? ''
    ]);
    $live_keys = json_encode([
        'key_id' => $_POST['live_key_id'] ?? '',
        'key_secret' => $_POST['live_key_secret'] ?? ''
    ]);

    $stmt = $conn->prepare(
        "UPDATE payment_gateways SET 
         display_name = ?, is_active = ?, mode = ?, 
         test_keys = ?, live_keys = ?
         WHERE id = ?"
    );
    $stmt->bind_param(
        "sisssi",
        $display_name,
        $is_active,
        $mode,
        $test_keys,
        $live_keys,
        $id
    );

    if($stmt->execute()) {
        $msg = "Gateway updated successfully!";
    } else {
        $msg = "Error: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch all gateways
$gateways_result = $conn->query("SELECT * FROM payment_gateways ORDER BY name ASC");
$gateways = $gateways_result->fetch_all(MYSQLI_ASSOC);

// Get gateway to edit (if ID is in URL)
$gateway_to_edit = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    $stmt = $conn->prepare("SELECT * FROM payment_gateways WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $gateway_to_edit = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Decode keys for edit form
    $gateway_to_edit['test_keys'] = json_decode($gateway_to_edit['test_keys'], true) ?? [];
    $gateway_to_edit['live_keys'] = json_decode($gateway_to_edit['live_keys'], true) ?? [];
}
?>

<?php if ($msg): ?>
    <div class='mb-4 p-3 bg-green-200 text-green-800 rounded'><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<?php if ($gateway_to_edit): ?>
<!-- EDIT FORM -->
<div class="bg-white p-6 rounded-lg shadow-md max-w-2xl mx-auto">
    <h2 class="text-2xl font-bold mb-4">Edit Gateway: <?= htmlspecialchars($gateway_to_edit['display_name']) ?></h2>
    <form method="POST" action="gateways.php" class="space-y-4">
        <input type="hidden" name="action" value="update_gateway">
        <input type="hidden" name="id" value="<?= $gateway_to_edit['id'] ?>">

        <label class="block">
            <span class="text-gray-700">Display Name</span>
            <input type="text" name="display_name" value="<?= htmlspecialchars($gateway_to_edit['display_name']) ?>" required class="w-full mt-1 p-2 border rounded-md">
        </label>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <label class="block">
                <span class="text-gray-700">Is Active?</span>
                <select name="is_active" class="w-full mt-1 p-2 border rounded-md">
                    <option value="1" <?= $gateway_to_edit['is_active'] == 1 ? 'selected' : '' ?>>Yes (Visible to users)</option>
                    <option value="0" <?= $gateway_to_edit['is_active'] == 0 ? 'selected' : '' ?>>No (Hidden)</option>
                </select>
            </label>
            <label class="block">
                <span class="text-gray-700">Mode</span>
                <select name="mode" class="w-full mt-1 p-2 border rounded-md">
                    <option value="test" <?= $gateway_to_edit['mode'] == 'test' ? 'selected' : '' ?>>Test Mode</option>
                    <option value="live" <?= $gateway_to_edit['mode'] == 'live' ? 'selected' : '' ?>>Live Mode</option>
                </select>
            </label>
        </div>

        <div class="bg-yellow-50 border border-yellow-300 p-4 rounded-md">
            <h3 class="font-semibold text-yellow-800">Test Keys</h3>
            <label class="block mt-2">
                <span class="text-gray-700">Key ID</span>
                <input type="text" name="test_key_id" value="<?= htmlspecialchars($gateway_to_edit['test_keys']['key_id'] ?? '') ?>" class="w-full mt-1 p-2 border rounded-md">
            </label>
            <label class="block mt-2">
                <span class="text-gray-700">Key Secret</span>
                <input type="password" name="test_key_secret" value="<?= htmlspecialchars($gateway_to_edit['test_keys']['key_secret'] ?? '') ?>" class="w-full mt-1 p-2 border rounded-md">
            </label>
        </div>

        <div class="bg-green-50 border border-green-300 p-4 rounded-md">
            <h3 class="font-semibold text-green-800">Live Keys</h3>
            <label class="block mt-2">
                <span class="text-gray-700">Key ID</span>
                <input type="text" name="live_key_id" value="<?= htmlspecialchars($gateway_to_edit['live_keys']['key_id'] ?? '') ?>" class="w-full mt-1 p-2 border rounded-md">
            </label>
            <label class="block mt-2">
                <span class="text-gray-700">Key Secret</span>
                <input type="password" name="live_key_secret" value="<?= htmlspecialchars($gateway_to_edit['live_keys']['key_secret'] ?? '') ?>" class="w-full mt-1 p-2 border rounded-md">
            </label>
        </div>

        <div class="flex gap-4">
            <button type="submit" class="w-full bg-blue-600 text-white px-5 py-3 rounded-md font-semibold hover:bg-blue-700">Update Gateway</button>
            <a href="gateways.php" class="w-full text-center bg-gray-200 text-gray-800 px-5 py-3 rounded-md font-semibold hover:bg-gray-300">Cancel</a>
        </div>
    </form>
</div>

<?php else: ?>
<!-- GATEWAY LIST -->
<div class="bg-white p-6 rounded-lg shadow-md">
    <h2 class="text-2xl font-bold mb-4">Manage Payment Gateways</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full table-auto">
            <thead class="bg-gray-50">
                <tr class="border-b">
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Gateway</th>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Status</th>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Mode</th>
                    <th class="p-3 text-center text-sm font-semibold text-gray-600">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <?php foreach ($gateways as $gateway): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="p-3 font-semibold text-gray-800"><?= htmlspecialchars($gateway['display_name']) ?></td>
                        <td class="p-3 text-sm">
                            <?php if ($gateway['is_active']): ?>
                                <span class="px-2 py-1 text-xs font-semibold bg-green-100 text-green-700 rounded-full">Active</span>
                            <?php else: ?>
                                <span class="px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded-full">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-3 text-sm">
                            <?php if ($gateway['mode'] == 'live'): ?>
                                <span class="px-2 py-1 text-xs font-semibold bg-red-100 text-red-700 rounded-full">LIVE</span>
                            <?php else: ?>
                                <span class="px-2 py-1 text-xs font-semibold bg-yellow-100 text-yellow-700 rounded-full">Test</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-3 text-center">
                            <a href="gateways.php?edit_id=<?= $gateway['id'] ?>" class="bg-yellow-400 text-white px-3 py-1 rounded-md text-sm font-semibold hover:bg-yellow-500">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include_once './includes/footer.php'; ?>
