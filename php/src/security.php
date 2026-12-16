<?php
declare(strict_types=1);

const THROTTLE_DIR = DATA_DIR . '/throttle';

/**
 * Генерирует и возвращает nonce для CSP.
 * Вызывать один раз на запрос (сохраняет в $_SERVER для повторного использования).
 */
function csp_nonce(): string
{
    if (empty($_SERVER['CSP_NONCE'])) {
        $_SERVER['CSP_NONCE'] = bin2hex(random_bytes(16));
    }
    return $_SERVER['CSP_NONCE'];
}

/** Базовые security-заголовки для всех ответов. */
function security_headers(): void
{
    $nonce = csp_nonce();
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header(
        "Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' 'nonce-$nonce'; "
        . "style-src 'self' 'nonce-$nonce' 'unsafe-inline' https://fonts.googleapis.com; "
        . "font-src 'self' https://fonts.gstatic.com; "
        . "img-src 'self' data:; "
        . "connect-src 'self'"
    );
}

/**
 * Получить список доверенных прокси из переменной окружения TRUSTED_PROXY.
 * Формат: список IP/CIDR через запятую, например "10.0.0.0/8,192.168.1.1"
 * @return array<string> список CIDR
 */
function get_trusted_proxies(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $raw = getenv('TRUSTED_PROXY');
    if ($raw === false || $raw === '') {
        $cache = [];
        return $cache;
    }
    $cache = array_map('trim', explode(',', $raw));
    return $cache;
}

/**
 * Проверить, является ли IP доверенным прокси.
 */
function is_trusted_proxy(string $ip): bool
{
    $proxies = get_trusted_proxies();
    if (empty($proxies)) {
        return false;
    }
    foreach ($proxies as $cidr) {
        if (ip_in_cidr($ip, $cidr)) {
            return true;
        }
    }
    return false;
}

/**
 * Проверить, входит ли IP в CIDR.
 */
function ip_in_cidr(string $ip, string $cidr): bool
{
    if (strpos($cidr, '/') === false) {
        return $ip === $cidr;
    }
    [$range, $netmask] = explode('/', $cidr, 2);
    $netmask = (int)$netmask;
    if ($netmask < 0 || $netmask > 128) {
        return false;
    }
    // IPv4
    if (strpos($ip, ':') === false && strpos($range, ':') === false) {
        $ipLong = ip2long($ip);
        $rangeLong = ip2long($range);
        if ($ipLong === false || $rangeLong === false) {
            return false;
        }
        $mask = -1 << (32 - $netmask);
        return ($ipLong & $mask) === ($rangeLong & $mask);
    }
    // IPv6 - упрощённо: только точное совпадение префикса
    // Для полноценной поддержки IPv6 нужен более сложный парсинг
    return false;
}

function client_ip(): string
{
    $remoteAddr = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $proxies = get_trusted_proxies();
    if (empty($proxies)) {
        return $remoteAddr;
    }
    // Учитываем X-Forwarded-For ТОЛЬКО если REMOTE_ADDR — доверенный прокси
    if (is_trusted_proxy($remoteAddr)) {
        $xff = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        if ($xff !== '') {
            // Берём первый IP в цепочке (клиент)
            $first = trim(explode(',', $xff)[0]);
            if (filter_var($first, FILTER_VALIDATE_IP)) {
                return $first;
            }
        }
    }
    return $remoteAddr;
}

/**
 * Проверить, что запрос пришёл по HTTPS (учитывая доверенный прокси).
 */
function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    $remoteAddr = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    if (is_trusted_proxy($remoteAddr)) {
        $proto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
        if (strtolower(trim($proto)) === 'https') {
            return true;
        }
    }
    return false;
}

function throttle_file(string $bucket): string
{
    if (!is_dir(THROTTLE_DIR)) {
        mkdir(THROTTLE_DIR, 0700, true);
    }
    return THROTTLE_DIR . '/' . $bucket . '_' . hash('sha256', client_ip()) . '.json';
}

/** Метки времени недавних попыток в рамках окна. */
function throttle_attempts(string $bucket, int $windowSec): array
{
    $file = throttle_file($bucket);
    if (!is_file($file)) {
        return [];
    }
    $items = json_decode((string)file_get_contents($file), true) ?: [];
    $cutoff = time() - $windowSec;
    return array_values(array_filter($items, fn($t) => (int)$t > $cutoff));
}

/** true, если лимит попыток превышен. */
function throttle_exceeded(string $bucket, int $maxAttempts, int $windowSec): bool
{
    return count(throttle_attempts($bucket, $windowSec)) >= $maxAttempts;
}

function throttle_hit(string $bucket, int $windowSec): void
{
    $items = throttle_attempts($bucket, $windowSec);
    $items[] = time();
    file_put_contents(throttle_file($bucket), json_encode($items), LOCK_EX);
}

function throttle_reset(string $bucket): void
{
    $file = throttle_file($bucket);
    if (is_file($file)) {
        unlink($file);
    }
}

/**
 * Удалить устаревшие throttle-файлы (amortized cleanup).
 * Вызывать редко (например, с вероятностью 1% на запрос или по крону).
 * Удаляет файлы, которые не обновлялись дольше $maxAgeSec.
 */
function throttle_cleanup(int $maxAgeSec = 86400): void
{
    if (!is_dir(THROTTLE_DIR)) {
        return;
    }
    $cutoff = time() - $maxAgeSec;
    $files = glob(THROTTLE_DIR . '/*.json');
    if ($files === false) {
        return;
    }
    foreach ($files as $file) {
        if (is_file($file) && filemtime($file) < $cutoff) {
            @unlink($file);
        }
    }
}

/**
 * Вероятностный вызов cleanup (1% шанс).
 * Можно вызывать в bootstrap или на точке входа.
 */
function throttle_maybe_cleanup(): void
{
    if (mt_rand(1, 100) === 1) {
        throttle_cleanup();
    }
}
