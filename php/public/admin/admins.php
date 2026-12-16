<?php
declare(strict_types=1);
require __DIR__ . '/_common.php';

admin_page_start('admins.php', 'Администраторы', 'Учётные записи с доступом в панель. Пароли хранятся в виде хэшей (password_hash).');
?>
<div class="admin-card">
  <h2>Учётные записи</h2>
  <?php foreach (get_admins() as $admin): ?>
  <div class="message-item admin-row" data-admin-id="<?= e($admin['id']) ?>">
    <div class="message-head">
      <div>
        <span class="message-author"><?= e($admin['username']) ?></span>
        <?php if ($admin['username'] === current_admin()): ?>
        <span class="message-email">это вы</span>
        <?php endif; ?>
      </div>
      <div class="admin-row-actions">
        <span class="message-date">с <?= e(date('d.m.Y', strtotime($admin['created_at']))) ?></span>
        <div class="admin-btn-group">
          <!-- Change Password button - for all admins -->
          <button type="button" class="btn btn-small btn-ghost admin-change-pwd-btn" data-admin-id="<?= e($admin['id']) ?>" data-admin-username="<?= e($admin['username']) ?>" aria-label="Сменить пароль для <?= e($admin['username']) ?>">
            Сменить пароль
          </button>
          <!-- Delete button - only for other admins -->
          <?php if ($admin['username'] !== current_admin()): ?>
          <form method="post" action="save.php" class="admin-delete-form" data-confirm="Удалить администратора <?= e($admin['username']) ?>?;">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <input type="hidden" name="action" value="delete_admin">
            <input type="hidden" name="id" value="<?= e($admin['id']) ?>">
            <button type="submit" class="btn btn-small btn-ghost admin-delete-btn" aria-label="Удалить администратора <?= e($admin['username']) ?>">
              Удалить
            </button>
          </form>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Inline password change form (hidden by default) -->
    <div class="admin-pwd-form" id="pwd-form-<?= e($admin['id']) ?>" hidden>
      <form method="post" action="save.php" class="pwd-change-form">
        <input type="hidden" name="csrf" value="<?= $csrf ?>">
        <input type="hidden" name="action" value="reset_password">
        <input type="hidden" name="id" value="<?= e($admin['id']) ?>">
        <div class="field-row pwd-form-row">
          <div class="field">
            <label>Новый пароль</label>
            <input type="password" name="new_password" required minlength="8" placeholder="не короче 8 символов" autocomplete="new-password">
          </div>
          <div class="field pwd-form-actions">
            <button type="submit" class="btn btn-small">Сохранить</button>
            <button type="button" class="btn btn-small btn-ghost pwd-cancel-btn" data-admin-id="<?= e($admin['id']) ?>">Отмена</button>
          </div>
        </div>
      </form>
    </div>
  </div>
  <?php endforeach; ?>

  <h3 style="margin:24px 0 12px">Добавить администратора</h3>
  <form method="post" action="save.php">
    <input type="hidden" name="csrf" value="<?= $csrf ?>">
    <input type="hidden" name="action" value="add_admin">
    <div class="field-row">
      <div class="field">
        <label>Логин</label>
        <input name="username" required minlength="3" maxlength="32" pattern="[a-zA-Z0-9_.\-]+" placeholder="latin, цифры, _ . -">
      </div>
      <div class="field">
        <label>Пароль</label>
        <input type="password" name="password" required minlength="8" placeholder="не короче 8 символов">
      </div>
    </div>
    <div class="admin-actions"><button class="btn btn-small" type="submit">Добавить администратора</button></div>
  </form>
</div>
<?php admin_page_end(); ?>
<script src="../assets/js/admin-admins.js"></script>