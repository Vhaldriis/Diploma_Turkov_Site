<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/render.php';

$content = get_content();
$editMode = is_edit_mode();

render_head('Услуги — IT-инфраструктура и автоматизация бизнеса');
render_header($content, 'services', $editMode);
?>
<main>
<?php
render_services($content, $editMode);
?>
</main>
<?php
render_footer($content, $editMode);
