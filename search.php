<?php
/**
 * Search: title, body, excerpt and meta description of visible articles.
 */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$q       = trim((string) ($_GET['q'] ?? ''));
$page    = max(1, (int) ($_GET['page'] ?? 1));
$per_page = 10;
$articles = [];
$total = 0;
$too_short = false;

if ($q !== '') {
    if (mb_strlen($q) < 2) {
        $too_short = true;
    } else {
        // % and _ are wildcards in LIKE, they must not come from the visitor.
        $term = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        try {
            $count = db()->prepare(
                'SELECT COUNT(*) FROM articles
                  WHERE ' . visible_sql() . '
                    AND (title LIKE ? OR body LIKE ? OR excerpt LIKE ? OR meta_description LIKE ?)'
            );
            $count->execute([$term, $term, $term, $term]);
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
                  WHERE ' . visible_sql('a') . '
                    AND (a.title LIKE ? OR a.body LIKE ? OR a.excerpt LIKE ? OR a.meta_description LIKE ?)
                  ORDER BY a.publish_at DESC, a.id DESC
                  LIMIT ' . $per_page . ' OFFSET ' . $offset
            );
            $stmt->execute([$term, $term, $term, $term]);
            $articles = $stmt->fetchAll();
        } catch (Throwable $e) {
            $articles = [];
            $total = 0;
        }
    }
}

$pages = max(1, (int) ceil($total / $per_page));
$page_title = ($q !== '' ? 'بحث: ' . $q : 'البحث') . ' - Tasadaq Wansor';
$page_description = 'ابحث في مقالات موقع تصدّق وانصر.';
// One search box only: this page has its own big form, so the header one is hidden.
$hide_search = true;
require __DIR__ . '/templates/header.php';
?>
  <main class="view">
    <p class="back-row"><a class="back" href="index.php">→ رجوع</a></p>
    <h2 class="g-title">البحث</h2>

    <form class="searchbar big" method="get" action="search.php" role="search">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="ابحث في الموقع" aria-label="ابحث في الموقع" autocomplete="off">
      <button type="submit">بحث</button>
    </form>

    <?php if ($too_short): ?>
      <p class="lead">اكتب حرفين على الأقل للبحث.</p>
    <?php elseif ($q === ''): ?>
      <p class="lead">اكتب كلمة أو أكثر للبحث في كل المقالات المنشورة.</p>
    <?php elseif (!$articles): ?>
      <p class="lead">لا توجد نتائج لـ «<?= e($q) ?>».</p>
    <?php else: ?>
      <p class="lead"><?= (int) $total ?> نتيجة لـ «<?= e($q) ?>»</p>
      <div class="art-list">
        <?php foreach ($articles as $a): ?>
          <?php require __DIR__ . '/templates/article-card.php'; ?>
        <?php endforeach; ?>
      </div>
      <?php
      $pager_base = 'search.php?q=' . rawurlencode($q) . '&page=';
      require __DIR__ . '/templates/pager.php';
      ?>
    <?php endif; ?>
  </main>
<?php
$site_content = ['frames' => [], 'home' => null, 'telegram_url' => setting('telegram_url', '')];
$light_scripts = true;
require __DIR__ . '/templates/footer.php';
