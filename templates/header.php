<?php
/**
 * Page shell: head, icon symbols, top bar, title bar, section strip.
 * The markup is the same as the original index.html; only the paths and the
 * PHP values are new.
 *
 * Optional variables:
 *   $page_title       string
 *   $page_description string  meta description
 *   $page_image       string  og:image
 *   $page_canonical   string  full canonical URL
 *   $nav_sections     array   sections for the strip (default: those with articles)
 *   $active_section   string  slug of the current section
 *   $hide_nav         bool    no section strip (used by frame.php)
 *   $hide_search     bool    omit the shared search form (used by homepage)
 *   $hide_home_chip  bool    omit the home chip (default: on the homepage only)
 */
// Cache busting: stamp every asset URL with the file's mtime so a browser
// never keeps serving a stale CSS or JS file after an upload.
$asset_v = static function (string $rel): int {
    $path = dirname(__DIR__) . '/' . ltrim($rel, '/');
    $mtime = @filemtime($path);
    return $mtime ? (int) $mtime : 1;
};

/* عدّاد زيارات الموقع: كل صفحة يفتحها زائر تُحسب زيارة واحدة.
   Runs here, before anything is printed, because it may set the visitor cookie. */
site_visit_note();

$page_title = $page_title ?? 'Tasadaq Wansor';
$page_description = $page_description ?? '';
$page_image = $page_image ?? '';
$hide_nav = $hide_nav ?? false;
$active_section = $active_section ?? '';
$hide_search = $hide_search ?? false;
if (!isset($hide_home_chip)) {
    $script = basename((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH));
    $hide_home_chip = ($script === 'index.php' || $script === '');
}

if (!isset($page_canonical)) {
    $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $page_canonical = base_url(ltrim($path, '/'));
}
// A shared link needs a full address in its canonical / og tags.
if (!preg_match('#^https?://#i', $page_canonical)) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $page_canonical = $scheme . '://' . (string) ($_SERVER['HTTP_HOST'] ?? '') . $page_canonical;
}
if (!isset($nav_sections)) {
    $nav_sections = $hide_nav ? [] : sections_with_articles();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<?php // ÙØ­Ø±ÙÙ Ø§ÙÙØºØ©: Ø§ÙØ¹Ø±Ø¨Ù Ø§ÙØªØ±Ø§Ø¶ÙØ ÙØ§ÙØ§Ø®ØªÙØ§Ø± ÙÙØ­ÙØ¸. ?>
<script src="assets/lang.js?v=<?= $asset_v('assets/lang.js') ?>"></script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php // Every relative link on the page starts at the site root, so a clean
      // address such as /boycott/coca-cola still loads script.js and style.css. ?>
<base href="<?= e(base_url('')) ?>">
<title><?= e($page_title) ?></title>
<?php if ($page_description !== ''): ?>
<meta name="description" content="<?= e(mb_substr($page_description, 0, 300)) ?>">
<?php endif; ?>
<link rel="canonical" href="<?= e($page_canonical) ?>">
<meta property="og:site_name" content="Tasadaq Wansor">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($page_title) ?>">
<?php if ($page_description !== ''): ?>
<meta property="og:description" content="<?= e(mb_substr($page_description, 0, 300)) ?>">
<?php endif; ?>
<?php if ($page_image !== ''): ?>
<meta property="og:image" content="<?= e($page_image) ?>">
<?php endif; ?>
<link rel="stylesheet" href="style.css?v=<?= $asset_v('style.css') ?>">
<link rel="stylesheet" href="dynamic.css?v=<?= $asset_v('dynamic.css') ?>">
</head>
<body>
<svg width="0" height="0" style="position:absolute">
  <symbol id="i-img" viewBox="0 0 24 24"><rect x="2.5" y="3.5" width="19" height="17" rx="3" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="8.5" cy="9" r="1.8" fill="currentColor"/><path d="M3 18l5.5-5.5 4 4 3-3L21 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></symbol>
  <symbol id="i-globe" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="9.5"/><ellipse cx="12" cy="12" rx="4" ry="9.5"/><path d="M2.5 12h19M4 7h16M4 17h16"/></g></symbol>
  <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4.2" fill="currentColor"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7z" fill="currentColor"/></symbol>
  <symbol id="i-play" viewBox="0 0 24 24"><path d="M7 4l13 8-13 8z" fill="currentColor"/></symbol>
  <symbol id="i-eye" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.6-6.6 10-6.6S22 12 22 12s-3.6 6.6-10 6.6S2 12 2 12z"/><circle cx="12" cy="12" r="2.8"/></g></symbol>
  <symbol id="i-copy" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><rect x="9" y="9" width="11" height="11" rx="2.5"/><path d="M5 15V6.5A2.5 2.5 0 0 1 7.5 4H15"/></g></symbol>
</svg>

<header class="topbar">
  <span data-i18n="siteUrl">Tasadaq Wansor</span>
  <a id="joinLink" class="join" href="#" target="_blank" rel="noopener noreferrer" dir="ltr" lang="en" aria-label="Join our Telegram channel" title="Join our Telegram channel" data-i18n-aria="joinLabel" data-i18n-title="joinLabel">JOIN</a>
</header>

<div class="container">
  <div class="titlebar">
    <h1 id="pageTitle" data-i18n="brand">Tasadaq Wansor</h1>
    <div class="lang">
      <button id="langBtn" class="globe" aria-label="Language" data-i18n-aria="langLabel" aria-haspopup="true"><svg class="icon"><use href="#i-globe"/></svg></button>
      <ul id="langMenu" class="lang-menu" hidden>
        <li><button data-lang="ar">العربية</button></li>
        <li><button data-lang="en">English</button></li>
      </ul>
    </div>
  </div>

  <?php if (!$hide_nav): ?>
  <nav class="sections-nav" aria-label="الأقسام">
    <?php if (!$hide_home_chip): ?>
    <a class="chip<?= $active_section === '' ? ' on' : '' ?>" href="index.php">الرئيسية</a>
    <?php endif; ?>
    <?php foreach ($nav_sections as $s): ?>
      <a class="chip<?= $active_section === $s['slug'] ? ' on' : '' ?>" href="section.php?slug=<?= e(rawurlencode((string) $s['slug'])) ?>"><?= e($s['name']) ?></a>
    <?php endforeach; ?>
    <?php if (!$hide_search): ?>
    <form class="searchbar" method="get" action="search.php" role="search">
      <input type="search" name="q" value="<?= e((string) ($_GET['q'] ?? '')) ?>" placeholder="ابحث في الموقع" aria-label="ابحث في الموقع" autocomplete="off">
      <button type="submit" aria-label="بحث">بحث</button>
    </form>
    <?php endif; ?>
  </nav>
  <?php endif; ?>
