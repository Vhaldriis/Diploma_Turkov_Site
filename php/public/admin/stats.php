<?php
declare(strict_types=1);
require __DIR__ . '/_common.php';

admin_page_start('stats.php', 'Показатели', 'Цифры в блоке «Показатели» на главной странице.');
?>
<form class="admin-card" method="post" action="save.php">
  <input type="hidden" name="csrf" value="<?= $csrf ?>">
  <input type="hidden" name="section" value="stats">
  <?php foreach ($content['stats'] as $i => $stat): ?>
  <div class="admin-item">
    <div class="admin-item-head">
      Показатель <?= $i + 1 ?>
      <?php delete_item_form($csrf, 'stats', $i); ?>
    </div>
    <div class="field-row">
      <?php field('Значение', "items[$i][value]", $stat['value']); ?>
      <?php field('Подпись', "items[$i][label]", $stat['label']); ?>
    </div>
  </div>
  <?php endforeach; ?>
  <div class="admin-actions">
    <button class="btn btn-small" type="submit">Сохранить</button>
    <?php add_item_form($csrf, 'stats', 'Добавить показатель'); ?>
  </div>
</form>
<?php admin_page_end(); ?>
