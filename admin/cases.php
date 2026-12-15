<?php
/**
 * الحالات — the cases visitors send from the «بلّغ عن حالة محتاجة» form.
 *
 * Only this page reads them: it sits behind the admin login like every other
 * tab, and nothing of a case is printed anywhere on the public site.
 */
declare(strict_types=1);

require __DIR__ . '/inc.php';
require_once dirname(__DIR__) . '/includes/cases.php';

$action = (string) ($_POST['action'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'done' && case_report_set_status($id, 'done')) {
        flash('ok', 'تم تعليم الحالة كمُراجَعة.');
    } elseif ($action === 'reopen' && case_report_set_status($id, 'new')) {
        flash('ok', 'رجعت الحالة إلى الجديدة.');
    } elseif ($action === 'delete' && case_report_delete($id)) {
        flash('ok', 'تم حذف الحالة نهائيًا.');
    } else {
        flash('bad', 'تعذّر تنفيذ الطلب. حدّث الصفحة وحاول مرة أخرى.');
    }
    $back = (string) ($_POST['back'] ?? '');
    redirect('admin/cases.php' . ($back === 'new' || $back === 'done' ? '?show=' . $back : ''));
}

$show = (string) ($_GET['show'] ?? 'all');
if (!in_array($show, ['all', 'new', 'done'], true)) {
    $show = 'all';
}

$counts = case_reports_counts();
$cases  = case_reports_list($show);
$types  = case_help_types();

/** A contact that looks like a phone number opens in the dialer. */
$is_phone = static function (string $value): bool {
    return preg_match('/^[+\d][\d\s\-()]{5,}$/', trim($value)) === 1;
};

admin_header('الحالات', 'cases.php');
?>

<h2>الحالات الواردة (<?= (int) $counts['total'] ?>)</h2>
<p class="hint">
  كل حالة تصل من صفحة «بلّغ عن حالة محتاجة» على الموقع تظهر هنا فقط. لا يراها أي زائر، ولا تظهر على الموقع نفسه.
  راجع الحالة، اتأكد من صاحبها، وبعدها علّمها كمُراجَعة أو احذفها.
</p>

<div class="card">
  <strong>الجديدة: <?= (int) $counts['new'] ?></strong>
  <span class="badge">تمّت مراجعتها: <?= (int) $counts['done'] ?></span>
  <div class="row">
    <a class="btn<?= $show === 'all' ? '' : ' g' ?> sm" href="cases.php">الكل</a>
    <a class="btn<?= $show === 'new' ? '' : ' g' ?> sm" href="cases.php?show=new">الجديدة</a>
    <a class="btn<?= $show === 'done' ? '' : ' g' ?> sm" href="cases.php?show=done">المُراجَعة</a>
  </div>
</div>

<?php if (!$cases): ?>
  <p class="hint">لا توجد حالات هنا بعد. أول ما حد يبعت حالة من الموقع هتلاقيها في الصفحة دي.</p>
<?php endif; ?>

<?php foreach ($cases as $c): ?>
  <?php
  $is_done = (string) $c['status'] === 'done';
  $type    = case_help_label((string) $c['help_type']);
  $contact = (string) $c['contact'];
  $link    = (string) $c['link'];
  ?>
  <div class="card">
    <div class="row" style="margin:0 0 8px;justify-content:space-between">
      <strong style="font-size:1.05rem"><?= e($c['name']) ?></strong>
      <span class="badge <?= $is_done ? 'live' : 'soon' ?>"><?= $is_done ? 'مُراجَعة' : 'جديدة' ?></span>
    </div>

    <p style="margin:0 0 6px">
      <small class="path" style="display:inline"><?= e(format_dt($c['created_at'])) ?></small>
      <?php if ($type !== ''): ?><span class="badge"><?= e($type) ?></span><?php endif; ?>
      <?php if (trim((string) $c['country']) !== ''): ?><span class="badge"><?= e($c['country']) ?></span><?php endif; ?>
    </p>

    <p style="margin:8px 0">
      <strong>تواصل الشخص:</strong>
      <?php if ($is_phone($contact)): ?>
        <a href="tel:<?= e(preg_replace('/[^\d+]/', '', $contact)) ?>" dir="ltr"><?= e($contact) ?></a>
      <?php else: ?>
        <span dir="auto"><?= e($contact) ?></span>
      <?php endif; ?>
    </p>

    <div style="margin:10px 0;border-inline-start:3px solid #c00;padding-inline-start:12px">
      <?= paragraphs((string) $c['details']) ?>
    </div>

    <?php if ($link !== ''): ?>
      <p style="margin:8px 0;word-break:break-all">
        <strong>رابط يوضح الحالة:</strong>
        <?php if (preg_match('#^https?://#i', $link) === 1): ?>
          <a href="<?= e($link) ?>" target="_blank" rel="noopener noreferrer" dir="ltr"><?= e($link) ?></a>
        <?php else: ?>
          <span dir="auto"><?= e($link) ?></span>
        <?php endif; ?>
      </p>
    <?php endif; ?>

    <?php if (trim((string) $c['reporter_name']) !== '' || trim((string) $c['reporter_phone']) !== ''): ?>
      <p style="margin:8px 0">
        <strong>اللي بلّغ:</strong>
        <?= e((string) $c['reporter_name'] !== '' ? $c['reporter_name'] : 'بدون اسم') ?>
        <?php if (trim((string) $c['reporter_phone']) !== ''): ?>
          ·
          <a href="tel:<?= e(preg_replace('/[^\d+]/', '', (string) $c['reporter_phone'])) ?>" dir="ltr"><?= e($c['reporter_phone']) ?></a>
        <?php endif; ?>
      </p>
    <?php endif; ?>

    <div class="row">
      <form method="post" action="cases.php" style="margin:0">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $is_done ? 'reopen' : 'done' ?>">
        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
        <input type="hidden" name="back" value="<?= e($show) ?>">
        <button class="btn sm" type="submit"><?= $is_done ? 'إرجاعها للجديدة' : 'تمّت المراجعة' ?></button>
      </form>
      <form method="post" action="cases.php" style="margin:0" onsubmit="return confirm('حذف هذه الحالة نهائيًا؟')">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
        <input type="hidden" name="back" value="<?= e($show) ?>">
        <button class="btn d sm" type="submit">حذف</button>
      </form>
    </div>
  </div>
<?php endforeach; ?>

<?php admin_footer(); ?>
