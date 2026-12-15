<?php
/**
 * The items of one frame, as cards: circular image, title and a short line.
 * Each card opens item.php?id=... where the full text of that card lives.
 *
 * Used twice: inside the overlay on the front page, and on the fallback page
 * frame.php (for visitors without JavaScript).
 *
 * @var array<int,array<string,mixed>> $items
 */
$printed = 0;
foreach ($items as $item):
    $item_id = (int) ($item['id'] ?? 0);
    $image   = trim((string) ($item['image'] ?? ''));
    $heading = trim((string) ($item['heading'] ?? ''));
    $sub     = trim((string) ($item['subtitle'] ?? ''));
    if ($sub === '') {
        $sub = trim((string) ($item['caption'] ?? ''));
    }
    if ($item_id === 0 || ($image === '' && $heading === '' && $sub === '')) {
        continue; // an empty item prints nothing at all
    }
    $has_more = trim((string) ($item['body'] ?? '')) !== ''
        || trim((string) ($item['body2'] ?? '')) !== ''
        || trim((string) ($item['link_url'] ?? '')) !== '';
    $href = 'item.php?id=' . $item_id;
    if ($printed === 0) {
        echo '<div class="grid">';
    }
    $printed++;
?>
  <article class="card">
    <a class="card-img-link" href="<?= e($href) ?>" aria-label="<?= e($heading !== '' ? $heading : 'تفاصيل البطاقة') ?>">
      <?php if ($image !== ''): ?>
        <img src="<?= e(public_image_url($image)) ?>" alt="<?= e($heading) ?>" loading="lazy">
      <?php else: ?>
        <span class="card-img-ph"><svg class="icon" aria-hidden="true"><use href="#i-img"/></svg></span>
      <?php endif; ?>
    </a>
    <?php if ($item_id > 0): ?>
      <?= views_badge($item_id) ?>
    <?php endif; ?>
    <?php if ($heading !== ''): ?>
      <h5><a href="<?= e($href) ?>"><?= e($heading) ?></a></h5>
    <?php endif; ?>
    <?php if ($sub !== ''): ?>
      <p><?= e($sub) ?></p>
    <?php endif; ?>
    <?php if ($has_more): ?>
      <a class="more" href="<?= e($href) ?>">التفاصيل ←</a>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
<?php if ($printed > 0) { echo '</div>'; } ?>
