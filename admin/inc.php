<?php
/**
 * Shared pieces of the admin area: auth guard, page frame, small helpers.
 * Every admin page starts by requiring this file.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

require_admin();

/** Image path as seen from inside /admin. */
function admin_img(?string $path): string
{
    $path = (string) $path;
    if ($path === '') {
        return '';
    }
    return str_starts_with($path, 'http') ? $path : '../' . ltrim($path, '/');
}

/** Status label and badge class for an article row. */
function status_badge(array $article): string
{
    $status = (string) ($article['status'] ?? 'draft');
    if ($status === 'published') {
        $when = $article['publish_at'] ?? null;
        if ($when && strtotime((string) $when) > time()) {
            return '<span class="badge soon">منشور (بتاريخ لاحق)</span>';
        }
        return '<span class="badge live">منشور</span>';
    }
    if ($status === 'scheduled') {
        $when = format_dt($article['publish_at'] ?? null);
        return '<span class="badge soon">مجدول: ' . e($when) . '</span>';
    }
    return '<span class="badge">مسودة</span>';
}

/**
 * Saves the link word typed into a page form.
 * An empty field keeps the word the page already has, and gives a page that has
 * none one made from its title, so every page ends up with a link of its own.
 * Returns an error message for the form, or null when it saved.
 */
function save_link_word(string $type, int $id, string $posted, string $suggested): ?string
{
    $posted = trim($posted);
    if ($posted === '') {
        page_link_ensure($type, $id, $suggested);
        return null;
    }
    return page_link_set($type, $id, $posted);
}

/** The link of one page, printed for the admin to read or copy. */
function link_line(string $type, int $id, string $fallback = ''): void
{
    $word = page_link_current($type, $id);
    $url  = page_link_url($type, $id, $fallback);
    ?>
    <p class="hint" dir="ltr" style="word-break:break-all"><?= e($url) ?></p>
    <?php if ($word === ''): ?>
      <p class="hint">لم تُحدَّد كلمة لهذه الصفحة بعد. احفظ الصفحة ليُولَّد لها رابط من عنوانها.</p>
    <?php endif; ?>
    <?php
}

/** The link word field of a page form, with the full link under it. */
function link_field(string $type, int $id, string $fallback = '', string $placeholder = 'my-page'): void
{
    $word = $id > 0 ? page_link_current($type, $id) : '';
    $field_id = 'link_word_' . $type . '_' . $id;
    ?>
    <label for="<?= e($field_id) ?>">رابط الصفحة (كلمة واحدة بالإنجليزي)</label>
    <input id="<?= e($field_id) ?>" name="link_word" type="text" dir="ltr" value="<?= e($word) ?>" placeholder="<?= e($placeholder) ?>" autocomplete="off" maxlength="60">
    <?php if ($id > 0): ?>
      <?php link_line($type, $id, $fallback); ?>
      <p class="hint">غيّر الكلمة وقتما تشاء: الرابط القديم يبقى شغالًا ويحوّل تلقائيًا إلى الجديد.</p>
    <?php else: ?>
      <p class="hint">اتركه فارغًا ليُولَّد من العنوان. كل صفحة لها رابط خاص بها يمكنك إرساله لأي حد.</p>
    <?php endif; ?>
    <?php
}

function admin_header(string $title, string $active = ''): void
{
    $nav = [
        'index.php'    => 'المقالات',
        'sections.php' => 'الأقسام',
        'frame.php'    => 'الإطارات',
        'cases.php'    => 'الحالات',
        'links.php'    => 'الروابط',
        'views.php'    => 'الزيارات',
        'media.php'    => 'الصور',
        'settings.php' => 'الصفحة الرئيسية',
    ];
    $f = take_flash();
    // حالات جديدة من الموقع: رقم صغير جنب اسم التبويب عشان تبان من غير ما تفتحه.
    $new_cases = 0;
    if (is_file(dirname(__DIR__) . '/includes/cases.php')) {
        require_once dirname(__DIR__) . '/includes/cases.php';
        try {
            $new_cases = (int) (case_reports_counts()['new'] ?? 0);
        } catch (Throwable $e) {
            $new_cases = 0;
        }
    }
    ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($title) ?> - إدارة تصدّق وانصر</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="wrap">
  <h1>إدارة موقع تصدّق وانصر</h1>
  <small>لوحة التحكم - المقالات والأقسام والصور</small>

  <nav class="nav">
    <?php foreach ($nav as $href => $label): ?>
      <a href="<?= e($href) ?>"<?= $href === $active ? ' class="on"' : '' ?>><?= e($label) ?><?php if ($href === 'cases.php' && $new_cases > 0): ?> <span class="badge"><?= $new_cases ?></span><?php endif; ?></a>
    <?php endforeach; ?>
    <a href="../index.php" target="_blank" rel="noopener">عرض الموقع</a>
    <form method="post" action="logout.php" style="margin:0">
      <?= csrf_field() ?>
      <button type="submit">خروج</button>
    </form>
  </nav>

  <?php if ($f !== null): ?>
    <div class="flash <?= $f['kind'] === 'ok' ? 'ok' : 'bad' ?>"><?= e($f['message']) ?></div>
  <?php endif; ?>
    <?php
}

function admin_footer(): void
{
    ?>
  <p style="margin-top:34px"><small>تصدّق وانصر - لوحة تحكم بسيطة. لا يوجد تسجيل عام.</small></p>
</div>
</body>
</html>
    <?php
}
