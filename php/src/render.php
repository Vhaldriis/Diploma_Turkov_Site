<?php
declare(strict_types=1);
/**
 * Текстовый фрагмент. В режиме редактирования получает data-атрибуты
 * для инлайн-редактирования (см. assets/js/edit.js).
 */
function ed(string $path, string $value, string $tag = 'span', string $class = '', bool $edit = false, bool $multiline = false): string
{
    $v = nl2br_safe($value);
    $cls = trim($class . ($edit ? ' editable' : ''));
    $attrs = $edit
        ? ' data-edit-path="' . htmlspecialchars($path) . '" data-multiline="' . ($multiline ? '1' : '0') . '" title="Нажмите, чтобы редактировать"'
        : '';
    $clsAttr = $cls !== '' ? ' class="' . htmlspecialchars($cls) . '"' : '';
    return "<$tag$clsAttr$attrs>$v</$tag>";
}

/** Переносы строк сохраняются через white-space: pre-line в CSS. */
function nl2br_safe(string $value): string
{
    return htmlspecialchars($value);
}

/** Встраивает SVG-файл разметкой страницы, чтобы stroke="currentColor" / fill="currentColor"
 *  наследовали цвет из CSS (.service-icon / .tech-icon -> var(--accent)). `` не
 *  пропускает currentColor внутрь SVG, поэтому инлайн — единственный надежный способ
 *  сделать иконки читаемыми в обеих темах без лишних запросов. */
function svg_icon(string $path): string
{
    // Защита от directory traversal: отклоняем .. и абсолютные пути
    if ($path === '' || strpos($path, '..') !== false || $path[0] === '/' || $path[0] === '\\') {
        return '';
    }
    $baseDir = realpath(__DIR__ . '/../public');
    if ($baseDir === false) {
        return '';
    }
    $file = $baseDir . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
    $realFile = realpath($file);
    if ($realFile === false) {
        return '';
    }
    // Нормализуем разделители (Windows: \ vs /) и проверяем вложенность в baseDir
    // с завершающим разделителем — защита от префикс-конфузии (public2/...)
    $baseDir = str_replace('\\', '/', $baseDir);
    $realFile = str_replace('\\', '/', $realFile);
    if ($realFile !== $baseDir && !str_starts_with($realFile, $baseDir . '/')) {
        return '';
    }
    if (!is_file($realFile)) {
        return '';
    }
    $svg = file_get_contents($realFile);
    return $svg === false ? '' : $svg;
}

/** Атрибуты анимации появления; в режиме редактирования отключены. */
function reveal(bool $editMode, int $delay = 0): string
{
    if ($editMode) {
        return '';
    }
    return ' data-reveal style="--reveal-delay: ' . $delay . 'ms"';
}

function render_head(string $title, string $base = '.'): void
{
    $nonce = csp_nonce();
    ?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script nonce="<?= $nonce ?>">(function(){var t;try{t=localStorage.getItem('theme')}catch(e){}var d=document.documentElement;if(t==='light'||t==='dark'){d.setAttribute('data-theme',t)}else if(window.matchMedia&&window.matchMedia('(prefers-color-scheme: light)').matches){d.setAttribute('data-theme','light')}})();</script>
<title><?= htmlspecialchars($title) ?></title>
<meta name="description" content="Полный цикл работ по IT-инфраструктуре для B2B, торговли и розницы.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $base ?>/assets/css/style.css">
</head>
<body>
<?php
}

function render_header(array $content, string $active, bool $editMode, string $base = '.'): void
{
    $links = [
        'index' => ['index.php', 'Главная'],
        'services' => ['services.php', 'Услуги'],
        'projects' => ['projects.php', 'Проекты'],
        'tech' => ['tech.php', 'Техстек'],
        'contacts' => ['contacts.php', 'Контакты'],
    ];
    ?>
<header class="header" id="site-header">
  <div class="container header-row">
    <a href="<?= $base ?>/index.php"><?= ed('brand', $content['brand'], 'span', 'brand', $editMode) ?></a>
    <nav class="nav" id="site-nav">
      <?php foreach ($links as $key => [$href, $label]): ?>
      <a href="<?= $base ?>/<?= $href ?>"<?= $key === $active ? ' class="active"' : '' ?>><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
    <a class="btn header-cta" href="<?= $base ?>/contacts.php"><?= htmlspecialchars($content['hero']['cta']) ?></a>
    <button class="theme-toggle" data-theme-toggle aria-label="Переключить тему" type="button" title="Светлая/тёмная тема">
      <svg class="theme-icon theme-icon-sun" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="3"/>
        <path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/>
      </svg>
      <svg class="theme-icon theme-icon-moon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79"/>
      </svg>
    </button>
    <button class="burger" id="burger" aria-label="Меню" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>
  </div>
</header>
<?php
}

function render_footer(array $content, bool $editMode, string $base = '.'): void
{
    ?>
<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-col footer-about">
        <a href="<?= $base ?>/index.php" class="brand"><?= htmlspecialchars($content['brand']) ?></a>
        <?= ed('footer.description', $content['footer']['description'], 'p', 'footer-text', $editMode, true) ?>
      </div>
      <div class="footer-col">
        <h4>Услуги</h4>
        <ul>
          <?php foreach (array_slice($content['services']['items'], 0, 5) as $item): ?>
          <li><a href="<?= $base ?>/services.php"><?= htmlspecialchars($item['title']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Разделы</h4>
        <ul>
          <li><a href="<?= $base ?>/index.php">Главная</a></li>
          <li><a href="<?= $base ?>/services.php">Услуги</a></li>
          <li><a href="<?= $base ?>/projects.php">Проекты</a></li>
          <li><a href="<?= $base ?>/tech.php">Техстек</a></li>
          <li><a href="<?= $base ?>/contacts.php">Контакты</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Контакты</h4>
        <ul>
          <li><?= ed('contacts.phone', $content['contacts']['phone'], 'span', '', $editMode) ?></li>
          <li><?= ed('contacts.email', $content['contacts']['email'], 'span', '', $editMode) ?></li>
          <li><?= ed('contacts.address', $content['contacts']['address'], 'span', '', $editMode) ?></li>
          <li><?= ed('contacts.hours', $content['contacts']['hours'], 'span', '', $editMode) ?></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">© <?= htmlspecialchars($content['brand']) ?>. Все права защищены.</div>
  </div>
</footer>
<?php if ($editMode): ?>
<div class="edit-toolbar">
  <span>Режим редактирования — нажмите на текст, чтобы изменить</span>
  <form method="post" action="<?= $base ?>/admin/edit-mode.php" style="display:inline">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="disable" value="1">
    <button type="submit" class="btn btn-small">Выйти</button>
  </form>
</div>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script src="<?= $base ?>/assets/js/edit.js"></script>
<script src="<?= $base ?>/assets/js/edit-cards.js"></script>
<?php endif; ?>
<script src="<?= $base ?>/assets/js/site.js"></script>
<script src="<?= $base ?>/assets/js/theme.js"></script>
</body>
</html>
<?php
}

function render_hero(array $content, bool $editMode): void
{
    $h = $content['hero'];
    ?>
<section class="hero">
  <div class="container">
    <div class="hero-row">
      <div class="hero-offer"<?= reveal($editMode) ?>>
        <?= ed('hero.eyebrow', $h['eyebrow'], 'span', 'eyebrow', $editMode) ?>
        <?= ed('hero.title', $h['title'], 'h1', 'hero-title', $editMode, true) ?>
        <div class="hero-text">
          <?= ed('hero.description', $h['description'], 'p', 'hero-description', $editMode, true) ?>
          <?= ed('hero.note', $h['note'], 'p', 'hero-note', $editMode) ?>
        </div>
        <div class="hero-actions">
          <a class="btn" href="contacts.php"><?= htmlspecialchars($h['cta']) ?></a>
        </div>
      </div>
      <div class="hero-pair">
	        <div class="ecosystem"<?= reveal($editMode, 150) ?>>
        <div class="ecosystem-head">
          <?= ed('hero.ecosystem.label', $h['ecosystem']['label'], 'span', 'label', $editMode) ?>
          <?= ed('hero.ecosystem.range', $h['ecosystem']['range'], 'span', 'range', $editMode) ?>
        </div>
        <?php foreach ($h['ecosystem']['levels'] as $i => $level): ?>
        <div class="ecosystem-level">
          <div class="ecosystem-level-head">
            <?= ed("hero.ecosystem.levels.$i.n", $level['n'], 'span', 'n', $editMode) ?>
            <?= ed("hero.ecosystem.levels.$i.title", $level['title'], 'span', 't', $editMode) ?>
          </div>
          <?= ed("hero.ecosystem.levels.$i.items", $level['items'], 'span', 'items', $editMode) ?>
        </div>
        <?php endforeach; ?>
      </div>
      <!-- Hero illustration (theme-switchable dark/light images) -->
      <div class="hero-illustration" aria-hidden="true">
        <img class="theme-img theme-img-dark" src="/assets/img/hero.svg" alt="" loading="lazy" width="600" height="450">
        <img class="theme-img theme-img-light" src="/assets/img/hero-light.svg" alt="" loading="lazy" width="600" height="450">
      </div>
      </div>
    </div>
    <div class="stats">
      <?php foreach ($content['stats'] as $i => $stat): ?>
      <div class="stat-card"<?= reveal($editMode, $i * 100) ?>>
        <?= ed("stats.$i.value", $stat['value'], 'span', 'stat-value', $editMode) ?>
        <?= ed("stats.$i.label", $stat['label'], 'span', 'stat-label', $editMode) ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php
}

function render_services(array $content, bool $editMode, ?int $limit = null): void
{
    $s = $content['services'];
    $items = $limit !== null ? array_slice($s['items'], 0, $limit) : $s['items'];
    // Service icon mapping by index (cyclic fallback)
    $svcIcons = [
        '/assets/img/svc-cloud.svg',
        '/assets/img/svc-db.svg',
        '/assets/img/svc-network.svg',
        '/assets/img/svc-phone.svg',
    ];
    ?>
<section class="section" id="services">
  <div class="container">
    <?= ed('services.eyebrow', $s['eyebrow'], 'div', 'eyebrow section-eyebrow', $editMode) ?>
    <div class="section-head"<?= reveal($editMode) ?>>
      <?= ed('services.title', $s['title'], 'h2', 'section-title', $editMode) ?>
      <?php if ($limit !== null): ?>
      <a class="pill pill-link" href="services.php">Все услуги →</a>
      <?php else: ?>
      <?= ed('services.count', $s['count'], 'span', 'pill', $editMode) ?>
      <?php endif; ?>
    </div>
    <div class="services-grid">
      <?php foreach ($items as $i => $item): ?>
      <div class="service-card"<?= reveal($editMode, ($i % 4) * 80) ?>>
        <div class="service-icon" aria-hidden="true">
          <?= svg_icon($svcIcons[$i % count($svcIcons)]) ?>
        </div>
        <?= ed("services.items.$i.n", $item['n'], 'span', 'num-chip', $editMode) ?>
        <div class="service-body">
          <?= ed("services.items.$i.title", $item['title'], 'h3', 'service-title', $editMode, true) ?>
          <?= ed("services.items.$i.desc", $item['desc'], 'p', 'service-desc', $editMode, true) ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php
}

function render_projects(array $content, bool $editMode, ?int $limit = null): void
{
    $p = $content['projects'];
    $items = $limit !== null ? array_slice($p['items'], 0, $limit) : $p['items'];
    // Project cover mapping by index (cyclic fallback) — dark and light theme variants
    $projCovers = [
        '/assets/img/proj-1.svg',
        '/assets/img/proj-2.svg',
        '/assets/img/proj-3.svg',
        '/assets/img/proj-4.svg',
        '/assets/img/proj-5.svg',
        '/assets/img/proj-6.svg',
    ];
    $projCoversLight = [
        '/assets/img/proj-1-light.svg',
        '/assets/img/proj-2-light.svg',
        '/assets/img/proj-3-light.svg',
        '/assets/img/proj-4-light.svg',
        '/assets/img/proj-5-light.svg',
        '/assets/img/proj-6-light.svg',
    ];
    ?>
<section class="section" id="projects">
  <div class="container">
    <?= ed('projects.eyebrow', $p['eyebrow'], 'div', 'eyebrow section-eyebrow', $editMode) ?>
    <div class="section-head"<?= reveal($editMode) ?>>
      <?= ed('projects.title', $p['title'], 'h2', 'section-title', $editMode) ?>
      <?php if ($limit !== null): ?>
      <a class="pill pill-link" href="projects.php">Все проекты →</a>
      <?php endif; ?>
    </div>
    <div class="projects-grid">
      <?php foreach ($items as $i => $item): ?>
      <div class="project-card"<?= reveal($editMode, ($i % 3) * 100) ?>>
        <div class="project-cover" aria-hidden="true">
          <img class="theme-img theme-img-dark" src="<?= $projCovers[$i % count($projCovers)] ?>" alt="" loading="lazy" width="320" height="200">
          <img class="theme-img theme-img-light" src="<?= $projCoversLight[$i % count($projCoversLight)] ?>" alt="" loading="lazy" width="320" height="200">
        </div>
        <?= ed("projects.items.$i.n", $item['n'], 'span', 'project-n', $editMode) ?>
        <?= ed("projects.items.$i.title", $item['title'], 'h3', 'project-title', $editMode, true) ?>
        <?= ed("projects.items.$i.tag", $item['tag'], 'span', 'project-tag', $editMode) ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php
}

function render_tech(array $content, bool $editMode): void
{
    $t = $content['tech'];
    // Tech icon mapping by index (cyclic fallback)
    $techIcons = [
        '/assets/img/tech-1.svg',
        '/assets/img/tech-2.svg',
        '/assets/img/tech-3.svg',
        '/assets/img/tech-4.svg',
        '/assets/img/tech-5.svg',
        '/assets/img/tech-6.svg',
    ];
    ?>
<section class="section" id="tech">
  <div class="container">
    <?= ed('tech.eyebrow', $t['eyebrow'], 'div', 'eyebrow section-eyebrow', $editMode) ?>
    <div class="section-head"<?= reveal($editMode) ?>>
      <?= ed('tech.title', $t['title'], 'h2', 'section-title', $editMode) ?>
      <?= ed('tech.count', $t['count'], 'span', 'pill', $editMode) ?>
    </div>
    <div class="tech-grid">
      <?php foreach ($t['items'] as $i => $item): ?>
      <div class="tech-card"<?= reveal($editMode, ($i % 2) * 100) ?>>
        <div class="tech-head">
          <div class="tech-icon" aria-hidden="true">
            <?= svg_icon($techIcons[$i % count($techIcons)]) ?>
          </div>
          <?= ed("tech.items.$i.n", $item['n'], 'span', 'tech-index', $editMode) ?>
          <?= ed("tech.items.$i.title", $item['title'], 'h3', 'tech-title', $editMode, true) ?>
        </div>
        <div class="tech-tags">
          <?php foreach ($item['tags'] as $j => $tag): ?>
          <?= ed("tech.items.$i.tags.$j", $tag, 'span', 'tech-tag', $editMode) ?>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php
}
