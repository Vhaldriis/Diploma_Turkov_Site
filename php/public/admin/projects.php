<?php
declare(strict_types=1);
require __DIR__ . '/_common.php';

admin_page_start('projects.php', 'Проекты', 'Карточки проектов на главной и на странице «Проекты».');
?>
<form class="admin-card" method="post" action="save.php">
  <input type="hidden" name="csrf" value="<?= $csrf ?>">
  <input type="hidden" name="section" value="projects">
  <div class="field-row">
    <?php field('Надзаголовок', 'eyebrow', $content['projects']['eyebrow']); ?>
    <?php field('Заголовок', 'title', $content['projects']['title']); ?>
  </div>
  <?php foreach ($content['projects']['items'] as $i => $item): ?>
  <div class="admin-item">
    <div class="admin-item-head">
      Проект <?= e($item['n']) ?>
      <?php delete_item_form($csrf, 'projects', $i); ?>
    </div>
    <div class="field-row">
      <?php field('Название', "items[$i][title]", $item['title']); ?>
      <?php field('Категория', "items[$i][tag]", $item['tag']); ?>
    </div>
  </div>
  <?php endforeach; ?>
  <div class="admin-actions">
    <button class="btn btn-small" type="submit">Сохранить</button>
    <?php add_item_form($csrf, 'projects', 'Добавить проект'); ?>
  </div>
</form>
<?php admin_page_end(); ?>
