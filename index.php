<?php
/**
 * Front page.
 *
 * The blocks (hero, frames, latest articles, sections) are printed in the
 * order the admin chose in the control panel. Every article comes from MySQL
 * and only appears when its status and publish time allow it.
 */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$blocks   = block_order();
$frames   = [];
$frame_items = [];
$latest   = [];
$top_sections = [];
$db_error = false;

try {
    $frames = db()->query(
        'SELECT id, title, description, image FROM frames
          WHERE published = 1
          ORDER BY sort_order ASC, id ASC'
    )->fetchAll();

    $frame_items = frame_items_by_frame();

    $latest_n = block_limit('latest_count', 5);
    $latest = db()->query(
        'SELECT a.*, s.name AS section_name, s.slug AS section_slug
           FROM articles a
           LEFT JOIN sections s ON s.id = a.section_id
          WHERE ' . visible_sql('a') . '
          ORDER BY a.publish_at DESC, a.id DESC
          LIMIT ' . $latest_n
    )->fetchAll();

    if (in_array('sections', $blocks, true)) {
        $per_section = block_limit('sections_count', 3);
        $section_n   = block_limit('sections_limit', 4, 10);
        $top_sections = db()->query(
            'SELECT s.id, s.name, s.slug, COUNT(a.id) AS total
               FROM sections s
               JOIN articles a ON a.section_id = s.id
              WHERE ' . visible_sql('a') . '
              GROUP BY s.id, s.name, s.slug, s.sort_order
              ORDER BY s.sort_order ASC, s.id ASC
              LIMIT ' . $section_n
        )->fetchAll();
        foreach ($top_sections as $i => $s) {
            $stmt = db()->prepare(
                'SELECT a.*, s.name AS section_name, s.slug AS section_slug
                   FROM articles a
                   LEFT JOIN sections s ON s.id = a.section_id
                  WHERE a.section_id = ? AND ' . visible_sql('a') . '
                  ORDER BY a.publish_at DESC, a.id DESC
                  LIMIT ' . $per_section
            );
            $stmt->execute([(int) $s['id']]);
            $top_sections[$i]['articles'] = $stmt->fetchAll();
        }
    }
} catch (Throwable $e) {
    $db_error = true;
}

$settings = settings();
$articles_heading = setting('articles_heading', 'المقالات');

/* ---- Clean links for the pages that live inside this file -----------------
   /accounts            the built-in "للتبرع وعرض الحسابات" page
   /boycott             the built-in boycott products guide
   /boycott/<product>   one product page
   The two words are set in the admin (settings.php) and stored in `settings`.
   Earlier words are kept as aliases, so a link that was already sent still
   opens the page after the word is changed.                                  */
$link_accounts  = page_slug(setting('link_accounts', 'accounts'), 'accounts');
$link_boycott   = page_slug(setting('link_boycott', 'boycott'), 'boycott');
// The current word opens the page, and so does every old word the admin has
// left switched on. An old word he switched off opens nothing (404 below).
$word_accounts  = builtin_link_words('link_accounts', 'accounts');
$word_boycott   = builtin_link_words('link_boycott', 'boycott');

$request_path = trim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/');
$base_path    = trim((string) parse_url(base_url('/'), PHP_URL_PATH), '/');
if ($base_path !== '' && strpos($request_path, $base_path) === 0) {
    $request_path = trim(substr($request_path, strlen($base_path)), '/');
}
if ($request_path === 'index.php') {
    $request_path = '';
}

$initial   = null;
$not_found = false;
$page_hit  = null;
if ($request_path !== '') {
    $parts = array_values(array_filter(explode('/', $request_path), static fn ($p) => $p !== ''));
    if (count($parts) === 1 && in_array($parts[0], $word_accounts, true)) {
        $initial = ['view' => 'accounts'];
    } elseif (count($parts) === 1 && in_array($parts[0], $word_boycott, true)) {
        $initial = ['view' => 'boycott'];
    } elseif (count($parts) === 2 && in_array($parts[0], $word_boycott, true) && $parts[1] !== '') {
        $initial = ['view' => 'product', 'id' => rawurldecode((string) $parts[1])];
    } elseif (count($parts) === 1) {
        // Every other page of the site (frame, card, section, article) answers
        // to the word the admin gave it in the control panel.
        $page_hit = page_link_find($parts[0]);
        if ($page_hit === null) {
            $not_found = true;
        }
    } else {
        $not_found = true;
    }
}

/* The word was the page's older one: send the visitor on to the new address,
   so a link that was already shared still opens the page. */
if ($page_hit !== null && (int) $page_hit['is_current'] !== 1) {
    $moved = page_link_current((string) $page_hit['target_type'], (int) $page_hit['target_id']);
    if ($moved !== '') {
        // Temporary and never stored: a cached 301 would keep sending a
        // returning visitor on to the page after the old link was switched off.
        header('Cache-Control: no-store');
        header('Location: ' . base_url($moved), true, 302);
        exit;
    }
    $page_hit  = null;
    $not_found = true;
}

/* The word is the current one: print that page here, so the address stays short
   and a shared link shows the page's own title. */
if ($page_hit !== null) {
    $target = page_link_target((string) $page_hit['word']);
    if ($target === null) {
        $not_found = true;
    } elseif ($target['type'] === 'frame') {
        $_GET['id'] = $target['id'];
        require __DIR__ . '/frame.php';
        exit;
    } elseif ($target['type'] === 'item') {
        $_GET['id'] = $target['id'];
        require __DIR__ . '/item.php';
        exit;
    } elseif ($target['slug'] !== '') {
        $_GET['slug'] = $target['slug'];
        require __DIR__ . ($target['type'] === 'article' ? '/article.php' : '/section.php');
        exit;
    } else {
        $not_found = true;
    }
}
$first_article = $latest[0] ?? null;

// Values the JavaScript may override on top of its built-in texts.
$home = [
    'heroTitle'    => $settings['hero_title'] ?? '',
    'heroSub'      => $settings['hero_sub'] ?? '',
    'lead'         => $settings['lead'] ?? '',
    'sectionTitle' => $settings['section_title'] ?? '',
    'circleImage'  => public_image_url(setting('hero_circle', 'images/home-circle.svg')),
];
// Cards of the built-in collections open their own page. Their rows live in the
// admin (inside a frame that is not shown on the front page), so their text can
// be edited there and item.php prints it.
$collection_items = ['1' => []];
$builtin_frame = (int) setting('collection1_frame', '0');
if ($builtin_frame > 0) {
    foreach (frame_items($builtin_frame) as $row) {
        $collection_items['1'][] = (int) $row['id'];
    }
}

$site_content = [
    'frames' => array_map(static fn (array $f): array => [
        'id'    => (int) $f['id'],
        'title' => (string) $f['title'],
        'desc'  => (string) $f['description'],
        'image' => (string) ($f['image'] ?? ''),
    ], $frames),
    'home'         => $home,
    'telegram_url' => $settings['telegram_url'] ?? '',
    'collectionItems' => $collection_items,
    'links'   => ['accounts' => $link_accounts, 'boycott' => $link_boycott],
    /* عدد الزيارات لكل بطاقة: id => عدد الناس الذين فتحوها أو نسخوا منها */
    'views'   => item_views_all(),
    /* الإطار الثالث: «بلّغ عن حالة محتاجة» يفتح صفحة الفورم */
    'report'  => [
        'title' => 'بلغ عن حالة محتاجة',
        'desc'  => 'لو تعرف حد محتاج تبرع، ابعت بياناته لفريق الموقع. البيانات مش بتظهر على الموقع.',
        'image' => 'images/gaza.jpg',
        'url'   => 'report-case',
    ],
    'initial' => $initial,
];

$page_title = 'Tasadaq Wansor';
$page_description = setting('site_description', 'تصدّق وانصر - للتبرع وعرض الحسابات الموثوقة ودليل منتجات المقاطعة.');
$page_image = $first_article && !empty($first_article['image']) ? $first_article['image'] : '';

/* A shared link shows the right name and description in Telegram and search. */
if ($initial !== null && $initial['view'] === 'accounts') {
    $page_title = 'للتبرع وعرض الحسابات - تصدق وانصر';
    $page_description = 'حسابات وأرقام موثوقة للتبرع داخل قطاع غزة، يجمعها فريق تصدق وانصر.';
} elseif ($initial !== null && $initial['view'] === 'boycott') {
    $page_title = 'دليل منتجات المقاطعة - تصدق وانصر';
    $page_description = 'منتجات وشركات مستهدفة بحملات المقاطعة، مع سبب المقاطعة ورابط المصدر.';
} elseif ($initial !== null && $initial['view'] === 'product') {
    $page_title = 'منتج في دليل المقاطعة - تصدق وانصر';
    $page_description = 'سبب المقاطعة ومصدره لهذا المنتج.';
}

/* An address that matches no page gets a real 404 instead of a wrong page. */
if ($not_found) {
    http_response_code(404);
    // Not stored either: a cached 404 would hide the page after the old link
    // was switched back on.
    header('Cache-Control: no-store');
    $page_title = 'الصفحة غير موجودة - تصدق وانصر';
    $page_description = '';
    $page_canonical = base_url('');
    require __DIR__ . '/templates/header.php';
    ?>
    <main class="view">
      <a class="back" href="index.php" data-i18n="back"></a>
      <h2 class="g-title">هذه الصفحة غير موجودة.</h2>
      <p class="lead"><a href="index.php">الرجوع إلى الصفحة الرئيسية</a></p>
    </main>
    <?php
    $site_content = ['frames' => [], 'home' => null, 'telegram_url' => ''];
    $light_scripts = true;
    require __DIR__ . '/templates/footer.php';
    exit;
}

$frame_overlay = $frames !== [];
// Keep section navigation; only the global search form is omitted on the homepage.
$hide_search = true;
require __DIR__ . '/templates/header.php';

$show = static fn (string $key): bool => in_array($key, $blocks, true);
?>

  <!-- الصفحة الرئيسية -->
  <main id="home" class="view">
    <div<?= $show('hero') ? '' : ' hidden' ?>>
      <img id="homeCircle" class="hero-circle" src="<?= e($home['circleImage']) ?>" alt="">
      <div class="hero-text">
        <h2 data-i18n="heroTitle"></h2>
        <p data-i18n="heroSub"></p>
      </div>
      <p class="lead" data-i18n="lead"></p>
      <?php if ($db_error): ?>
        <p class="lead" style="color:#f88">قاعدة البيانات غير مهيّأة بعد. افتح install.php لإعداد الجداول، ثم احذف الملف.</p>
      <?php endif; ?>
    </div>

    <div<?= $show('frames') ? '' : ' hidden' ?>>
      <hr>
      <h3 class="section-title" data-i18n="sectionTitle"></h3>
      <div class="frames" id="frames"><?php
        // Extra frames from the admin. JavaScript redraws them (and adds the two
        // original frames) as soon as it loads, so the order stays as before.
        // Tapping one opens its panel in place; frame.php is the no-JS fallback.
        foreach ($frames as $f):
          $href  = 'frame.php?id=' . (int) $f['id'];
          $image = (string) ($f['image'] ?? '');
      ?><a class="frame dyn-frame" href="<?= e($href) ?>" data-dyn="<?= (int) $f['id'] ?>" data-frame="<?= (int) $f['id'] ?>"><div><h4><?= e($f['title']) ?></h4><p><?= e($f['description']) ?></p></div><?php if ($image !== ''): ?><img class="thumb" src="<?= e(public_image_url($image)) ?>" alt="<?= e($f['title']) ?>" loading="lazy"><?php endif; ?></a><?php endforeach; ?></div>
      <?php // The panel each frame opens. Kept in <template> so the JavaScript
            // that redraws #frames cannot touch it. ?>
      <?php foreach ($frames as $f): $items = $frame_items[(int) $f['id']] ?? []; ?>
        <template id="fp-<?= (int) $f['id'] ?>">
          <?php if ($items): ?>
            <?php require __DIR__ . '/templates/frame-items.php'; ?>
          <?php else: ?>
            <?php // A frame from an older version: its text still shows as before. ?>
            <article class="fo-item">
              <?php if (!empty($f['image'])): ?>
                <img class="fo-img" src="<?= e(public_image_url((string) $f['image'])) ?>" alt="<?= e($f['title']) ?>">
              <?php endif; ?>
              <h3 class="fo-h"><?= e($f['title']) ?></h3>
              <?php if (trim((string) $f['description']) !== ''): ?>
                <div class="fo-text"><?= paragraphs((string) $f['description']) ?></div>
              <?php endif; ?>
              <?php if (trim((string) ($f['body'] ?? '')) !== ''): ?>
                <div class="fo-text"><?= paragraphs((string) $f['body']) ?></div>
              <?php endif; ?>
            </article>
          <?php endif; ?>
        </template>
      <?php endforeach; ?>
    </div>

    <?php foreach ($blocks as $block): ?>
      <?php if ($block === 'latest' && $latest): ?>
      <section class="block">
        <hr>
        <h3 class="section-title"><?= e($articles_heading) ?></h3>
        <div class="art-list">
          <?php foreach ($latest as $a): ?>
            <?php require __DIR__ . '/templates/article-card.php'; ?>
          <?php endforeach; ?>
        </div>
      </section>
      <?php elseif ($block === 'sections' && $top_sections): ?>
        <?php foreach ($top_sections as $s): ?>
          <?php if (empty($s['articles'])) { continue; } ?>
          <section class="block">
            <hr>
            <h3 class="section-title"><a href="section.php?slug=<?= e(rawurlencode((string) $s['slug'])) ?>"><?= e($s['name']) ?></a></h3>
            <div class="art-list">
              <?php foreach ($s['articles'] as $a): ?>
                <?php require __DIR__ . '/templates/article-card.php'; ?>
              <?php endforeach; ?>
            </div>
            <p class="more-link"><a href="section.php?slug=<?= e(rawurlencode((string) $s['slug'])) ?>">المزيد من <?= e($s['name']) ?> &larr;</a></p>
          </section>
        <?php endforeach; ?>
      <?php endif; ?>
    <?php endforeach; ?>
  </main>

  <!-- الصفحة الثانية (قالب واحد يُعاد استخدامه) -->
  <main id="gallery" class="view" hidden>
    <button id="backBtn" class="back" data-i18n="back"></button>
    <img id="galleryHero" class="gallery-hero" src="" alt="">
    <h2 id="gTitle" class="g-title"></h2>
    <p id="gText" class="lead"></p>
    <div id="grid" class="grid"></div>
  </main>

  <!-- الصفحة الثالثة (نفس الصفحة الموجودة، يفتحها الإطار الثاني) - دليل منتجات المقاطعة -->
  <main id="page3" class="view" hidden>
    <button id="p3Back" class="back" data-i18n="back"></button>
    <img id="p3Hero" class="p3-hero" src="" alt="">
    <h2 id="p3Title" class="p3-title"></h2>
    <p id="p3Text" class="p3-text"></p>
    <div class="p3-tools" role="search">
      <label for="p3Search" class="sr-only" data-i18n="p3SearchLabel"></label>
      <input id="p3Search" class="p3-search" type="search" dir="auto" autocomplete="off">
      <div id="p3Filters" class="p3-filters" role="group" aria-label="Filter"></div>
    </div>
    <p id="p3Count" class="p3-count" aria-live="polite"></p>
    <div id="p3Frames"></div>
    <p id="p3Empty" class="p3-empty" data-i18n="p3Empty" hidden></p>
    <p id="p3Note" class="p3-note" data-i18n="p3Note"></p>
  </main>

  <!-- صفحة تفاصيل المنتج (تُفتح بالضغط على بطاقة المنتج) -->
  <main id="page4" class="view" hidden>
    <button id="p4Back" class="back" data-i18n="back"></button>
    <article class="pd">
      <img id="p4Img" class="pd-img" src="" alt="" referrerpolicy="no-referrer">
      <div class="pd-info">
        <h2 id="p4Title" class="pd-title"></h2>
        <div class="ppub pd-pub">
          <img id="p4Avatar" class="avatar avatar-lg" src="images/avatars/default.svg" alt="">
          <div class="pd-pubtext"><small id="p4PubLabel"></small><strong id="p4Co"></strong></div>
        </div>
        <div class="pd-meta"><span id="p4Badge" class="pbadge"></span><span id="p4Cat" class="pbadge"></span></div>
        <h3 id="p4DescLabel" class="pd-h"></h3>
        <p id="p4Desc" class="pd-desc"></p>
        <p id="p4Rev" class="prev"></p>
        <p id="p4Credit" class="pd-credit" hidden></p>
        <a id="p4Src" class="psrc" href="#" target="_blank" rel="noopener noreferrer"></a>
      </div>
    </article>
    <p class="p3-note" data-i18n="p3Note"></p>
  </main>
<?php require __DIR__ . '/templates/footer.php'; ?>
