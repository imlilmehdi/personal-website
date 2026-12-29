<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/../config/secrets.php';
require_once __DIR__ . '/../config/security.php';

startSecureSession();

if (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'درخواست نامعتبر است (خطای امنیتی CSRF).';
    } elseif (!checkRateLimit('admin_login', 8, 900)) {
        $error = 'تعداد تلاش‌های ناموفق بیش از حد مجاز است. ۱۵ دقیقه بعد تلاش کنید.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        $isHashConfigured = defined('ADMIN_PASSWORD_HASH')
            && ADMIN_PASSWORD_HASH !== ''
            && ADMIN_PASSWORD_HASH !== 'PUT_YOUR_BCRYPT_HASH_HERE';

        if (
            $isHashConfigured &&
            hash_equals(ADMIN_USERNAME, $username) &&
            password_verify($password, ADMIN_PASSWORD_HASH)
        ) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: dashboard.php');
            exit;
        }

        $error = $isHashConfigured
            ? 'نام کاربری یا رمز عبور اشتباه است.'
            : 'هش رمز عبور ادمین هنوز در config/secrets.php تنظیم نشده است.';
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>ورود به پنل مدیریت | Mahdi Net-Core</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;600;700&family=Fira+Code:wght@500;700&display=swap">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: radial-gradient(circle at top, #07262d, #030f12 65%);
            color: #f0fdfa;
            font-family: "Vazirmatn", "Fira Code", monospace;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        .login-box {
            width: 100%;
            max-width: 410px;
            padding: 32px;
            background: rgba(4, 24, 29, 0.85);
            border: 1.5px solid #00d9cc;
            border-radius: 16px;
            box-shadow: 0 0 32px rgba(0, 217, 204, 0.22);
        }
        h2 {
            color: #2ef2e4;
            margin-bottom: 18px;
            text-align: center;
            font-size: 1.35rem;
        }
        .error {
            background: rgba(248, 113, 113, 0.14);
            border: 1px solid #f87171;
            color: #fecaca;
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 0.9rem;
        }
        input {
            width: 100%;
            padding: 13px 15px;
            margin-bottom: 14px;
            background: rgba(2, 16, 20, 0.9);
            border: 1px solid rgba(0, 217, 204, 0.55);
            border-radius: 8px;
            color: #fff;
            font-family: inherit;
            direction: ltr;
            text-align: left;
            outline: none;
        }
        input:focus {
            border-color: #2ef2e4;
            box-shadow: 0 0 12px rgba(0, 217, 204, 0.35);
        }
        button {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, #009c93, #00d9cc);
            color: #021417;
            border: none;
            border-radius: 8px;
            font-family: inherit;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
        }
        button:hover { box-shadow: 0 0 18px rgba(0, 217, 204, 0.55); }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>Mahdi Net-Core Admin</h2>
        <?php if ($error !== ''): ?>
            <div class="error"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="POST" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">ورود به پنل</button>
        </form>
    </div>
</body>
</html>
