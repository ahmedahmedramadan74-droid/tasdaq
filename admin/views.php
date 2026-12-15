<?php
/**
 * عدّاد الزيارات: عدد الناس الذين فتحوا كل بطاقة أو نسخوا منها.
 *
 * Each card of a frame counts the people who opened it or copied from it, and
 * the site shows that number as «عدد الزيارات». This page lists the numbers and
 * lets the admin set them back to zero: one card at a time, or all at once.
 */
declare(strict_types=1);

require __DIR__ . '/inc.php';

$action = (string) ($_POST['action'] ?? '');

/* ------------------------------------------------------------------ */
/* تصفير بطاقة واحدة                                                  */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'reset') {
    csrf_check();
    $item_id = (int) ($_POST['item_id'] ?? 0);
    if ($item_id < 1) {
        flash('bad', 'طلب غير صالح.');
    } elseif (item_views_reset($item_id)) {
        flash('ok', 'تم تصفير عدّاد هذه البطاقة، ورجع صفرًا على الموقع.');
    } else {
        flash('bad', 'تعذّر تصفير العدّاد. حدّث الصفحة وحاول مرة أخرى.');
    }
    redirect('admin/views.php');
}

/* ------------------------------------------------------------------ */
/* تصفير كل العدّادات                                                 */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'reset_all') {
    csrf_check();
    if (item_views_reset(0)) {
        flash('ok', 'تم تصفير عدّادات كل البطاقات، ورجعت صفرًا على الموقع.');
    } else {
        flash('bad', 'تعذّر تصفير العدّادات. حدّث الصفحة وحاول مرة أخرى.');
    }
    redirect('admin/views.php');
}

/* ------------------------------------------------------------------ */
/* تصفير عدّاد زيارات الموقع                                          */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'reset_site') {
    csrf_check();
    if (site_visits_reset()) {
        flash('ok', 'تم تصفير عدّاد زيارات الموقع، ورجع صفرًا من الآن.');
    } else {
        flash('bad', 'تعذّر تصفير عدّاد الزيارات. حدّث الصفحة وحاول مرة أخرى.');
    }
    redirect('admin/views.php');
}

/* Every card, in the same order the site shows them. */
$cards = [];
try {
    $sql = 'SELECT i.id, i.heading, i.subtitle, f.title AS frame_title
              FROM frame_items i
              JOIN frames f ON f.id = i.frame_id
             ORDER BY f.sort_order ASC, f.id ASC, i.sort_order ASC, i.id ASC';
    foreach (db()->query($sql) as $row) {
        $title = trim((string) $row['heading']);
        if ($title === '') {
            $title = trim((string) $row['subtitle']);
        }
        if ($title === '') {
            $title = 'بطاقة رقم ' . (int) $row['id'];
        }
        $cards[] = [
            'id'    => (int) $row['id'],
            'title' => $title,
            'frame' => (string) $row['frame_title'],
            'url'   => page_link_url('item', (int) $row['id'], base_url('item.php?id=' . (int) $row['id'])),
        ];
    }
} catch (Throwable $e) {
    $cards = [];
}

$detail = item_views_detail();
$grand_people = 0;
foreach ($detail as $row) {
    $grand_people += (int) $row['people'];
}

$site = site_visit_stats();

$weekdays = [
    'Sat' => 'السبت', 'Sun' => 'الأحد', 'Mon' => 'الاثنين', 'Tue' => 'الثلاثاء',
    'Wed' => 'الأربعاء', 'Thu' => 'الخميس', 'Fri' => 'الجمعة',
];

admin_header('الزيارات', 'views.php');
?>

<h2>زيارات الموقع</h2>
<p class="hint">
  كل صفحة يفتحها الزائر تُحسب <strong>زيارة واحدة</strong>: الرئيسية، صفحة الحسابات، صفحة أي بطاقة، المقالات، البحث.
  «الزوار المختلفون» هم الأشخاص: الزائر الواحد يُحسب مرة واحدة في اليوم مهما فتح من صفحات، ومهما حدّث الصفحة.
  الزيارات الآلية (محركات البحث، معاينات الروابط في تليجرام وواتساب، برامج المراقبة) لا تُحسب.
  ولوحة التحكم نفسها لا تُحسب.
</p>

<div class="card">
  <strong style="font-size:1.5rem">إجمالي الزيارات: <?= (int) $site['total'] ?></strong>
  <small class="path" style="margin-top:4px">من أول تشغيل العدّاد حتى الآن</small>
  <p style="margin:12px 0 0;display:flex;flex-wrap:wrap;gap:8px">
    <span class="badge live">زيارات اليوم: <?= (int) $site['today'] ?></span>
    <span class="badge">زوار اليوم: <?= (int) $site['today_people'] ?></span>
    <span class="badge">زوار مختلفون: <?= (int) $site['visitors'] ?></span>
  </p>
  <form method="post" action="views.php" class="row" style="margin-top:14px"
        onsubmit="return confirm('تصفير عدّاد زيارات الموقع؟ سيبدأ العدّ من صفر، ولا يمكن الرجوع.');">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="reset_site">
    <button class="btn d" type="submit">تصفير عدّاد الزيارات</button>
  </form>
</div>

<h2>آخر 7 أيام</h2>
<div class="card">
  <?php $first_day = $site['days'][0]['day'] ?? ''; ?>
  <?php foreach ($site['days'] as $day): ?>
    <?php
    $is_today = $day['day'] === date('Y-m-d');
    $label = $is_today ? 'اليوم' : ($weekdays[date('D', strtotime($day['day']))] ?? '');
    $date  = date('d/m', strtotime($day['day']));
    ?>
    <div style="display:flex;justify-content:space-between;gap:10px;border-top:1px solid #2a2a2a;padding:8px 0<?= $day['day'] === $first_day ? ';border-top:0' : '' ?>">
      <span><?= e($label) ?> <small class="path" style="display:inline"><?= e($date) ?></small></span>
      <span><strong><?= (int) $day['hits'] ?></strong> زيارة · <strong><?= (int) $day['people'] ?></strong> زائر</span>
    </div>
  <?php endforeach; ?>
</div>

<h2 style="margin-top:34px">زيارات البطاقات (صور الأفاتار)</h2>
<p class="hint">
  عدّاد منفصل لكل بطاقة: يزيد عندما يفتح أحد البطاقة أو يضغط زر النسخ فيها، ويظهر للزائر على الموقع باسم «عدد الزيارات».
  الرقم يحسب <strong>الأشخاص</strong>: الشخص الواحد يُحسب مرة واحدة في البطاقة نفسها مهما فتحها أو نسخ منها، فالتحديث المتكرر لا يرفع الرقم.
  يمكنك تصفير عدّاد بطاقة واحدة، أو تصفير كل العدّادات، وسيرجع الرقم على الموقع إلى صفر فورًا.
</p>

<div class="card">
  <strong>الإجمالي: <?= (int) $grand_people ?> شخص</strong>
  <small class="path" style="margin-top:4px">مجموع البطاقات كلها</small>
  <form method="post" action="views.php" class="row" style="margin-top:14px"
        onsubmit="return confirm('تصفير عدّادات كل البطاقات؟ سيبدأ العدّ من صفر لكل البطاقات، ولا يمكن الرجوع.');">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="reset_all">
    <button class="btn d" type="submit">تصفير كل العدّادات</button>
  </form>
</div>

<?php if (!$cards): ?>
  <p class="hint">لا توجد بطاقات بعد. أضف بطاقات من صفحة «الإطارات» ليظهر لها عدّاد.</p>
<?php else: ?>
  <h2 style="margin-top:30px">البطاقات (<?= count($cards) ?>)</h2>
  <?php foreach ($cards as $card): ?>
    <?php $row = $detail[$card['id']] ?? ['people' => 0, 'opens' => 0, 'copies' => 0]; ?>
    <div class="item" style="align-items:flex-start;display:block">
      <strong><?= e($card['title']) ?></strong>
      <small class="path" style="margin-top:2px">داخل إطار «<?= e($card['frame']) ?>»</small>
      <p style="margin:8px 0 0">
        <span class="badge live">عدد الزيارات: <?= (int) $row['people'] ?></span>
        <span class="badge">فتح البطاقة: <?= (int) $row['opens'] ?></span>
        <span class="badge">نسخ: <?= (int) $row['copies'] ?></span>
      </p>
      <small class="path" style="margin-top:6px;word-break:break-all"><?= e($card['url']) ?></small>
      <div class="row" style="margin-top:8px">
        <a class="btn g sm" href="<?= e($card['url']) ?>" target="_blank" rel="noopener">فتح</a>
        <form method="post" action="views.php" style="margin:0"
              onsubmit="return confirm('تصفير عدّاد «<?= e($card['title']) ?>»؟ سيبدأ من صفر، ولا يمكن الرجوع.');">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="reset">
          <input type="hidden" name="item_id" value="<?= (int) $card['id'] ?>">
          <button class="btn g sm" type="submit">تصفير</button>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php admin_footer(); ?>
