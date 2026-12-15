<?php
/**
 * بلّغ عن حالة محتاجة — the public form.
 *
 * Anyone can describe a person who needs a donation. What is sent here is
 * stored on the server and read only in the admin panel (admin/cases.php):
 * nothing of it is printed on the public site, and the page never shows a
 * submitted case back to a visitor.
 *
 * Short address: /report-case (see .htaccess).
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cases.php';

$help_types = case_help_types();
$errors = [];
$sent   = isset($_GET['sent']);
$old    = [
    'name' => '', 'contact' => '', 'country' => '', 'help_type' => '', 'details' => '', 'link' => '',
    'reporter_name' => '', 'reporter_phone' => '',
];
$opened = time();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token_ok = case_form_token_ok((string) ($_POST['csrf'] ?? ''));

    foreach (array_keys($old) as $key) {
        $old[$key] = trim((string) ($_POST[$key] ?? ''));
    }
    $opened = (int) ($_POST['t'] ?? 0);

    /* A hidden field no person ever fills, and a form that came back too fast:
       both are signs of a script, not a visitor. */
    if (!$token_ok) {
        // The form sat open too long, or it came from somewhere else: keep the
        // typed text and let the visitor send it again from this page.
        $errors[] = 'انتهت صلاحية الصفحة قبل الإرسال. البيانات اللي كتبتها لسه موجودة تحت، دوس «إرسال الحالة» تاني.';
    }
    if (trim((string) ($_POST['hp_note'] ?? '')) !== '') {
        $errors[] = 'تعذّر إرسال البيانات. حدّث الصفحة وحاول مرة أخرى.';
    }
    if ($opened > 0 && (time() - $opened) < 2) {
        $errors[] = 'تعذّر إرسال البيانات. حدّث الصفحة وحاول مرة أخرى.';
    }

    if ($old['name'] === '' || mb_strlen($old['name']) < 2) {
        $errors[] = 'اكتب اسم الشخص المحتاج.';
    } elseif (mb_strlen($old['name']) > 120) {
        $errors[] = 'اسم الشخص أطول من اللازم.';
    }

    if ($old['contact'] === '' || mb_strlen($old['contact']) < 3) {
        $errors[] = 'اكتب رقم تواصل أو حساب يقدر فريق الموقع يتواصل بيه.';
    } elseif (mb_strlen($old['contact']) > 160) {
        $errors[] = 'بيانات التواصل أطول من اللازم.';
    }

    if (mb_strlen($old['country']) > 120) {
        $errors[] = 'اسم المكان أطول من اللازم.';
    }

    if ($old['help_type'] !== '' && !isset($help_types[$old['help_type']])) {
        $old['help_type'] = '';
    }

    if (mb_strlen($old['details']) < 10) {
        $errors[] = 'اكتب وصفًا للحالة (١٠ أحرف على الأقل) عشان نقدر نتأكد منها.';
    } elseif (mb_strlen($old['details']) > 3000) {
        $errors[] = 'وصف الحالة أطول من اللازم. اختصره شوية.';
    }

    if ($old['link'] !== '' && mb_strlen($old['link']) > 300) {
        $errors[] = 'الرابط أطول من اللازم.';
    }
    if ($old['link'] !== '' && preg_match('#^https?://#i', $old['link']) !== 1 && preg_match('#^[a-z0-9._-]{2,60}$#i', $old['link']) !== 1) {
        $errors[] = 'الرابط لازم يبدأ بـ https:// أو يكون اسم حساب بسيط.';
    }

    if (mb_strlen($old['reporter_name']) > 120) {
        $errors[] = 'اسمك أطول من اللازم.';
    }
    if (mb_strlen($old['reporter_phone']) > 60) {
        $errors[] = 'رقمك أطول من اللازم.';
    }

    if (!$errors && case_reports_recent_from_device(60) >= 5) {
        $errors[] = 'وصلت حالات كثيرة من نفس الجهاز في آخر ساعة. جرّب تاني بعد شوية.';
    }

    if (!$errors) {
        if (case_report_save($old) < 1) {
            $errors[] = 'تعذّر حفظ البيانات. جرّب تاني بعد شوية.';
        } else {
            // Back to a clean page, so a refresh cannot send the case twice.
            $here = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
            $here = $here === '' ? '/' : $here;
            header('Location: ' . $here . '?sent=1', true, 303);
            exit;
        }
    }
}

$page_title = 'بلغ عن حالة محتاجة - تصدق وانصر';
$page_description = 'لو تعرف حد محتاج تبرع، ابعت بياناته لفريق تصدق وانصر. البيانات توصل لفريق الموقع بس ولا تظهر على الموقع.';
$hide_search = true;
require __DIR__ . '/templates/header.php';
?>
  <main class="view report-page" dir="rtl">
    <a class="back" href="index.php">→ رجوع</a>
    <img class="report-hero" src="images/gaza.jpg" alt="">
    <h2 class="g-title">بلغ عن حالة محتاجة</h2>
    <p class="report-lead">
      لو تعرف شخص أو أسرة محتاجة تبرع، اكتب بياناتها هنا. فريق تصدّق وانصر بيراجع كل حالة قبل ما تنشر،
      وبيتواصل مع صاحب الحالة للتأكد.
    </p>

    <?php if ($sent): ?>
      <div class="case-ok" role="status">
        <strong>وصلتنا الحالة، شكرًا لك.</strong>
        <p>هنراجعها ونتواصل مع صاحبها للتأكد قبل أي نشر. مش محتاج تبعت تاني.</p>
        <p><a href="index.php">الرجوع إلى الصفحة الرئيسية</a></p>
      </div>
    <?php else: ?>
      <?php if ($errors): ?>
        <div class="case-err" role="alert">
          <ul>
            <?php foreach ($errors as $msg): ?>
              <li><?= e($msg) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form class="case-form" method="post" action="" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= e(case_form_token()) ?>">
        <input type="hidden" name="t" value="<?= (int) $opened ?>">
        <div class="hp" aria-hidden="true">
          <label for="website">اترك هذا الحقل فارغًا</label>
          <input id="hp_note" name="hp_note" type="text" tabindex="-1" autocomplete="off">
        </div>

        <label for="name">اسم الشخص المحتاج <span class="req">*</span></label>
        <input id="name" name="name" type="text" required maxlength="120" value="<?= e($old['name']) ?>" placeholder="الاسم الأول واسم العائلة">

        <label for="contact">رقم تواصل أو حساب للشخص <span class="req">*</span></label>
        <input id="contact" name="contact" type="text" required maxlength="160" dir="auto" value="<?= e($old['contact']) ?>" placeholder="رقم واتساب أو حساب إنستجرام أو تليجرام">
        <p class="hint">بنحتاجه عشان نتأكد من الحالة قبل النشر. مش هيظهر على الموقع.</p>

        <label for="country">البلد أو المنطقة</label>
        <input id="country" name="country" type="text" maxlength="120" value="<?= e($old['country']) ?>" placeholder="مثال: غزة - خان يونس">

        <label for="help_type">نوع المساعدة المطلوبة</label>
        <select id="help_type" name="help_type">
          <option value="">اختر…</option>
          <?php foreach ($help_types as $key => $label): ?>
            <option value="<?= e($key) ?>"<?= $old['help_type'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>

        <label for="details">وصف الحالة <span class="req">*</span></label>
        <textarea id="details" name="details" required maxlength="3000" placeholder="مين الشخص، إيه ظروفه، وإيه اللي محتاجه بالظبط؟"><?= e($old['details']) ?></textarea>

        <label for="link">رابط حساب أو منشور يوضح الحالة (اختياري)</label>
        <input id="link" name="link" type="text" maxlength="300" dir="ltr" value="<?= e($old['link']) ?>" placeholder="https://…">

        <div class="case-reporter">
          <h3>بيانات المرسل (اختياري)</h3>

          <label for="reporter_name">اسمك</label>
          <input id="reporter_name" name="reporter_name" type="text" maxlength="120" value="<?= e($old['reporter_name']) ?>" placeholder="اسمك (اختياري)">

          <label for="reporter_phone">رقمك</label>
          <input id="reporter_phone" name="reporter_phone" type="tel" maxlength="60" dir="ltr" value="<?= e($old['reporter_phone']) ?>" placeholder="01xxxxxxxxx (اختياري)">
        </div>

        <div class="case-submit">
          <button class="btn" type="submit">إرسال الحالة</button>
        </div>
      </form>
    <?php endif; ?>
  </main>
<?php
$site_content = ['frames' => [], 'home' => null, 'telegram_url' => setting('telegram_url', '')];
$light_scripts = true;
require __DIR__ . '/templates/footer.php';
