<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/../config/security.php';
requireAdmin();

$dbError = '';
$messages = [];
$totalPages = 1;
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

try {
    require_once __DIR__ . '/../config/database.php';
    $total = (int)$pdo->query('SELECT COUNT(*) FROM contacts')->fetchColumn();
    $totalPages = max(1, (int)ceil($total / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $perPage;
    }

    $stmt = $pdo->prepare('
        SELECT id, full_name, phone, email, service_type, message, status, created_at
        FROM contacts
        ORDER BY id DESC
        LIMIT :limit OFFSET :offset
    ');
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $messages = $stmt->fetchAll();
} catch (Throwable $e) {
    $dbError = 'اتصال به دیتابیس برقرار نشد. تنظیمات config/secrets.php را بررسی کنید.';
}

$content = loadSiteContent();
$serviceLabels = [
    'network' => 'زیرساخت شبکه',
    'voip'    => 'VoIP',
    'linux'   => 'سرور و امنیت',
    'dev'     => 'برنامه‌نویسی',
    'other'   => 'سایر',
];
$statusLabels = [
    'new'     => 'جدید',
    'read'    => 'خوانده‌شده',
    'replied' => 'پاسخ‌داده‌شده',
];
$flash = $_SESSION['flash_msg'] ?? '';
unset($_SESSION['flash_msg']);
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>داشبورد مدیریت | مهدی ترکمان پری</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;600;700&family=Fira+Code:wght@500;700&display=swap">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: #030f12;
            color: #f0fdfa;
            font-family: "Vazirmatn", "Fira Code", monospace;
            padding: 24px;
            line-height: 1.7;
        }
        .wrap { max-width: 1280px; margin: 0 auto; }
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 24px;
            padding-bottom: 14px;
            border-bottom: 1px solid rgba(0, 217, 204, 0.3);
        }
        h1 { color: #2ef2e4; font-size: 1.45rem; }
        h2 { color: #00d9cc; font-size: 1.15rem; margin-bottom: 14px; }
        .btn {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 8px;
            border: 1px solid #00d9cc;
            background: rgba(0, 217, 204, 0.12);
            color: #2ef2e4;
            text-decoration: none;
            font-family: inherit;
            font-size: 0.9rem;
            cursor: pointer;
        }
        .btn:hover { background: #00d9cc; color: #021417; }
        .btn-danger { border-color: #f87171; color: #fecaca; background: rgba(248, 113, 113, 0.12); }
        .btn-danger:hover { background: #ef4444; color: #fff; }
        .panel {
            background: rgba(4, 24, 29, 0.8);
            border: 1px solid rgba(0, 217, 204, 0.3);
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 26px;
        }
        .flash {
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 18px;
            border: 1px solid #00d9cc;
            background: rgba(0, 217, 204, 0.14);
            color: #ccfbf1;
        }
        .err { border-color: #f87171; background: rgba(248, 113, 113, 0.14); color: #fecaca; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 820px; }
        th, td {
            border: 1px solid rgba(0, 217, 204, 0.25);
            padding: 10px 12px;
            text-align: right;
            vertical-align: top;
            font-size: 0.9rem;
            word-break: break-word;
        }
        th { background: rgba(0, 217, 204, 0.14); color: #2ef2e4; }
        .actions { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
        select, input[type="text"], textarea {
            background: #021115;
            color: #f0fdfa;
            border: 1px solid rgba(0, 217, 204, 0.45);
            border-radius: 6px;
            padding: 7px 10px;
            font-family: inherit;
            font-size: 0.88rem;
        }
        .editor-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 14px;
        }
        .field label { display: block; color: #99f6e4; font-size: 0.86rem; margin-bottom: 5px; }
        .field input, .field textarea { width: 100%; }
        .pager { display: flex; gap: 8px; margin-top: 16px; flex-wrap: wrap; }
        .pager .active { background: #00d9cc; color: #021417; font-weight: 700; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="topbar">
        <h1>🩵 پنل مدیریت سایت مهدی ترکمان پری</h1>
        <div class="actions">
            <a href="../" class="btn" target="_blank">مشاهده سایت</a>
            <form method="POST" action="logout.php" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <button type="submit" class="btn btn-danger">خروج امن</button>
            </form>
        </div>
    </div>

    <?php if ($flash !== ''): ?>
        <div class="flash"><?= e($flash) ?></div>
    <?php endif; ?>

    <?php if ($dbError !== ''): ?>
        <div class="flash err"><?= e($dbError) ?></div>
    <?php endif; ?>

    <!-- Messages Table -->
    <div class="panel">
        <h2>📬 پیام‌های دریافتی</h2>
        <?php if (empty($messages)): ?>
            <p style="color:#99f6e4;">هنوز پیامی ثبت نشده است.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>نام</th>
                            <th>شماره</th>
                            <th>ایمیل</th>
                            <th>سرویس</th>
                            <th>پیام</th>
                            <th>وضعیت</th>
                            <th>تاریخ</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($messages as $msg): ?>
                        <tr>
                            <td><?= e($msg['id']) ?></td>
                            <td><?= e($msg['full_name']) ?></td>
                            <td dir="ltr"><?= e($msg['phone']) ?></td>
                            <td dir="ltr"><?= e($msg['email'] ?: '—') ?></td>
                            <td><?= e($serviceLabels[$msg['service_type']] ?? $msg['service_type']) ?></td>
                            <td><?= nl2br(e($msg['message'])) ?></td>
                            <td>
                                <form method="POST" action="update_status.php" class="actions">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                    <input type="hidden" name="id" value="<?= e($msg['id']) ?>">
                                    <select name="status" onchange="this.form.submit()">
                                        <?php foreach ($statusLabels as $sk => $sl): ?>
                                            <option value="<?= e($sk) ?>" <?= ($msg['status'] === $sk) ? 'selected' : '' ?>><?= e($sl) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </td>
                            <td dir="ltr"><?= e($msg['created_at']) ?></td>
                            <td>
                                <form method="POST" action="delete.php" onsubmit="return confirm('آیا از حذف این پیام مطمئن هستید؟');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                    <input type="hidden" name="id" value="<?= e($msg['id']) ?>">
                                    <button type="submit" class="btn btn-danger">حذف</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="pager">
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <a href="?page=<?= $p ?>" class="btn <?= ($p === $page) ? 'active' : '' ?>"><?= $p ?></a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Live Content Editor -->
    <div class="panel">
        <h2>✏️ ویرایش زنده محتوای سایت (content.json)</h2>
        <form method="POST" action="save_content.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <div class="editor-grid">
                <div class="field">
                    <label>نام اصلی (فارسی)</label>
                    <input type="text" name="hero_title" value="<?= e($content['hero_title'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>زیرعنوان هیرو (فارسی)</label>
                    <input type="text" name="hero_subtitle" value="<?= e($content['hero_subtitle'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>ایمیل ارتباطی</label>
                    <input type="text" name="contact_email" dir="ltr" value="<?= e($content['contact']['email'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>لینک تلگرام</label>
                    <input type="text" name="contact_telegram" dir="ltr" value="<?= e($content['contact']['telegram'] ?? '') ?>">
                </div>
                <div class="field" style="grid-column: 1 / -1;">
                    <label>متن درباره من (فارسی)</label>
                    <textarea name="about_me" rows="3"><?= e($content['about_me'] ?? '') ?></textarea>
                </div>
                <div class="field" style="grid-column: 1 / -1;">
                    <label>تحصیلات</label>
                    <input type="text" name="education_full" value="<?= e($content['education_full'] ?? '') ?>">
                </div>
            </div>
            <div style="margin-top: 16px;" class="actions">
                <button type="submit" class="btn">💾 ذخیره تغییرات روی سایت</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
