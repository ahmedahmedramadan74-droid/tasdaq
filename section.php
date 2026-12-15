<?php
/**
 * Section page: every visible article in one section, newest first.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$slug    = trim((string) ($_GET['slug'] ?? ''));
$page    = max(1, (int) ($_GET['page'] ?? 1));
$per_page = 10;
$section = null;
$articles = [];
$total = 0;

if ($slug !== '') {
    try {
        $stmt = db()->prepare('SELECT id, name, slug FROM sections WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        $section = $stmt->fetch() ?: null;
    } catch (Throwable $e) {
        $section = null;
    }
}

/* An address that was this section's link before it changed: follow it to the
   current word instead of showing "not found". */
if ($section === null && $slug !== '') {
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

if ($section === null) {
    http_response_code(404);
    header('Cache-Control: no-store');
    $page_title = 'القسم غير موجود - Tasadaq Wansor';
    require __DIR__ . '/templates/header.php';
    ?>
    <main class="view">
      <a class="back" href="index.php">→ رجوع</a>
      <h2 class="g-title">هذا القسم غير موجود.</h2>
      <p class="more-link"><a href="index.php">العودة إلى الصفحة الرئيسية &larr;</a></p>
    </main>
    <?php
    $site_content = ['frames' => [], 'home' => null, 'telegram_url' => setting('telegram_url', '')];
$light_scripts = true;
    require __DIR__ . '/templates/footer.php';
    exit;
}

try {
    $count = db()->prepare('SELECT COUNT(*) FROM articles WHERE section_id = ? AND ' . visible_sql());
    $count->execute([(int) $section['id']]);
    $total = (int) $count->fetchColumn();

    $pages = max(1, (int) ceil($total / $per_page));
    if ($page > $pages) {
        $page = $pages;
    }
    $offset = ($page - 1) * $per_page;

    $stmt = db()->prepare(
        'SELECT a.*, s.name AS section_name, s.slug AS section_slug
           FROM articles a
           LEFT JOIN sections s ON s.id = a.section_id
          WHERE a.section_id = ? AND ' . visible_sql('a') . '
          ORDER BY a.publish_at DESC, a.id DESC
          LIMIT ' . $per_page . ' OFFSET ' . $offset
    );
    $stmt->execute([(int) $section['id']]);
    $articles = $stmt->fetchAll();
} catch (Throwable $e) {
    $articles = [];
    $total = 0;
}

$pages = max(1, (int) ceil($total / $per_page));
$page_title = $section['name'] . ' - Tasadaq Wansor';
$page_description = 'كل مقالات قسم ' . $section['name'] . ' على موقع تصدّق وانصر.';
$active_section = (string) $section['slug'];
/* The address to share: the section's own word when it has one. */
$page_canonical = page_link_url('section', (int) $section['id'], base_url('section.php?slug=' . rawurlencode((string) $section['slug'])));
require __DIR__ . '/templates/header.php';
?>
  <main class="view">
    <a class="back" href="index.php">→ رجوع</a>
    <h2 class="g-title"><?= e($section['name']) ?></h2>
    <p class="lead"><?= (int) $total ?> مقال في هذا القسم</p>

    <?php if (!$articles): ?>
      <p class="lead">لا توجد مقالات منشورة في هذا القسم بعد.</p>
    <?php else: ?>
      <div class="art-list">
        <?php foreach ($articles as $a): ?>
          <?php require __DIR__ . '/templates/article-card.php'; ?>
        <?php endforeach; ?>
      </div>
      <?php
      $pager_base = 'section.php?slug=' . rawurlencode((string) $section['slug']) . '&page=';
      require __DIR__ . '/templates/pager.php';
      ?>
    <?php endif; ?>
  </main>
<?php
$site_content = ['frames' => [], 'home' => null, 'telegram_url' => setting('telegram_url', '')];
$light_scripts = true;
require __DIR__ . '/templates/footer.php';
