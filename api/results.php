<?php
// api/results.php
// Fetches all lottery results from the database.

// This file MUST be in the /api/ folder
// It's accessed by results.php (in /pages/) using ../api/results.php

include_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

$results = [];

$sql = "SELECT id, lottery_name, logo_url, banner_url, draw_no, draw_date, main_numbers, bonus_numbers, jackpot_amount FROM lottery_results ORDER BY draw_date DESC";

$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Decode the JSON strings
        $row['main_numbers'] = json_decode($row['main_numbers']);
        
        if ($row['bonus_numbers']) {
            $row['bonus_numbers'] = json_decode($row['bonus_numbers'], true); // true for assoc array
        } else {
            $row['bonus_numbers'] = []; // Ensure it's an empty array
        }
        
        $results[] = $row;
    }
    $result->free();
    echo json_encode($results);
} else {
    // Send an error response
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch lottery results: ' . $conn->error]);
}

$conn->close();
?>

