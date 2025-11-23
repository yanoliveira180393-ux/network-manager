<?php


define('SITE_NAME', 'Network Manager');
define('SITE_VERSION', '1.0.0');
define('ENCRYPTION_KEY', 'network_manager_secret_key_2024_change_this');
define('ENCRYPTION_IV', '1234567890123456');


define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-password');


define('MAX_FILE_SIZE', 5 * 1024 * 1024); 
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'pdf', 'txt']);


require_once 'database.php';
?>