<?php
/**
 * Admin home: articles with their status, section and publish time.
 */
declare(strict_types=1);

require __DIR__ . '/inc.php';

$sections = all_sections();
$filter_section = (int) ($_GET['section'] ?? 0);
$filter_status  = (string) ($_GET['status'] ?? '');
$articles = [];

$where = [];
$params = [];
if ($filter_section > 0) {
    $where[] = 'a.section_id = ?';
    $params[] = $filter_section;
}
if (in_array($filter_status, ['draft', 'scheduled', 'published'], true)) {
    $where[] = 'a.status = ?';
    $params[] = $filter_status;
}
$sql_where = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

try {
    $stmt = db()->prepare(
        'SELECT a.id, a.title, a.slug, a.image, a.status, a.publish_at, a.section_id,
                s.name AS section_name
           FROM articles a
           LEFT JOIN sections s ON s.id = a.section_id
           ' . $sql_where . '
          ORDER BY COALESCE(a.publish_at, a.created_at) DESC, a.id DESC
          LIMIT 200'
    );
    $stmt->execute($params);
    $articles = $stmt->fetchAll();
} catch (Throwable $e) {
    flash('bad', 'تعذّر قراءة البيانات. تأكد من تشغيل install.php أو upgrade.php.');
}

$now = time();
$scheduled = array_values(array_filter($articles, static fn (array $a): bool =>
    $a['status'] === 'scheduled' || ($a['status'] === 'published' && $a['publish_at'] && strtotime((string) $a['publish_at']) > $now)));

admin_header('المقالات', 'index.php');
?>

<h2>المقالات (<?= count($articles) ?>)</h2>

<div class="row" style="margin:0 0 12px">
  <a class="btn" href="article.php">+ مقال جديد</a>
</div>

<form class="filters" method="get" action="index.php">
  <select name="section">
    <option value="0">كل الأقسام</option>
    <?php foreach ($sections as $s): ?>
      <option value="<?= (int) $s['id'] ?>"<?= $filter_section === (int) $s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="status">
    <option value="">كل الحالات</option>
    <option value="published"<?= $filter_status === 'published' ? ' selected' : '' ?>>منشور</option>
    <option value="scheduled"<?= $filter_status === 'scheduled' ? ' selected' : '' ?>>مجدول</option>
    <option value="draft"<?= $filter_status === 'draft' ? ' selected' : '' ?>>مسودة</option>
  </select>
  <button class="btn g sm" type="submit">تصفية</button>
  <?php if ($filter_section || $filter_status !== ''): ?>
    <a class="btn g sm" href="index.php">إلغاء التصفية</a>
  <?php endif; ?>
</form>

<?php if ($scheduled): ?>
<div class="notice">
  <strong>مجدول للنشر لاحقًا (<?= count($scheduled) ?>):</strong>
  <ul>
    <?php foreach ($scheduled as $s): ?>
      <li><?= e($s['title']) ?> - <?= e(format_dt($s['publish_at'])) ?></li>
    <?php endforeach; ?>
  </ul>
  <small>يظهر المقال للزوار تلقائيًا في وقته، بدون أي مهمة مجدولة على السيرفر.</small>
</div>
<?php endif; ?>

<?php if (!$articles): ?>
  <p><small>لا توجد مقالات بعد. اضغط «مقال جديد» لإضافة أول مقال.</small></p>
<?php endif; ?>

<?php foreach ($articles as $a): ?>
  <div class="item">
    <?php if (!empty($a['image'])): ?>
      <img class="mini" src="<?= e(admin_img($a['image'])) ?>" alt="">
    <?php endif; ?>
    <div class="grow">
      <strong><?= e($a['title']) ?></strong>
      <small><?= e(format_dt($a['publish_at'])) ?><?= $a['section_name'] ? ' · ' . e($a['section_name']) : ' · بدون قسم' ?></small>
      <?= status_badge($a) ?>
      <small class="path"><?= e(article_url($a)) ?></small>
    </div>
    <div class="acts">
      <a class="btn g sm" href="article.php?id=<?= (int) $a['id'] ?>">تعديل</a>
      <form method="post" action="toggle.php">
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="article">
        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
        <button class="btn g sm" type="submit"><?= $a['status'] === 'published' ? 'إلى المسودات' : 'نشر الآن' ?></button>
      </form>
      <form method="post" action="delete.php" onsubmit="return confirm('حذف هذا المقال نهائيًا؟')">
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="article">
        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
        <button class="btn d sm" type="submit">حذف</button>
      </form>
    </div>
  </div>
<?php endforeach; ?>

<h2>الإطارات على الصفحة الرئيسية</h2>
<?php
$frames = [];
try {
    $frames = db()->query('SELECT id, title, description, image, sort_order, published FROM frames ORDER BY sort_order ASC, id ASC')->fetchAll();
} catch (Throwable $e) {
}
?>
<div class="row" style="margin:0 0 14px">
  <a class="btn" href="frame.php">+ إطار جديد</a>
</div>
<p class="hint">تظهر الإطارات بعد الإطارين الأصليين. اضغط الإطار ليفتح صفحة فيها نصه وصورته.</p>

<?php foreach ($frames as $fr): ?>
  <div class="item">
    <?php if (!empty($fr['image'])): ?>
      <img class="mini" src="<?= e(admin_img($fr['image'])) ?>" alt="">
    <?php endif; ?>
    <div class="grow">
      <strong><?= e($fr['title']) ?></strong>
      <small><?= e($fr['description']) ?></small>
      <span class="badge <?= $fr['published'] ? 'live' : '' ?>"><?= $fr['published'] ? 'منشور' : 'مسودة' ?></span>
      <small class="path">الترتيب: <?= (int) $fr['sort_order'] ?></small>
    </div>
    <div class="acts">
      <a class="btn g sm" href="frame.php?id=<?= (int) $fr['id'] ?>">تعديل</a>
      <form method="post" action="toggle.php">
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="frame">
        <input type="hidden" name="id" value="<?= (int) $fr['id'] ?>">
        <button class="btn g sm" type="submit"><?= $fr['published'] ? 'إخفاء' : 'نشر' ?></button>
      </form>
      <form method="post" action="delete.php" onsubmit="return confirm('حذف هذا الإطار نهائيًا؟')">
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="frame">
        <input type="hidden" name="id" value="<?= (int) $fr['id'] ?>">
        <button class="btn d sm" type="submit">حذف</button>
      </form>
    </div>
  </div>
<?php endforeach; ?>

<?php admin_footer(); ?>
