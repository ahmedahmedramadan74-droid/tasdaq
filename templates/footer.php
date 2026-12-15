<?php
/**
 * Page shell, closing part.
 *
 * $light_scripts = true loads only the small chrome script, for the inner
 * pages (article, section, search) that do not need the front-page bundle.
 *
 * @var array<string,mixed> $site_content
 * @var bool|null           $light_scripts
 */
$json_flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
// Cache busting: stamp every asset URL with the file's mtime so a browser
// never keeps serving a stale CSS or JS file after an upload.
$asset_v = static function (string $rel): int {
    $path = dirname(__DIR__) . '/' . ltrim($rel, '/');
    $mtime = @filemtime($path);
    return $mtime ? (int) $mtime : 1;
};

$light_scripts = $light_scripts ?? false;
$frame_overlay = $frame_overlay ?? false;
?>
</div>
<div id="toast" class="toast" hidden></div>
<script src="assets/site-guard.js?v=<?= $asset_v('assets/site-guard.js') ?>"></script>
<script>window.SITE_CONTENT = <?= json_encode($site_content ?? ['frames' => [], 'home' => null, 'telegram_url' => ''], $json_flags) ?>;</script>
<?php if ($light_scripts): ?>
<script src="assets/page.js?v=<?= $asset_v('assets/page.js') ?>"></script>
<?php else: ?>
<script src="data/sources.js?v=<?= $asset_v('data/sources.js') ?>"></script>
<script src="data/entries.js?v=<?= $asset_v('data/entries.js') ?>"></script>
<script src="data/photos.js?v=<?= $asset_v('data/photos.js') ?>"></script>
<script src="data/photos-external.js?v=<?= $asset_v('data/photos-external.js') ?>"></script>
<script src="data/photos-mirror.js?v=<?= $asset_v('data/photos-mirror.js') ?>"></script>
<script src="data/translations-seed.js?v=<?= $asset_v('data/translations-seed.js') ?>"></script>
<script src="data/translations-baseline.js?v=<?= $asset_v('data/translations-baseline.js') ?>"></script>
<script src="script.js?v=<?= $asset_v('script.js') ?>"></script>
<script src="translate.js?v=<?= $asset_v('translate.js') ?>"></script>
<script src="dynamic.js?v=<?= $asset_v('dynamic.js') ?>"></script>
<?php endif; ?>
<?php if ($frame_overlay): ?>
<div class="fo" id="frameOverlay" hidden>
  <div class="fo-backdrop" data-fo-close></div>
  <div class="fo-panel" role="dialog" aria-modal="true" aria-label="محتوى الإطار" tabindex="-1">
    <div class="fo-head"><button type="button" class="fo-close" data-fo-close aria-label="إغلاق">&times;</button></div>
    <div class="fo-body" id="foBody"></div>
  </div>
</div>
<script src="assets/frame-overlay.js?v=<?= $asset_v('assets/frame-overlay.js') ?>"></script>
<?php endif; ?>
</body>
</html>
