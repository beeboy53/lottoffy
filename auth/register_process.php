<?php
// auth/register_process.php
session_start();
include_once __DIR__ . '/../config/db.php'; // $conn (mysqli)

// --- Fetch App Settings ---
$settings = [];
$result = $conn->query("SELECT setting_key, setting_value FROM app_settings");
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$mail_mode = $settings['mail_mode'] ?? 'test';
$recaptcha_site_key = $settings['recaptcha_site_key'] ?? '';
$recaptcha_secret_key = $settings['recaptcha_secret_key'] ?? '';

// --- Helper function: Send email ---
function sendVerificationEmail($to_email, $to_name, $code, $settings) {
    if (($settings['mail_mode'] ?? 'test') === 'test') {
        return true; // test mode, no email sent
    }

    // Optional: PHPMailer setup
    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) return false;

    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $settings['smtp_host'] ?? '';
        $mail->SMTPAuth = true;
        $mail->Username = $settings['smtp_username'] ?? '';
        $mail->Password = $settings['smtp_password'] ?? '';
        $mail->SMTPSecure = $settings['smtp_secure'] ?? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $settings['smtp_port'] ?? 587;

        $mail->setFrom($settings['smtp_from_email'] ?? 'no-reply@example.com', $settings['smtp_from_name'] ?? 'Lotoffy');
        $mail->addAddress($to_email, $to_name);

        $mail->isHTML(true);
        $mail->Subject = 'Your Lotoffy Verification Code';
        $mail->Body = "Hello $to_name,<br><br>Your verification code is: <b>$code</b><br><br>Thank you!";
        $mail->AltBody = "Hello $to_name,\nYour verification code is: $code";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return $e->getMessage();
    }
}

// --- Determine action ---
$action = $_POST['action'] ?? $_GET['action'] ?? null;

// =======================
// STEP 1: Name + Email
// =======================
if ($action === 'step1' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if (empty($first_name) || empty($last_name) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Please fill in all fields correctly.";
        header('Location: ../pages/register.php'); exit;
    }

    // Check email uniqueness
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $_SESSION['error'] = "Email already registered.";
        header('Location: ../pages/register.php'); exit;
    }
    $stmt->close();

    // --- reCAPTCHA Validation ---
    $recaptcha_response = $_POST['g-recaptcha-response'] ?? '';
    if (!$recaptcha_response) {
        $_SESSION['error'] = "Please complete the reCAPTCHA.";
        header('Location: ../pages/register.php'); exit;
    }

    $verify_url = 'https://www.google.com/recaptcha/api/siteverify';
    $response = file_get_contents($verify_url . '?secret=' . urlencode($recaptcha_secret_key) . '&response=' . urlencode($recaptcha_response));
    $response_data = json_decode($response, true);

    if (!($response_data['success'] ?? false)) {
        $_SESSION['error'] = "reCAPTCHA verification failed.";
        header('Location: ../pages/register.php'); exit;
    }

    // Generate verification code
    $verification_code = rand(100000, 999999);
    $_SESSION['register_data'] = [
        'first_name' => $first_name,
        'last_name' => $last_name,
        'email' => $email,
        'code' => $verification_code,
        'code_sent_time' => time(),
        'verified' => false
    ];

    // Send email
    $full_name = "$first_name $last_name";
    $mail_result = sendVerificationEmail($email, $full_name, $verification_code, $settings);
    if ($mail_result !== true) {
        $_SESSION['error'] = "Failed to send verification email: $mail_result";
        header('Location: ../pages/register.php'); exit;
    }

    $_SESSION['register_step'] = 2;
    header('Location: ../pages/register.php'); exit;
}

// =======================
// STEP 2: Verification Code
// =======================
if ($action === 'step2' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_code = trim($_POST['verification_code'] ?? '');
    $session_code = $_SESSION['register_data']['code'] ?? null;

    if ($user_code == $session_code) {
        $_SESSION['register_data']['verified'] = true;
        $_SESSION['register_step'] = 3;
        unset($_SESSION['error']);
    } else {
        $_SESSION['error'] = "Invalid verification code.";
    }

    header('Location: ../pages/register.php'); exit;
}

// =======================
// STEP 3: Final Registration
// =======================
if ($action === 'step3' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_SESSION['register_data'] ?? null;
    if (!$data || !($data['verified'] ?? false)) {
        $_SESSION['error'] = "Please verify your email first.";
        $_SESSION['register_step'] = 1;
        header('Location: ../pages/register.php'); exit;
    }

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_retype = $_POST['password_retype'] ?? '';
    $mobile = $_POST['mobile'] ?? '';
    $dob_year = $_POST['dob_year'] ?? '';
    $dob_month = $_POST['dob_month'] ?? '';
    $dob_day = $_POST['dob_day'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $terms = $_POST['terms'] ?? '';

    if (empty($username) || empty($password) || $terms !== 'on') {
        $_SESSION['error'] = "Please fill all required fields and accept terms.";
        header('Location: ../pages/register.php'); exit;
    }
    if ($password !== $password_retype) {
        $_SESSION['error'] = "Passwords do not match.";
        header('Location: ../pages/register.php'); exit;
    }
    if (strlen($password) < 8) {
        $_SESSION['error'] = "Password must be at least 8 characters.";
        header('Location: ../pages/register.php'); exit;
    }

    // Username uniqueness
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $_SESSION['error'] = "Username already taken.";
        $_SESSION['register_data']['username'] = $username;
        header('Location: ../pages/register.php'); exit;
    }
    $stmt->close();

    // Hash password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // Prepare DOB
    $dob = null;
    if ($dob_year && $dob_month && $dob_day) {
        $dob = "$dob_year-$dob_month-$dob_day";
    }

    // --- Prepare variables for bind_param ---
    $balance = 0;
    $reward_points = 20;
    $free_play = 0;
    $verification_code = $data['code'];

    // Insert user
    $stmt = $conn->prepare("INSERT INTO users
        (first_name,last_name,email,username,password_hash,mobile,dob,gender,balance,reward_points,free_play,verification_code,email_verified_at,created_at,role)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NULL,NOW(),'user')");

    $stmt->bind_param(
        "ssssssssiiii",
        $data['first_name'],
        $data['last_name'],
        $data['email'],
        $username,
        $password_hash,
        $mobile,
        $dob,
        $gender,
        $balance,
        $reward_points,
        $free_play,
        $verification_code
    );

    if ($stmt->execute()) {
        $user_id = $stmt->insert_id;
        $_SESSION['user_id'] = $user_id;
        $_SESSION['username'] = $username;
        $_SESSION['balance'] = $balance;
        $_SESSION['reward_points'] = $reward_points;
        $_SESSION['free_play'] = $free_play;

        unset($_SESSION['register_data'], $_SESSION['register_step'], $_SESSION['error']);
        header('Location: ../index.php'); exit;
    } else {
        $_SESSION['error'] = "Failed to create account: " . $stmt->error;
        header('Location: ../pages/register.php'); exit;
    }
}

// =======================
// BACK TO STEP 1 / RESEND
// =======================
if ($action === 'back_to_step1') {
    unset($_SESSION['register_data'], $_SESSION['error']);
    $_SESSION['register_step'] = 1;
    header('Location: ../pages/register.php'); exit;
}

if ($action === 'resend_code') {
    $data = $_SESSION['register_data'] ?? null;
    if ($data) {
        $verification_code = rand(100000, 999999);
        $_SESSION['register_data']['code'] = $verification_code;
        $_SESSION['register_data']['code_sent_time'] = time();
        sendVerificationEmail($data['email'], $data['first_name'] . ' ' . $data['last_name'], $verification_code, $settings);
        $_SESSION['error'] = "Verification code resent!";
    }
    header('Location: ../pages/register.php'); exit;
}
