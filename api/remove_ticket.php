<?php
session_start();
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$ticket_id = $data['ticket_id'] ?? null;

if (!$ticket_id) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
    exit;
}

if (!isset($_SESSION['cart'])) {
    echo json_encode(['status' => 'error', 'message' => 'Cart not found']);
    exit;
}

$_SESSION['cart'] = array_filter($_SESSION['cart'], fn($item) => $item['ticket_id'] !== $ticket_id);

echo json_encode(['status' => 'success', 'message' => 'Ticket removed']);
