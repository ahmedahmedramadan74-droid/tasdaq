<?php
/**
 * روابط الصفحات: كل صفحة في الموقع، والرابط الذي ترسله لها.
 *
 * Each page answers to one short word of its own (for example /my-page), and
 * the full address is printed next to it so the admin can copy it and send it.
 * Changing a word keeps the old one working: an address that was already
 * shared redirects to the new one.
 */
declare(strict_types=1);

require __DIR__ . '/inc.php';

$errors = [];

/**
 * One old link of a page: the address, whether it still works, and a button
 * that switches it off (the address then shows the "not found" page) or back on
 * (it redirects to the page's current address again).
 * $type is a page type; for the two built-in pages pass $key instead.
 */
function old_link_row(string $word, string $type, int $id, string $key = ''): void
{
    $off = link_is_off($word);
    ?>
    <div class="row" style="gap:10px;align-items:center;margin:8px 0 0;flex-wrap:wrap">
      <span dir="ltr" style="word-break:break-all"><code><?= e(base_url($word)) ?></code></span>
      <small class="path"><?= $off ? 'معطّل: يعطي صفحة «غير موجود»' : 'شغال: يفتح الصفحة' ?></small>
      <form method="post" action="links.php" style="margin:0">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $key !== '' ? 'builtin_alias' : 'alias' ?>">
        <?php if ($key !== ''): ?>
          <input type="hidden" name="key" value="<?= e($key) ?>">
        <?php else: ?>
          <input type="hidden" name="type" value="<?= e($type) ?>">
          <input type="hidden" name="id" value="<?= (int) $id ?>">
        <?php endif; ?>
        <input type="hidden" name="word" value="<?= e($word) ?>">
        <input type="hidden" name="off" value="<?= $off ? '0' : '1' ?>">
        <button class="btn sm <?= $off ? 'g' : '' ?>" type="submit"><?= $off ? 'تفعيل الرابط' : 'تعطيل الرابط' ?></button>
      </form>
    </div>
    <?php
}

/* The two pages that live inside index.php keep their word in `settings`. */
$builtin = [
    'link_accounts' => ['label' => 'صفحة «للتبرع وعرض الحسابات»', 'default' => 'accounts'],
    'link_boycott'  => ['label' => 'صفحة «دليل منتجات المقاطعة»', 'default' => 'boycott'],
];

$action = (string) ($_POST['action'] ?? '');

/* ------------------------------------------------------------------ */
/* Switch one old link off, or back on                                */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'alias') {
    csrf_check();
    $type = (string) ($_POST['type'] ?? '');
    $id   = (int) ($_POST['id'] ?? 0);
    $word = page_slug((string) ($_POST['word'] ?? ''), '');
    $off  = (string) ($_POST['off'] ?? '') === '1';
    $is_old = false;
    if ($word !== '' && $id > 0 && array_key_exists($type, page_link_types())) {
        foreach (page_link_rows($type, $id) as $row) {
            if ((string) $row['word'] === $word && (int) $row['is_current'] !== 1) {
                $is_old = true;
            }
        }
    }
    if (!$is_old) {
        $errors[] = 'هذا الرابط ليس رابطًا قديمًا لهذه الصفحة.';
    } else {
        $err = link_off_set($word, $off);
        if ($err !== null) {
            $errors[] = $err;
        } else {
            flash('ok', ($off ? 'تم تعطيل الرابط القديم، وصار يعطي صفحة «غير موجود»: ' : 'تم تفعيل الرابط القديم، وصار يفتح الصفحة: ') . base_url($word));
            redirect('admin/links.php');
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'builtin_alias') {
    csrf_check();
    $key  = (string) ($_POST['key'] ?? '');
    $word = page_slug((string) ($_POST['word'] ?? ''), '');
    $off  = (string) ($_POST['off'] ?? '') === '1';
    $is_old = false;
    if (isset($builtin[$key]) && $word !== '') {
        $own_current = page_slug(setting($key, $builtin[$key]['default']), $builtin[$key]['default']);
        $is_old = $word !== $own_current && in_array($word, page_slug_list(setting($key . '_alias', '')), true);
    }
    if (!$is_old) {
        $errors[] = 'هذا الرابط ليس رابطًا قديمًا لهذه الصفحة.';
    } else {
        $err = link_off_set($word, $off);
        if ($err !== null) {
            $errors[] = $err;
        } else {
            flash('ok', ($off ? 'تم تعطيل الرابط القديم، وصار يعطي صفحة «غير موجود»: ' : 'تم تفعيل الرابط القديم، وصار يفتح الصفحة: ') . base_url($word));
            redirect('admin/links.php');
        }
    }
}

/* ------------------------------------------------------------------ */
/* The two built-in pages                                             */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'builtin') {
    csrf_check();
    $clean = [];
    foreach ($builtin as $name => $meta) {
        $word = page_slug((string) ($_POST[$name] ?? ''), $meta['default']);
        $own  = array_merge(page_slug_list(setting($name, '')), page_slug_list(setting($name . '_alias', '')));
        if ($word === '') {
            $errors[] = 'كلمة رابط ' . $meta['label'] . ' مطلوبة.';
        } elseif (in_array($word, reserved_link_words(), true) && !in_array($word, $own, true)) {
            $errors[] = 'الكلمة «' . $word . '» محجوزة لصفحة أخرى في الموقع. اختر كلمة غيرها.';
        }
        $clean[$name] = $word;
    }
    if (count(array_unique($clean)) < count($clean)) {
        $errors[] = 'الصفحتان لا يمكن أن يكون لهما نفس الرابط. اختر كلمة مختلفة لكل واحدة.';
    }
    if (!$errors) {
        foreach ($clean as $name => $word) {
            $old = setting($name, $builtin[$name]['default']);
            if ($old !== '' && $old !== $word) {
                $alias   = page_slug_list(setting($name . '_alias', ''));
                $alias[] = $old;
                save_setting($name . '_alias', implode(',', array_values(array_unique(page_slug_list(implode(',', $alias))))));
            }
            save_setting($name, $word);
            if (link_is_off($word)) {
                link_off_set($word, false);
            }
        }
        flash('ok', 'تم حفظ الروابط. الروابط القديمة تبقى شغالة وتحوّل للجديد.');
        redirect('admin/links.php');
    }
}

/* ------------------------------------------------------------------ */
/* One page of the site (frame, card, section, article)               */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'page') {
    csrf_check();
    $type = (string) ($_POST['type'] ?? '');
    $id   = (int) ($_POST['id'] ?? 0);
    $word = trim((string) ($_POST['word'] ?? ''));
    if (!array_key_exists($type, page_link_types()) || $id < 1) {
        $errors[] = 'طلب غير صالح.';
    } else {
        $link_err = page_link_set($type, $id, $word);
        if ($link_err !== null) {
            $errors[] = $link_err;
        } else {
            flash('ok', 'تم حفظ الرابط: ' . base_url(page_slug($word)));
            redirect('admin/links.php');
        }
    }
}

/* ------------------------------------------------------------------ */
/* Every page, ready to be listed                                     */
/* ------------------------------------------------------------------ */
$pages = [];

try {
    foreach (db()->query('SELECT id, title, published FROM frames ORDER BY sort_order ASC, id ASC') as $row) {
        $pages['frame'][] = [
            'id'       => (int) $row['id'],
            'title'    => (string) $row['title'],
            'note'     => (int) $row['published'] === 1
                ? 'إطار في الصفحة الرئيسية'
                : 'إطار غير منشور: رابطه لا يفتح للزوار حتى تنشره',
            'fallback' => base_url('frame.php?id=' . (int) $row['id']),
        ];
    }
} catch (Throwable $e) {
}

try {
    $sql = 'SELECT i.id, i.heading, i.subtitle, f.title AS frame_title
              FROM frame_items i
              JOIN frames f ON f.id = i.frame_id
             ORDER BY f.sort_order ASC, f.id ASC, i.sort_order ASC, i.id ASC';
    foreach (db()->query($sql) as $row) {
        $title = trim((string) $row['heading']);
        if ($title === '') {
            $title = trim((string) $row['subtitle']);
        }
        $pages['item'][] = [
            'id'       => (int) $row['id'],
            'title'    => $title !== '' ? $title : ('بطاقة رقم ' . (int) $row['id']),
            'note'     => 'بطاقة داخل إطار «' . (string) $row['frame_title'] . '»',
            'fallback' => base_url('item.php?id=' . (int) $row['id']),
        ];
    }
} catch (Throwable $e) {
}

try {
    foreach (db()->query('SELECT id, name, slug FROM sections ORDER BY sort_order ASC, id ASC') as $row) {
        $pages['section'][] = [
            'id'       => (int) $row['id'],
            'title'    => (string) $row['name'],
            'note'     => 'قسم',
            'fallback' => base_url('section.php?slug=' . rawurlencode((string) $row['slug'])),
        ];
    }
} catch (Throwable $e) {
}

try {
    $sql = 'SELECT id, title, slug, status, publish_at FROM articles ORDER BY COALESCE(publish_at, created_at) DESC, id DESC';
    foreach (db()->query($sql) as $row) {
        $live = (string) $row['status'] === 'published'
            && (empty($row['publish_at']) || strtotime((string) $row['publish_at']) <= time());
        $pages['article'][] = [
            'id'       => (int) $row['id'],
            'title'    => (string) $row['title'],
            'note'     => $live ? 'مقال منشور' : 'مقال غير ظاهر للزوار بعد (مسودة أو مجدول)',
            'fallback' => base_url('article.php?slug=' . rawurlencode((string) $row['slug'])),
        ];
    }
} catch (Throwable $e) {
}

$labels = page_link_types();
$word_accounts = page_slug(setting('link_accounts', 'accounts'), 'accounts');
$word_boycott  = page_slug(setting('link_boycott', 'boycott'), 'boycott');

admin_header('الروابط', 'links.php');
?>

<h2>روابط الصفحات</h2>
<p class="hint">
  كل صفحة في الموقع لها رابط واحد ترسله لأي حد. غيّر الكلمة وقتما تشاء: الرابط القديم يبقى شغالًا ويحوّل تلقائيًا إلى الجديد، فما أرسلته سابقًا لا يتعطّل.
  وإن أردت إيقاف رابط قديم بعينه اضغط «تعطيل الرابط» الذي بجانبه: يصبح يعطي صفحة «غير موجود»، وترجعه متى شئت بـ«تفعيل الرابط». رابط الصفحة الحالي لا يتعطّل.
</p>

<?php foreach ($errors as $err): ?>
  <div class="flash bad"><?= e($err) ?></div>
<?php endforeach; ?>

<h2>الصفحتان الأساسيتان</h2>
<form class="card" method="post" action="links.php">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="builtin">
  <?php foreach ($builtin as $name => $meta): ?>
    <?php $word = page_slug(setting($name, $meta['default']), $meta['default']); ?>
    <label for="<?= e($name) ?>"><?= e($meta['label']) ?></label>
    <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="text" dir="ltr" value="<?= e($word) ?>" autocomplete="off" maxlength="60">
    <p class="hint" dir="ltr" style="word-break:break-all"><?= e(base_url($word)) ?></p>
  <?php endforeach; ?>
  <p class="hint" dir="ltr" style="word-break:break-all"><?= e(base_url($word_boycott . '/coca-cola')) ?> — مثال: رابط منتج واحد داخل الدليل (كل منتج له رابط خاص يتبع كلمة الدليل).</p>
  <div class="row">
    <button class="btn" type="submit">حفظ الروابط</button>
  </div>
</form>

<?php foreach ($builtin as $name => $meta): ?>
  <?php
  $own_current = page_slug(setting($name, $meta['default']), $meta['default']);
  $own_old = [];
  foreach (page_slug_list(setting($name . '_alias', '')) as $own_word) {
      if ($own_word !== $own_current) {
          $own_old[] = $own_word;
      }
  }
  ?>
  <?php if ($own_old): ?>
    <div class="card">
      <strong><?= e($meta['label']) ?></strong>
      <small class="path" style="display:block;margin-top:4px">روابط قديمة لهذه الصفحة. «تعطيل الرابط» يجعله يعطي صفحة «غير موجود»، و«تفعيل الرابط» يرجعه يفتح الصفحة.</small>
      <?php foreach ($own_old as $old_word): ?>
        <?php old_link_row($old_word, 'builtin', 0, $name); ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php endforeach; ?>

<?php foreach ($labels as $type => $label): ?>
  <?php $rows = $pages[$type] ?? []; ?>
  <h2 style="margin-top:30px"><?= e($label) ?> (<?= count($rows) ?>)</h2>
  <?php if (!$rows): ?>
    <p class="hint">لا يوجد شيء هنا بعد.</p>
    <?php continue; ?>
  <?php endif; ?>

  <div class="card">
    <?php foreach ($rows as $page): ?>
      <?php
      $word   = page_link_current($type, $page['id']);
      $url    = page_link_url($type, $page['id'], $page['fallback']);
      $old    = [];
      foreach (page_link_rows($type, $page['id']) as $link_row) {
          if ((int) $link_row['is_current'] !== 1) {
              $old[] = (string) $link_row['word'];
          }
      }
      ?>
      <div class="item" style="display:block;border-top:1px solid #2a2a2a;padding:12px 0">
        <strong><?= e($page['title']) ?></strong>
        <small class="path" style="display:block"><?= e($page['note']) ?></small>
        <p class="hint" dir="ltr" style="word-break:break-all;margin:6px 0"><?= e($url) ?></p>
        <form method="post" action="links.php" class="row" style="margin:0;align-items:flex-end;gap:8px">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="page">
          <input type="hidden" name="type" value="<?= e($type) ?>">
          <input type="hidden" name="id" value="<?= (int) $page['id'] ?>">
          <div>
            <label for="word_<?= e($type . '_' . $page['id']) ?>" style="margin:0">كلمة الرابط</label>
            <input id="word_<?= e($type . '_' . $page['id']) ?>" name="word" type="text" dir="ltr" value="<?= e($word) ?>" maxlength="60" autocomplete="off" style="max-width:240px">
          </div>
          <button class="btn sm" type="submit">حفظ</button>
          <a class="btn g sm" href="<?= e($url) ?>" target="_blank" rel="noopener">فتح</a>
        </form>
        <?php if ($old): ?>
          <small class="path" style="display:block;margin-top:10px">روابط قديمة لهذه الصفحة. «تعطيل الرابط» يجعله يعطي صفحة «غير موجود»، و«تفعيل الرابط» يرجعه يفتح الصفحة.</small>
          <?php foreach ($old as $old_word): ?>
            <?php old_link_row($old_word, $type, (int) $page['id']); ?>
          <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($word === ''): ?>
          <small class="path" style="display:block;margin-top:6px">لا توجد كلمة بعد لهذه الصفحة. اكتب كلمة واحفظ، أو احفظ الصفحة نفسها ليُولَّد لها رابط من عنوانها.</small>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php endforeach; ?>

<h2 style="margin-top:30px">الصفحة الرئيسية</h2>
<div class="card">
  <p class="hint" dir="ltr" style="word-break:break-all;margin:0"><?= e(base_url('')) ?></p>
</div>

<?php admin_footer(); ?>
