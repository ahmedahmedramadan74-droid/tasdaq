<?php
/**
 * One card of a frame, opened on its own page.
 * The card a visitor taps on the front page leads here, with the full data:
 * image, title, short line, the text, a second image with its caption, and the
 * button the admin added, if any.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

// Same shell as the other inner pages: no search box on this page.
$hide_search = true;

$id   = (int) ($_GET['id'] ?? 0);
$item = null;

if ($id > 0) {
    try {
        $stmt = db()->prepare(
            'SELECT i.*, f.title AS frame_title, f.id AS frame_id
               FROM frame_items i
               JOIN frames f ON f.id = i.frame_id
              WHERE i.id = ?
              LIMIT 1'
        );
        $stmt->execute([$id]);
        $item = $stmt->fetch() ?: null;
    } catch (Throwable $e) {
        $item = null;
    }
}

if ($item === null) {
    http_response_code(404);
    $page_title = 'Tasadaq Wansor';
    require __DIR__ . '/templates/header.php';
    ?>
    <main class="view">
      <a class="back" href="index.php" data-i18n="back"></a>
      <h2 class="g-title">هذه البطاقة غير موجودة.</h2>
    </main>
    <?php
    $site_content = ['frames' => [], 'home' => null, 'telegram_url' => ''];
    $light_scripts = true;
    require __DIR__ . '/templates/footer.php';
    exit;
}

/* The card was opened: count this person and show how many have been here. */
$views = item_visit((int) $item['id'], 'open');

$heading   = trim((string) ($item['heading'] ?? ''));
$subtitle  = trim((string) ($item['subtitle'] ?? ''));
if ($subtitle === '') {
    $subtitle = trim((string) ($item['caption'] ?? ''));
}
$image     = trim((string) ($item['image'] ?? ''));
$image2    = trim((string) ($item['image2'] ?? ''));
$caption   = trim((string) ($item['caption'] ?? ''));
$body_html = item_paragraphs($item['body'] ?? '');
$body2_html = item_paragraphs($item['body2'] ?? '');
$link      = frame_link($item['link_url'] ?? '');
$label     = trim((string) ($item['button_label'] ?? ''));
if ($label === '') {
    $label = 'افتح الرابط';
}

$page_title = ($heading !== '' ? $heading : 'بطاقة') . ' - Tasadaq Wansor';
$page_description = $subtitle !== '' ? $subtitle : mb_substr(trim(strip_tags((string) ($item['body'] ?? ''))), 0, 200);
/* The address to share: the page's own word when it has one. */
$page_canonical = page_link_url('item', (int) $item['id'], base_url('item.php?id=' . (int) $item['id']));
require __DIR__ . '/templates/header.php';
?>
  <main class="view">
    <a class="back" href="index.php" data-i18n="back"></a>
    <?php if ($image !== ''): ?>
    <img class="gallery-hero is-square" src="<?= e(public_image_url($image)) ?>" alt="<?= e($heading !== '' ? $heading : $subtitle) ?>">
    <?php endif; ?>
    <p class="views-line"><?= views_badge((int) $item['id'], $views) ?></p>
    <?php if ($heading !== ''): ?>
    <h2 class="g-title"><?= e($heading) ?></h2>
    <?php endif; ?>
    <?php if ($subtitle !== ''): ?>
    <p class="lead"><?= e($subtitle) ?></p>
    <?php endif; ?>
    <?php if ($body_html !== ''): ?>
    <div class="fo-text item-body"><?= $body_html ?></div>
    <?php endif; ?>
    <?php if ($image2 !== ''): ?>
    <img class="gallery-hero is-square" src="<?= e(public_image_url($image2)) ?>" alt="<?= e($caption) ?>">
    <?php endif; ?>
    <?php if ($caption !== '' && $image2 !== ''): ?>
    <p class="fo-cap"><?= e($caption) ?></p>
    <?php endif; ?>
    <?php if ($body2_html !== ''): ?>
    <div class="fo-text item-body"><?= $body2_html ?></div>
    <?php endif; ?>
    <?php if ($link !== ''): ?>
    <p><a class="fo-btn" href="<?= e($link) ?>" target="_blank" rel="noopener noreferrer"><?= e($label) ?></a></p>
    <?php endif; ?>
    <?php if ($body_html === '' && $body2_html === ''): ?>
    <p class="fo-cap">لا توجد تفاصيل مضافة لهذه البطاقة بعد.</p>
    <?php endif; ?>
  </main>
<?php
$site_content = ['frames' => [], 'home' => null, 'telegram_url' => ''];
$light_scripts = true;
require __DIR__ . '/templates/footer.php';
