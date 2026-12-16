<?php
declare(strict_types=1);
require __DIR__ . '/_common.php';

admin_page_start('index.php', 'Первый экран', 'Шапка сайта, главный заголовок и уровни экосистемы.');
?>
<form class="admin-card" method="post" action="save.php">
  <input type="hidden" name="csrf" value="<?= $csrf ?>">
  <input type="hidden" name="section" value="hero">
  <?php field('Название компании', 'brand', $content['brand']); ?>
  <?php field('Надзаголовок', 'eyebrow', $content['hero']['eyebrow']); ?>
  <?php field('Заголовок', 'title', $content['hero']['title'], true); ?>
  <?php field('Описание', 'description', $content['hero']['description'], true); ?>
  <?php field('Примечание', 'note', $content['hero']['note']); ?>
  <?php field('Текст кнопки', 'cta', $content['hero']['cta']); ?>
  <?php foreach ($content['hero']['ecosystem']['levels'] as $i => $level): ?>
  <div class="admin-item">
    <div class="admin-item-head">Уровень экосистемы <?= e($level['n']) ?></div>
    <div class="field-row">
      <?php field('Название', "levels[$i][title]", $level['title']); ?>
      <?php field('Состав', "levels[$i][items]", $level['items']); ?>
    </div>
  </div>
  <?php endforeach; ?>
  <div class="admin-actions"><button class="btn btn-small" type="submit">Сохранить</button></div>
</form>
<?php admin_page_end(); ?>
