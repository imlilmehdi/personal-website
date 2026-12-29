<?php
declare(strict_types=1);

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (int)($_SERVER['SERVER_PORT'] ?? 80) === 443 ||
        (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken(): string
{
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token): bool
{
    startSecureSession();
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function requireAdmin(): void
{
    startSecureSession();
    if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header('Location: login.php');
        exit;
    }
}

function getClientIp(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function checkRateLimit(string $bucket, int $maxRequests, int $windowSeconds): bool
{
    $dir = dirname(__DIR__) . '/storage/ratelimit';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }

    $key = hash('sha256', $bucket . '|' . getClientIp());
    $file = $dir . '/' . $key . '.json';
    $now = time();

    $fp = @fopen($file, 'c+');
    if (!$fp) {
        return true;
    }

    $allowed = true;
    if (flock($fp, LOCK_EX)) {
        $raw = stream_get_contents($fp);
        $timestamps = json_decode((string)$raw, true);
        if (!is_array($timestamps)) {
            $timestamps = [];
        }

        $timestamps = array_values(array_filter(
            $timestamps,
            static fn($t): bool => is_int($t) && ($now - $t) < $windowSeconds
        ));

        if (count($timestamps) >= $maxRequests) {
            $allowed = false;
        } else {
            $timestamps[] = $now;
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($timestamps));
        }

        flock($fp, LOCK_UN);
    }

    fclose($fp);
    return $allowed;
}

function getFactoryDefaults(): array
{
    return [
        'hero_title' => 'مهدی ترکمان پری',
        'hero_title_en' => 'Mahdi Torkaman Pari',
        'hero_subtitle' => 'مهندس شبکه و زیرساخت | متخصص VoIP و لینوکس | توسعه‌دهنده وب و نرم‌افزار | علاقه‌مند به امنیت سایبری و هوش مصنوعی',
        'hero_subtitle_en' => 'Network & Infrastructure Engineer | VoIP & Linux Specialist | Full-Stack Developer | Cybersecurity & AI Enthusiast',
        'hero_badge_role' => 'زیرساخت شبکه، VoIP و امنیت',
        'hero_badge_role_en' => 'Network, VoIP & Security',
        'hero_badge_location' => 'تهران، ایران | آماده همکاری',
        'hero_badge_location_en' => 'Tehran, Iran | Open to Collaborate',
        'about_me' => 'من <strong>مهدی ترکمان پری</strong> هستم؛ مهندس شبکه و توسعه‌دهنده نرم‌افزار با تمرکز بر طراحی و امن‌سازی زیرساخت‌های شبکه، سیستم‌های VoIP، سرورهای لینوکس و ویندوز، رمزنگاری و اتوماسیون. به کدنویسی تمیز، محیط ترمینال، چالش‌های امنیت سایبری و پیوند دادن شبکه با هوش مصنوعی و برنامه‌نویسی مدرن علاقه دارم و آماده همکاری در پروژه‌های فنی و زیرساختی هستم.',
        'about_me_en' => 'I am <strong>Mahdi Torkaman Pari</strong>; a Network Engineer and Software Developer focused on network infrastructure architecture, VoIP systems, Linux & Windows servers, applied cryptography, and automation. I enjoy clean code, terminal workflows, cybersecurity challenges, and bridging infrastructure engineering with modern software and AI.',
        'metrics' => [
            'network_voip' => [
                'value' => 'Cisco / VoIP',
                'title' => 'زیرساخت شبکه و ویپ',
                'desc'  => 'طراحی LAN/WAN، VLAN، VPN، روتینگ Cisco و MikroTik و مراکز تماس FreePBX و Issabel',
            ],
            'security_crypto' => [
                'value' => 'AES / RSA',
                'title' => 'امنیت شبکه و رمزنگاری',
                'desc'  => 'هاردنینگ فایروال و لینوکس، رمزنگاری هیبریدی چندلایه، استگانوگرافی و دفاع سایبری',
            ],
            'servers_vm' => [
                'value' => 'Linux / AD',
                'title' => 'مدیریت سرور و مجازی‌سازی',
                'desc'  => 'Windows Server، Active Directory، VMware، Docker، DNS، DHCP و سرور ایمیل',
            ],
            'dev_ai' => [
                'value' => 'Python / AI',
                'title' => 'توسعه نرم‌افزار و یادگیری ماشین',
                'desc'  => 'وب‌اپلیکیشن‌های تعاملی، اتوماسیون با پایتون، شبکه‌های عصبی و دیتابیس‌های رابطه‌ای',
            ],
        ],
        'projects' => [
            'minimeet'      => 'طراحی و توسعه اپلیکیشن کامل وب‌کنفرانس و کلاس مجازی با قابلیت احراز هویت کاربران، ساخت و عضویت در اتاق با لینک دعوت، اشتراک‌گذاری صفحه، وب‌کم، حالت تمام‌صفحه، چت زنده و پنل کنترل ادمین برای مدیریت شرکت‌کنندگان.',
            'onion_crypto'  => 'توسعه ابزار خط فرمان (CLI) با پایتون برای رمزنگاری هیبریدی چندلایه (Onion Encryption با فرمت .onion) با ترکیب RSA، AES-GCM، ChaCha20-Poly1305، اشتقاق کلید امن PBKDF2 و پنهان‌نگاری (Steganography).',
            'winserver_lab' => 'پیاده‌سازی کامل محیط شبکه سازمانی با Windows Server 2019 و کلاینت‌ها در VMware شامل IP استاتیک، Active Directory Domain Services، DNS، DHCP، سیاست‌های گروهی، مجوزهای NTFS/Share و درایوهای شبکه ماندگار.',
            'network_voip'  => 'طراحی و پیکربندی زیرساخت‌های LAN/WAN، سناریوهای Routing & Switching، VLAN و VPN روی تجهیزات Cisco و MikroTik در کنار استقرار و مدیریت مراکز تلفن تحت شبکه با FreePBX، Issabel، داخلی‌های SIP، ترانک‌ها و ضبط مکالمات.',
            'ai_ml'         => 'توسعه و تحلیل مدل‌های شبکه عصبی با TensorFlow و Scikit-Learn جهت ارزیابی اثر عمق لایه‌ها و تعداد نورون‌ها بر دقت، Overfitting و Underfitting در کنار پیاده‌سازی و مقایسه کرنل‌های SVM و خوشه‌بندی K-Means.',
            'medicallab_db' => 'طراحی و پیاده‌سازی پایگاه‌داده رابطه‌ای جامع در SQL Server شامل مدل‌سازی جداول نرمال‌شده، کوئری‌های چندجدولی (JOIN)، گزارش‌گیری مالی تجمیعی و پیاده‌سازی عملیات جبر رابطه‌ای.',
        ],
        'education_full' => 'دانشجوی علوم کامپیوتر و فناوری اطلاعات – دانشگاه شهید شمسی‌پور (Shahid Shamsipour University)',
        'research_focus' => 'پژوهش و ارائه تخصصی در حوزه رمزنگاری ترکیبی، روش‌های دفاع در برابر حملات شکستن رمز با GPU، امن‌سازی زیرساخت شبکه و خودکارسازی فرآیندهای سیستمی.',
        'languages'      => '• زبان فارسی: زبان مادری (Native)<br>• زبان انگلیسی: مسلط به متون فنی، مستندات شبکه و برنامه‌نویسی',
        'interests'      => 'امنیت سایبری و ترمینال لینوکس، کدنویسی و بازی‌سازی، طراحی دیجیتال و ادیت ویدیو، گیمینگ و دنیای سخت‌افزار.',
        'contact'        => [
            'email'     => 'hello@example.com',
            'telegram'  => 'https://t.me/imlilmehdi',
            'instagram' => 'https://instagram.com/maybelilmehdi',
            'linkedin'  => 'https://www.linkedin.com/in/mehdi-torkaman-pari-059478417',
        ],
    ];
}

function contentFilePath(): string
{
    return dirname(__DIR__) . '/content.json';
}

function loadSiteContent(): array
{
    $path = contentFilePath();
    if (is_file($path)) {
        $decoded = json_decode((string)@file_get_contents($path), true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return getFactoryDefaults();
}

function saveSiteContent(array $data): bool
{
    $path = contentFilePath();
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if ($json === false) {
        return false;
    }
    $tmp = $path . '.tmp.' . bin2hex(random_bytes(4));
    if (@file_put_contents($tmp, $json . "\n", LOCK_EX) === false) {
        return false;
    }
    return @rename($tmp, $path);
}
