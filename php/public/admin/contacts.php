<?php
declare(strict_types=1);
require __DIR__ . '/_common.php';

admin_page_start('contacts.php', 'Контакты', 'Страница контактов и текст в подвале сайта.');
?>
<form class="admin-card" method="post" action="save.php">
  <input type="hidden" name="csrf" value="<?= $csrf ?>">
  <input type="hidden" name="section" value="contacts">
  <div class="field-row">
    <?php field('Заголовок страницы контактов', 'title', $content['contacts']['title']); ?>
    <?php field('Подзаголовок', 'subtitle', $content['contacts']['subtitle']); ?>
  </div>
  <div class="field-row">
    <?php field('Телефон', 'phone', $content['contacts']['phone']); ?>
    <?php field('Email', 'email', $content['contacts']['email']); ?>
  </div>
  <div class="field-row">
    <?php field('Адрес', 'address', $content['contacts']['address']); ?>
    <?php field('Режим работы', 'hours', $content['contacts']['hours']); ?>
  </div>
  <?php field('Описание в подвале сайта', 'footer_description', $content['footer']['description'], true); ?>
  <div class="admin-actions"><button class="btn btn-small" type="submit">Сохранить</button></div>
</form>
<?php admin_page_end(); ?>
