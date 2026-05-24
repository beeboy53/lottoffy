--
-- Table structure for table `users`
-- This table will store the final user details after successful registration.
--

--
-- Table structure for table `app_settings`
-- This table stores the global application settings, like the mail mode and SMTP config.
--
CREATE TABLE `app_settings` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT DEFAULT NULL,
  `last_updated` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Default settings data
-- We insert the default settings for the admin to manage.
-- 'mail_mode' can be 'test' (show code on screen) or 'live' (send email).
--
INSERT INTO `app_settings` (`setting_key`, `setting_value`) VALUES
('mail_mode', 'test'),
('smtp_host', 'smtp.example.com'),
('smtp_port', '587'),
('smtp_username', 'your_email@example.com'),
('smtp_password', 'your_email_password'),
('smtp_secure', 'tls'),
('smtp_from_email', 'no-reply@example.com'),
('smtp_from_name', 'Your App Name');
INSERT INTO app_settings (setting_key, setting_value) VALUES
('recaptcha_site_key', 'YOUR_SITE_KEY_HERE'),
('recaptcha_secret_key', 'YOUR_SECRET_KEY_HERE');
