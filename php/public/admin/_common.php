<?php
declare(strict_types=1);
require __DIR__ . '/../../src/bootstrap.php';

require_admin();
app_session_start();
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf'];
$content = get_content();

function e(string $v): string
{
    return htmlspecialchars($v);
}

function field(string $label, string $name, string $value, bool $textarea = false): void
{
    ?>
    <div class="field">
      <label><?= e($label) ?></label>
      <?php if ($textarea): ?>
      <textarea name="<?= e($name) ?>" rows="3"><?= e($value) ?></textarea>
      <?php else: ?>
      <input name="<?= e($name) ?>" value="<?= e($value) ?>">
      <?php endif; ?>
    </div>
    <?php
}

function delete_item_form(string $csrf, string $section, int $index): void
{
    ?>
    <form method="post" action="save.php" style="display:inline">
      <input type="hidden" name="csrf" value="<?= $csrf ?>">
      <input type="hidden" name="action" value="delete_item">
      <input type="hidden" name="section" value="<?= $section ?>">
      <input type="hidden" name="index" value="<?= $index ?>">
      <button class="link-btn" type="submit">Удалить</button>
    </form>
    <?php
}

function add_item_form(string $csrf, string $section, string $label): void
{
    ?>
    <form method="post" action="save.php" style="display:inline">
      <input type="hidden" name="csrf" value="<?= $csrf ?>">
      <input type="hidden" name="action" value="add_item">
      <input type="hidden" name="section" value="<?= $section ?>">
      <button class="btn btn-ghost btn-small" type="submit">+ <?= e($label) ?></button>
    </form>
    <?php
}

const ADMIN_NAV = [
    'index.php' => 'Первый экран',
    'stats.php' => 'Показатели',
    'services.php' => 'Услуги',
    'projects.php' => 'Проекты',
    'tech.php' => 'Техстек',
    'contacts.php' => 'Контакты',
    'admins.php' => 'Администраторы',
];

function admin_page_start(string $active, string $title, string $sub = ''): void
{
    $nonce = csp_nonce();
    ?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script nonce="<?= $nonce ?>">(function(){var t;try{t=localStorage.getItem('theme')}catch(e){}var d=document.documentElement;if(t==='light'||t==='dark'){d.setAttribute('data-theme',t)}else if(window.matchMedia&&window.matchMedia('(prefers-color-scheme: light)').matches){d.setAttribute('data-theme','light')}})();</script>
<title><?= e($title) ?> — Админ-панель</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="admin-shell">
  <aside class="admin-side">
    <div class="brand">Админ-панель</div>
    <?php foreach (ADMIN_NAV as $href => $label): ?>
    <a href="<?= $href ?>"<?= $href === $active ? ' class="active"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
    <div class="side-bottom">
      <div style="color:var(--muted);font-size:13px">Вы вошли как: <?= e(current_admin() ?? '') ?></div>
      <a href="../index.php" target="_blank" rel="noreferrer">Открыть сайт ↗</a>
      <form method="post" action="edit-mode.php" style="display:inline">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <button type="submit" class="btn btn-small" style="text-align:center;width:100%">Редактировать сайт</button>
      </form>
      <a href="logout.php" class="btn btn-ghost btn-small" style="text-align:center">Выйти</a>
    </div>
  </aside>
  <main class="admin-main">
    <div style="display:flex;justify-content:flex-end;margin-bottom:16px">
      <button class="theme-toggle" data-theme-toggle aria-label="Переключить тему" type="button" title="Светлая/тёмная тема">
        <svg class="theme-icon theme-icon-sun" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>
        <svg class="theme-icon theme-icon-moon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79"/></svg>
      </button>
    </div>
    <h1 class="admin-title"><?= e($title) ?></h1>
    <?php if ($sub !== ''): ?>
    <p class="admin-sub"><?= e($sub) ?></p>
    <?php endif; ?>
    <?php $flash = take_flash(); ?>
    <?php if ($flash): ?>
    <div class="admin-card" style="border-color:var(--accent)"><p style="margin:0"><?= e($flash) ?></p></div>
    <?php endif; ?>
    <?php
}

function admin_page_end(): void
{
    ?>
  </main>
</div>
<script src="../assets/js/theme.js"></script>
</body>
</html>
    <?php
}
