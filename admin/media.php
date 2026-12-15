<?php
/**
 * Media library: everything in uploads/, with size, date and where it is used.
 * Files can be uploaded here and reused in any article.
 */
declare(strict_types=1);

require __DIR__ . '/inc.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'upload') {
        try {
            $new = handle_image_upload($_FILES['image'] ?? []);
            if ($new === null) {
                $errors[] = 'لم تختر صورة.';
            } else {
                flash('ok', 'تم رفع الصورة: ' . $new);
                redirect('admin/media.php');
            }
        } catch (RuntimeException $ex) {
            $errors[] = upload_error_message($ex->getMessage());
        }
    }

    if ($action === 'delete') {
        $path = (string) ($_POST['path'] ?? '');
        $force = isset($_POST['force']);
        if (!preg_match('#^uploads/[A-Za-z0-9._-]+$#', $path)) {
            $errors[] = 'مسار غير صالح.';
        } else {
            $usage = media_usage($path);
            $used = count($usage['articles']) + count($usage['frames']);
            if ($used > 0 && !$force) {
                $errors[] = 'الصورة مستخدمة في ' . $used . ' عنصر. أزل استخدامها أولًا أو أكّد الحذف.';
            } else {
                delete_image_file($path);
                flash('ok', 'تم حذف الصورة: ' . $path);
                redirect('admin/media.php');
            }
        }
    }
}

$files = media_files();
$total_bytes = 0;
foreach ($files as $f) {
    $total_bytes += $f['bytes'];
}

admin_header('الصور', 'media.php');
?>

<h2>مكتبة الصور (<?= count($files) ?>)</h2>
<p class="hint">كل الصور في مجلد uploads. الحجم الكلي: <?= e(human_size($total_bytes)) ?>. استخدم أي صورة في أي مقال.</p>

<?php foreach ($errors as $err): ?>
  <div class="flash bad"><?= e($err) ?></div>
<?php endforeach; ?>

<form class="card" method="post" enctype="multipart/form-data" action="media.php">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="upload">
  <label for="image">رفع صورة جديدة</label>
  <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/gif,image/webp" required>
  <p class="hint">jpg أو png أو gif أو webp، حتى 4 ميجابايت. تُحفظ باسم عشوائي داخل uploads.</p>
  <div class="row">
    <button class="btn" type="submit">رفع</button>
  </div>
</form>

<?php if (!$files): ?>
  <p><small>لا توجد صور بعد.</small></p>
<?php endif; ?>

<div class="media-grid big">
  <?php foreach ($files as $f): ?>
    <?php
      $usage = media_usage($f['path']);
      $used_by = array_merge($usage['articles'], $usage['frames']);
    ?>
    <div class="media-card">
      <a href="<?= e(admin_img($f['path'])) ?>" target="_blank" rel="noopener">
        <img src="<?= e(admin_img($f['path'])) ?>" alt="" loading="lazy">
      </a>
      <div class="media-info">
        <small dir="ltr"><?= e($f['name']) ?></small>
        <small><?= e(human_size($f['bytes'])) ?> · <?= e(date('Y-m-d H:i', $f['mtime'])) ?></small>
        <?php if ($used_by): ?>
          <small class="used">مستخدمة في: <?= e(implode('، ', array_map(static fn (array $r): string => (string) $r['title'], array_slice($used_by, 0, 3)))) ?><?= count($used_by) > 3 ? '…' : '' ?></small>
        <?php else: ?>
          <small class="unused">غير مستخدمة</small>
        <?php endif; ?>
      </div>
      <form method="post" action="media.php" onsubmit="return confirm('<?= $used_by ? 'الصورة مستخدمة. حذفها سيترك صورة مكسورة. متابعة؟' : 'حذف الصورة؟' ?>')">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="path" value="<?= e($f['path']) ?>">
        <?php if ($used_by): ?><input type="hidden" name="force" value="1"><?php endif; ?>
        <button class="btn d sm" type="submit">حذف</button>
      </form>
    </div>
  <?php endforeach; ?>
</div>

<?php admin_footer(); ?>
