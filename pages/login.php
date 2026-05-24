<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

include_once __DIR__ . '/../includes/header.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lottoffy | Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css"> <!-- ✅ corrected path -->
</head>

<body class="bg-gray-50 flex justify-center items-center min-h-screen">

    <div class="flex flex-col md:flex-row w-11/12 md:w-4/5 lg:w-3/4 xl:w-2/3 bg-white shadow-lg rounded-lg overflow-hidden">

        <!-- ===============================
             LOGIN SECTION
        =============================== -->
        <div class="flex-1 px-8 py-10 border-r border-gray-100 bg-white">
            <h2 class="text-3xl font-bold text-blue-600 mb-8 text-center">Already a member?</h2>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="text-red-600 bg-red-50 border border-red-300 px-4 py-3 mb-5 rounded-md text-sm">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <form id="loginForm" action="../auth/login_process.php" method="POST" class="space-y-5" novalidate>
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-1">
                        Email or Username
                    </label>
                    <input type="text" id="username" name="username"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        placeholder="Enter your email or username" required>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">
                        Password
                    </label>
                    <input type="password" id="password" name="password"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        placeholder="Enter your password" required>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="flex items-center space-x-2">
                        <input type="checkbox" name="remember_me" class="accent-blue-600 rounded">
                        <span>Remember me</span>
                    </label>
                    <a href="#" class="text-blue-500 hover:underline">Forgot Password?</a>
                </div>

                <button type="submit"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-lg shadow-md transition">
                    <i class="fas fa-lock mr-2"></i>LOGIN
                </button>

                <p id="formError" class="text-red-500 text-center hidden mt-3"></p>
            </form>
        </div>

        <!-- ===============================
             REGISTER SECTION
        =============================== -->
        <div class="flex-1 bg-gray-100 flex flex-col items-center justify-center text-center px-8 py-10">
            <h2 class="text-3xl font-bold text-red-600 mb-3">New to Lottoffy?</h2>
            <div class="w-16 border-t-4 border-red-500 mb-5"></div>
            <p class="text-lg font-semibold mb-2">Join Now</p>
            <p class="text-gray-600 mb-6">Open your FREE Lottoffy account and start playing today!</p>
            <a href="../pages/register.php"
                class="inline-block bg-red-500 hover:bg-red-600 text-white px-8 py-3 rounded-lg font-semibold shadow-md transition">
                <i class="fas fa-user mr-2"></i>REGISTER
            </a>
        </div>
    </div>

    <!-- ===============================
         Chat Widget
    =============================== -->
    <div class="fixed bottom-5 right-5 bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-full shadow-lg cursor-pointer transition">
        💬 Online - Chat with us
    </div>

    <script>
    document.addEventListener("DOMContentLoaded", function () {
        const form = document.getElementById("loginForm");
        const usernameInput = document.getElementById("username");
        const passwordInput = document.getElementById("password");
        const errorMsg = document.getElementById("formError");

        form.addEventListener("submit", function (e) {
            const username = usernameInput.value.trim();
            const password = passwordInput.value.trim();

            errorMsg.textContent = "";
            errorMsg.classList.add("hidden");

            if (username === "" || password === "") {
                e.preventDefault();
                errorMsg.textContent = "Please enter both username/email and password.";
                errorMsg.classList.remove("hidden");
            }
        });
    });
    </script>

    <script src="../assets/js/main.js"></script> <!-- ✅ corrected path -->
</body>
</html>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
