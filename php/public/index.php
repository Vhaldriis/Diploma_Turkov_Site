<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/render.php';

$content = get_content();
$editMode = is_edit_mode();

render_head('IT-инфраструктура и автоматизация бизнеса');
render_header($content, 'index', $editMode);
?>
<main>
<?php
render_hero($content, $editMode);
render_services($content, $editMode, 4);
render_projects($content, $editMode, 3);
?>
</main>
<?php
render_footer($content, $editMode);
