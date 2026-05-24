<?php
// admin/includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- FIX: This prefix must match your project folder ---
$admin_prefix = '/lottoffy/admin/';

// Use the main site's database connection
require_once __DIR__ . '/../../config/db.php';

// Mock admin login, uncomment your real check
// if(!isset($_SESSION['admin_id'])){
//     header("Location: {$admin_prefix}login.php"); // Updated login redirect
//     exit;
// }

// Get current page for active link
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lottoffy Admin Panel</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="bg-gray-100">
<div class="min-h-screen flex">
    <!-- Sidebar -->
    <aside class="w-64 bg-gray-800 text-white p-4 fixed top-0 left-0 h-full md:relative md:flex flex-col z-20 -translate-x-full md:translate-x-0 transition-transform duration-300" id="admin-sidebar">
        <!-- LINK UPDATED -->
        <a href="<?= $admin_prefix ?>index.php" class="text-2xl font-bold mb-6 block">Lottoffy Admin</a>
        
        <nav class="space-y-2 flex-1">
            <!-- LINK UPDATED -->
            <a href="<?= $admin_prefix ?>index.php" class="flex items-center gap-2 px-3 py-2 <?= $current_page == 'index.php' ? 'bg-blue-600' : 'hover:bg-gray-700' ?> rounded-md">
                <i class="fa-solid fa-tachometer-alt fa-fw"></i> Dashboard
            </a>
            
            <!-- LINK UPDATED -->
            <a href="<?= $admin_prefix ?>users.php" class="flex items-center gap-2 px-3 py-2 <?= $current_page == 'users.php' ? 'bg-blue-600' : 'hover:bg-gray-700' ?> rounded-md">
                <i class="fa-solid fa-users-cog fa-fw"></i> Users
            </a>
            
            <!-- LINK UPDATED -->
            <a href="<?= $admin_prefix ?>gateways.php" class="flex items-center gap-2 px-3 py-2 <?= $current_page == 'gateways.php' ? 'bg-blue-600' : 'hover:bg-gray-700' ?> rounded-md">
                <i class="fa-solid fa-credit-card fa-fw"></i> Gateways
            </a>
            
            <!-- LINK UPDATED -->
            <a href="<?= $admin_prefix ?>games.php" class="flex items-center gap-2 px-3 py-2 <?= $current_page == 'games.php' ? 'bg-blue-600' : 'hover:bg-gray-700' ?> rounded-md">
                <i class="fa-solid fa-gamepad fa-fw"></i> Games
            </a>
            <!-- LINK UPDATED -->
            <a href="<?= $admin_prefix ?>lotteries.php" class="flex items-center gap-2 px-3 py-2 <?= $current_page == 'lotteries.php' ? 'bg-blue-600' : 'hover:bg-gray-700' ?> rounded-md">
                <i class="fa-solid fa-ticket fa-fw"></i> Lotteries
            </a>
            <!-- LINK UPDATED -->
            <a href="<?= $admin_prefix ?>results.php" class="flex items-center gap-2 px-3 py-2 <?= $current_page == 'results.php' ? 'bg-blue-600' : 'hover:bg-gray-700' ?> rounded-md">
                <i class="fa-solid fa-list-check fa-fw"></i> Results
            </a>
            <a href="<?= $admin_prefix ?>withdrawals.php" class="flex items-center gap-2 px-3 py-2 <?= $current_page == 'withdrawal.php' ? 'bg-blue-600' : 'hover:bg-gray-700' ?> rounded-md">
    <i class="fa-solid fa-hand-holding-dollar fa-fw"></i> Withdrawals
</a>
<a href="<?= $admin_prefix ?>transactions.php" class="flex items-center gap-2 px-3 py-2 <?= $current_page == 'transactions.php' ? 'bg-blue-600' : 'hover:bg-gray-700' ?> rounded-md">
    <i class="fa-solid fa-receipt fa-fw"></i> Transactions
</a>
            <!-- LINK UPDATED -->
            <a href="<?= $admin_prefix ?>plays.php" class="flex items-center gap-2 px-3 py-2 <?= $current_page == 'plays.php' ? 'bg-blue-600' : 'hover:bg-gray-700' ?> rounded-md">
                <i class="fa-solid fa-users fa-fw"></i> User Plays
            </a>
            <a href="<?= $admin_prefix ?>email_setting.php" class="flex items-center gap-2 px-3 py-2 <?= $current_page == 'email_setting.php' ? 'bg-blue-600' : 'hover:bg-gray-700' ?> rounded-md">
                <i class="fa-solid fa-envelope-open-text fa-fw"></i> Email Settings
            </a>
        </nav>

        <div class="mt-4">
             <!-- LINK UPDATED -->
             <a href="<?= $admin_prefix ?>logout.php" class="flex items-center gap-2 px-3 py-2 hover:bg-red-700 rounded-md">
                 <i class="fa-solid fa-sign-out-alt fa-fw"></i> Logout
             </a>
        </div>
    </aside>

    <!-- Mobile Header & Content -->
    <div class="flex-1 flex flex-col">
        <header class="bg-white shadow-md p-4 flex justify-between items-center md:hidden sticky top-0 z-10">
            <h1 class="text-xl font-bold">Lottoffy Admin</h1>
            <button id="menu-toggle" class="text-2xl">
                <i class="fa-solid fa-bars"></i>
            </button>
        </header>

        <!-- Main Content Area -->
        <main class="flex-1 p-6">