<?php
/**
 * One article.
 *
 * The stored body is sanitised again here before printing, so a row saved by an
 * older version cannot inject anything.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$article = null;

if ($slug !== '') {
    try {
        $stmt = db()->prepare(
            'SELECT a.*, s.name AS section_name, s.slug AS section_slug
               FROM articles a
               LEFT JOIN sections s ON s.id = a.section_id
              WHERE a.slug = ? AND ' . visible_sql('a') . '
              LIMIT 1'
        );
        $stmt->execute([$slug]);
        $article = $stmt->fetch() ?: null;
    } catch (Throwable $e) {
        $article = null;
    }
}

/* An address that was this article's link before it changed: follow it to the
   current word instead of showing "not found". */
if ($article === null && $slug !== '') {
    $moved_from = page_link_find($slug);
    if ($moved_from !== null) {
        $moved_to = page_link_current((string) $moved_from['target_type'], (int) $moved_from['target_id']);
        if ($moved_to !== '' && $moved_to !== $slug) {
            // Temporary and never stored: a cached 301 would keep sending a
            // returning visitor on to the page after the old link was switched off.
            header('Cache-Control: no-store');
            header('Location: ' . base_url($moved_to), true, 302);
            exit;
        }
    }
}

if ($article === null) {
    http_response_code(404);
    header('Cache-Control: no-store');
    $page_title = 'المقال غير موجود - Tasadaq Wansor';
    $page_description = '';
    require __DIR__ . '/templates/header.php';
    ?>
    <main class="view">
      <a class="back" href="index.php">→ رجوع</a>
      <h2 class="g-title">هذا المقال غير موجود أو غير منشور.</h2>
      <p class="lead">يمكن أن يكون الرابط قديمًا أو أن المقال أصبح مسودة.</p>
      <p class="more-link"><a href="index.php">العودة إلى الصفحة الرئيسية &larr;</a></p>
    </main>
    <?php
    $site_content = ['frames' => [], 'home' => null, 'telegram_url' => setting('telegram_url', '')];
$light_scripts = true;
    require __DIR__ . '/templates/footer.php';
    exit;
}

$meta_title = trim((string) $article['meta_title']) !== '' ? (string) $article['meta_title'] : (string) $article['title'];
$meta_desc  = trim((string) $article['meta_description']) !== ''
    ? (string) $article['meta_description']
    : meta_from_body((string) $article['body'], 160);

$page_title = $meta_title . ' - Tasadaq Wansor';
$page_description = $meta_desc;
$page_image = (string) ($article['image'] ?? '');
$page_canonical = page_link_url('article', (int) $article['id'], base_url('article.php?slug=' . rawurlencode((string) $article['slug'])));
$active_section = (string) ($article['section_slug'] ?? '');
require __DIR__ . '/templates/header.php';
?>
  <main class="view">
    <a class="back" href="index.php">→ رجوع</a>

    <article class="article-page">
      <?php if (!empty($article['image'])): ?>
      <img class="gallery-hero" src="<?= e(public_image_url((string) $article['image'])) ?>" alt="<?= e($article['title']) ?>">
      <?php endif; ?>

      <h2 class="g-title"><?= e($article['title']) ?></h2>

      <p class="article-meta">
        <span><?= e(format_dt($article['publish_at'] ?? null, 'Y-m-d')) ?></span>
        <?php if (!empty($article['section_name'])): ?>
          <a class="chip" href="section.php?slug=<?= e(rawurlencode((string) $article['section_slug'])) ?>"><?= e($article['section_name']) ?></a>
        <?php endif; ?>
      </p>

      <div class="dyn-body">
        <?= article_body_html($article) ?>
      </div>

      <p class="more-link"><a href="index.php">العودة إلى الصفحة الرئيسية &larr;</a></p>
    </article>
  </main>
<?php
$site_content = ['frames' => [], 'home' => null, 'telegram_url' => setting('telegram_url', '')];
$light_scripts = true;
require __DIR__ . '/templates/footer.php';
