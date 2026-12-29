<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/../config/security.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Forbidden');
}

$content = loadSiteContent();

foreach (['hero_title', 'hero_subtitle', 'about_me', 'education_full'] as $field) {
    if (isset($_POST[$field])) {
        $val = trim((string)$_POST[$field]);
        if ($val !== '') {
            $content[$field] = $val;
        }
    }
}

if (!empty($_POST['contact_email'])) {
    $content['contact']['email'] = trim((string)$_POST['contact_email']);
}
if (!empty($_POST['contact_telegram'])) {
    $content['contact']['telegram'] = trim((string)$_POST['contact_telegram']);
}

if (saveSiteContent($content)) {
    $_SESSION['flash_msg'] = 'محتوای زنده سایت با موفقیت ذخیره و منتشر شد.';
} else {
    $_SESSION['flash_msg'] = 'خطا در ذخیره فایل content.json (مجوز نوشتن را بررسی کنید).';
}

header('Location: dashboard.php');
exit;
