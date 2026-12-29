<?php
declare(strict_types=1);

// Copy this file to secrets.php on your server and fill in your own values.
// Never commit secrets.php to version control.

define('DB_HOST', 'localhost');
define('DB_NAME', 'your_database');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'change-me');

define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD_HASH', ''); // password_hash('your-password', PASSWORD_DEFAULT)

define('TELEGRAM_BOT_TOKEN', '');
define('TELEGRAM_ADMIN_CHAT_ID', '');
define('TELEGRAM_WEBHOOK_SECRET', 'change-me');

define('AI_API_URL', '');
define('AI_API_KEY', '');
define('AI_MODEL', '');
