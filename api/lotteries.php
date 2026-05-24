<?php
// api/lotteries.php
// This is a mock API endpoint.
// In a real application, you would fetch this data from your database (`lotteries` table)
// or from a third-party lottery API provider.

header('Content-Type: application/json');

// Get current time in UTC to calculate draw countdown
$now = new DateTime('now', new DateTimeZone('UTC'));

$lotteries = [
    [
        "id" => 1,
        "name" => "Power Ball",
        "prize_pool" => "$376,000,000",
        "draw_date_utc" => "2025-10-29 22:00:00", // Example: Today at 10 PM UTC
        "logo_url" => "https://placehold.co/120x70/E21A2C/white?text=Power+Ball&font=roboto",
        "jackpot_details" => "+ PowerPlay"
    ],
    [
        "id" => 2,
        "name" => "Mega Millions",
        "prize_pool" => "$754,000,000",
        "draw_date_utc" => "2025-10-31 21:00:00", // Example: 2 days from now
        "logo_url" => "https://placehold.co/120x70/F8991D/white?text=Mega+Millions&font=roboto",
        "jackpot_details" => null
    ],
    [
        "id" => 3,
        "name" => "Euro Millions",
        "prize_pool" => "€75,000,000",
        "draw_date_utc" => "2025-10-31 19:00:00", // Example: 2 days from now
        "logo_url" => "https://placehold.co/120x70/003399/white?text=Euro+Millions&font=roboto",
        "jackpot_details" => "200 x €500 + 2,000 x €50"
    ],
    [
        "id" => 4,
        "name" => "UK Lotto",
        "prize_pool" => "£12,300,000",
        "draw_date_utc" => "2025-10-30 20:00:00", // Example: 1 day from now
        "logo_url" => "https://placehold.co/120x70/003478/white?text=UK+Lotto&font=roboto",
        "jackpot_details" => "Must Be WON Jackpot"
    ],
    [
        "id" => 5,
        "name" => "Thunder Ball",
        "prize_pool" => "£500,000",
        "draw_date_utc" => "2025-10-29 19:30:00", // Example: Today at 7:30 PM UTC
        "logo_url" => "https://placehold.co/120x70/673AB7/white?text=Thunder+Ball&font=roboto",
        "jackpot_details" => null
    ],
    [
        "id" => 6,
        "name" => "BonoLoto",
        "prize_pool" => "€1,800,000",
        "draw_date_utc" => "2025-10-30 20:00:00", // Example: 1 day from now
        "logo_url" => "https://placehold.co/120x70/009688/white?text=BonoLoto&font=roboto",
        "jackpot_details" => null
    ]
];

// Calculate countdowns
foreach ($lotteries as &$lotto) {
    $draw_date = new DateTime($lotto['draw_date_utc'], new DateTimeZone('UTC'));
    $interval = $now->diff($draw_date);
    
    if ($draw_date < $now) {
         $lotto['countdown'] = "Draw in progress";
    } else {
        $lotto['countdown'] = $interval->format('%a day %H:%I:%S');
    }
}

echo json_encode($lotteries);
?>
