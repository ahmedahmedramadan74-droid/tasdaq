<?php
/**
 * Homepage control: the order of the front-page blocks and how many articles
 * each one shows, the hero texts, the Telegram link and the admin password.
 */
declare(strict_types=1);

require __DIR__ . '/inc.php';

$errors = [];
$text_fields = [
    'hero_title'       => 'العنوان الكبير (heroTitle)',
    'hero_sub'         => 'السطر الصغير تحت العنوان (heroSub)',
    'lead'             => 'الفقرة التعريفية (lead)',
    'section_title'    => 'عنوان قسم الإطارات (sectionTitle)',
    'articles_heading' => 'عنوان قسم المقالات',
    'site_description' => 'وصف الموقع لمحركات البحث',
    'telegram_url'     => 'رابط قناة التليجرام (زر JOIN)',
];
$block_labels = [
    'hero'     => 'الواجهة (الصورة الدائرية والنص التعريفي)',
    'frames'   => 'الإطارات',
    'latest'   => 'أحدث المقالات',
    'sections' => 'الأقسام',
];
$action = (string) ($_POST['action'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'texts') {
    csrf_check();
    foreach ($text_fields as $name => $label) {
        $value = trim((string) ($_POST[$name] ?? ''));
        if ($name === 'telegram_url' && $value !== '' && !preg_match('#^https?://#i', $value)) {
            $errors[] = 'رابط التليجرام يجب أن يبدأ بـ https://';
        }
        save_setting($name, $value);
    }

    try {
        $new_circle = handle_image_upload($_FILES['hero_circle'] ?? []);
        if ($new_circle !== null) {
            delete_image_file(setting('hero_circle', ''));
            save_setting('hero_circle', $new_circle);
        }
    } catch (RuntimeException $ex) {
        $errors[] = upload_error_message($ex->getMessage());
    }
    if (isset($_POST['remove_circle'])) {
        delete_image_file(setting('hero_circle', ''));
        save_setting('hero_circle', '');
    }

    if (!$errors) {
        flash('ok', 'تم حفظ النصوص.');
        redirect('admin/settings.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'blocks') {
    csrf_check();
    $latest = max(1, min(30, (int) ($_POST['latest_count'] ?? 5)));
    $per    = max(1, min(20, (int) ($_POST['sections_count'] ?? 3)));
    $limit  = max(1, min(10, (int) ($_POST['sections_limit'] ?? 4)));
    save_setting('latest_count', (string) $latest);
    save_setting('sections_count', (string) $per);
    save_setting('sections_limit', (string) $limit);
    flash('ok', 'تم حفظ عدد المقالات في كل قسم.');
    redirect('admin/settings.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'move_block') {
    csrf_check();
    $key = (string) ($_POST['block'] ?? '');
    $dir = (string) ($_POST['dir'] ?? '');
    $order = block_order();
    $index = array_search($key, $order, true);
    if ($index !== false) {
        $swap = $dir === 'up' ? $index - 1 : $index + 1;
        if (isset($order[$swap])) {
            [$order[$index], $order[$swap]] = [$order[$swap], $order[$index]];
            save_setting('block_order', implode(',', $order));
        }
    }
    flash('ok', 'تم تغيير ترتيب الأقسام في الصفحة الرئيسية.');
    redirect('admin/settings.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'password') {
    csrf_check();
    $current = (string) ($_POST['current_password'] ?? '');
    $new1    = (string) ($_POST['new_password'] ?? '');
    $new2    = (string) ($_POST['new_password2'] ?? '');
    $hash    = admin_hash();

    if ($hash === null || !password_verify($current, $hash)) {
        $errors[] = 'كلمة المرور الحالية غير صحيحة.';
    }
    if (strlen($new1) < 8) {
        $errors[] = 'كلمة المرور الجديدة يجب أن تكون 8 أحرف على الأقل.';
    } elseif ($new1 !== $new2) {
        $errors[] = 'كلمتا المرور الجديدتان غير متطابقتين.';
    }
    if (!$errors) {
        set_admin_password($new1);
        flash('ok', 'تم تغيير كلمة المرور.');
        redirect('admin/settings.php');
    }
}

$values = settings();
$order = block_order();
admin_header('الصفحة الرئيسية', 'settings.php');
?>

<h2>ترتيب أقسام الصفحة الرئيسية</h2>
<p class="hint">حرّك أي قسم لأعلى أو لأسفل ليظهر بالترتيب الذي تريده للزوار.</p>

<?php foreach ($errors as $err): ?>
  <div class="flash bad"><?= e($err) ?></div>
<?php endforeach; ?>

<?php foreach ($order as $i => $key): ?>
  <div class="item">
    <div class="grow">
      <strong><?= (int) $i + 1 ?>. <?= e($block_labels[$key] ?? $key) ?></strong>
      <small class="path"><?= e($key) ?></small>
    </div>
    <div class="acts">
      <form method="post" action="settings.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="move_block">
        <input type="hidden" name="block" value="<?= e($key) ?>">
        <input type="hidden" name="dir" value="up">
        <button class="btn g sm" type="submit"<?= $i === 0 ? ' disabled' : '' ?>>▲</button>
      </form>
      <form method="post" action="settings.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="move_block">
        <input type="hidden" name="block" value="<?= e($key) ?>">
        <input type="hidden" name="dir" value="down">
        <button class="btn g sm" type="submit"<?= $i === count($order) - 1 ? ' disabled' : '' ?>>▼</button>
      </form>
    </div>
  </div>
<?php endforeach; ?>

<form class="card" method="post" action="settings.php">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="blocks">
  <div class="two">
    <div>
      <label for="latest_count">عدد المقالات في «أحدث المقالات»</label>
      <input id="latest_count" name="latest_count" type="number" min="1" max="30" value="<?= (int) block_limit('latest_count', 5) ?>">
    </div>
    <div>
      <label for="sections_count">عدد المقالات لكل قسم</label>
      <input id="sections_count" name="sections_count" type="number" min="1" max="20" value="<?= (int) block_limit('sections_count', 3) ?>">
    </div>
  </div>
  <label for="sections_limit">كم قسم يظهر في الصفحة الرئيسية</label>
  <input id="sections_limit" name="sections_limit" type="number" min="1" max="10" value="<?= (int) block_limit('sections_limit', 4) ?>">
  <div class="row">
    <button class="btn" type="submit">حفظ الأعداد</button>
  </div>
</form>

<h2>نصوص الصفحة الرئيسية</h2>
<p class="hint">اترك أي حقل فارغًا ليبقى النص الأصلي في الموقع كما هو.</p>

<form class="card" method="post" enctype="multipart/form-data" action="settings.php">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="texts">

  <?php foreach ($text_fields as $name => $label): ?>
    <?php if (in_array($name, ['lead', 'site_description'], true)): ?>
      <label for="<?= e($name) ?>"><?= e($label) ?></label>
      <textarea id="<?= e($name) ?>" name="<?= e($name) ?>" style="min-height:90px"><?= e($values[$name] ?? '') ?></textarea>
    <?php else: ?>
      <label for="<?= e($name) ?>"><?= e($label) ?></label>
      <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="text" value="<?= e($values[$name] ?? '') ?>">
      <?php if ($name === 'telegram_url'): ?>
        <p class="hint">الصيغة المتوقعة: https://t.me/channelname (يجب أن يبدأ الرابط بـ https://)</p>
      <?php endif; ?>
    <?php endif; ?>
  <?php endforeach; ?>

  <label for="hero_circle">الصورة الدائرية أعلى الصفحة (اختياري)</label>
  <input id="hero_circle" name="hero_circle" type="file" accept="image/jpeg,image/png,image/gif,image/webp">
  <?php if (!empty($values['hero_circle'])): ?>
    <div class="cur">
      <img class="preview" src="<?= e(admin_img($values['hero_circle'])) ?>" alt="">
      <label style="margin:0"><input type="checkbox" name="remove_circle" value="1"> حذف الصورة الحالية والعودة للأصلية</label>
    </div>
  <?php endif; ?>

  <div class="row">
    <button class="btn" type="submit">حفظ النصوص</button>
  </div>
</form>

<h2>روابط الصفحات</h2>
<p class="hint">روابط كل صفحات الموقع (ومنها صفحتا «للتبرع وعرض الحسابات» و«دليل المقاطعة») في صفحة واحدة: <a href="links.php">الروابط</a>.</p>

<h2>كلمة مرور اللوحة</h2>
<form class="card" method="post" action="settings.php">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="password">

  <label for="current_password">كلمة المرور الحالية</label>
  <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>

  <label for="new_password">كلمة المرور الجديدة (8 أحرف على الأقل)</label>
  <input id="new_password" name="new_password" type="password" autocomplete="new-password" minlength="8" required>

  <label for="new_password2">تأكيد كلمة المرور الجديدة</label>
  <input id="new_password2" name="new_password2" type="password" autocomplete="new-password" minlength="8" required>

  <div class="row">
    <button class="btn" type="submit">تغيير كلمة المرور</button>
  </div>
</form>

<?php admin_footer(); ?>
