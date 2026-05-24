<?php
// api/lock_lottery.php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../config/db.php'; // adjust path to your db connection

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !isset($input['id'])) {
    echo json_encode(['status'=>'error','message'=>'Missing id']);
    exit;
}
$id = intval($input['id']);
if ($id <= 0) {
    echo json_encode(['status'=>'error','message'=>'Invalid id']);
    exit;
}

try {
    // Only update if not already ended
    $stmt = $pdo->prepare("UPDATE lotteries SET status = 'ended' WHERE id = ? AND status != 'ended'");
    $stmt->execute([$id]);

    echo json_encode(['status'=>'ok','message'=>'Locked if needed']);
} catch (Exception $e) {
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
