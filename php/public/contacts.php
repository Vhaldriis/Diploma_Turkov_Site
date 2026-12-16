<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/render.php';

$content = get_content();
$editMode = is_edit_mode();
$c = $content['contacts'];

render_head('Контакты — IT-инфраструктура и автоматизация бизнеса');
render_header($content, 'contacts', $editMode);
?>
<main>
<section class="section contacts-page">
  <div class="container">
    <div class="eyebrow section-eyebrow">Контакты</div>
    <h1 class="section-title contacts-title"<?= reveal($editMode) ?>><?= ed('contacts.title', $c['title'], 'span', '', $editMode) ?></h1>
    <?= ed('contacts.subtitle', $c['subtitle'], 'p', 'contacts-subtitle', $editMode, true) ?>

    <div class="contacts-grid"<?= reveal($editMode, 120) ?>>
      <article class="contact-card">
        <span class="contact-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
        </span>
        <span class="contact-label">Телефон</span>
        <?= ed('contacts.phone', $c['phone'], 'span', 'contact-value', $editMode) ?>
      </article>

      <article class="contact-card">
        <span class="contact-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
        </span>
        <span class="contact-label">Email</span>
        <?= ed('contacts.email', $c['email'], 'span', 'contact-value', $editMode) ?>
      </article>

      <article class="contact-card">
        <span class="contact-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
        </span>
        <span class="contact-label">Адрес</span>
        <?= ed('contacts.address', $c['address'], 'span', 'contact-value', $editMode) ?>
      </article>

      <article class="contact-card">
        <span class="contact-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </span>
        <span class="contact-label">Режим работы</span>
        <?= ed('contacts.hours', $c['hours'], 'span', 'contact-value', $editMode) ?>
      </article>
    </div>
  </div>
</section>
</main>
<?php
render_footer($content, $editMode);