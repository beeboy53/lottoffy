<?php

include '../includes/header.php';
// 1. --- SECURITY: REDIRECT IF NOT LOGGED IN ---
if (($_SESSION['user_id'])) {
    echo '<script>window.location.href = "' . $path_prefix . 'pages/login.php";</script>';
    exit;
}

// Fetch app settings
$settings = [];
$result = $conn->query("SELECT setting_key, setting_value FROM app_settings");
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Make sure recaptcha_site_key is defined
$recaptcha_site_key = $settings['recaptcha_site_key'] ?? '';
$recaptcha_secret_key = $settings['recaptcha_secret_key'] ?? '';

// Manage registration step
if (!isset($_SESSION['register_step'])) {
    $_SESSION['register_step'] = 1;
}

// Get any session data
$register_data = $_SESSION['register_data'] ?? [];
$error_message = $_SESSION['error'] ?? null;
unset($_SESSION['error']); // Clear error after displaying it

// Pre-fill form fields
$first_name = htmlspecialchars($register_data['first_name'] ?? '');
$last_name = htmlspecialchars($register_data['last_name'] ?? '');
$email = htmlspecialchars($register_data['email'] ?? '');
$username = htmlspecialchars($register_data['username'] ?? '');

// Current step
$current_step = $_SESSION['register_step'];

// User full name
$user_full_name = trim($first_name . ' ' . $last_name);
?>


<!-- 
This page uses a background image wrapper.
We'll use a placeholder color, but you can set a background-image in your CSS.
The screenshots show different images per step.
-->
<div class="min-h-screen bg-gray-700 bg-cover bg-center" style="background-image: url('https://placehold.co/1920x1080/334155/94a3b8?text=Background+Image+Goes+Here');">
    <div class="min-h-screen flex items-center justify-center bg-black bg-opacity-50 py-12 px-4">
        
        <div class="max-w-md w-full bg-white bg-opacity-95 shadow-lg rounded-lg p-8 space-y-6">

            <!-- == STEP 1: ACCOUNT REGISTRATION (Email, Name) == -->
<?php if ($current_step == 1): ?>
    <h2 class="text-3xl font-bold text-center text-gray-900">Account Registration</h2>

    <?php if ($error_message): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
            <span class="block sm:inline"><?php echo htmlspecialchars($error_message); ?></span>
        </div>
    <?php endif; ?>

    <form action="../auth/register_process.php" method="POST" class="space-y-6">
        <input type="hidden" name="action" value="step1">

        <div>
            <label for="first_name" class="sr-only">First Name</label>
            <input id="first_name" name="first_name" type="text" required
                class="w-full px-4 py-3 border border-gray-300 rounded-md shadow-sm placeholder-gray-500"
                placeholder="First Name" value="<?php echo $first_name; ?>">
        </div>
        <div>
            <label for="last_name" class="sr-only">Last Name</label>
            <input id="last_name" name="last_name" type="text" required
                class="w-full px-4 py-3 border border-gray-300 rounded-md shadow-sm placeholder-gray-500"
                placeholder="Last Name" value="<?php echo $last_name; ?>">
        </div>
        <div>
            <label for="email" class="sr-only">Email</label>
            <input id="email" name="email" type="email" autocomplete="email" required
                class="w-full px-4 py-3 border border-gray-300 rounded-md shadow-sm placeholder-gray-500"
                placeholder="Email" value="<?php echo $email; ?>">
        </div>

        <!-- reCAPTCHA -->
        <?php if ($recaptcha_site_key): ?>
        <!-- reCAPTCHA -->
        <div class="g-recaptcha my-2" data-sitekey="<?php echo htmlspecialchars($recaptcha_site_key); ?>"></div>
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
        <div class="text-sm text-gray-600 text-center">Protect your account with reCAPTCHA.</div>
    <?php endif; ?>




       

        <div>
            <button type="submit"
                class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-lg font-medium text-white bg-blue-600 hover:bg-blue-700">
                Verify Your Email
            </button>
        </div>
    </form>
<?php endif; ?>

            <!-- == STEP 2: VERIFICATION CODE == -->
            <?php if ($current_step == 2): ?>
                <h2 class="text-2xl font-bold text-center text-gray-900">
                    <?php echo $user_full_name ? htmlspecialchars($user_full_name) . ',' : ''; ?>
                    We have sent verification code to your mailbox.
                </h2>
                <p class="text-center text-gray-600">Please enter the code sent to <?php echo $email; ?></p>

                <?php if ($error_message): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
                        <span class="block sm:inline"><?php echo htmlspecialchars($error_message); ?></span>
                    </div>
                <?php endif; ?>

                <!-- DEV HINT: Show the code for testing -->
                <div class="bg-yellow-100 border border-yellow-400 text-yellow-800 px-4 py-3 rounded">
                    <strong>Test Mode:</strong> Your verification code is <strong><?php echo htmlspecialchars($_SESSION['register_data']['code'] ?? 'N/A'); ?></strong>
                </div>

                <form action="../auth/register_process.php" method="POST" class="space-y-6">
                    <input type="hidden" name="action" value="step2">
                    <div>
                        <label for="verification_code" class="sr-only">Verification code</label>
                        <input id="verification_code" name="verification_code" type="text" required class="w-full px-4 py-3 border border-gray-300 rounded-md shadow-sm placeholder-gray-500" placeholder="Your verification code">
                    </div>
                    
                    <div class="flex items-center justify-between space-x-4">
                        <a href="../auth/register_process.php?action=back_to_step1" class="w-1/2 text-center py-3 px-4 border border-gray-300 rounded-md shadow-sm text-lg font-medium text-gray-700 bg-white hover:bg-gray-50">
                            Back
                        </a>
                        <button type="submit" class="w-1/2 flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-lg font-medium text-white bg-blue-600 hover:bg-blue-700">
                            Continue
                        </button>
                    </div>
                    <div class="text-center text-sm">
                        <p class="text-gray-600">Did you receive your verification code?</p>
                        <a href="../auth/register_process.php?action=resend_code" class="font-medium text-blue-600 hover:text-blue-500">
                            Click here to re-send
                        </a>
                    </div>
                </form>
            <?php endif; ?>

            <!-- == STEP 3: FINAL DETAILS == -->
            <?php if ($current_step == 3): ?>
                <h2 class="text-2xl font-bold text-center text-gray-900">
                    <?php echo $user_full_name ? htmlspecialchars($user_full_name) . ',' : ''; ?>
                    One more step for the chance to change your life.
                </h2>
                <?php if ($error_message): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
                        <span class="block sm:inline"><?php echo htmlspecialchars($error_message); ?></span>
                    </div>
                <?php endif; ?>

                <form action="../auth/register_process.php" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="step3">
                    
                    <div>
                        <label for="username" class="sr-only">Create Username</label>
                        <input id="username" name="username" type="text" required class="w-full px-4 py-3 border border-gray-300 rounded-md shadow-sm placeholder-gray-500" placeholder="Create Username (use one word only)" value="<?php echo $username; ?>">
                    </div>
                    <div>
                        <label for="password" class="sr-only">Create Password</label>
                        <input id="password" name="password" type="password" required class="w-full px-4 py-3 border border-gray-300 rounded-md shadow-sm placeholder-gray-500" placeholder="Create Password">
                    </div>
                    <div>
                        <label for="password_retype" class="sr-only">Re-Type Password</label>
                        <input id="password_retype" name="password_retype" type="password" required class="w-full px-4 py-3 border border-gray-300 rounded-md shadow-sm placeholder-gray-500" placeholder="Re-Type Password">
                    </div>
                    
                    <!-- Country & Mobile -->
                    <div class="flex items-center space-x-2">
                        <div class="w-1/3">
                            <label for="country_code" class="sr-only">Country Code</label>
                            <!-- This should be populated with a real list -->
                            <select id="country_code" name="country_code" class="w-full px-4 py-3 border border-gray-300 rounded-md shadow-sm">
                                <option value="+234">+234 (NG)</option>
                                <option value="+1">+1 (US)</option>
                                <option value="+44">+44 (UK)</option>
                            </select>
                        </div>
                        <div class="w-2/3">
                            <label for="mobile" class="sr-only">Mobile Number</label>
                            <input id="mobile" name="mobile" type="tel" class="w-full px-4 py-3 border border-gray-300 rounded-md shadow-sm placeholder-gray-500" placeholder="Mobile Number (Optional)">
                        </div>
                    </div>
                    
                    <!-- DOB -->
                    <div class="text-sm text-gray-600">Date of Birth</div>
                    <div class="flex items-center space-x-2">
                        <select name="dob_year" class="w-1/3 px-4 py-3 border border-gray-300 rounded-md shadow-sm">
                            <option value="">Year</option>
                            <?php for ($i = date('Y') - 18; $i >= 1920; $i--): ?>
                                <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                        <select name="dob_month" class="w-1/3 px-4 py-3 border border-gray-300 rounded-md shadow-sm">
                            <option value="">Month</option>
                            <?php for ($i = 1; $i <= 12; $i++): ?>
                                <option value="<?php echo $i; ?>"><?php echo date('F', mktime(0, 0, 0, $i, 10)); ?></option>
                            <?php endfor; ?>
                        </select>
                        <select name="dob_day" class="w-1/3 px-4 py-3 border border-gray-300 rounded-md shadow-sm">
                            <option value="">Day</option>
                            <?php for ($i = 1; $i <= 31; $i++): ?>
                                <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <!-- Gender -->
                    <div class="flex items-center space-x-6">
                        <span class="text-sm text-gray-600">Gender:</span>
                        <label class="inline-flex items-center">
                            <input type="radio" name="gender" value="male" class="form-radio">
                            <span class="ml-2">Male</span>
                        </label>
                        <label class="inline-flex items-center">
                            <input type="radio" name="gender" value="female" class="form-radio">
                            <span class="ml-2">Female</span>
                        </label>
                    </div>

                    <!-- Terms -->
                    <div class="flex items-start">
                        <input id="terms" name="terms" type="checkbox" required class="h-4 w-4 text-blue-600 border-gray-300 rounded mt-1">
                        <label for="terms" class="ml-2 block text-sm text-gray-700">
                            I have read and agreed to the <a href="#" class="font-medium text-blue-600 hover:text-blue-500">Terms and Conditions</a>
                        </label>
                    </div>

                    <div class="flex items-center justify-between space-x-4">
                        <a href="../auth/register_process.php?action=back_to_step1" class="w-1/2 text-center py-3 px-4 border border-gray-300 rounded-md shadow-sm text-lg font-medium text-gray-700 bg-white hover:bg-gray-50">
                            Cancel
                        </a>
                        <button type="submit" class="w-1/2 flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-lg font-medium text-white bg-blue-600 hover:bg-blue-700">
                            Register
                        </button>
                    </div>
                </form>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
