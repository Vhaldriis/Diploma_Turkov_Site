<?php
declare(strict_types=1);
require __DIR__ . '/_common.php';

admin_page_start('tech.php', 'Техстек', 'Категории технологий на странице «Технологии».');
?>
<form class="admin-card" method="post" action="save.php">
  <input type="hidden" name="csrf" value="<?= $csrf ?>">
  <input type="hidden" name="section" value="tech">
  <div class="field-row">
    <?php field('Надзаголовок', 'eyebrow', $content['tech']['eyebrow']); ?>
    <?php field('Заголовок', 'title', $content['tech']['title']); ?>
    <?php field('Плашка количества', 'count', $content['tech']['count']); ?>
  </div>
  <?php foreach ($content['tech']['items'] as $i => $item): ?>
  <div class="admin-item">
    <div class="admin-item-head">
      Категория <?= e($item['n']) ?>
      <?php delete_item_form($csrf, 'tech', $i); ?>
    </div>
    <div class="field-row">
      <?php field('Название', "items[$i][title]", $item['title']); ?>
      <?php field('Технологии (через запятую)', "items[$i][tags]", implode(', ', $item['tags'])); ?>
    </div>
  </div>
  <?php endforeach; ?>
  <div class="admin-actions">
    <button class="btn btn-small" type="submit">Сохранить</button>
    <?php add_item_form($csrf, 'tech', 'Добавить категорию'); ?>
  </div>
</form>
<?php admin_page_end(); ?>
