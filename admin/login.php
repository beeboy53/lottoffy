<?php
session_start();
if(isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">

<div class="bg-white p-8 rounded shadow-md w-full max-w-md">
    <h1 class="text-2xl font-bold text-center mb-6">Admin Login</h1>

    <?php if(isset($_GET['error'])): ?>
        <div class="mb-4 p-2 bg-red-200 text-red-800 rounded">
            <?= htmlspecialchars($_GET['error']) ?>
        </div>
    <?php endif; ?>

    <form action="authenticate.php" method="POST" class="space-y-4">
        <div>
            <label class="block mb-1">Username</label>
            <input type="text" name="username" required class="w-full p-2 border rounded">
        </div>
        <div>
            <label class="block mb-1">Password</label>
            <input type="password" name="password" required class="w-full p-2 border rounded">
        </div>
        <button type="submit" class="w-full bg-blue-600 text-white p-2 rounded hover:bg-blue-700">Login</button>
    </form>
</div>

</body>
</html>
