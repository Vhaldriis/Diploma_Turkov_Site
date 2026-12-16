<?php
declare(strict_types=1);
require __DIR__ . '/_common.php';

admin_page_start('services.php', 'Услуги', 'Карточки услуг на главной и на странице «Услуги».');
?>
<form class="admin-card" method="post" action="save.php">
  <input type="hidden" name="csrf" value="<?= $csrf ?>">
  <input type="hidden" name="section" value="services">
  <div class="field-row">
    <?php field('Надзаголовок', 'eyebrow', $content['services']['eyebrow']); ?>
    <?php field('Заголовок', 'title', $content['services']['title']); ?>
    <?php field('Плашка количества', 'count', $content['services']['count']); ?>
  </div>
  <?php foreach ($content['services']['items'] as $i => $item): ?>
  <div class="admin-item">
    <div class="admin-item-head">
      Услуга <?= e($item['n']) ?>
      <?php delete_item_form($csrf, 'services', $i); ?>
    </div>
    <?php field('Название', "items[$i][title]", $item['title']); ?>
    <?php field('Описание', "items[$i][desc]", $item['desc'], true); ?>
  </div>
  <?php endforeach; ?>
  <div class="admin-actions">
    <button class="btn btn-small" type="submit">Сохранить</button>
    <?php add_item_form($csrf, 'services', 'Добавить услугу'); ?>
  </div>
</form>
<?php admin_page_end(); ?>
