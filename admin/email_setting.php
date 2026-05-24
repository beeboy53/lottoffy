<?php
// admin/email_setting.php
include 'includes/header.php'; // Includes session_start() and db.php
require_once __DIR__ . '/../vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// --- Helper Functions (from register_process.php, adapted for admin) ---
function getAppSettings($conn) {
    $settings = [];
    $result = $conn->query("SELECT setting_key, setting_value FROM app_settings");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $settings;
}

/**
 * Generic email sending function
 * @param array $settings - The app settings array
 * @param string $to_email
 * @param string $to_name
 * @param string $subject
 * @param string $body - HTML content
 * @return bool|string True on success, error string on failure
 */
function sendGenericEmail($settings, $to_email, $to_name, $subject, $body) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $settings['smtp_host'] ?? 'smtp.example.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $settings['smtp_username'] ?? '';
        $mail->Password   = $settings['smtp_password'] ?? '';
        $mail->SMTPSecure = $settings['smtp_secure'] ?? PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $settings['smtp_port'] ?? 587;

        $from_email = $settings['smtp_from_email'] ?? 'no-reply@example.com';
        $from_name  = $settings['smtp_from_name'] ?? 'Your App';
        $mail->setFrom($from_email, $from_name);
        
        $mail->addAddress($to_email, $to_name);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        return "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
    }
}
// --- END Helper Functions ---


$message = '';
$message_type = ''; // 'success' or 'error'

// --- Handle POST Actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // === Update SMTP Settings ===
    if ($_POST['action'] === 'update_settings') {
        // $conn comes from header.php -> db.php
        $stmt = $conn->prepare("INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        
        if (!$stmt) {
            $message = "Database Error: Could not prepare statement. " . $conn->error;
            $message_type = 'error';
        } else {
            $settings_to_update = [
                'mail_mode' => $_POST['mail_mode'] ?? 'test',
                'smtp_host' => $_POST['smtp_host'] ?? '',
                'smtp_port' => $_POST['smtp_port'] ?? '587',
                'smtp_secure' => $_POST['smtp_secure'] ?? 'tls',
                'smtp_username' => $_POST['smtp_username'] ?? '',
                'smtp_password' => $_POST['smtp_password'] ?? '',
                'smtp_from_email' => $_POST['smtp_from_email'] ?? '',
                'smtp_from_name' => $_POST['smtp_from_name'] ?? ''
            ];

            $success = true;
            foreach ($settings_to_update as $key => $value) {
                $stmt->bind_param("ss", $key, $value);
                if (!$stmt->execute()) {
                    $success = false;
                }
            }
            $stmt->close();

            if ($success) {
                $message = "Settings updated successfully!";
                $message_type = 'success';
            } else {
                $message = "Error updating settings: " . $conn->error;
                $message_type = 'error';
            }
        }
    }

    // === Send Test Email ===
    if ($_POST['action'] === 'send_test') {
        $test_email = $_POST['test_email'] ?? null;
        if (!filter_var($test_email, FILTER_VALIDATE_EMAIL)) {
            $message = "Invalid test email address provided.";
            $message_type = 'error';
        } else {
            $current_settings = getAppSettings($conn); // Get saved settings
            $subject = "SMTP Test Email from " . ($current_settings['smtp_from_name'] ?? 'Your App');
            $body = "This is a test email to verify your SMTP settings.<br><br>If you received this, it works!";
            
            $result = sendGenericEmail($current_settings, $test_email, "Admin", $subject, $body);

            if ($result === true) {
                $message = "Test email sent successfully to $test_email!";
                $message_type = 'success';
            } else {
                $message = "Failed to send test email: $result";
                $message_type = 'error';
            }
        }
    }

    // === Send Promotional Email ===
    if ($_POST['action'] === 'send_promo') {
        set_time_limit(0); // Allow script to run for a long time
        
        $subject = $_POST['promo_subject'] ?? 'A message from us';
        $body = $_POST['promo_body'] ?? 'Hello!'; // This can be full HTML
        
        if (empty($subject) || empty($body)) {
            $message = "Promotional email subject and body cannot be empty.";
            $message_type = 'error';
        } else {
            $current_settings = getAppSettings($conn);
            $users_result = $conn->query("SELECT email, first_name, last_name FROM users WHERE email IS NOT NULL AND email != ''");
            
            $sent_count = 0;
            $fail_count = 0;
            $failed_emails = [];

            if ($users_result && $users_result->num_rows > 0) {
                while ($user = $users_result->fetch_assoc()) {
                    $full_name = $user['first_name'] . ' ' . $user['last_name'];
                    $result = sendGenericEmail($current_settings, $user['email'], $full_name, $subject, $body);
                    if ($result === true) {
                        $sent_count++;
                    } else {
                        $fail_count++;
                        $failed_emails[] = $user['email'] . " ($result)";
                    }
                    // Avoid hitting mail server limits
                    sleep(1); 
                }
                $message = "Promotional email send complete. Sent: $sent_count. Failed: $fail_count.";
                if ($fail_count > 0) {
                    $message .= "<br>Failed emails: " . implode(', ', $failed_emails);
                }
                $message_type = 'success';

            } else {
                $message = "No users found to send email to.";
                $message_type = 'error';
            }
        }
    }
}

// Get current settings for form display
$settings = getAppSettings($conn);

?>

<!-- Page Title -->
<h1 class="text-3xl font-bold text-gray-800 mb-6">Email Settings</h1>

<!-- Display Messages -->
<?php if ($message): ?>
    <div class="mb-4 p-4 rounded-md <?php echo $message_type === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    <!-- Column 1: SMTP Settings -->
    <div class="bg-white p-6 rounded-lg shadow-md">
        <h2 class="text-xl font-semibold mb-4">SMTP Configuration</h2>
        <form action="email_setting.php" method="POST">
            <input type="hidden" name="action" value="update_settings">
            <div class="space-y-4">
                
                <div>
                    <label for="mail_mode" class="block text-sm font-medium text-gray-700">Mail Mode</label>
                    <select id="mail_mode" name="mail_mode" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="test" <?php echo ($settings['mail_mode'] ?? 'test') === 'test' ? 'selected' : ''; ?>>Test (Show code on screen)</option>
                        <option value="live" <?php echo ($settings['mail_mode'] ?? '') === 'live' ? 'selected' : ''; ?>>Live (Send real email)</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">"Test" mode will prevent registration emails from sending.</p>
                </div>

                <div>
                    <label for="smtp_host" class="block text-sm font-medium text-gray-700">SMTP Host</label>
                    <input type="text" name="smtp_host" id="smtp_host" value="<?php echo htmlspecialchars($settings['smtp_host'] ?? ''); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="smtp_port" class="block text-sm font-medium text-gray-700">SMTP Port</label>
                        <input type="text" name="smtp_port" id="smtp_port" value="<?php echo htmlspecialchars($settings['smtp_port'] ?? '587'); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm">
                    </div>
                    <div>
                        <label for="smtp_secure" class="block text-sm font-medium text-gray-700">SMTP Secure</label>
                        <select id="smtp_secure" name="smtp_secure" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm">
                            <option value="tls" <?php echo ($settings['smtp_secure'] ?? 'tls') === 'tls' ? 'selected' : ''; ?>>tls</option>
                            <option value="ssl" <?php echo ($settings['smtp_secure'] ?? '') === 'ssl' ? 'selected' : ''; ?>>ssl</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="smtp_username" class="block text-sm font-medium text-gray-700">SMTP Username</label>
                    <input type="text" name="smtp_username" id="smtp_username" value="<?php echo htmlspecialchars($settings['smtp_username'] ?? ''); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm">
                </div>

                <div>
                    <label for="smtp_password" class="block text-sm font-medium text-gray-700">SMTP Password</label>
                    <input type="password" name="smtp_password" id="smtp_password" value="<?php echo htmlspecialchars($settings['smtp_password'] ?? ''); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm">
                </div>

                <div>
                    <label for="smtp_from_email" class="block text-sm font-medium text-gray-700">From Email</label>
                    <input type="email" name="smtp_from_email" id="smtp_from_email" value="<?php echo htmlspecialchars($settings['smtp_from_email'] ?? ''); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm">
                </div>

                <div>
                    <label for="smtp_from_name" class="block text-sm font-medium text-gray-700">From Name</label>
                    <input type="text" name="smtp_from_name" id="smtp_from_name" value="<?php echo htmlspecialchars($settings['smtp_from_name'] ?? ''); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm">
                </div>

                <div>
                    <button type="submit" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                        Save Settings
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Column 2: Test & Promo -->
    <div class="space-y-6">

        <!-- Send Test Email -->
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-xl font-semibold mb-4">Send Test Email</h2>
            <p class="text-sm text-gray-600 mb-2">This will use your <strong class="text-red-600">saved</strong> settings. Please save any changes before testing.</p>
            <form action="email_setting.php" method="POST">
                <input type="hidden" name="action" value="send_test">
                <div class="space-y-4">
                    <div>
                        <label for="test_email" class="block text-sm font-medium text-gray-700">Recipient Email</label>
                        <input type="email" name="test_email" id="test_email" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm" placeholder="admin@example.com">
                    </div>
                    <div>
                        <button type="submit" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700">
                            Send Test
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Send Promotional Email -->
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-xl font-semibold mb-4">Send Promotional Email</h2>
            <p class="text-sm text-gray-600 mb-2">This will send an email to <strong class="text-red-600">all registered users</strong>. Use with caution.</p>
            <form action="email_setting.php" method="POST" onsubmit="return confirm('Are you sure you want to send this email to ALL users?');">
                <input type="hidden" name="action" value="send_promo">
                <div class="space-y-4">
                    <div>
                        <label for="promo_subject" class="block text-sm font-medium text-gray-700">Subject</label>
                        <input type="text" name="promo_subject" id="promo_subject" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm" placeholder="A special offer for you!">
                    </div>
                    <div>
                        <label for="promo_body" class="block text-sm font-medium text-gray-700">Body (HTML Allowed)</label>
                        <textarea name="promo_body" id="promo_body" rows="8" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm" placeholder="<p>Hello {User},</p><p>Here is our new promotion...</p>"></textarea>
                    </div>
                    <div>
                        <button type="submit" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-red-600 hover:bg-red-700">
                            Send to All Users
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// We need a footer file to close the layout
include 'includes/footer.php'; 
?>