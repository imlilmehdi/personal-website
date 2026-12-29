<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/../config/secrets.php';
require_once __DIR__ . '/../config/security.php';

if (!checkRateLimit('astro_ai', 20, 60)) {
    http_response_code(429);
    echo json_encode([
        'choices' => [[
            'message' => [
                'role'    => 'assistant',
                'content' => 'تعداد پیام‌ها زیاد شد! لطفاً یک دقیقه صبر کن و دوباره پیام بده 🩵',
            ],
        ]],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawBody = file_get_contents('php://input');
if ($rawBody === false || strlen($rawBody) > 65536) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid payload'], JSON_UNESCAPED_UNICODE);
    exit;
}

$payload = json_decode($rawBody, true);
if (!is_array($payload) || empty($payload['messages']) || !is_array($payload['messages'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Messages array required'], JSON_UNESCAPED_UNICODE);
    exit;
}

$lang = ($payload['lang'] ?? 'fa') === 'en' ? 'en' : 'fa';

$cleanMessages = [];
foreach (array_slice($payload['messages'], -12) as $msg) {
    if (!is_array($msg)) continue;
    $role = (string)($msg['role'] ?? '');
    $content = trim((string)($msg['content'] ?? ''));
    if (!in_array($role, ['user', 'assistant'], true) || $content === '') continue;
    $cleanMessages[] = [
        'role'    => $role,
        'content' => mb_substr($content, 0, 800, 'UTF-8'),
    ];
}

if (empty($cleanMessages)) {
    http_response_code(400);
    echo json_encode(['error' => 'Empty message'], JSON_UNESCAPED_UNICODE);
    exit;
}

$siteContent = loadSiteContent();
$aboutSnippet = strip_tags((string)($siteContent['about_me'] ?? ''));

$systemPrompt = ($lang === 'en')
    ? "You are Astro, a cute, witty, concise AI assistant robot on Mahdi Torkaman Pari's portfolio website.
Rules:
1. Keep replies VERY short and friendly (1 to 3 short sentences max).
2. Accurate facts about Mahdi Torkaman Pari: Network & Infrastructure Engineer (Cisco, MikroTik, VLAN, VPN, Routing & Switching, DNS/DHCP), VoIP Specialist (FreePBX, Issabel, Asterisk, SIP Trunks), Server & Virtualization (Linux, Docker, VMware, Windows Server 2019, Active Directory), Cybersecurity & Applied Cryptography (Onion Encryption CLI with RSA/AES-GCM/ChaCha20-Poly1305/PBKDF2 & Steganography), Full-Stack & AI/ML (MiniMeet video conferencing app, Python, JavaScript, PHP/MySQL, SQL Server MedicalLabDB, TensorFlow, Scikit-Learn). CS/IT student at Shahid Shamsipour University. Contact: hello@example.com, Telegram @imlilmehdi, Instagram @maybelilmehdi.
3. Secret playful joke: ONLY if the user explicitly asks who YOU are or what you're doing here, playfully say Mahdi locked you inside his server rack to guard the site, and add a sweet creative line that you don't mind at all because the ping is awesome. Never mention this joke in greetings or technical questions."
    : "تو «استرو» (Astro)، دستیار هوشمند، بامزه و خوش‌برخورد وب‌سایت شخصی «مهدی ترکمان پری» هستی.
قوانین:
۱. پاسخ‌ها را خیلی کوتاه، دقیق و صمیمی نگه دار (حداکثر ۱ تا ۳ جمله کوتاه).
۲. اطلاعات دقیق مهدی ترکمان پری: مهندس شبکه و زیرساخت (Cisco، MikroTik، VLAN، VPN، Routing & Switching)، متخصص VoIP (FreePBX، Issabel، Asterisk، ترانک SIP)، مدیریت سرور و مجازی‌سازی (Linux، Docker، VMware، Windows Server 2019، Active Directory)، امنیت و رمزنگاری (ابزار رمزنگاری چندلایه Onion Crypto با RSA، AES-GCM، ChaCha20 و استگانوگرافی)، برنامه‌نویسی و هوش مصنوعی (سامانه وب‌کنفرانس MiniMeet، Python، JavaScript، PHP/MySQL، پایگاه‌داده MedicalLabDB در SQL Server، شبکه‌های عصبی با TensorFlow و Scikit-Learn). دانشجوی علوم کامپیوتر دانشگاه شهید شمسی‌پور. راه‌های ارتباطی: ایمیل hello@example.com، تلگرام @imlilmehdi و اینستاگرام @maybelilmehdi.
۳. شوخی مخفی: فقط و منحصراً وقتی کاربر صریحاً پرسید «تو کی هستی؟»، «اسمت چیه؟» یا «اینجا چیکار می‌کنی؟»، با لحن بانمک بگو مهدی تو رو داخل رک سرورش نگه داشته که مراقب سایت باشی، ولی انقدر مهربونی و پینگ اینجا عالیه که اصلاً ناراحت نیستی! در سلام و سوالات فنی هرگز این شوخی را نگو.
خلاصه زنده درباره مهدی: {$aboutSnippet}";

if (defined('AI_API_KEY') && AI_API_KEY !== '' && AI_API_KEY !== 'PUT_YOUR_AI_API_KEY_HERE') {
    $apiPayload = [
        'model'       => defined('AI_MODEL') ? AI_MODEL : 'deepseek-chat',
        'messages'    => array_merge([['role' => 'system', 'content' => $systemPrompt]], $cleanMessages),
        'temperature' => 0.7,
        'max_tokens'  => 280,
    ];

    $ch = curl_init(AI_API_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . AI_API_KEY,
        ],
        CURLOPT_POSTFIELDS     => json_encode($apiPayload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT        => 22,
        CURLOPT_CONNECTTIMEOUT => 8,
    ]);

    $resp = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($resp !== false && $httpCode === 200) {
        $decoded = json_decode($resp, true);
        if (!empty($decoded['choices'][0]['message']['content'])) {
            echo json_encode([
                'choices' => [[
                    'message' => [
                        'role'    => 'assistant',
                        'content' => trim((string)$decoded['choices'][0]['message']['content']),
                    ],
                ]],
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    error_log('Astro AI upstream fallback triggered. HTTP=' . $httpCode);
}

$lastUserMsg = mb_strtolower($cleanMessages[count($cleanMessages) - 1]['content'], 'UTF-8');

function localAstroReply(string $q, string $lang): string
{
    if ($lang === 'en') {
        if (preg_match('/who are you|your name|what are you doing/i', $q)) {
            return "I'm Astro! Honestly Mahdi locked me inside his server rack to guard the site... but I'm way too sweet to hold a grudge and the fiber ping here is awesome 🩵";
        }
        if (preg_match('/hi|hello|hey|salam/i', $q)) {
            return "Hey there! 👋 Ask me anything about Mahdi's networking, VoIP, security, or software projects 🩵";
        }
        if (preg_match('/skill|stack|cisco|mikrotik|voip|linux|security|python/i', $q)) {
            return "Mahdi specializes in Cisco & MikroTik networking, VoIP (FreePBX/Issabel/Asterisk), Linux & Windows Server (AD/VMware/Docker), applied cryptography, and Python/JS full-stack & ML development.";
        }
        if (preg_match('/project|work|portfolio|minimeet|crypto|onion|db/i', $q)) {
            return "His main projects include MiniMeet (video conferencing platform), Onion Crypto CLI (RSA/AES-GCM/ChaCha20 + steganography), Windows Server/VMware AD Lab, MedicalLabDB (SQL Server), and TensorFlow/SVM ML models.";
        }
        if (preg_match('/contact|email|telegram|hire|reach|phone|linkedin/i', $q)) {
            return "You can reach Mahdi via Telegram (@imlilmehdi), email (hello@example.com), LinkedIn, or the contact form right below!";
        }
        return "I'm Astro, Mahdi's site assistant 🩵 Ask me about his skills (Cisco/MikroTik/VoIP/Linux), projects (MiniMeet, Onion Crypto), university background, or how to contact him!";
    }

    if (preg_match('/کی هستی|اسمت|چیکار می|چه کار می|کی ای/u', $q)) {
        return "من استرو هستم! راستش مهدی منو تو رک سرورش زندانی کرده که مراقب سایت باشم... ولی انقدر دل‌رحمم که به دل نمی‌گیرم، تازه پینگ اینجا هم عالیه 🩵";
    }
    if (preg_match('/سلام|درود|خوبی|چطوری|hi|hello/u', $q)) {
        return "سلام و درود! 👋 خوش اومدی؛ هر سوالی درباره مهارت‌های شبکه، پروژه‌ها یا همکاری با مهدی داری بپرس 🩵";
    }
    if (preg_match('/مهارت|تخصص|بلده|شبکه|سیسکو|میکروتیک|ویپ|voip|لینوکس|امنیت|پایتون/u', $q)) {
        return "مهدی روی زیرساخت شبکه (Cisco و MikroTik)، سیستم‌های VoIP (FreePBX، Issabel، Asterisk)، سرورهای Linux و Windows Server/VMware، رمزنگاری و امنیت سایبری و همچنین Python، JavaScript و یادگیری ماشین تخصص دارد.";
    }
    if (preg_match('/پروژه|نمونه کار|سابقه|مینی|minimeet|رمز|دیتابیس/u', $q)) {
        return "از مهم‌ترین پروژه‌های مهدی می‌توان به سامانه وب‌کنفرانس MiniMeet، ابزار رمزنگاری لایه‌ای و استگانوگرافی Onion Crypto، آزمایشگاه دامین Windows Server/VMware، پایگاه‌داده MedicalLabDB و مدل‌های یادگیری ماشین (TensorFlow و SVM) اشاره کرد.";
    }
    if (preg_match('/تماس|ارتباط|ایمیل|تلگرام|شماره|اینستا|همکاری|سفارش|لینکدین/u', $q)) {
        return "برای ارتباط مستقیم با مهدی می‌تونی از فرم تماس همین صفحه استفاده کنی یا از طریق تلگرام (@imlilmehdi) و ایمیل (hello@example.com) پیام بدی.";
    }
    if (preg_match('/دانشگاه|تحصیل|رشته/u', $q)) {
        return "مهدی دانشجوی علوم کامپیوتر و فناوری اطلاعات در دانشگاه شهید شمسی‌پور است و تمرکز پژوهشی‌اش روی امنیت شبکه، رمزنگاری ترکیبی و اتوماسیون است.";
    }
    return "من استرو، دستیار هوشمند سایت مهدی هستم 🩵 می‌تونی درباره مهارت‌ها (شبکه، VoIP، لینوکس، امنیت)، پروژه‌ها (مثل MiniMeet و Onion Crypto) یا راه‌های ارتباطی ازم بپرسی!";
}

echo json_encode([
    'choices' => [[
        'message' => [
            'role'    => 'assistant',
            'content' => localAstroReply($lastUserMsg, $lang),
        ],
    ]],
], JSON_UNESCAPED_UNICODE);
