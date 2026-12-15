<?php
/**
 * One frame page, opened by a frame that was added from the admin.
 * Same look as the collection page: back button, big image, title, text.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$frame = null;

if ($id > 0) {
    try {
        $stmt = db()->prepare('SELECT id, title, description, body, image FROM frames WHERE id = ? AND published = 1 LIMIT 1');
        $stmt->execute([$id]);
        $frame = $stmt->fetch() ?: null;
    } catch (Throwable $e) {
        $frame = null;
    }
}

if ($frame === null) {
    http_response_code(404);
    $page_title = 'Tasadaq Wansor';
    require __DIR__ . '/templates/header.php';
    ?>
    <main class="view">
      <a class="back" href="index.php" data-i18n="back"></a>
      <h2 class="g-title">هذا الإطار غير موجود أو غير منشور.</h2>
    </main>
    <?php
    $site_content = ['frames' => [], 'home' => null, 'telegram_url' => ''];
$light_scripts = true;
    require __DIR__ . '/templates/footer.php';
    exit;
}

$page_title = (string) $frame['title'];
/* The address to share: the page's own word when it has one. */
$page_canonical = page_link_url('frame', (int) $frame['id'], base_url('frame.php?id=' . (int) $frame['id']));
require __DIR__ . '/templates/header.php';
?>
  <main class="view frame-page">
    <a class="back" href="index.php" data-i18n="back"></a>
    <?php if (!empty($frame['image'])): ?>
    <img class="gallery-hero" src="<?= e(public_image_url((string) $frame['image'])) ?>" alt="<?= e($frame['title']) ?>">
    <?php endif; ?>
    <h2 class="g-title"><?= e($frame['title']) ?></h2>
    <?php if (trim((string) $frame['description']) !== ''): ?>
    <p class="lead"><?= e($frame['description']) ?></p>
    <?php endif; ?>
    <?php
    $items = frame_items((int) $frame['id']);
    if ($items):
    ?>
    <div class="fo-list fo-list-static">
      <?php require __DIR__ . '/templates/frame-items.php'; ?>
    </div>
    <?php elseif (trim((string) $frame['body']) !== ''): ?>
    <div class="dyn-body">
      <?= paragraphs((string) $frame['body']) ?>
    </div>
    <?php endif; ?>
  </main>
<?php
$site_content = ['frames' => [], 'home' => null, 'telegram_url' => ''];
$light_scripts = true;
require __DIR__ . '/templates/footer.php';
