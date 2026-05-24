<?php
include_once './includes/header.php'; // Includes session_start and db connection

$message = '';
$error = '';

// --- Handle Approve/Reject Actions ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_id'])) {
    
    $request_id = (int)$_POST['request_id'];
    $user_id = (int)$_POST['user_id'];
    $amount = (float)$_POST['amount'];
    $action = $_POST['action'];

    if ($action == 'approve') {
        // --- APPROVE LOGIC ---
        // Just update the status to 'completed'
        $stmt = $conn->prepare("UPDATE transactions SET status = 'completed', updated_at = NOW() WHERE id = ? AND status = 'pending'");
        $stmt->bind_param("i", $request_id);
        
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $message = "Request #$request_id approved successfully.";
        } else {
            $error = "Failed to approve request #$request_id. It might already be processed.";
        }
        $stmt->close();

    } elseif ($action == 'reject') {
        // --- REJECT LOGIC ---
        // 1. Start transaction
        $conn->begin_transaction();
        try {
            // 2. Set transaction status to 'cancelled'
            $stmt_trans = $conn->prepare("UPDATE transactions SET status = 'cancelled', updated_at = NOW() WHERE id = ? AND status = 'pending'");
            $stmt_trans->bind_param("i", $request_id);
            $stmt_trans->execute();
            
            if ($stmt_trans->affected_rows == 0) {
                throw new Exception("Request already processed.");
            }
            $stmt_trans->close();

            // 3. Refund the money to the user's balance
            $stmt_user = $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
            $stmt_user->bind_param("di", $amount, $user_id);
            $stmt_user->execute();
            $stmt_user->close();

            // 4. Commit
            $conn->commit();
            $message = "Request #$request_id rejected. $" . number_format($amount, 2) . " has been refunded to the user.";

        } catch (Exception $e) {
            // 5. Rollback on error
            $conn->rollback();
            $error = "Error rejecting request: " . $e->getMessage();
        }
    }
}

// --- Fetch all withdrawal requests ---
$query = "SELECT t.id, t.user_id, t.amount, t.status, t.method, t.details, t.created_at, 
                 u.first_name, u.last_name, u.email, u.balance
          FROM transactions t
          JOIN users u ON t.user_id = u.id
          WHERE t.type = 'withdrawal'
          ORDER BY t.created_at DESC";

$result = $conn->query($query);
$requests = $result->fetch_all(MYSQLI_ASSOC);
?>

<h2 class="text-2xl font-bold mb-4">Manage Withdrawal Requests</h2>

<?php if ($message): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
        <span class="block sm:inline"><?= $message ?></span>
    </div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
        <span class="block sm:inline"><?= $error ?></span>
    </div>
<?php endif; ?>

<div class="bg-white p-6 rounded-lg shadow-md">
    <h3 class="text-xl font-semibold mb-4">All Withdrawal Requests</h3>
    <div class="overflow-x-auto">
        <table class="min-w-full table-auto">
            <thead class="bg-gray-50">
                <tr class="border-b">
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">User Details</th>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Request Details</th>
                    <th class="p-3 text-left text-sm font-semibold text-gray-600">Payment Info</th>
                    <th class="p-3 text-center text-sm font-semibold text-gray-600">Status</th>
                    <th class="p-3 text-center text-sm font-semibold text-gray-600">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <?php if (count($requests) > 0): ?>
                    <?php foreach ($requests as $req): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="p-3 align-top">
                                <div class="font-semibold text-gray-800"><?= htmlspecialchars($req['first_name'] . ' ' . $req['last_name']) ?></div>
                                <div class="text-sm text-gray-600"><?= htmlspecialchars($req['email']) ?></div>
                                <div class="text-sm text-blue-600 font-medium">Balance: $<?= number_format($req['balance'], 2) ?></div>
                            </td>

                            <td class="p-3 align-top">
                                <div class="font-bold text-lg text-red-600">$<?= number_format($req['amount'], 2) ?></div>
                                <div class="text-sm text-gray-700">Method: <strong><?= htmlspecialchars($req['method']) ?></strong></div>
                                <div class="text-sm text-gray-500">Date: <?= date('M d, Y H:i', strtotime($req['created_at'])) ?></div>
                            </td>

                            <td class="p-3 align-top text-sm text-gray-700">
                                <?php
                                $details = json_decode($req['details'], true);
                                if (json_last_error() === JSON_ERROR_NONE && is_array($details)) {
                                    foreach ($details as $key => $value) {
                                        if (!empty($value)) {
                                            echo '<div><strong>' . htmlspecialchars(ucfirst(str_replace("_", " ", $key))) . ':</strong> ' . htmlspecialchars($value) . '</div>';
                                        }
                                    }
                                } else {
                                    echo htmlspecialchars($req['details']);
                                }
                                ?>
                            </td>

                            <td class="p-3 align-top text-center">
                                <?php
                                $status_color = 'bg-gray-100 text-gray-700';
                                if ($req['status'] == 'pending') $status_color = 'bg-yellow-100 text-yellow-700';
                                if ($req['status'] == 'completed') $status_color = 'bg-green-100 text-green-700';
                                if ($req['status'] == 'cancelled') $status_color = 'bg-red-100 text-red-700';
                                ?>
                                <span class="px-3 py-1 text-xs font-semibold <?= $status_color ?> rounded-full">
                                    <?= ucfirst($req['status']) ?>
                                </span>
                            </td>

                            <td class="p-3 align-top text-center">
                                <?php if ($req['status'] == 'pending'): ?>
                                    <div class="flex flex-col gap-2">
                                        <form action="withdrawals.php" method="POST" onsubmit="return confirm('Are you sure you want to APPROVE this withdrawal?');">
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                            <input type="hidden" name="user_id" value="<?= $req['user_id'] ?>">
                                            <input type="hidden" name="amount" value="<?= $req['amount'] ?>">
                                            <button type="submit" class="w-full bg-green-500 text-white px-3 py-1 rounded-md text-sm font-semibold hover:bg-green-600">
                                                <i class="fa-solid fa-check"></i> Approve
                                            </button>
                                        </form>
                                        
                                        <form action="withdrawals.php" method="POST" onsubmit="return confirm('Are you sure you want to REJECT this withdrawal? The funds will be returned to the user.');">
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                            <input type="hidden" name="user_id" value="<?= $req['user_id'] ?>">
                                            <input type="hidden" name="amount" value="<?= $req['amount'] ?>">
                                            <button type="submit" class="w-full bg-red-500 text-white px-3 py-1 rounded-md text-sm font-semibold hover:bg-red-600">
                                                <i class="fa-solid fa-times"></i> Reject
                                            </button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="text-sm text-gray-500">Processed</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="p-3 text-center text-gray-500">No withdrawal requests found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once './includes/footer.php'; ?>