<?php
declare(strict_types=1);

// Продакшен-поведение: ошибки в лог, а не на экран
ini_set('expose_php', '0');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

const DATA_DIR = __DIR__ . '/../data';
const CONTENT_FILE = DATA_DIR . '/content.json';
const ADMINS_FILE = DATA_DIR . '/admins.json';

// DATA_DIR (php/data) находится вне document root (php/public),
// поэтому прямые HTTP-запросы к файлам данных невозможны.
// .htaccess в php/data добавляет защиту для Apache.

require __DIR__ . '/security.php';
security_headers();
throttle_maybe_cleanup();

/**
 * Прочитать админов с共享ной блокировкой (shared lock).
 */
function get_admins(): array
{
    if (!is_file(ADMINS_FILE)) {
        // Первая установка: создаём администратора "admin" с паролем
        // из ADMIN_DEFAULT_PASSWORD или сгенерированным случайным паролем.
        $password = admin_default_password();
        $hash = password_hash($password, PASSWORD_DEFAULT);
        seed_admins([[
            'id' => bin2hex(random_bytes(8)),
            'username' => 'admin',
            'password_hash' => $hash,
            'created_at' => date('c'),
        ]]);
        // Выводим пароль один раз в консоль/лог для первичной настройки
        error_log('=== ИНИЦИАЛИЗАЦИЯ АДМИНА ===');
        error_log('Логин: admin');
        error_log('Пароль: ' . $password);
        error_log('==============================');
    }
    $fp = fopen(ADMINS_FILE, 'r');
    if (!$fp) {
        return [];
    }
    flock($fp, LOCK_SH);
    $data = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return json_decode($data, true) ?: [];
}

/**
 * Записать админов с эксклюзивной блокировкой (exclusive lock).
 */
function seed_admins(array $admins): void
{
    $fp = fopen(ADMINS_FILE, 'c');
    if (!$fp) {
        throw new RuntimeException('Не удалось открыть ' . ADMINS_FILE . ' для записи');
    }
    flock($fp, LOCK_EX);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode(array_values($admins), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
    flock($fp, LOCK_UN);
    fclose($fp);
}

/**
 * Выполнить read-modify-write операцию над админами под эксклюзивной блокировкой.
 * $callback получает текущий массив админов по ссылке и должен вернуть true при успехе.
 */
function with_admins_lock(callable $callback): bool
{
    $fp = fopen(ADMINS_FILE, 'c');
    if (!$fp) {
        throw new RuntimeException('Не удалось открыть ' . ADMINS_FILE . ' для блокировки');
    }
    flock($fp, LOCK_EX);
    $data = stream_get_contents($fp);
    $admins = json_decode($data, true) ?: [];
    $result = $callback($admins);
    if ($result) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode(array_values($admins), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
    }
    flock($fp, LOCK_UN);
    fclose($fp);
    return $result;
}

/** Проверка логина и пароля по списку администраторов (хэши password_hash). */
function admin_auth(string $username, string $password): bool
{
    foreach (get_admins() as $admin) {
        if (hash_equals((string)$admin['username'], $username)
            && password_verify($password, (string)$admin['password_hash'])) {
            return true;
        }
    }
    return false;
}

/** Текущий авторизованный администратор (username) или null. */
function current_admin(): ?string
{
    app_session_start();
    return $_SESSION['admin_user'] ?? null;
}

function flash(string $message): void
{
    app_session_start();
    $_SESSION['flash'] = $message;
}

function take_flash(): ?string
{
    app_session_start();
    $msg = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $msg;
}

/**
 * Проверить пароль по хэшу из окружения (для обратной совместимости).
 * Используется только для первичного создания администратора, если задан ADMIN_PASSWORD_HASH.
 */
function admin_password_ok(string $password): bool
{
    $hash = getenv('ADMIN_PASSWORD_HASH');
    if ($hash !== false && $hash !== '') {
        return password_verify($password, $hash);
    }
    $pw = getenv('ADMIN_PASSWORD');
    if ($pw !== false && $pw !== '') {
        return hash_equals($pw, $password);
    }
    return false;
}

/**
 * Получить пароль по умолчанию для сидирования админа.
 * Приоритет: ADMIN_DEFAULT_PASSWORD > сгенерированный случайный пароль.
 * Хардкодного дефолта нет — пароль либо задаётся явно, либо генерируется.
 */
function admin_default_password(): string
{
    $pw = getenv('ADMIN_DEFAULT_PASSWORD');
    if ($pw !== false && $pw !== '') {
        return $pw;
    }
    // Генерируем случайный пароль: 16 символов, буквы и цифры
    $bytes = random_bytes(12);
    return bin2hex($bytes); // 24 hex chars
}

function app_session_start(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'path' => '/',
            'secure' => is_https(),
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();
    }
}

function is_admin(): bool
{
    return current_admin() !== null;
}

function require_admin(): void
{
    if (!is_admin()) {
        header('Location: login.php');
        exit;
    }
}

function is_edit_mode(): bool
{
    app_session_start();
    return !empty($_SESSION['site_edit']) && is_admin();
}

function get_content(): array
{
    return json_decode(file_get_contents(CONTENT_FILE), true, 512, JSON_THROW_ON_ERROR);
}

function save_content(array $content): void
{
    $json = json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        throw new RuntimeException('Не удалось сериализовать контент в JSON');
    }
    file_put_contents(CONTENT_FILE, $json . "\n", LOCK_EX);
}

/** Устанавливает значение по пути вида "services.items.0.title". */
function set_by_path(array &$root, string $dottedPath, mixed $value): void
{
    $parts = explode('.', $dottedPath);
    $node = &$root;
    foreach (array_slice($parts, 0, -1) as $part) {
        if ($part === '' || !is_array($node) || !array_key_exists($part, $node)) {
            throw new InvalidArgumentException("Путь не существует: $dottedPath");
        }
        $node = &$node[$part];
    }
    $last = end($parts);
    if (!is_array($node) || !array_key_exists($last, $node)) {
        throw new InvalidArgumentException("Путь не существует: $dottedPath");
    }
    $node[$last] = $value;
}

/** Перенумеровывает элементы списка: 01, 02, ... */
function renumber(array $items): array
{
    foreach ($items as $i => &$item) {
        $item['n'] = str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT);
    }
    return $items;
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Длина строки в символах; без расширения mbstring считает по байтам. */
function str_len(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s) : strlen($s);
}

/**
 * CSRF-токен для API и форм редактирования.
 * Хранится в сессии и выдаётся через meta-тег / JS-переменную.
 */
function csrf_token(): string
{
    app_session_start();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

/** Проверить CSRF-токен из заголовка X-CSRF-Token или тела запроса. */
function csrf_verify(string $token): bool
{
    $expected = csrf_token();
    return hash_equals($expected, $token);
}

/**
 * Проверить, что путь разрешён для редактирования (allowlist).
 * Разрешены пути под известными корневыми ключами контента.
 */
function is_editable_path(string $path): bool
{
    if ($path === '') {
        return false;
    }
    // Отклоняем пустые сегменты (hero..title) и префикс-конфузию (brand2.x):
    // каждый сегмент должен быть непустым, а совпадение корневого ключа — точным
    // или с завершающей точкой.
    $parts = explode('.', $path);
    foreach ($parts as $part) {
        if ($part === '') {
            return false;
        }
    }

    // Список допустимых префиксов (корневые ключи контента, с точкой)
    static $allowedPrefixes = [
        'brand.',
        'hero.',
        'stats.',
        'services.',
        'projects.',
        'tech.',
        'contacts.',
        'footer.',
    ];

    foreach ($allowedPrefixes as $prefix) {
        if ($path === substr($prefix, 0, -1) || str_starts_with($path, $prefix)) {
            return true;
        }
    }
    return false;
}
