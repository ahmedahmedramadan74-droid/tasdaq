<?php
/**
 * One article card, used by the front page, section pages and search results.
 * It reuses the frame card design so the site looks the same everywhere.
 *
 * @var array $a
 */
$card_url = article_url($a);
?>
<a class="frame art-card" href="<?= e($card_url) ?>">
  <div>
    <h4><?= e($a['title']) ?></h4>
    <p><?= e(article_excerpt($a, 160)) ?></p>
    <small class="art-meta"><?= e(format_dt($a['publish_at'] ?? null, 'Y-m-d')) ?><?php if (!empty($a['section_name'])): ?> &middot; <?= e($a['section_name']) ?><?php endif; ?></small>
  </div>
  <?php if (!empty($a['image'])): ?>
  <img class="thumb" src="<?= e(public_image_url((string) $a['image'])) ?>" alt="<?= e($a['title']) ?>" loading="lazy">
  <?php endif; ?>
</a>
