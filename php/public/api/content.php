<?php
declare(strict_types=1);
require __DIR__ . '/../../src/bootstrap.php';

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

if (!is_array($body) || !isset($body['path']) || !is_string($body['path'])) {
    json_response(['error' => 'Не указан path'], 400);
}
if (!is_editable_path($body['path'])) {
    json_response(['error' => 'Путь не разрешён для редактирования'], 403);
}
if (isset($body['value']) && !is_string($body['value'])) {
    json_response(['error' => 'value должно быть строкой'], 400);
}

$content = get_content();
try {
    set_by_path($content, $body['path'], $body['value'] ?? '');
} catch (InvalidArgumentException $e) {
    json_response(['error' => $e->getMessage()], 400);
}
save_content($content);

json_response(['ok' => true]);
