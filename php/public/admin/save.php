<?php
declare(strict_types=1);
require __DIR__ . '/../../src/bootstrap.php';

require_admin();

app_session_start();
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
    http_response_code(403);
    exit('Недействительный токен формы');
}

$action = (string)($_POST['action'] ?? 'save_section');
$section = (string)($_POST['section'] ?? '');

const SECTION_PAGES = [
    'hero' => 'index.php',
    'stats' => 'stats.php',
    'services' => 'services.php',
    'projects' => 'projects.php',
    'tech' => 'tech.php',
    'contacts' => 'contacts.php',
];
$redirect = SECTION_PAGES[$section] ?? 'index.php';

if ($action === 'add_admin') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if (!preg_match('/^[a-zA-Z0-9_.-]{3,32}$/', $username)) {
        flash('Логин: 3–32 символа, только латиница, цифры и _ . -');
    } elseif (str_len($password) < 8) {
        flash('Пароль должен быть не короче 8 символов');
    } else {
        $ok = with_admins_lock(function (array &$admins) use ($username, $password): bool {
            if (array_filter($admins, fn($a) => $a['username'] === $username)) {
                return false; // будет обработано ниже через flash
            }
            $admins[] = [
                'id' => bin2hex(random_bytes(8)),
                'username' => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'created_at' => date('c'),
            ];
            return true;
        });
        if ($ok) {
            flash("Администратор «$username» добавлен");
        } else {
            flash('Администратор с таким логином уже существует');
        }
    }
    header('Location: admins.php', true, 303);
    exit;
}

if ($action === 'delete_admin') {
    $id = (string)($_POST['id'] ?? '');
    $target = null;
    $ok = with_admins_lock(function (array &$admins) use ($id, &$target): bool {
        foreach ($admins as $a) {
            if ($a['id'] === $id) {
                $target = $a;
                break;
            }
        }
        if (!$target) {
            return false;
        }
        if (count($admins) <= 1) {
            return false;
        }
        if ($target['username'] === current_admin()) {
            return false;
        }
        // Удаляем под блокировкой
        $admins = array_values(array_filter($admins, fn($a) => $a['id'] !== $id));
        return true;
    });
    if ($ok && $target) {
        flash('Администратор «' . $target['username'] . '» удалён');
    } else {
        // Определяем причину для сообщения
        if (!$target) {
            flash('Администратор не найден');
        } else {
            $admins = get_admins();
            if (count($admins) <= 1) {
                flash('Нельзя удалить последнего администратора');
            } elseif ($target['username'] === current_admin()) {
                flash('Нельзя удалить свою учётную запись');
            }
        }
    }
    header('Location: admins.php', true, 303);
    exit;
}

if ($action === 'reset_password') {
    // Rate limit: не более 5 попыток смены пароля за 10 минут с одного IP
    if (throttle_exceeded('reset_password', 5, 600)) {
        flash('Слишком много попыток смены пароля. Попробуйте через 10 минут.');
        header('Location: admins.php', true, 303);
        exit;
    }

    $id = (string)($_POST['id'] ?? '');
    $new = (string)($_POST['new_password'] ?? '');
    $target = null;
    if (str_len($new) < 8) {
        flash('Новый пароль должен быть не короче 8 символов');
    } else {
        $ok = with_admins_lock(function (array &$admins) use ($id, $new, &$target): bool {
            foreach ($admins as $a) {
                if ($a['id'] === $id) {
                    $target = $a;
                    break;
                }
            }
            if (!$target) {
                return false;
            }
            if (count($admins) <= 1 && $target['username'] === current_admin()) {
                return false;
            }
            foreach ($admins as &$a) {
                if ($a['id'] === $id) {
                    $a['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
                }
            }
            unset($a);
            return true;
        });
        if ($ok && $target) {
            throttle_hit('reset_password', 600);
            flash('Пароль администратора «' . $target['username'] . '» изменён');
        } else {
            if (!$target) {
                flash('Администратор не найден');
            } else {
                $admins = get_admins();
                if (count($admins) <= 1 && $target['username'] === current_admin()) {
                    flash('Нельзя сбросить пароль единственного администратора');
                }
            }
        }
    }
    header('Location: admins.php', true, 303);
    exit;
}

$content = get_content();

if ($action === 'add_item') {
    $templates = [
        'stats' => ['value' => '', 'label' => ''],
        'services' => ['n' => '', 'title' => '', 'desc' => ''],
        'projects' => ['n' => '', 'title' => '', 'tag' => ''],
        'tech' => ['n' => '', 'title' => '', 'tags' => []],
    ];
    if (isset($templates[$section])) {
        if ($section === 'stats') {
            $content['stats'][] = $templates['stats'];
        } else {
            $content[$section]['items'][] = $templates[$section];
            $content[$section]['items'] = renumber($content[$section]['items']);
        }
        save_content($content);
    }
    header('Location: ' . $redirect, true, 303);
    exit;
}

if ($action === 'delete_item') {
    $index = (int)($_POST['index'] ?? -1);
    $key = $section === 'stats' ? 'stats' : $section;
    if (isset($content[$key]) && array_key_exists($index, $section === 'stats' ? $content['stats'] : $content[$key]['items'])) {
        if ($section === 'stats') {
            array_splice($content['stats'], $index, 1);
        } else {
            array_splice($content[$key]['items'], $index, 1);
            $content[$key]['items'] = renumber($content[$key]['items']);
        }
        save_content($content);
    }
    header('Location: ' . $redirect, true, 303);
    exit;
}

// Сохранение секции
$post = fn(string $key): string => trim((string)($_POST[$key] ?? ''));

switch ($section) {
    case 'hero':
        $content['brand'] = $post('brand');
        $levels = $content['hero']['ecosystem']['levels'];
        foreach ((array)($_POST['levels'] ?? []) as $i => $level) {
            if (isset($levels[$i])) {
                $levels[$i]['title'] = trim((string)($level['title'] ?? ''));
                $levels[$i]['items'] = trim((string)($level['items'] ?? ''));
            }
        }
        $content['hero']['ecosystem']['levels'] = $levels;
        foreach (['eyebrow', 'title', 'description', 'note', 'cta'] as $key) {
            $content['hero'][$key] = $post($key);
        }
        break;

    case 'stats':
        $items = [];
        foreach ((array)($_POST['items'] ?? []) as $item) {
            $items[] = ['value' => trim((string)($item['value'] ?? '')), 'label' => trim((string)($item['label'] ?? ''))];
        }
        $content['stats'] = $items;
        break;

    case 'services':
        $content['services']['eyebrow'] = $post('eyebrow');
        $content['services']['title'] = $post('title');
        $content['services']['count'] = $post('count');
        $items = [];
        foreach ((array)($_POST['items'] ?? []) as $item) {
            $items[] = ['n' => '', 'title' => trim((string)($item['title'] ?? '')), 'desc' => trim((string)($item['desc'] ?? ''))];
        }
        $content['services']['items'] = renumber($items);
        break;

    case 'projects':
        $content['projects']['eyebrow'] = $post('eyebrow');
        $content['projects']['title'] = $post('title');
        $items = [];
        foreach ((array)($_POST['items'] ?? []) as $item) {
            $items[] = ['n' => '', 'title' => trim((string)($item['title'] ?? '')), 'tag' => trim((string)($item['tag'] ?? ''))];
        }
        $content['projects']['items'] = renumber($items);
        break;

    case 'tech':
        $content['tech']['eyebrow'] = $post('eyebrow');
        $content['tech']['title'] = $post('title');
        $content['tech']['count'] = $post('count');
        $items = [];
        foreach ((array)($_POST['items'] ?? []) as $item) {
            $tags = array_values(array_filter(array_map('trim', explode(',', (string)($item['tags'] ?? '')))));
            $items[] = ['n' => '', 'title' => trim((string)($item['title'] ?? '')), 'tags' => $tags];
        }
        $content['tech']['items'] = renumber($items);
        break;

    case 'contacts':
        foreach (['title', 'subtitle', 'phone', 'email', 'address', 'hours'] as $key) {
            $content['contacts'][$key] = $post($key);
        }
        $content['footer']['description'] = $post('footer_description');
        break;

    default:
        header('Location: index.php', true, 303);
        exit;
}

save_content($content);
header('Location: ' . $redirect, true, 303);
exit;
