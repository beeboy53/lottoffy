<?php
// auth/login_process.php
session_start();
require_once __DIR__ . '/../config/db.php';

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_or_email = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Basic validation
    if (empty($username_or_email) || empty($password)) {
        $_SESSION['error'] = 'Please enter both username/email and password.';
        header('Location: ../pages/login.php');
        exit;
    }

    // Prepare query to find user by username OR email
    $stmt = $conn->prepare("SELECT id, username, email, password_hash, balance, reward_points, free_play FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username_or_email, $username_or_email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $_SESSION['error'] = 'No account found with that username or email.';
        header('Location: ../pages/login.php');
        exit;
    }

    $user = $result->fetch_assoc();

    // Verify password
    if (!password_verify($password, $user['password_hash'])) {
        $_SESSION['error'] = 'Incorrect password. Please try again.';
        header('Location: ../pages/login.php');
        exit;
    }

    // Login successful — set session variables
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['balance'] = (float)$user['balance'];
    $_SESSION['reward_points'] = (int)$user['reward_points'];
    $_SESSION['free_play'] = (int)$user['free_play'];

    // --- QUICK FIX: Commented out lines causing the fatal error ---
    // If you import the updated lotoffy.sql file, you can uncomment these lines.
    /*
    $login_time = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $log_stmt = $conn->prepare("UPDATE users SET last_login = ?, last_ip = ? WHERE id = ?");
    $log_stmt->bind_param("ssi", $login_time, $ip, $user['id']);
    $log_stmt->execute();
    $log_stmt->close();
    */
    // --- End of fix ---

    // Redirect to homepage
    header('Location: ../index.php');
    exit;
}

// Fallback if accessed directly
header('Location: ../pages/login.php');
exit;
?>
