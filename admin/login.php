<?php
/**
 * Admin login. One account, no sign-up. The password is checked against the
 * hash in the database (password_hash / password_verify).
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

start_session();
admin_no_cache_headers();

if (admin_logged_in()) {
    redirect('admin/index.php');
}

$error = '';
$wait  = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $result = try_admin_login((string) ($_POST['password'] ?? ''));
    if ($result['ok']) {
        redirect('admin/index.php');
    }
    $wait  = $result['wait'];
    $error = admin_hash() === null
        ? 'لم يتم التثبيت بعد. افتح install.php أولًا.'
        : ($wait > 0
            ? 'محاولات كثيرة خاطئة. انتظر ' . $wait . ' ثانية ثم حاول مرة أخرى.'
            : 'كلمة المرور غير صحيحة.');
}

$f = take_flash();
$logged_out = isset($_GET['logged_out']) && $_GET['logged_out'] === '1';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>دخول لوحة التحكم</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="wrap" style="max-width:440px;margin-top:40px">
  <h1>إدارة موقع تصدّق وانصر</h1>
  <small>ادخل بكلمة المرور التي اخترتها عند التثبيت.</small>

  <?php if ($logged_out): ?>
    <div class="flash ok" style="margin-top:16px">تم تسجيل الخروج.</div>
  <?php endif; ?>

  <?php if ($f !== null): ?>
    <div class="flash <?= $f['kind'] === 'ok' ? 'ok' : 'bad' ?>" style="margin-top:16px"><?= e($f['message']) ?></div>
  <?php endif; ?>

  <?php if ($error !== ''): ?>
    <div class="flash bad" style="margin-top:16px"><?= e($error) ?></div>
  <?php endif; ?>

  <form class="card" method="post" action="login.php" style="margin-top:16px">
    <?= csrf_field() ?>
    <label for="password">كلمة المرور</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required autofocus>
    <div class="row">
      <button class="btn" type="submit">دخول</button>
      <a class="btn g" href="../index.php">الموقع</a>
    </div>
  </form>
</div>
</body>
</html>
