<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/secrets.php';

function telegramRequest(string $method, array $data = [])
{
    if (!defined('TELEGRAM_BOT_TOKEN') || TELEGRAM_BOT_TOKEN === '' || TELEGRAM_BOT_TOKEN === 'PUT_NEW_REVOKED_BOT_TOKEN_HERE') {
        return false;
    }

    $url = 'https://api.telegram.org/bot' . TELEGRAM_BOT_TOKEN . '/' . $method;
    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $data,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_CONNECTTIMEOUT => 8,
    ]);

    $response = curl_exec($ch);
    if ($response === false) {
        error_log('Telegram CURL Error: ' . curl_error($ch));
        curl_close($ch);
        return false;
    }

    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = json_decode($response, true);
    if ($httpCode !== 200 || !is_array($result) || empty($result['ok'])) {
        error_log('Telegram API Error: ' . $response);
        return false;
    }

    return $result;
}

function sendTelegramMessage(string $text, ?int $contactId = null, ?array $customKeyboard = null): bool
{
    $data = [
        'chat_id'    => TELEGRAM_ADMIN_CHAT_ID,
        'text'       => $text,
        'parse_mode' => 'HTML',
    ];

    if ($customKeyboard !== null) {
        $data['reply_markup'] = json_encode(['inline_keyboard' => $customKeyboard], JSON_UNESCAPED_UNICODE);
    } elseif ($contactId !== null) {
        $data['reply_markup'] = json_encode([
            'inline_keyboard' => [
                [
                    [
                        'text'          => '❌ حذف پیام',
                        'callback_data' => 'delete_' . $contactId,
                    ],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE);
    }

    return telegramRequest('sendMessage', $data) !== false;
}

function editTelegramMessage(int|string $chatId, int $messageId, string $text, ?array $inlineKeyboard = null): bool
{
    $data = [
        'chat_id'    => $chatId,
        'message_id' => $messageId,
        'text'       => $text,
        'parse_mode' => 'HTML',
    ];
    if ($inlineKeyboard !== null) {
        $data['reply_markup'] = json_encode(['inline_keyboard' => $inlineKeyboard], JSON_UNESCAPED_UNICODE);
    }
    return telegramRequest('editMessageText', $data) !== false;
}
