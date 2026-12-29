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

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id && $id > 0) {
    try {
        require_once __DIR__ . '/../config/database.php';
        $stmt = $pdo->prepare('DELETE FROM contacts WHERE id = ?');
        $stmt->execute([$id]);
        $_SESSION['flash_msg'] = 'پیام با موفقیت حذف شد.';
    } catch (Throwable $e) {
        error_log('Admin Delete Error: ' . $e->getMessage());
        $_SESSION['flash_msg'] = 'خطا در حذف پیام.';
    }
}

header('Location: dashboard.php');
exit;
