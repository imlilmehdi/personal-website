<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/../config/secrets.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/telegram.php';

// 1. Verify official Telegram Webhook Secret Token
$receivedSecret = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';
if (
    !defined('TELEGRAM_WEBHOOK_SECRET') ||
    TELEGRAM_WEBHOOK_SECRET === '' ||
    TELEGRAM_WEBHOOK_SECRET === 'CHANGE_TO_RANDOM_32_CHAR_SECRET' ||
    !hash_equals(TELEGRAM_WEBHOOK_SECRET, $receivedSecret)
) {
    http_response_code(403);
    exit;
}

$input = file_get_contents('php://input');
$update = json_decode((string)$input, true);
http_response_code(200);

if (!is_array($update)) {
    exit;
}

$stateFile = dirname(__DIR__) . '/storage/bot_state/admin_state.json';

function getBotState(string $file): ?array
{
    if (!is_file($file)) return null;
    $d = json_decode((string)@file_get_contents($file), true);
    return is_array($d) ? $d : null;
}

function setBotState(string $file, ?array $state): void
{
    if ($state === null) {
        @unlink($file);
        return;
    }
    @mkdir(dirname($file), 0750, true);
    @file_put_contents($file, json_encode($state, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function mainMenuKeyboard(): array
{
    return [
        [
            ['text' => '👤 هویت و هیرو', 'callback_data' => 'menu_hero'],
            ['text' => '📝 درباره من', 'callback_data' => 'menu_about'],
        ],
        [
            ['text' => '📊 کارت‌های داشبورد', 'callback_data' => 'menu_metrics'],
            ['text' => '💼 پروژه‌ها', 'callback_data' => 'menu_projects'],
        ],
        [
            ['text' => '🎓 تحصیلات و علایق', 'callback_data' => 'menu_edu'],
            ['text' => '🔗 راه‌های ارتباطی', 'callback_data' => 'menu_contact'],
        ],
        [
            ['text' => '📬 صندوق پیام‌ها', 'callback_data' => 'view_messages'],
            ['text' => '🔄 بازگردانی فابریک', 'callback_data' => 'confirm_reset'],
        ],
    ];
}

// =====================================================================
// A. CALLBACK QUERY HANDLER
// =====================================================================
if (isset($update['callback_query'])) {
    $cb = $update['callback_query'];
    $fromId = (string)($cb['from']['id'] ?? '');

    if ($fromId !== (string)TELEGRAM_ADMIN_CHAT_ID) {
        telegramRequest('answerCallbackQuery', [
            'callback_query_id' => $cb['id'],
            'text'              => '⛔ دسترسی غیرمجاز',
            'show_alert'        => true,
        ]);
        exit;
    }

    $data   = (string)($cb['data'] ?? '');
    $chatId = $cb['message']['chat']['id'] ?? TELEGRAM_ADMIN_CHAT_ID;
    $msgId  = (int)($cb['message']['message_id'] ?? 0);

    // 1. Delete contact record
    if (str_starts_with($data, 'delete_')) {
        $contactId = substr($data, 7);
        if (!ctype_digit($contactId)) {
            telegramRequest('answerCallbackQuery', [
                'callback_query_id' => $cb['id'],
                'text'              => 'شناسه نامعتبر است',
                'show_alert'        => true,
            ]);
            exit;
        }
        try {
            require_once __DIR__ . '/../config/database.php';
            $stmt = $pdo->prepare('DELETE FROM contacts WHERE id = ?');
            $stmt->execute([(int)$contactId]);

            if ($msgId > 0) {
                telegramRequest('deleteMessage', [
                    'chat_id'    => $chatId,
                    'message_id' => $msgId,
                ]);
            }
            telegramRequest('answerCallbackQuery', [
                'callback_query_id' => $cb['id'],
                'text'              => '✅ پیام حذف شد',
            ]);
        } catch (Throwable $e) {
            error_log('Webhook Delete Error: ' . $e->getMessage());
            telegramRequest('answerCallbackQuery', [
                'callback_query_id' => $cb['id'],
                'text'              => 'خطا در حذف پیام',
                'show_alert'        => true,
            ]);
        }
        exit;
    }

    $content = loadSiteContent();
    telegramRequest('answerCallbackQuery', ['callback_query_id' => $cb['id']]);

    if ($data === 'menu_main') {
        setBotState($stateFile, null);
        editTelegramMessage(
            $chatId,
            $msgId,
            "🩵 <b>پنل مدیریت زنده وب‌سایت مهدی ترکمان پری</b>\n━━━━━━━━━━━━━━━━━━━\nبخش مورد نظر را انتخاب کن:",
            mainMenuKeyboard()
        );
        exit;
    }

    if ($data === 'menu_hero') {
        editTelegramMessage($chatId, $msgId, "👤 <b>ویرایش بخش هیرو:</b>", [
            [['text' => '👤 نام اصلی', 'callback_data' => 'edit:hero_title'], ['text' => '🏷 زیرعنوان', 'callback_data' => 'edit:hero_subtitle']],
            [['text' => '🛡️ بج تخصص', 'callback_data' => 'edit:hero_badge_role'], ['text' => '📍 بج موقعیت', 'callback_data' => 'edit:hero_badge_location']],
            [['text' => '🔙 منوی اصلی', 'callback_data' => 'menu_main']],
        ]);
        exit;
    }

    if ($data === 'menu_about') {
        editTelegramMessage($chatId, $msgId, "📝 <b>ویرایش بخش درباره من:</b>", [
            [['text' => '🇮🇷 متن فارسی درباره من', 'callback_data' => 'edit:about_me']],
            [['text' => '🇬🇧 متن انگلیسی درباره من', 'callback_data' => 'edit:about_me_en']],
            [['text' => '🔙 منوی اصلی', 'callback_data' => 'menu_main']],
        ]);
        exit;
    }

    if ($data === 'menu_metrics') {
        editTelegramMessage($chatId, $msgId, "📊 <b>ویرایش کارت‌های داشبورد:</b>\n(فرمت ارسال: <code>تیتر کوتاه | توضیحات</code>)", [
            [['text' => '۱. شبکه و VoIP', 'callback_data' => 'edit:metrics.network_voip'], ['text' => '۲. امنیت و رمزنگاری', 'callback_data' => 'edit:metrics.security_crypto']],
            [['text' => '۳. سرور و VMware', 'callback_data' => 'edit:metrics.servers_vm'], ['text' => '۴. برنامه‌نویسی و AI', 'callback_data' => 'edit:metrics.dev_ai']],
            [['text' => '🔙 منوی اصلی', 'callback_data' => 'menu_main']],
        ]);
        exit;
    }

    if ($data === 'menu_projects') {
        editTelegramMessage($chatId, $msgId, "💼 <b>ویرایش توضیحات پروژه‌ها:</b>", [
            [['text' => '۱. MiniMeet', 'callback_data' => 'edit:projects.minimeet'], ['text' => '۲. Onion Crypto', 'callback_data' => 'edit:projects.onion_crypto']],
            [['text' => '۳. Windows Server Lab', 'callback_data' => 'edit:projects.winserver_lab'], ['text' => '۴. شبکه و VoIP', 'callback_data' => 'edit:projects.network_voip']],
            [['text' => '۵. شبکه‌های عصبی و ML', 'callback_data' => 'edit:projects.ai_ml'], ['text' => '۶. MedicalLabDB', 'callback_data' => 'edit:projects.medicallab_db']],
            [['text' => '🔙 منوی اصلی', 'callback_data' => 'menu_main']],
        ]);
        exit;
    }

    if ($data === 'menu_edu') {
        editTelegramMessage($chatId, $msgId, "🎓 <b>تحصیلات، پژوهش و علایق:</b>", [
            [['text' => '🎓 تحصیلات', 'callback_data' => 'edit:education_full'], ['text' => '🔬 پژوهش', 'callback_data' => 'edit:research_focus']],
            [['text' => '🌐 زبان‌ها', 'callback_data' => 'edit:languages'], ['text' => '🎮 علایق', 'callback_data' => 'edit:interests']],
            [['text' => '🔙 منوی اصلی', 'callback_data' => 'menu_main']],
        ]);
        exit;
    }

    if ($data === 'menu_contact') {
        editTelegramMessage($chatId, $msgId, "🔗 <b>ویرایش راه‌های ارتباطی:</b>", [
            [['text' => '✉️ ایمیل', 'callback_data' => 'edit:contact.email'], ['text' => '📱 تلگرام', 'callback_data' => 'edit:contact.telegram']],
            [['text' => '📸 اینستاگرام', 'callback_data' => 'edit:contact.instagram'], ['text' => '💼 لینکدین', 'callback_data' => 'edit:contact.linkedin']],
            [['text' => '🔙 منوی اصلی', 'callback_data' => 'menu_main']],
        ]);
        exit;
    }

    if ($data === 'view_messages') {
        try {
            require_once __DIR__ . '/../config/database.php';
            $rows = $pdo->query('SELECT id, full_name, phone, service_type, message, created_at FROM contacts ORDER BY id DESC LIMIT 6')->fetchAll();
            if (empty($rows)) {
                $txt = '📭 هیچ پیامی ثبت نشده است.';
            } else {
                $txt = "📬 <b>آخرین پیام‌های سایت:</b>\n\n";
                foreach ($rows as $r) {
                    $txt .= "<b>#{$r['id']} " . e($r['full_name']) . "</b> (" . e($r['created_at']) . ")\n"
                          . "📞 <code>" . e($r['phone']) . "</code> | 💼 " . e($r['service_type']) . "\n"
                          . "💬 " . e(mb_substr((string)$r['message'], 0, 140, 'UTF-8')) . "\n──────────\n";
                }
            }
        } catch (Throwable $e) {
            $txt = '⚠️ خطا در خواندن دیتابیس.';
        }
        editTelegramMessage($chatId, $msgId, $txt, [[['text' => '🔙 منوی اصلی', 'callback_data' => 'menu_main']]]);
        exit;
    }

    if ($data === 'confirm_reset') {
        editTelegramMessage($chatId, $msgId, "⚠️ آیا مطمئنی می‌خوای تمام متون سایت به حالت پیش‌فرض برگردد؟", [
            [
                ['text' => '✅ بله، بازگردانی کن', 'callback_data' => 'do_reset_factory'],
                ['text' => '❌ انصراف', 'callback_data' => 'menu_main'],
            ],
        ]);
        exit;
    }

    if ($data === 'do_reset_factory') {
        saveSiteContent(getFactoryDefaults());
        setBotState($stateFile, null);
        editTelegramMessage($chatId, $msgId, "✅ تمام متون سایت با موفقیت به حالت اولیه بازگردانی شدند.", [
            [['text' => '🔙 منوی اصلی', 'callback_data' => 'menu_main']],
        ]);
        exit;
    }

    if (str_starts_with($data, 'edit:')) {
        $field = substr($data, 5);
        setBotState($stateFile, ['field' => $field]);
        editTelegramMessage(
            $chatId,
            $msgId,
            "✏️ <b>ویرایش فیلد:</b> <code>" . e($field) . "</code>\n\nمتن جدید را همین الان ارسال کن:",
            [[['text' => '❌ انصراف', 'callback_data' => 'menu_main']]]
        );
        exit;
    }

    exit;
}

// =====================================================================
// B. TEXT MESSAGE HANDLER (/start, /menu & Live Content Updates)
// =====================================================================
if (isset($update['message'])) {
    $msg    = $update['message'];
    $fromId = (string)($msg['from']['id'] ?? '');
    $text   = trim((string)($msg['text'] ?? ''));

    if ($fromId !== (string)TELEGRAM_ADMIN_CHAT_ID) {
        telegramRequest('sendMessage', [
            'chat_id' => $msg['chat']['id'],
            'text'    => '⛔ دسترسی غیرمجاز. این ربات اختصاصی مدیریت وب‌سایت مهدی ترکمان پری است.',
        ]);
        exit;
    }

    if ($text === '/start' || $text === '/menu') {
        setBotState($stateFile, null);
        sendTelegramMessage(
            "🩵 <b>پنل مدیریت زنده وب‌سایت مهدی ترکمان پری</b>\n━━━━━━━━━━━━━━━━━━━\nاز اینجا می‌توانی متون سایت را لحظه‌ای ویرایش کنی یا پیام‌ها را ببینی:",
            null,
            mainMenuKeyboard()
        );
        exit;
    }

    $state = getBotState($stateFile);
    if ($state && !empty($state['field']) && $text !== '') {
        $field   = (string)$state['field'];
        $content = loadSiteContent();

        if (str_starts_with($field, 'metrics.')) {
            $mKey  = substr($field, 8);
            $parts = explode('|', $text, 2);
            if (!isset($content['metrics'][$mKey])) {
                $content['metrics'][$mKey] = [];
            }
            if (count($parts) === 2) {
                $content['metrics'][$mKey]['value'] = trim($parts[0]);
                $content['metrics'][$mKey]['desc']  = trim($parts[1]);
            } else {
                $content['metrics'][$mKey]['desc'] = $text;
            }
        } elseif (str_contains($field, '.')) {
            [$p1, $p2] = explode('.', $field, 2);
            if (!isset($content[$p1]) || !is_array($content[$p1])) {
                $content[$p1] = [];
            }
            $content[$p1][$p2] = $text;
        } else {
            $content[$field] = $text;
        }

        saveSiteContent($content);
        setBotState($stateFile, null);

        sendTelegramMessage(
            "✅ تغییرات بخش <code>" . e($field) . "</code> ذخیره شد و به‌صورت زنده روی سایت نمایش داده می‌شود.",
            null,
            [[['text' => '🏠 منوی اصلی', 'callback_data' => 'menu_main']]]
        );
    }
}
