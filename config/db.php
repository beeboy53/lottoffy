<?php
// config/db.php

// Start the session on every page that includes this
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'lotoffy');

// Create connection
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- MOCK USER SESSION FOR TESTING ---
// To test the "logged in" view, uncomment the lines below.
// This simulates a user being logged in.
/*
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'Awwal Malik';
$_SESSION['balance'] = 0.00;
$_SESSION['reward_points'] = 24;
$_SESSION['free_play'] = 0;
*/
// To test "logged out", make sure the lines above are commented out.
// You would remove this mock data once your login system is built.
?>
