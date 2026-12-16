<?php
declare(strict_types=1);
require __DIR__ . '/../../src/bootstrap.php';
require __DIR__ . '/../../src/cards.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Метод не поддерживается'], 405);
}
if (!is_edit_mode()) {
    json_response(['error' => 'Нет доступа'], 401);
}

// CSRF validation: тело читается один раз — php://input не позволяет повторное чтение
$body = json_decode(file_get_contents('php://input'), true);
$csrf = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (is_array($body) && isset($body['csrf'])) {
    $csrf = (string)$body['csrf'];
}
if (!csrf_verify($csrf)) {
    json_response(['error' => 'Недействительный CSRF-токен'], 403);
}

if (!is_array($body)) {
    json_response(['error' => 'Неверный JSON'], 400);
}

$action = (string)($body['action'] ?? '');
$list = (string)($body['list'] ?? '');

if (!cards_valid_list($list)) {
    json_response(['error' => "Недопустимый список: $list"], 400);
}

$content = get_content();

switch ($action) {
    case 'append':
        cards_append($content, $list);
        save_content($content);
        json_response(['ok' => true, 'list' => $list]);
        break;

    case 'remove':
        $index = isset($body['index']) ? (int)$body['index'] : -1;
        if ($index < 0) {
            json_response(['error' => 'Неверный индекс'], 400);
        }
        $ok = cards_remove($content, $list, $index);
        if (!$ok) {
            json_response(['error' => 'Индекс вне границ'], 400);
        }
        save_content($content);
        json_response(['ok' => true, 'list' => $list]);
        break;

    case 'move':
        $index = isset($body['index']) ? (int)$body['index'] : -1;
        $direction = (string)($body['direction'] ?? '');
        if ($index < 0 || !in_array($direction, ['up', 'down'], true)) {
            json_response(['error' => 'Неверные параметры перемещения'], 400);
        }
        $ok = cards_move($content, $list, $index, $direction);
        if (!$ok) {
            json_response(['error' => 'Нельзя переместить'], 400);
        }
        save_content($content);
        json_response(['ok' => true, 'list' => $list]);
        break;

    default:
        json_response(['error' => "Неизвестное действие: $action"], 400);
}