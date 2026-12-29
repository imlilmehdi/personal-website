<?php
declare(strict_types=1);

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../config/security.php';

echo json_encode(['ip' => getClientIp()], JSON_UNESCAPED_UNICODE);
