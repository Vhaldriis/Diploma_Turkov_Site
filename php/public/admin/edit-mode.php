<?php
declare(strict_types=1);
require __DIR__ . '/../../src/bootstrap.php';

// Вход/выход из режима редактирования сайта
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Метод не поддерживается');
}

if (!csrf_verify((string)($_POST['csrf'] ?? ''))) {
    http_response_code(403);
    exit('Недействительный CSRF-токен');
}

app_session_start();
if (isset($_POST['disable'])) {
    unset($_SESSION['site_edit']);
} else {
    $_SESSION['site_edit'] = true;
}
header('Location: ../index.php', true, 303);
exit;
