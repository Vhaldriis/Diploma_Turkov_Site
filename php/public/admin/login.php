<?php
declare(strict_types=1);
require __DIR__ . '/../../src/bootstrap.php';

app_session_start();
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf'];
$error = false;
$locked = false;

// Не больше 5 неудачных попыток за 10 минут с одного IP
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
        $error = true;
    } elseif (throttle_exceeded('login', 5, 600)) {
        $locked = true;
    } elseif (admin_auth((string)($_POST['username'] ?? ''), (string)($_POST['password'] ?? ''))) {
        throttle_reset('login');
        session_regenerate_id(true);
        $_SESSION['admin_user'] = (string)$_POST['username'];
        header('Location: index.php', true, 303);
        exit;
    } else {
        throttle_hit('login', 600);
        sleep(1); // замедление перебора
        $error = true;
    }
}

if (is_admin()) {
    header('Location: index.php');
    exit;
}
$nonce = csp_nonce();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Вход в админ-панель</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="login-box">
  <h1>Вход в админ-панель</h1>
  <p>Введите пароль администратора</p>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= $csrf ?>">
    <div class="field">
      <label for="username">Имя пользователя</label>
      <input id="username" name="username" autofocus required autocomplete="username">
    </div>
    <div class="field">
      <label for="password">Пароль</label>
      <input id="password" name="password" type="password" required autocomplete="current-password">
    </div>
    <button class="btn" type="submit" nonce="<?= $nonce ?>" style="width:100%">Войти</button>
    <?php if ($locked): ?>
    <div class="login-error">Слишком много попыток. Попробуйте через 10 минут.</div>
    <?php elseif ($error): ?>
    <div class="login-error">Неверное имя пользователя или пароль</div>
    <?php endif; ?>
  </form>
</div>
</body>
</html>
