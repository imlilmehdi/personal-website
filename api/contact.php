<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'درخواست نامعتبر است'], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/../config/security.php';

// Rate limiting: حداکثر ۵ پیام در ۱۵ دقیقه برای هر IP
if (!checkRateLimit('contact_form', 5, 900)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'تعداد درخواست‌ها زیاد است؛ لطفاً چند دقیقه بعد تلاش کنید.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// پشتیبانی هم از FormData و هم JSON
$input = $_POST;
if (empty($input) && str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
    $decoded = json_decode((string)file_get_contents('php://input'), true);
    if (is_array($decoded)) {
        $input = $decoded;
    }
}

// Anti-spam Honeypot
if (!empty($input['website'])) {
    echo json_encode(['success' => true, 'message' => 'پیام شما با موفقیت ثبت شد'], JSON_UNESCAPED_UNICODE);
    exit;
}

$fullName    = trim((string)($input['full_name'] ?? ''));
$phone       = trim((string)($input['phone'] ?? ''));
$email       = trim((string)($input['email'] ?? ''));
$serviceKey  = trim((string)($input['service_type'] ?? 'other'));
$message     = trim((string)($input['message'] ?? ''));

$allowedServices = [
    'network' => 'مشاوره و زیرساخت شبکه',
    'voip'    => 'راه‌اندازی و پشتیبانی VoIP',
    'linux'   => 'سرور لینوکس / ویندوز / امنیت',
    'dev'     => 'برنامه‌نویسی، وب و اتوماسیون',
    'other'   => 'سایر موارد',
];
if (!array_key_exists($serviceKey, $allowedServices)) {
    $serviceKey = 'other';
}

if (
    mb_strlen($fullName, 'UTF-8') < 3 || mb_strlen($fullName, 'UTF-8') > 120 ||
    mb_strlen($phone, 'UTF-8') < 5 || mb_strlen($phone, 'UTF-8') > 30 ||
    mb_strlen($message, 'UTF-8') < 3 || mb_strlen($message, 'UTF-8') > 2500
) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'لطفاً فیلدهای ضروری را به‌درستی و در محدوده مجاز تکمیل کنید.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($email !== '' && (mb_strlen($email, 'UTF-8') > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ایمیل وارد شده معتبر نیست.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/telegram.php';

    $stmt = $pdo->prepare('
        INSERT INTO contacts (full_name, phone, email, service_type, message, status)
        VALUES (?, ?, ?, ?, ?, ?)
    ');

    $stmt->execute([
        $fullName,
        $phone,
        $email !== '' ? $email : null,
        $serviceKey,
        $message,
        'new',
    ]);

    $contactId = (int)$pdo->lastInsertId();
    $serviceLabel = $allowedServices[$serviceKey];

    $telegramText =
        "🩵 <b>پیام جدید از وب‌سایت مهدی</b>\n" .
        "━━━━━━━━━━━━━━━━━━━\n" .
        "🆔 <b>شناسه:</b> #{$contactId}\n" .
        "👤 <b>نام:</b> " . e($fullName) . "\n" .
        "📞 <b>تلفن:</b> <code>" . e($phone) . "</code>\n" .
        "📧 <b>ایمیل:</b> " . e($email !== '' ? $email : 'ثبت نشده') . "\n" .
        "💼 <b>سرویس:</b> " . e($serviceLabel) . "\n" .
        "━━━━━━━━━━━━━━━━━━━\n" .
        "📝 <b>پیام:</b>\n" . e(mb_substr($message, 0, 2000, 'UTF-8'));

    sendTelegramMessage($telegramText, $contactId);

    echo json_encode([
        'success'    => true,
        'message'    => 'پیام شما با موفقیت ثبت شد',
        'contact_id' => $contactId,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('CONTACT ERROR: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطایی در سرور رخ داد. لطفاً بعداً مجدداً تلاش کنید.',
    ], JSON_UNESCAPED_UNICODE);
}
