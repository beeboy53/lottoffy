<?php
$path_prefix = '../';
include $path_prefix . 'includes/header.php'; // This should start session and connect to $conn

// 1. --- SECURITY: REDIRECT IF NOT LOGGED IN ---
if (empty($_SESSION['user_id'])) {
    echo '<script>window.location.href = "' . $path_prefix . 'pages/login.php";</script>';
    exit;
}

$user_id = $_SESSION['user_id'];
$message = ''; // For success alerts
$error = '';   // For error alerts

// Check for a success message from a redirect (like after a deposit)
if (isset($_GET['payment']) && $_GET['payment'] == 'success') {
    $message = "Deposit successful! Your new balance has been added.";
    // We'll add JS at the bottom to clean the URL
}

// 2. --- HANDLE ALL POST REQUESTS (FORMS) ---

// --- Handle Personal Details Update ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_details') {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $mobile = $_POST['mobile'];
    $dob = !empty($_POST['dob']) ? $_POST['dob'] : NULL;

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, mobile = ?, dob = ? WHERE id = ?");
        $stmt->bind_param("sssssi", $first_name, $last_name, $email, $mobile, $dob, $user_id);
        if ($stmt->execute()) {
            $message = "Personal details updated successfully!";
        } else {
            $error = "Error updating details. The email might already be in use.";
        }
        $stmt->close();
    }
}

// --- Handle Password Change ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_password') {
    $old_pass = $_POST['old_password'];
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    // Fetch user's current password hash first
    $pass_stmt = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
    $pass_stmt->bind_param("i", $user_id);
    $pass_stmt->execute();
    $user_pass_result = $pass_stmt->get_result()->fetch_assoc();
    $pass_stmt->close();

    if ($user_pass_result && password_verify($old_pass, $user_pass_result['password_hash'])) {
        if ($new_pass === $confirm_pass) {
            if (strlen($new_pass) < 8) {
                $error = "New password must be at least 8 characters long.";
            } else {
                $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $update_stmt->bind_param("si", $new_hash, $user_id);
                $update_stmt->execute();
                $update_stmt->close();
                $message = "Password updated successfully!";
            }
        } else {
            $error = "New passwords do not match.";
        }
    } else {
        $error = "Your old password was incorrect.";
    }
}

// --- Handle Withdrawal Request ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'request_withdrawal') {
    $amount = (float)$_POST['amount'];
    $payment_method = $_POST['payment_method'];

    // Fetch user balance to verify
    $balance_stmt = $conn->prepare("SELECT balance FROM users WHERE id = ?");
    $balance_stmt->bind_param("i", $user_id);
    $balance_stmt->execute();
    $current_balance = $balance_stmt->get_result()->fetch_assoc()['balance'];
    $balance_stmt->close();

    if ($amount <= 0) {
        $error = "Please enter a valid amount.";
    } else if ($amount > $current_balance) {
        $error = "Insufficient balance. You only have $" . number_format($current_balance, 2) . " available.";
    } else {
        // Collect payment details into a JSON object
        $details = [];
        if ($payment_method == 'PayPal') {
            $details['paypal_email'] = $_POST['paypal_email'];
            $details['comments'] = $_POST['comments_paypal'];
        } else if ($payment_method == 'International Bank Transfer') {
            $details['bank_name'] = $_POST['bank_name'];
            $details['sort_code'] = $_POST['sort_code'];
            $details['bank_address'] = $_POST['bank_address'];
            $details['account_number'] = $_POST['account_number'];
            $details['swift_bic'] = $_POST['swift_bic'];
            $details['iban'] = $_POST['iban'];
            $details['comments'] = $_POST['comments_bank'];
        } else if ($payment_method == 'Crypto Transfer') {
            $details['stable_coin'] = $_POST['stable_coin'];
            $details['wallet_address'] = $_POST['wallet_address'];
        } // Add else if for Neteller, Revolut...

        $details_json = json_encode($details);

        // Use a transaction
        $conn->begin_transaction();
        try {
            // 1. Deduct balance from user
            $new_balance = $current_balance - $amount;
            $update_bal_stmt = $conn->prepare("UPDATE users SET balance = ? WHERE id = ?");
            $update_bal_stmt->bind_param("di", $new_balance, $user_id);
            $update_bal_stmt->execute();
            $update_bal_stmt->close();

            // 2. Insert into transactions table for admin review
            $insert_trans_stmt = $conn->prepare(
                "INSERT INTO transactions (user_id, type, amount, currency, status, method, details) 
                 VALUES (?, 'withdrawal', ?, 'USD', 'pending', ?, ?)"
            );
            $insert_trans_stmt->bind_param("idss", $user_id, $amount, $payment_method, $details_json);
            $insert_trans_stmt->execute();
            $insert_trans_stmt->close();

            // 3. Commit
            $conn->commit();
            
            // Update session balance
            $_SESSION['balance'] = $new_balance;
            $message = "Withdrawal request for $" . number_format($amount, 2) . " submitted successfully for admin review.";

        } catch (Exception $e) {
            $conn->rollback();
            $error = "An error occurred: " . $e->getMessage();
        }
    }
}

// 3. --- GET USER DATA (Freshly, after any updates) ---
// We re-fetch from the DB to get the most up-to-date balance, etc.
$user_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();

// Update session with fresh data
$_SESSION['balance'] = $user['balance'];
$_SESSION['username'] = $user['username'];
$_SESSION['reward_points'] = $user['reward_points'];
$_SESSION['free_play'] = $user['free_play'];

// 4. --- GET CURRENT PAGE ---
$page = $_GET['page'] ?? 'dashboard'; // Default to dashboard
$full_name = htmlspecialchars($user['first_name'] . ' ' . $user['last_name']);

// --- AUTOMATED POINTS LOGIC ---
$points_goal = 25; // The target for a free play
$current_points = $user['reward_points'];
$points_needed = $points_goal - ($current_points % $points_goal);
if ($points_needed == $points_goal && $current_points > 0) {
    // This means user is exactly on 25, 50, etc.
    $points_needed = $points_goal;
}
$points_text = "Collect <strong>{$points_needed}</strong> more point" . ($points_needed > 1 ? 's' : '') . " to get your next FREE PLAY";
// --- END OF LOGIC ---
?>

<style>
    body { background-color: #f0f0f0; }
    .account-container { 
        display: flex; 
        max-width: 1200px; 
        margin: 20px auto; 
        font-family: Arial, sans-serif; 
        gap: 20px; 
        padding: 0 10px; /* Add padding for mobile */
    }
    .account-nav { width: 240px; flex-shrink: 0; }
    .account-nav-box { background: #4a4a4a; color: white; border-radius: 5px; }
    .account-nav-box h3 { background: #333; padding: 12px 15px; margin: 0; font-size: 16px; border-top-left-radius: 5px; border-top-right-radius: 5px; display: flex; align-items: center; gap: 8px; }
    .account-nav-box ul { list-style: none; padding: 0 0 10px 0; margin: 0; }
    .account-nav-box li a { display: block; padding: 10px 20px; color: white; text-decoration: none; font-size: 14px; border-bottom: 1px solid #5a5a5a; }
    .account-nav-box li:last-child a { border-bottom: none; }
    .account-nav-box li a.active, .account-nav-box li a:hover { background: #666; }
    .account-nav-box li ul { padding: 5px 0 5px 20px; background: #404040; }
    .account-nav-box li ul a { font-size: 13px; color: #ddd; padding: 8px 15px; border-bottom: none; }
    .account-nav-box li ul a:hover { background: #777; }
    .account-nav-box li ul a.active { background: #5e5e5e; font-weight: bold; }

    .account-content { flex: 1; min-width: 0; }
    .content-header { background: #333; color: white; padding: 10px 15px; border-radius: 5px; margin-bottom: 20px; font-size: 14px; font-weight: bold; }
    .content-box { background: #fff; border: 1px solid #ddd; border-radius: 5px; padding: 20px; min-height: 500px; }
    .content-box h2 { font-size: 24px; color: #333; margin-top: 0; }
    .content-box p { font-size: 14px; color: #555; line-height: 1.6; }

    /* Alerts */
    .alert { padding: 15px; margin-bottom: 20px; border-radius: 4px; font-size: 14px; }
    .alert-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    .alert-error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

    /* Tables */
    .styled-table { border-collapse: collapse; width: 100%; font-size: 14px; }
    .styled-table thead tr { background-color: #009879; color: #ffffff; text-align: left; }
    .styled-table th, .styled-table td { padding: 12px 15px; }
    .styled-table tbody tr { border-bottom: 1px solid #dddddd; }
    .styled-table tbody tr:nth-of-type(even) { background-color: #f3f3f3; }
    .styled-table tbody tr:last-of-type { border-bottom: 2px solid #009879; }
    .no-data { text-align: center; color: #888; font-size: 16px; padding: 30px; }
    .table-responsive { overflow-x: auto; } /* For mobile table scrolling */

    /* Forms */
    .form-group { margin-bottom: 15px; }
    .form-group label { display: block; margin-bottom: 5px; font-weight: bold; font-size: 14px; }
    .form-group input[type="text"],
    .form-group input[type="email"],
    .form-group input[type="password"],
    .form-group input[type="date"],
    .form-group input[type="number"],
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-sizing: border-box; /* Important */
    }
    .form-group textarea { min-height: 100px; }
    .btn {
        background-color: #c00;
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 16px;
        font-weight: bold;
        transition: background-color 0.2s;
    }
    .btn:hover { background-color: #a00; }
    .btn:disabled { background-color: #ccc; cursor: not-allowed; }
    
    /* Dashboard specific */
    .dashboard-stats { display: flex; flex-wrap: wrap; gap: 20px; margin-bottom: 20px; }
    .stat-box { flex: 1; background: #f9f9f9; border: 1px solid #ddd; padding: 20px; border-radius: 5px; text-align: center; min-width: 200px; }
    .stat-box .label { font-size: 14px; color: #777; }
    .stat-box .value { font-size: 28px; font-weight: bold; color: #009879; margin: 5px 0; }
    .stat-box .sub-value { font-size: 12px; color: #555; }

    /* --- NEW MOBILE ICON DASHBOARD STYLES --- */
    .mobile-icon-dashboard {
        display: none; /* Hidden on desktop by default */
        text-align: center;
        padding: 20px 10px;
        background: #fff; /* White background for the mobile dashboard area */
        border-radius: 5px;
    }
    .mobile-icon-dashboard h2 {
        font-size: 22px;
        font-weight: bold;
        color: #333;
        margin-top: 0;
    }
    .mobile-icon-dashboard .mobile-dash-stats {
        font-size: 14px;
        color: #555;
        margin-bottom: 25px;
        line-height: 1.6;
    }
    .mobile-icon-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
    }
    .mobile-icon-box {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 20px;
        border-radius: 15px;
        text-decoration: none;
        color: white;
        font-size: 16px;
        font-weight: bold;
        min-height: 120px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .mobile-icon-box:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 15px rgba(0,0,0,0.15);
    }
    .mobile-icon-box i {
        font-size: 36px;
        margin-bottom: 10px;
    }
    .mobile-icon-box.tickets { background-color: #fbc02d; } /* Yellow */
    .mobile-icon-box.wallet { background-color: #e53935; } /* Red */
    .mobile-icon-box.details { background-color: #8e24aa; } /* Purple */
    .mobile-icon-box.withdraw { background-color: #1e88e5; } /* Blue */
    .mobile-icon-box.support { background-color: #d81b60; } /* Pink-Red */
    .mobile-icon-box.logout { background-color: #546e7a; } /* Blue Grey */

    .mobile-back-btn {
        display: none; /* Hidden on desktop */
        background: #666;
        color: white;
        padding: 10px 15px;
        border-radius: 5px;
        text-decoration: none;
        font-weight: bold;
        margin-bottom: 20px;
        display: inline-block;
    }
    .mobile-back-btn i {
        margin-right: 8px;
    }
    
    /* --- NEW DEPOSIT FORM STYLES --- */
    .gateway-select { display: flex; flex-direction: column; gap: 10px; margin-bottom: 20px; }
    .gateway-option {
        padding: 15px; border: 2px solid #ddd; border-radius: 5px;
        cursor: pointer; display: flex; align-items: center; gap: 10px; transition: border-color 0.2s;
    }
    .gateway-option:hover { border-color: #aaa; }
    .gateway-option input[type="radio"] { transform: scale(1.2); }
    .gateway-option label { font-size: 16px; font-weight: bold; color: #333; cursor: pointer; flex: 1; }
    .gateway-option img { height: 25px; }
    input[type="radio"]:checked + .gateway-option { border-color: #c00; background-color: #fff8f8; }
    .hidden-radio { display: none; } /* Hide the actual radio button */
    
    #stripe-payment-form {
        display: none; /* Hidden by default */
        border: 1px solid #ccc; padding: 20px; border-radius: 5px; margin-top: 20px;
    }
    #stripe-card-element { border: 1px solid #ccc; padding: 12px; border-radius: 4px; }
    #stripe-card-errors { color: #fa755a; font-size: 14px; margin-top: 10px; }
    #loader {
        display: none;
        margin: 10px auto 10px auto;
        border: 4px solid #f3f3f3;
        border-top: 4px solid #c00;
        border-radius: 50%;
        width: 30px;
        height: 30px;
        animation: spin 1s linear infinite;
    }
    @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    
    /* --- NEW TICKET MODAL STYLES --- */
    .modal-overlay {
        position: fixed; inset: 0; background: rgba(0,0,0,0.6);
        display: flex; align-items: center; justify-content: center;
        z-index: 100; opacity: 0; visibility: hidden; transition: opacity 0.3s, visibility 0.3s;
    }
    .modal-overlay.is-visible { opacity: 1; visibility: visible; }
    .modal-content {
        background: white; border-radius: 8px; padding: 25px;
        width: 90%; max-width: 450px;
        transform: scale(0.9); transition: transform 0.3s;
    }
    .modal-overlay.is-visible .modal-content { transform: scale(1); }
    .modal-close-btn {
        background: #eee; color: #555; border: none;
        border-radius: 50%; width: 30px; height: 30px;
        font-weight: bold; font-size: 16px; cursor: pointer;
        position: absolute; top: 10px; right: 10px;
    }
    .ticket-numbers {
        display: flex; flex-wrap: wrap; gap: 8px; justify-content: center;
    }
    .ticket-number {
        width: 40px; height: 40px; border-radius: 50%;
        background: #f0f0f0; border: 1px solid #ccc;
        display: flex; align-items: center; justify-content: center;
        font-weight: bold; font-size: 16px; color: #333;
    }
    .ticket-countdown {
        background: #fff8f8; border: 1px solid #f5c6cb;
        color: #721c24; padding: 10px; border-radius: 5px;
        font-size: 1.1rem; font-weight: bold; text-align: center;
    }

    /* --- RESPONSIVE MEDIA QUERY --- */
    @media (max-width: 767px) {
        .account-container {
            flex-direction: column;
            margin: 0;
            padding: 10px;
        }
        .account-nav {
            display: none; /* Hide desktop nav */
        }
        .account-content {
            width: 100%;
        }
        .content-header {
            display: none; /* Hide desktop header */
        }
        .content-box {
            padding: 15px;
        }
        .dashboard-stats {
            flex-direction: column;
        }
        .stat-box {
            min-width: unset;
            width: 100%;
        }

        /* --- New Mobile Logic --- */
        /* If on dashboard, hide the desktop view and show the icon view */
        body.on-mobile-dashboard .desktop-dashboard {
            display: none;
        }
        body.on-mobile-dashboard .mobile-icon-dashboard {
            display: block;
        }
        /* If NOT on dashboard, hide the icon view and show the mobile back button */
        body:not(.on-mobile-dashboard) .mobile-icon-dashboard {
            display: none;
        }
        body:not(.on-mobile-dashboard) .mobile-back-btn {
            display: inline-block; /* Show the back button */
        }
    }
</style>

<!-- Add a body class helper for mobile dashboard view -->
<script>
    if (window.innerWidth <= 767 && '<?= $page ?>' === 'dashboard') {
        document.body.classList.add('on-mobile-dashboard');
    }
</script>

<div class="account-container">

    <aside class="account-nav">
        <!-- Desktop navigation -->
        <div class="account-nav-box">
            <h3><i class="fa fa-user"></i> My Account</h3>
            <ul>
                <li><a href="?page=dashboard" class="<?= $page == 'dashboard' ? 'active' : '' ?>">Account Dashboard</a></li>
            </ul>
        </div>
        
        <div class="account-nav-box" style="margin-top:15px;">
            <h3><i class="fa fa-ticket-alt"></i> My Tickets</h3>
            <ul>
                <li><a href="?page=current_tickets" class="<?= $page == 'current_tickets' ? 'active' : '' ?>">Current Tickets</a></li>
                <li><a href="?page=finished_tickets" class="<?= $page == 'finished_tickets' ? 'active' : '' ?>">Finished Tickets</a></li>
                <li><a href="?page=winning_tickets" class="<?= $page == 'winning_tickets' ? 'active' : '' ?>">Winning Tickets</a></li>
            </ul>
        </div>

        <div class="account-nav-box" style="margin-top:15px;">
            <h3><i class="fa fa-wallet"></i> My Wallet</h3>
            <ul>
                <li><a href="?page=deposit" class="<?= $page == 'deposit' ? 'active' : '' ?>">Deposit Funds</a></li>
                <li><a href="?page=withdraw" class="<?= $page == 'withdraw' ? 'active' : '' ?>">Withdraw Funds</a></li>
                <li><a href="?page=view_transactions" class="<?= $page == 'view_transactions' ? 'active' : '' ?>">View Transactions</a></li>
            </ul>
        </div>

        <div class="account-nav-box" style="margin-top:15px;">
            <h3><i class="fa fa-cog"></i> My Details</h3>
            <ul>
                <li><a href="?page=personal_details" class="<?= $page == 'personal_details' ? 'active' : '' ?>">My Personal Details</a></li>
                <li><a href="?page=change_password" class="<?= $page == 'change_password' ? 'active' : '' ?>">Change Password</a></li>
            </ul>
        </div>

        <!-- ADDED SUPPORT -->
        <div class="account-nav-box" style="margin-top:15px;">
            <h3><i class="fa fa-headset"></i> Support</h3>
            <ul>
                <li><a href="?page=support" class="<?= $page == 'support' ? 'active' : '' ?>">Support Center</a></li>
            </ul>
        </div>

        <!-- ADDED LOGOUT -->
        <div class="account-nav-box" style="margin-top:15px;">
            <h3><i class="fa fa-sign-out-alt"></i> Account</h3>
            <ul>
                <li><a href="<?= $path_prefix ?>auth/logout.php">Logout</a></li>
            </ul>
        </div>
    </aside>

    <main class="account-content">
        <div class="content-header">
            <span>Account's <?= $full_name ?></span>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?= $message ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>

        <!-- Mobile Back Button (hidden on desktop and dashboard) -->
        <a href="?page=dashboard" class="mobile-back-btn">
            <i class="fa fa-arrow-left"></i> Back to My Account
        </a>

        <div class="content-box">
            <?php
            // 7. --- PHP PAGE SWITCH ---
            switch ($page) {

                // --- DASHBOARD ---
                case 'dashboard':
                    // Fetch dashboard stats
                    $stats_stmt = $conn->prepare(
                        "SELECT 
                           (SELECT COUNT(*) FROM user_plays WHERE user_id = ? AND status = 'pending') as current_tickets,
                           (SELECT COUNT(*) FROM user_plays WHERE user_id = ? AND status IN ('won', 'lost')) as finished_tickets
                        "
                    );
                    $stats_stmt->bind_param("ii", $user_id, $user_id);
                    $stats_stmt->execute();
                    $stats = $stats_stmt->get_result()->fetch_assoc();
                    $stats_stmt->close();

                    // Fetch recent transactions
                    $trans_stmt = $conn->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
                    $trans_stmt->bind_param("i", $user_id);
                    $trans_stmt->execute();
                    $transactions = $trans_stmt->get_result();
                    $trans_stmt->close();
                    
                    ?>

                    <!-- ======================= -->
                    <!-- === MOBILE ICON HTML === -->
                    <!-- ======================= -->
                    <div class="mobile-icon-dashboard">
                        <h2>Welcome, <?= htmlspecialchars($user['first_name']) ?></h2>
                        <div class="mobile-dash-stats">
                            Free Play: <strong><?= $user['free_play'] ?></strong><br>
                            Reward Points: <strong><?= $user['reward_points'] ?> of 25</strong><br>
                            Wallet Balance: <strong>$<?= number_format($user['balance'], 2) ?></strong>
                        </div>
                        <div class="mobile-icon-grid">
                            <a href="?page=current_tickets" class="mobile-icon-box tickets">
                                <i class="fa fa-ticket-alt"></i>
                                <span>My Tickets</span>
                            </a>
                            <a href="?page=deposit" class="mobile-icon-box wallet">
                                <i class="fa fa-wallet"></i>
                                <span>My Wallet</span>
                            </a>
                            <a href="?page=personal_details" class="mobile-icon-box details">
                                <i class="fa fa-user-cog"></i>
                                <span>My Details</span>
                            </a>
                            <a href="?page=withdraw" class="mobile-icon-box withdraw">
                                <i class="fa fa-hand-holding-dollar"></i>
                                <span>Withdraw</span>
                            </a>
                            <a href="?page=support" class="mobile-icon-box support">
                                <i class="fa fa-headset"></i>
                                <span>Support</span>
                            </a>
                            <a href="<?= $path_prefix ?>auth/logout.php" class="mobile-icon-box logout">
                                <i class="fa fa-sign-out-alt"></i>
                                <span>Logout</span>
                            </a>
                        </div>
                    </div>

                    <!-- ========================== -->
                    <!-- === DESKTOP DASHBOARD === -->
                    <!-- ========================== -->
                    <div class="desktop-dashboard">
                        <h2>Welcome to your account page</h2>
                        <div class="dashboard-stats">
                            <div class="stat-box">
                                <div class="label">Wallet Balance</div>
                                <div class="value">$<?= number_format($user['balance'], 2) ?></div>
                            </div>
                            <div class="stat-box">
                                <div class="label">Reward Points</div>
                                <div class="value"><?= $user['reward_points'] ?></div>
                                <div class="sub-value"><?= $points_text // Automated text here ?></div>
                            </div>
                        </div>
                        
                        <div class="dashboard-stats">
                            <div class="stat-box">
                                <div class="label">Current Tickets</div>
                                <div class="value"><?= $stats['current_tickets'] ?></div>
                                <a href="?page=current_tickets">View</a>
                            </div>
                            <div class="stat-box">
                                <div class="label">Finished Tickets</div>
                                <div class="value"><?= $stats['finished_tickets'] ?></div>
                                <a href="?page=finished_tickets">View</a>
                            </div>
                        </div>

                        <h3>My Transactions</h3>
                        <div class="table-responsive">
                            <table class="styled-table">
                                <thead>
                                    <tr>
                                        <th>Purchase Date</th>
                                        <th>Transaction</th>
                                        <th>View Details</th>
                                        <th>Credit</th>
                                        <th>Debit</th>
                                        <th>Balance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($transactions->num_rows > 0): ?>
                                        <?php 
                                        // Note: Calculating running balance is complex in SQL. This is a simplified view.
                                        while($row = $transactions->fetch_assoc()): 
                                            $is_debit = in_array($row['type'], ['withdrawal', 'ticket_purchase']);
                                        ?>
                                            <tr>
                                                <td><?= date('M d, Y H:i', strtotime($row['created_at'])) ?></td>
                                                <td><?= ucfirst(str_replace('_', ' ', $row['type'])) ?> (<?= $row['status'] ?>)</td>
                                                <td><?= htmlspecialchars($row['method'] ?? 'N/A') ?></td>
                                                <td class="font-semibold text-green-600"><?= !$is_debit ? '$' . number_format($row['amount'], 2) : '-' ?></td>
                                                <td class="font-semibold text-red-600"><?= $is_debit ? '$' . number_format($row['amount'], 2) : '-' ?></td>
                                                <td>-</td> </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="6" class="no-data">NO ORDER DETAIL(S) FOUND.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php
                    break;

                // --- PERSONAL DETAILS ---
                case 'personal_details':
                    ?>
                    <h2>My Personal Details</h2>
                    <p>Here you can edit your personal information.</p>
                    <form action="?page=personal_details" method="POST">
                        <input type="hidden" name="action" value="update_details">
                        <div class="form-group">
                            <label for="first_name">First Name</label>
                            <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($user['first_name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="last_name">Last Name</label>
                            <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($user['last_name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="mobile">Mobile Number</label>
                            <input type="text" id="mobile" name="mobile" value="<?= htmlspecialchars($user['mobile'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="dob">Date of Birth</label>
                            <input type="date" id="dob" name="dob" value="<?= htmlspecialchars($user['dob'] ?? '') ?>">
                        </div>
                        <button type="submit" class="btn">Save Changes</button>
                    </form>
                    <?php
                    break;

                // --- CHANGE PASSWORD ---
                case 'change_password':
                    ?>
                    <h2>Change Password</h2>
                    <p>Update your account password here. Must be at least 8 characters.</p>
                    <form action="?page=change_password" method="POST">
                        <input type="hidden" name="action" value="update_password">
                        <div class="form-group">
                            <label for="old_password">Old Password</label>
                            <input type="password" id="old_password" name="old_password" required>
                        </div>
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" required>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>
                        <button type="submit" class="btn">Update Password</button>
                    </form>
                    <?php
                    break;
                
                // --- CURRENT TICKETS (NEW MODAL FEATURE) ---
                case 'current_tickets':
                    // NEW QUERY: Join lotteries to get all the data needed for the modal
                    $stmt = $conn->prepare(
                        "SELECT 
                            p.created_at, p.numbers,
                            l.name as lottery_name, l.logo_url, l.prize_pool, l.draw_date_utc
                         FROM user_plays p
                         JOIN lotteries l ON p.lottery_id = l.id
                         WHERE p.user_id = ? AND p.status = 'pending'
                         ORDER BY l.draw_date_utc ASC"
                    );
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $tickets = $stmt->get_result();
                    ?>
                    <h2>Current Tickets</h2>
                    <p>Here you can view your current tickets, for which there are still draws to take place.</p>
                    <div class="table-responsive">
                        <table class="styled-table">
                            <thead>
                                <tr>
                                    <th>Purchase Date</th>
                                    <th>Lottery game</th>
                                    <th>Winnings</th>
                                    <th>View Ticket</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($tickets->num_rows > 0): ?>
                                    <?php while($row = $tickets->fetch_assoc()): 
                                        // Prepare data for the modal
                                        $numbers_json = htmlspecialchars($row['numbers'], ENT_QUOTES, 'UTF-8');
                                        // Ensure we treat the date as UTC and format to ISO 8601
                                        $draw_date_iso = (new DateTime($row['draw_date_utc'], new DateTimeZone('UTC')))->format(DateTime::ATOM); // e.g., 2025-10-31T22:00:00+00:00
                                    ?>
                                        <tr>
                                            <td><?= date('M d, Y H:i', strtotime($row['created_at'])) ?></td>
                                            <td><?= htmlspecialchars($row['lottery_name']) ?></td>
                                            <td>-</td>
                                            <td>
                                                <!-- NEW: Changed to a button with data attributes -->
                                                <button type="button" class="view-ticket-btn text-blue-600 font-semibold hover:underline"
                                                    data-name="<?= htmlspecialchars($row['lottery_name']) ?>"
                                                    data-image="<?= $path_prefix . htmlspecialchars($row['logo_url']) ?>"
                                                    data-jackpot="<?= htmlspecialchars($row['prize_pool']) ?>"
                                                    data-numbers="<?= $numbers_json ?>"
                                                    data-draw-date="<?= $draw_date_iso ?>">
                                                    View
                                                </button>
                                            </td> 
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="no-data">NO ORDER DETAIL(S) FOUND.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php
                    $stmt->close();
                    break;

                // --- FINISHED TICKETS ---
                case 'finished_tickets':
                    $stmt = $conn->prepare(
                        "SELECT p.created_at, l.name as lottery_name, p.status, p.prize_amount
                         FROM user_plays p
                         JOIN lotteries l ON p.lottery_id = l.id
                         WHERE p.user_id = ? AND p.status IN ('won', 'lost')
                         ORDER BY p.created_at DESC"
                    );
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $tickets = $stmt->get_result();
                    ?>
                    <h2>Finished Tickets</h2>
                    <p>Here you can view your completed tickets.</p>
                    <div class="table-responsive">
                        <table class="styled-table">
                            <thead>
                                <tr>
                                    <th>Purchase Date</th>
                                    <th>Lottery game</th>
                                    <th>Winnings</th>
                                    <th>View Ticket</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($tickets->num_rows > 0): ?>
                                    <?php while($row = $tickets->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= date('M d, Y H:i', strtotime($row['created_at'])) ?></td>
                                            <td><?= htmlspecialchars($row['lottery_name']) ?></td>
                                            <td>
                                                <?php if ($row['status'] == 'won'): ?>
                                                    <span style="color:green; font-weight:bold;">$<?= number_format($row['prize_amount'], 2) ?></span>
                                                <?php else: ?>
                                                    $0.00
                                                <?php endif; ?>
                                            </td>
                                            <td><a href="#">View</a></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="no-data">NO ORDER DETAIL(S) FOUND.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php
                    $stmt->close();
                    break;

                // --- WINNING TICKETS ---
                case 'winning_tickets':
                    $stmt = $conn->prepare(
                        "SELECT p.created_at, l.name as lottery_name, p.prize_amount
                         FROM user_plays p
                         JOIN lotteries l ON p.lottery_id = l.id
                         WHERE p.user_id = ? AND p.status = 'won'
                         ORDER BY p.created_at DESC"
                    );
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $tickets = $stmt->get_result();
                    ?>
                    <h2>Winning Tickets</h2>
                    <p>This is where you can view any tickets which have won a prize.</p>
                    <div class="table-responsive">
                        <table class="styled-table">
                            <thead>
                                <tr>
                                    <th>Purchase Date</th>
                                    <th>Lottery game</th>
                                    <th>Winnings</th>
                                    <th>View Ticket</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($tickets->num_rows > 0): ?>
                                    <?php while($row = $tickets->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= date('M d, Y H:i', strtotime($row['created_at'])) ?></td>
                                            <td><?= htmlspecialchars($row['lottery_name']) ?></td>
                                            <td>
                                                <span style="color:green; font-weight:bold;">$<?= number_format($row['prize_amount'], 2) ?></span>
                                            </td>
                                            <td><a href="#">View</a></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="no-data">NO ORDER DETAIL(S) FOUND.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php
                    $stmt->close();
                    break;

                // --- DEPOSIT FUNDS (UPDATED) ---
                case 'deposit':
                    // Fetch active gateways from DB
                    $gateways_result = $conn->query("SELECT * FROM payment_gateways WHERE is_active = 1 ORDER BY id ASC");
                    $gateways = $gateways_result->fetch_all(MYSQLI_ASSOC);
                    
                    // Find Stripe and get its public key
                    $stripe_public_key = '';
                    if (!empty($gateways)) {
                        foreach ($gateways as $gw) {
                            if ($gw['name'] === 'stripe') {
                                $stripe_public_key = ($gw['mode'] == 'test') ? $gw['test_keys'] : $gw['test_keys'];
                                break;
                            }
                        }
                    }
                    ?>
                    <!-- Load Stripe.js -->
                    <script src="https://js.stripe.com/v3/"></script>

                    <h2>Deposit Funds</h2>
                    <p>Please select an amount and payment method.</p>

                    <!-- NOTE: This form no longer needs an 'action' or 'method' -->
                    <form id="payment-form" class="space-y-4">
                        <div class="form-group">
                            <label for="amount_to_add">Amount to Add (USD)</label>
                            <input type="number" id="amount_to_add" name="amount" min="5" step="1" value="10" required 
                                   class="text-lg p-2 border border-gray-300 rounded-md">
                        </div>

                        <div class="form-group">
                            <label>Select Payment Method:</label>
                            <div class="gateway-select">
                                <?php if (empty($gateways)): ?>
                                    <p class="text-red-600">No payment methods are currently active. Please contact support.</p>
                                <?php else: ?>
                                    <?php foreach ($gateways as $index => $gateway): ?>
                                        <label for="gw_<?= htmlspecialchars($gateway['name']) ?>">
                                            <input type="radio" name="payment_method" value="<?= htmlspecialchars($gateway['name']) ?>" 
                                                   id="gw_<?= htmlspecialchars($gateway['name']) ?>" class="hidden-radio"
                                                   <?= $index == 0 ? 'checked' : '' ?>> <!-- Default check the first one -->
                                            <div class="gateway-option">
                                                <span class="text-xl mr-2">
                                                    <?php if($gateway['name'] == 'stripe') echo '💳'; elseif($gateway['name'] == 'paypal') echo '🅿️'; else echo '💰'; ?>
                                                </span>
                                                <label for="gw_<?= htmlspecialchars($gateway['name']) ?>"><?= htmlspecialchars($gateway['display_name']) ?></label>
                                            </div>
                                        </label>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Stripe.js Card Element -->
                        <div id="stripe-payment-form">
                            <label class="block mb-2 font-semibold text-gray-700">Enter Card Details:</label>
                            <div id="stripe-card-element">
                                <!-- A Stripe Element will be inserted here. -->
                            </div>
                            <!-- Used to display form errors. -->
                            <div id="stripe-card-errors" role="alert" class="alert-error" style="display: none;"></div>
                        </div>

                        <!-- PayPal Button (Placeholder) -->
                        <div id="paypal-payment-form" style="display: none;">
                            <p class="text-center text-gray-600 p-4 bg-gray-100 rounded-md">
                                You will be redirected to PayPal to complete your payment.
                            </p>
                            <!-- This button is a placeholder, logic not implemented -->
                            <button type="button" id="paypal-btn" class="btn w-full">Proceed to PayPal</button>
                        </div>
                        
                        <div id="loader"></div>
                        
                        <!-- BUG FIX: Changed type="submit" to type="button" -->
                        <button type="button" id="submit-payment-btn" class="btn w-full">
                            Pay $<span id="pay-amount">10.00</span>
                        </button>
                    </form>
                    <?php
                    break;

                // --- WITHDRAW FUNDS ---
                case 'withdraw':
                    ?>
                    <h2>Withdraw Funds</h2>
                    <p>Here you can withdraw funds from your account wallet.</p>
                    <div class="stat-box" style="text-align:left; margin-bottom: 20px;">
                        <div class="label">Available to withdraw:</div>
                        <div class="value">$<?= number_format($user['balance'], 2) ?></div>
                    </div>

                    <form action="?page=withdraw" method="POST">
                        <input type="hidden" name="action" value="request_withdrawal">
                        
                        <div class="form-group">
                            <label for="amount">Amount to Withdraw: $</label>
                            <input type="number" id="amount" name="amount" step="0.01" required class="p-2 border border-gray-300 rounded-md">
                        </div>

                        <div class="table-responsive">
                            <table class="styled-table" style="margin-bottom:20px;">
                                <thead>
                                    <tr>
                                        <th></th>
                                        <th>Payment Method</th>
                                        <th>Minimal Withdrawal</th>
                                        <th>Processing Fees</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><input type="radio" name="payment_method" value="International Bank Transfer" data-target="details_bank" checked></td>
                                        <td>International Bank Transfer</td>
                                        <td>$35.00</td>
                                        <td>$15.00</td>
                                    </tr>
                                    <tr>
                                        <td><input type="radio" name="payment_method" value="PayPal" data-target="details_paypal"></td>
                                        <td>PayPal</td>
                                        <td>$5.00</td>
                                        <td>$1.00</td>
                                    </tr>
                                    <tr>
                                        <td><input type="radio" name="payment_method" value="Neteller" data-target="details_neteller"></td>
                                        <td>Neteller</td>
                                        <td>$5.00</td>
                                        <td>$1.00</td>
                                    </tr>
                                    <tr>
                                        <td><input type="radio" name="payment_method" value="Crypto Transfer" data-target="details_crypto"></td>
                                        <td>Crypto Transfer</td>
                                        <td>$5.00</td>
                                        <td>$1.00</td>
                                    </tr>
                                    <tr>
                                        <td><input type="radio" name="payment_method" value="Revolut" data-target="details_revolut"></td>
                                        <td>Revolut</td>
                                        <td>$5.00</td>
                                        <td>$1.00</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div id="details_bank" class="payment-details-section space-y-4">
                            <h4>Please enter the following details for your Bank Account</h4>
                            <div class="form-group"><label>Bank Name:</label><input type="text" name="bank_name"></div>
                            <div class="form-group"><label>Sort Code:</label><input type="text" name="sort_code"></div>
                            <div class="form-group"><label>Bank Address:</label><textarea name="bank_address"></textarea></div>
                            <div class="form-group"><label>Account Number:</label><input type="text" name="account_number"></div>
                            <div class="form-group"><label>SWIFT/BIC Code:</label><input type="text" name="swift_bic"></div>
                            <div class="form-group"><label>Iban No:</label><input type="text" name="iban"></div>
                            <div class="form-group"><label>Comments:</label><textarea name="comments_bank"></textarea></div>
                        </div>

                        <div id="details_paypal" class="payment-details-section space-y-4" style="display:none;">
                            <h4>Please enter the following details for your PayPal account</h4>
                            <div class="form-group"><label>PayPal Email Address:</label><input type="email" name="paypal_email"></div>
                            <div class="form-group"><label>Comments:</label><textarea name="comments_paypal"></textarea></div>
                        </div>

                        <div id="details_crypto" class="payment-details-section space-y-4" style="display:none;">
                            <h4>Please enter the following details for your Crypto Wallet</h4>
                            <div class="form-group">
                                <label>Select your stable coin:</label>
                                <select name="stable_coin">
                                    <option value="USDT_ERC20">USDT (ERC20)</option>
                                    <option value="USDT_TRC20">USDT (TRC20)</option>
                                    <option value="USDC">USDC</option>
                                    <option value="BUSD">BUSD</option>
                                </select>
                            </div>
                            <div class="form-group"><label>Enter your wallet address:</label><input type="text" name="wallet_address"></div>
                        </div>

                        <div id="details_neteller" class="payment-details-section" style="display:none;">
                            <p>Neteller form fields placeholder...</p>
                        </div>
                        <div id="details_revolut" class="payment-details-section" style="display:none;">
                            <p>Revolut form fields placeholder...</p>
                        </div>


                        <div class="form-group" style="margin-top:20px;">
                            <label class="flex items-center">
                                <input type="checkbox" name="declaration" required class="h-4 w-4">
                                <span class="ml-2">
                                    I have read, accept and agree to be bound by the Terms and Conditions and
                                    Rules and Privacy Policy of this website.
                                </span>
                            </label>
                        </div>
                        
                        <button type="submit" class="btn">Submit</button>

                    </form>
                    <?php
                    break;
                
                // --- VIEW TRANSACTIONS ---
                case 'view_transactions':
                    $stmt = $conn->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC");
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $transactions = $stmt->get_result();
                    ?>
                    <h2>View Transactions</h2>
                    <p>Here is a complete history of all your transactions.</p>
                    <div class="table-responsive">
                        <table class="styled-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($transactions->num_rows > 0): ?>
                                    <?php while($row = $transactions->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= date('M d, Y H:i', strtotime($row['created_at'])) ?></td>
                                            <td><?= ucfirst(str_replace('_', ' ', $row['type'])) ?></td>
                                            <td class="font-semibold" style="color: <?= in_array($row['type'], ['deposit', 'prize_payout']) ? 'green' : 'red' ?>;">
                                                <?= in_array($row['type'], ['deposit', 'prize_payout']) ? '+' : '-' ?>
                                                $<?= number_format($row['amount'], 2) ?>
                                            </td>
                                            <td><?= htmlspecialchars($row['method'] ?? 'N/A') ?></td>
                                            <td>
                                                <span style="font-weight:bold; color: <?= $row['status'] == 'completed' ? 'green' : ($row['status'] == 'pending' ? 'orange' : 'red') ?>">
                                                    <?= ucfirst($row['status']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="no-data">NO TRANSACTIONS FOUND.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php
                    $stmt->close();
                    break;

                // --- SUPPORT PAGE ---
                case 'support':
                    ?>
                    <h2>Support Center</h2>
                    <p>Welcome to our Support Center. How can we help you today?</p>
                    
                    <form action="?page=support" method="POST">
                        <div class="form-group">
                            <label for="support_topic">Select a Topic</label>
                            <select id="support_topic" name="support_topic">
                                <option value="account">My Account & Security</option>
                                <option value="payments">Deposits & Withdrawals</option>
                                <option value="gameplay">Gameplay & Tickets</option>
                                <option value="technical">Technical Issues</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="support_message">Your Message</label>
                            <textarea id="support_message" name="support_message" rows="6" placeholder="Please describe your issue in detail..."></textarea>
                        </div>
                        
                        <button type="submit" class="btn" name="action" value="submit_ticket">Submit Support Ticket</button>
                    </form>
                    
                    <h3 style="margin-top: 30px;">Contact Us Directly</h3>
                    <p>If you need immediate assistance, you can also reach out to us at <strong>support@lottoffy.com</strong>.</p>
                    <?php
                    break;

                // --- DEFAULT (fallback) ---
                default:
                    echo "<h2>Welcome to your account</h2><p>Please select an option from the menu.</p>";
                    break;
            }
            ?>
        </div>
    </main>
</div>

<!-- =================================== -->
<!-- === NEW TICKET MODAL HTML === -->
<!-- =================================== -->
<div id="ticket-modal-overlay" class="modal-overlay">
    <div class="modal-content relative" style="max-height: 90vh; overflow-y: auto;">
        <button id="modal-close-btn" class="modal-close-btn">&times;</button>
        
        <img src="" id="modal-img" alt="Lottery Logo" class="h-20 mx-auto mb-4 object-contain">
        
        <h2 id="modal-name" class="text-2xl font-bold text-center text-gray-800 mb-2"></h2>
        <p id="modal-jackpot" class="text-lg text-center text-gray-600 mb-4"></p>

        <div class="mb-4">
            <p class="text-sm font-semibold text-center text-gray-700 mb-2">Your Numbers:</p>
            <div id="modal-numbers" class="ticket-numbers">
                <!-- Numbers injected by JS -->
            </div>
        </div>

        <div id="modal-countdown" class="ticket-countdown">
            <!-- Countdown injected by JS -->
        </div>
    </div>
</div>
<!-- === END OF MODAL === -->


<!-- 
=================================================================
THIS SCRIPT BLOCK CONTAINS ALL THE FIXES
=================================================================
-->
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // --- (FIX) WITHDRAW PAGE LOGIC ---
    const withdrawForm = document.querySelector('form[action="?page=withdraw"]');
    if (withdrawForm) {
        const paymentRadios = withdrawForm.querySelectorAll('input[name="payment_method"]');
        const detailSections = withdrawForm.querySelectorAll('.payment-details-section');

        function toggleDetails() {
            const checkedRadio = withdrawForm.querySelector('input[name="payment_method"]:checked');
            if (!checkedRadio) return; 
            
            const targetId = checkedRadio.getAttribute('data-target');

            // Hide all sections
            detailSections.forEach(section => {
                section.style.display = 'none';
            });

            // Show the target section
            if (targetId) {
                const targetSection = document.getElementById(targetId);
                if (targetSection) {
                    targetSection.style.display = 'block';
                }
            }
        }
        paymentRadios.forEach(radio => {
            radio.addEventListener('change', toggleDetails);
        });
        toggleDetails(); // Run on page load
    }

    // --- (FIX) MOBILE NAVIGATION LOGIC ---
    if (window.innerWidth <= 767 && '<?= $page ?>' !== 'dashboard') {
        document.body.classList.add('on-mobile-subpage');
        document.querySelector('.account-content').classList.add('show-mobile-sub-content');
    }

    // --- (FIX) Clean URL after success redirect ---
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('payment') === 'success') {
        // Clean the URL
        window.history.replaceState(null, null, window.location.pathname + '?page=dashboard');
    }

    // ===================================
    // === (FIX) TICKET MODAL JAVASCRIPT ===
    // ===================================
    const modalOverlay = document.getElementById('ticket-modal-overlay');
    if (modalOverlay) { // Check if modal exists
        const modalCloseBtn = document.getElementById('modal-close-btn');
        const ticketButtons = document.querySelectorAll('.view-ticket-btn');
        let countdownInterval = null;

        ticketButtons.forEach(button => {
            button.addEventListener('click', function() {
                // 1. Get data from button
                const name = this.dataset.name;
                const jackpot = this.dataset.jackpot;
                const image = this.dataset.image;
                const drawDate = this.dataset.drawDate;
                const numbers = JSON.parse(this.dataset.numbers);

                // 2. Populate modal
                document.getElementById('modal-img').src = image;
                document.getElementById('modal-name').textContent = name;
                document.getElementById('modal-jackpot').textContent = jackpot;
                
                const numbersContainer = document.getElementById('modal-numbers');
                numbersContainer.innerHTML = ''; // Clear old numbers
                numbers.forEach(num => {
                    numbersContainer.innerHTML += `<div class="ticket-number">${num}</div>`;
                });
                
                // 3. Start countdown
                startModalCountdown(drawDate);
                
                // 4. Show modal
                modalOverlay.classList.add('is-visible');
            });
        });

        // Close modal
        function closeModal() {
            modalOverlay.classList.remove('is-visible');
            if (countdownInterval) clearInterval(countdownInterval);
        }
        modalCloseBtn.addEventListener('click', closeModal);
        modalOverlay.addEventListener('click', function(e) {
            if (e.target === modalOverlay) {
                closeModal();
            }
        });

        // Countdown logic
        function startModalCountdown(drawTimeUTC) {
            if (countdownInterval) clearInterval(countdownInterval);
            const countdownEl = document.getElementById('modal-countdown');
            
            function updateCountdown() {
                const now = new Date().getTime();
                // We receive an ISO 8601 string (e.g., 2025-10-31T22:00:00+00:00)
                // This is directly parseable by new Date()
                const drawTimestamp = new Date(drawTimeUTC).getTime();
                const distance = drawTimestamp - now;

                if (distance <= 0) {
                    clearInterval(countdownInterval);
                    countdownEl.innerHTML = `<span>Draw in Progress</span>`;
                    countdownEl.style.backgroundColor = '#d4edda'; // Green
                    countdownEl.style.borderColor = '#c3e6cb';
                    countdownEl.style.color = '#155724';
                    return;
                }

                const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                countdownEl.innerHTML = `Draws in: ${days}d ${hours}h ${minutes}m ${seconds}s`;
            }

            updateCountdown();
            countdownInterval = setInterval(updateCountdown, 1000);
        }
    } // end if(modalOverlay)

    // ===================================
    // === (FIX) DEPOSIT FORM JAVASCRIPT ===
    // ===================================
    const paymentForm = document.getElementById('payment-form');
    if (paymentForm) {
        const stripePublicKey = '<?= $stripe_public_key ?>';
        
        // --- Form Elements ---
        const amountInput = document.getElementById('amount_to_add');
        const payAmountSpan = document.getElementById('pay-amount');
        const paymentRadios = document.querySelectorAll('input[name="payment_method"]');
        
        // --- Stripe Elements ---
        const stripeForm = document.getElementById('stripe-payment-form');
        const stripeBtn = document.getElementById('submit-payment-btn'); // This is the button we listen to
        const cardErrors = document.getElementById('stripe-card-errors');
        
        // --- PayPal Elements ---
        const paypalForm = document.getElementById('paypal-payment-form');
        
        // --- Loader ---
        const loader = document.getElementById('loader');
        
        let stripe, elements, card;

        if (!stripePublicKey) {
            console.error('Stripe public key is not set.');
            if (document.getElementById('stripe-payment-form')) {
                document.getElementById('stripe-payment-form').innerHTML = '<div class="alert-error" style="padding: 10px;">Stripe is not configured correctly. Please contact support.</div>';
            }
            if (stripeBtn) stripeBtn.disabled = true;
        } else {
             // --- Initialize Stripe ---
            stripe = Stripe(stripePublicKey);
            elements = stripe.elements();
            card = elements.create('card', {
                style: {
                    base: {
                        fontSize: '16px',
                        color: '#32325d',
                        '::placeholder': { color: '#aab7c4' }
                    },
                    invalid: { color: '#fa755a', iconColor: '#fa755a' }
                }
            });
            card.mount('#stripe-card-element');
        }

        // --- Event Listeners ---
        amountInput.addEventListener('input', function() {
            let amount = parseFloat(amountInput.value) || 0;
            payAmountSpan.textContent = amount.toFixed(2);
        });

        paymentRadios.forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.value === 'stripe') {
                    stripeForm.style.display = 'block';
                    stripeBtn.style.display = 'block';
                    paypalForm.style.display = 'none';
                } else if (this.value === 'paypal') {
                    stripeForm.style.display = 'none';
                    stripeBtn.style.display = 'none'; // Hide main pay btn
                    paypalForm.style.display = 'block';
                } else { // Other gateways
                    stripeForm.style.display = 'none';
                    stripeBtn.style.display = 'block'; // Show main pay btn
                    paypalForm.style.display = 'none';
                }
            });
        });
        
        // Initial check on page load
        const checkedRadio = document.querySelector('input[name="payment_method"]:checked');
        if (checkedRadio) {
            checkedRadio.dispatchEvent(new Event('change'));
        }

        // --- BUG FIX: Listen for CLICK on the BUTTON, not submit on the form ---
        stripeBtn.addEventListener('click', async function(event) {
            
            const selectedGateway = document.querySelector('input[name="payment_method"]:checked').value;
            
            // Handle Stripe
            if (selectedGateway === 'stripe') {
                if (!stripe) {
                    showError('Stripe is not initialized. Please check configuration.');
                    return;
                }
                
                setLoading(true);
                
                const amount = parseFloat(amountInput.value);
                if (amount < 5) {
                    showError('Minimum deposit is $5.00');
                    setLoading(false);
                    return;
                }

                // 1. Create Payment Intent on server
                try {
                    const response = await fetch('<?= $path_prefix ?>api/create_payment_intent.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ amount: amount })
                    });
                    
                    const data = await response.json();

                    if (data.error) {
                        showError(data.error);
                        setLoading(false);
                        return;
                    }

                    // 2. Confirm the card payment with Stripe.js
                    const { paymentIntent, error } = await stripe.confirmCardPayment(
                        data.client_secret, {
                            payment_method: {
                                card: card,
                                billing_details: {
                                    name: '<?= addslashes($full_name) ?>',
                                    email: '<?= addslashes($user['email']) ?>'
                                }
                            }
                        }
                    );

                    if (error) {
                        // Show error to your customer
                        showError(error.message);
                        setLoading(false);
                        return;
                    }

                    // 3. Payment succeeded. Fulfill the order on the server.
                    if (paymentIntent.status === 'succeeded') {
                        const fulfillResponse = await fetch('<?= $path_prefix ?>api/fulfill_payment.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ payment_intent_id: paymentIntent.id, amount: amount })
                        });
                        
                        const fulfillData = await fulfillResponse.json();

                        if (fulfillData.success) {
                            // Payment successful! Reload to dashboard page to show new balance and success message.
                            window.location.href = '?page=dashboard&payment=success';
                        } else {
                            showError(fulfillData.error || 'Payment was successful but failed to update balance. Please contact support.');
                            setLoading(false);
                        }
                    }
                } catch (err) {
                    console.error(err);
                    showError('A network error occurred. Please try again.');
                    setLoading(false);
                }
            } else {
                // Handle other gateways
                alert('The selected payment gateway is not yet implemented.');
            }
        });

        function setLoading(isLoading) {
            if (isLoading) {
                stripeBtn.disabled = true;
                loader.style.display = 'block';
                cardErrors.textContent = '';
                cardErrors.style.display = 'none';
            } else {
                stripeBtn.disabled = false;
                loader.style.display = 'none';
            }
        }

        function showError(message) {
            cardErrors.textContent = message;
            cardErrors.style.display = 'block';
        }
    }
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // --- WITHDRAW PAGE LOGIC ---
    // Find the form that contains the withdrawal logic
    const withdrawForm = document.querySelector('form[action="?page=withdraw"]');
    
    if (withdrawForm) {
        // Get all the radio buttons for payment methods
        const paymentRadios = withdrawForm.querySelectorAll('input[name="payment_method"]');
        // Get all the divs that show payment details
        const detailSections = withdrawForm.querySelectorAll('.payment-details-section');

        // This function will show/hide the correct divs
        function toggleDetails() {
            // Find out which radio button is currently checked
            const checkedRadio = withdrawForm.querySelector('input[name="payment_method"]:checked');
            if (!checkedRadio) return; 
            
            // Get the 'data-target' attribute from the checked radio (e.g., "details_bank")
            const targetId = checkedRadio.getAttribute('data-target');

            // First, hide all detail sections
            detailSections.forEach(section => {
                section.style.display = 'none';
            });

            // Now, show the one that matches the targetId
            if (targetId) {
                const targetSection = document.getElementById(targetId);
                if (targetSection) {
                    targetSection.style.display = 'block';
                }
            }
        }

        // Add an event listener to every radio button
        paymentRadios.forEach(radio => {
            radio.addEventListener('change', toggleDetails);
        });

        // Run the function once on page load to set the correct initial state
        toggleDetails();
    }

    // --- (FIX) Clean URL after success redirect ---
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('payment') === 'success') {
        // Clean the URL
        window.history.replaceState(null, null, window.location.pathname + '?page=dashboard');
    }

});
</script>

<?php
include $path_prefix . 'includes/footer.php';
?>