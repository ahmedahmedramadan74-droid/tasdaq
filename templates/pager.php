<?php
/**
 * Previous / next links for a list of articles.
 *
 * @var int    $page
 * @var int    $pages
 * @var string $pager_base  everything before the page number, e.g. "section.php?slug=x&page="
 */
if ($pages > 1):
?>
<nav class="pager" aria-label="التنقل بين الصفحات">
  <?php if ($page > 1): ?>
    <a class="chip" href="<?= e($pager_base . ($page - 1)) ?>">السابق</a>
  <?php endif; ?>
  <span class="chip on"><?= (int) $page ?> / <?= (int) $pages ?></span>
  <?php if ($page < $pages): ?>
    <a class="chip" href="<?= e($pager_base . ($page + 1)) ?>">التالي</a>
  <?php endif; ?>
</nav>
<?php endif; ?>
