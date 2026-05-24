<?php
session_start();
require_once './includes/db.php';

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username=? AND role='admin'");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if($admin && hash('sha256', $password) === $admin['password_hash']){
        // Login successful
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        header("Location: index.php");
        exit;
    } else {
        header("Location: login.php?error=Invalid+username+or+password");
        exit;
    }
} else {
    header("Location: login.php");
    exit;
}
