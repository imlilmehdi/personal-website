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

$id     = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$status = (string)($_POST['status'] ?? '');

if ($id && $id > 0 && in_array($status, ['new', 'read', 'replied'], true)) {
    try {
        require_once __DIR__ . '/../config/database.php';
        $stmt = $pdo->prepare('UPDATE contacts SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);
        $_SESSION['flash_msg'] = 'وضعیت پیام به‌روزرسانی شد.';
    } catch (Throwable $e) {
        error_log('Update Status Error: ' . $e->getMessage());
    }
}

header('Location: dashboard.php');
exit;
