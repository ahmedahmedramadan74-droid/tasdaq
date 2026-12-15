<?php
/**
 * One frame, and the ordered items inside the panel it opens.
 *
 * A frame is the card on the front page. Tapping it opens a panel with the
 * items below, in order: image, heading, text, second image with a caption,
 * more text, and a button when the item has a link.
 */
declare(strict_types=1);

require __DIR__ . '/inc.php';

$id    = (int) ($_GET['id'] ?? 0);
$frame = [
    'id'          => 0,
    'title'       => '',
    'description' => '',
    'body'        => '',
    'image'       => null,
    'sort_order'  => 0,
    'published'   => 1,
];
$errors = [];

if ($id > 0) {
    $stmt = db()->prepare('SELECT * FROM frames WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        flash('bad', 'الإطار غير موجود.');
        redirect('admin/index.php');
    }
    $frame = $row;
}

$media = media_files();

/** Upload, library pick, or removal for one image slot of an item. */
function item_image(string $file_key, string $path_key, string $remove_key, ?string $current, array &$errors): ?string
{
    $image = $current;
    $upload_error = (int) ($_FILES[$file_key]['error'] ?? UPLOAD_ERR_NO_FILE);

    try {
        $new = handle_image_upload($_FILES[$file_key] ?? []);
        if ($new !== null) {
            if ($image && $image !== $new) {
                delete_image_file($image);
            }
            $image = $new;
        }
    } catch (RuntimeException $ex) {
        $errors[] = upload_error_message($ex->getMessage());
    }

    if (isset($_POST[$remove_key])) {
        if ($image) {
            delete_image_file($image);
        }
        return null;
    }

    if ($upload_error === UPLOAD_ERR_NO_FILE) {
        $picked = trim((string) ($_POST[$path_key] ?? ''));
        if ($picked !== '' && $picked !== (string) $image
            && preg_match('#^uploads/[A-Za-z0-9._-]+$#', $picked)
            && is_file(APP_ROOT . '/' . $picked)) {
            $image = $picked;
        }
    }
    return $image;
}

$action = (string) ($_POST['action'] ?? 'frame');

/* ------------------------------------------------------------------ */
/* Save the frame itself                                              */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'frame') {
    csrf_check();

    $title       = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $body        = trim((string) ($_POST['body'] ?? ''));
    $sort        = (int) ($_POST['sort_order'] ?? 0);
    $published   = isset($_POST['published']) ? 1 : 0;
    $image       = $frame['image'];

    if ($title === '') {
        $errors[] = 'عنوان الإطار مطلوب.';
    }
    if (mb_strlen($title) > 255) {
        $errors[] = 'العنوان أطول من 255 حرفًا.';
    }
    if (mb_strlen($description) > 500) {
        $errors[] = 'الوصف أطول من 500 حرف.';
    }

    try {
        $new_image = handle_image_upload($_FILES['image'] ?? []);
        if ($new_image !== null) {
            delete_image_file($image);
            $image = $new_image;
        }
    } catch (RuntimeException $ex) {
        $errors[] = upload_error_message($ex->getMessage());
    }

    if (isset($_POST['remove_image']) && $image) {
        delete_image_file($image);
        $image = null;
    } elseif (($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $picked = trim((string) ($_POST['image_path'] ?? ''));
        if ($picked !== '' && $picked !== (string) $image
            && preg_match('#^uploads/[A-Za-z0-9._-]+$#', $picked)
            && is_file(APP_ROOT . '/' . $picked)) {
            $image = $picked;
        }
    }

    $frame['title']       = $title;
    $frame['description'] = $description;
    $frame['body']        = $body;
    $frame['sort_order']  = $sort;
    $frame['published']   = $published;
    $frame['image']       = $image;

    if (!$errors) {
        try {
            if ($id > 0) {
                $stmt = db()->prepare(
                    'UPDATE frames
                        SET title = ?, description = ?, body = ?, image = ?, sort_order = ?, published = ?, updated_at = NOW()
                      WHERE id = ?'
                );
                $stmt->execute([$title, $description, $body, $image, $sort, $published, $id]);
                $link_err = save_link_word('frame', $id, (string) ($_POST['link_word'] ?? ''), $title);
                flash($link_err === null ? 'ok' : 'bad', $link_err === null
                    ? 'تم حفظ الإطار.'
                    : 'تم حفظ الإطار، لكن الرابط لم يُحفظ: ' . $link_err);
                redirect('admin/frame.php?id=' . $id);
            }
            $stmt = db()->prepare(
                'INSERT INTO frames (title, description, body, image, sort_order, published, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())'
            );
            $stmt->execute([$title, $description, $body, $image, $sort, $published]);
            $new_id = (int) db()->lastInsertId();
            $link_err = save_link_word('frame', $new_id, (string) ($_POST['link_word'] ?? ''), $title);
            flash($link_err === null ? 'ok' : 'bad', $link_err === null
                ? 'تمت إضافة الإطار. أضف الآن العناصر التي تظهر عند الضغط عليه.'
                : 'تمت إضافة الإطار، لكن الرابط لم يُحفظ: ' . $link_err);
            redirect('admin/frame.php?id=' . $new_id);
        } catch (Throwable $e) {
            $errors[] = 'تعذّر الحفظ: ' . $e->getMessage();
        }
    }
}

/* ------------------------------------------------------------------ */
/* Items: save, delete, reorder                                       */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'item_save') {
    csrf_check();
    $item_id = (int) ($_POST['item_id'] ?? 0);
    $item    = [
        'id'           => 0,
        'frame_id'     => $id,
        'sort_order'   => 0,
        'image'        => null,
        'heading'      => '',
        'subtitle'     => '',
        'body'         => '',
        'image2'       => null,
        'caption'      => '',
        'body2'        => '',
        'link_url'     => '',
        'button_label' => '',
    ];

    if ($item_id > 0) {
        $stmt = db()->prepare('SELECT * FROM frame_items WHERE id = ? AND frame_id = ? LIMIT 1');
        $stmt->execute([$item_id, $id]);
        $found = $stmt->fetch();
        if (!$found) {
            flash('bad', 'العنصر غير موجود.');
            redirect('admin/frame.php?id=' . $id);
        }
        $item = $found;
    }

    $heading = trim((string) ($_POST['heading'] ?? ''));
    $subtitle = trim((string) ($_POST['subtitle'] ?? ''));
    $body    = trim((string) ($_POST['body'] ?? ''));
    $caption = trim((string) ($_POST['caption'] ?? ''));
    $body2   = trim((string) ($_POST['body2'] ?? ''));
    $link    = trim((string) ($_POST['link_url'] ?? ''));
    $label   = trim((string) ($_POST['button_label'] ?? ''));
    $sort    = (int) ($_POST['sort_order'] ?? 0);

    if (mb_strlen($heading) > 255) {
        $errors[] = 'عنوان العنصر أطول من 255 حرفًا.';
    }
    if (mb_strlen($subtitle) > 255) {
        $errors[] = 'السطر القصير أطول من 255 حرفًا.';
    }
    if (mb_strlen($caption) > 255) {
        $errors[] = 'وصف الصورة أطول من 255 حرفًا.';
    }
    if (mb_strlen($label) > 120) {
        $errors[] = 'نص الزر أطول من 120 حرفًا.';
    }
    if ($link !== '' && !preg_match('#^https?://#i', $link)) {
        $errors[] = 'الرابط يجب أن يبدأ بـ https:// أو http://';
    }
    if (mb_strlen($link) > 500) {
        $errors[] = 'الرابط أطول من 500 حرف.';
    }

    $image  = item_image('image', 'image_path', 'remove_image', $item['image'] ?? null, $errors);
    $image2 = item_image('image2', 'image2_path', 'remove_image2', $item['image2'] ?? null, $errors);

    if (!$errors && $heading === '' && $subtitle === '' && $body === '' && $body2 === '' && $caption === '' && !$image && !$image2 && $link === '') {
        $errors[] = 'العنصر فارغ. أضف صورة أو عنوانًا أو نصًا.';
    }

    if (!$errors) {
        try {
            if ($item_id > 0) {
                $stmt = db()->prepare(
                    'UPDATE frame_items
                        SET sort_order = ?, image = ?, heading = ?, subtitle = ?, body = ?, image2 = ?, caption = ?, body2 = ?, link_url = ?, button_label = ?, updated_at = NOW()
                      WHERE id = ? AND frame_id = ?'
                );
                $stmt->execute([$sort, $image, $heading, $subtitle, $body, $image2, $caption, $body2, $link, $label, $item_id, $id]);
                $link_err = save_link_word('item', $item_id, (string) ($_POST['link_word'] ?? ''), $heading);
                flash($link_err === null ? 'ok' : 'bad', $link_err === null
                    ? 'تم حفظ العنصر.'
                    : 'تم حفظ العنصر، لكن الرابط لم يُحفظ: ' . $link_err);
            } else {
                $stmt = db()->prepare(
                    'INSERT INTO frame_items (frame_id, sort_order, image, heading, subtitle, body, image2, caption, body2, link_url, button_label, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
                );
                $stmt->execute([$id, $sort, $image, $heading, $subtitle, $body, $image2, $caption, $body2, $link, $label]);
                $new_item_id = (int) db()->lastInsertId();
                $link_err = save_link_word('item', $new_item_id, (string) ($_POST['link_word'] ?? ''), $heading);
                flash($link_err === null ? 'ok' : 'bad', $link_err === null
                    ? 'تمت إضافة العنصر.'
                    : 'تمت إضافة العنصر، لكن الرابط لم يُحفظ: ' . $link_err);
            }
            redirect('admin/frame.php?id=' . $id);
        } catch (Throwable $e) {
            $errors[] = 'تعذّر حفظ العنصر: ' . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'item_delete') {
    csrf_check();
    $item_id = (int) ($_POST['item_id'] ?? 0);
    try {
        // Read the files first, then delete the row for real and drop its images.
        $find = db()->prepare('SELECT image, image2 FROM frame_items WHERE id = ? AND frame_id = ? LIMIT 1');
        $find->execute([$item_id, $id]);
        $old_item = $find->fetch() ?: null;
        $stmt = db()->prepare('DELETE FROM frame_items WHERE id = ? AND frame_id = ?');
        $stmt->execute([$item_id, $id]);
        page_link_forget('item', $item_id);
        if ($old_item) {
            delete_image_file($old_item['image'] ?? null);
            delete_image_file($old_item['image2'] ?? null);
        }
        flash('ok', 'تم حذف العنصر. الصور بقيت في مكتبة الصور.');
    } catch (Throwable $e) {
        flash('bad', 'تعذّر الحذف: ' . $e->getMessage());
    }
    redirect('admin/frame.php?id=' . $id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'item_move') {
    csrf_check();
    $item_id = (int) ($_POST['item_id'] ?? 0);
    $dir     = (string) ($_POST['dir'] ?? '');
    $items   = frame_items($id);
    $index   = null;
    foreach ($items as $i => $row) {
        if ((int) $row['id'] === $item_id) {
            $index = $i;
            break;
        }
    }
    if ($index !== null) {
        $swap = $dir === 'up' ? $index - 1 : $index + 1;
        if (isset($items[$swap])) {
            // Renumber the whole list so the order is always 1..n.
            $order = array_column($items, 'id');
            [$order[$index], $order[$swap]] = [$order[$swap], $order[$index]];
            $update = db()->prepare('UPDATE frame_items SET sort_order = ? WHERE id = ? AND frame_id = ?');
            foreach ($order as $position => $item_pk) {
                $update->execute([$position + 1, (int) $item_pk, $id]);
            }
            flash('ok', 'تم تغيير الترتيب.');
        }
    }
    redirect('admin/frame.php?id=' . $id);
}

/* ------------------------------------------------------------------ */
/* The item being edited, if any                                      */
/* ------------------------------------------------------------------ */
$editing = null;
$item_param = (int) ($_GET['item'] ?? 0);
if ($id > 0 && $item_param > 0) {
    foreach (frame_items($id) as $row) {
        if ((int) $row['id'] === $item_param) {
            $editing = $row;
            break;
        }
    }
}
$items = $id > 0 ? frame_items($id) : [];
if ($editing === null) {
    $editing = [
        'id'           => 0,
        'sort_order'   => count($items) + 1,
        'image'        => null,
        'heading'      => '',
        'subtitle'     => '',
        'body'         => '',
        'image2'       => null,
        'caption'      => '',
        'body2'        => '',
        'link_url'     => '',
        'button_label' => '',
    ];
}

admin_header($id > 0 ? 'تعديل إطار' : 'إطار جديد', 'frame.php');
?>

<h2><?= $id > 0 ? 'تعديل إطار' : 'إطار جديد' ?></h2>

<?php foreach ($errors as $err): ?>
  <div class="flash bad"><?= e($err) ?></div>
<?php endforeach; ?>

<form class="card" method="post" enctype="multipart/form-data" action="frame.php<?= $id > 0 ? '?id=' . $id : '' ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="frame">

  <label for="title">عنوان الإطار</label>
  <input id="title" name="title" type="text" value="<?= e($frame['title']) ?>" maxlength="255" required>

  <label for="description">الوصف القصير (يظهر تحت العنوان في الإطار)</label>
  <input id="description" name="description" type="text" value="<?= e($frame['description']) ?>" maxlength="500">

  <?php link_field('frame', $id, $id > 0 ? base_url('frame.php?id=' . $id) : '', 'frame-name'); ?>

  <label for="image">صورة الإطار (اختياري)</label>
  <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/gif,image/webp">
  <p class="hint">jpg أو png أو gif أو webp - حتى 4 ميجابايت، أو اختر من المكتبة:</p>
  <select name="image_path">
    <option value="">بدون تغيير / بدون صورة</option>
    <?php foreach ($media as $m): ?>
      <option value="<?= e($m['path']) ?>"<?= $frame['image'] === $m['path'] ? ' selected' : '' ?>><?= e($m['name']) ?> (<?= e(human_size($m['bytes'])) ?>)</option>
    <?php endforeach; ?>
  </select>
  <?php if (!empty($frame['image'])): ?>
    <div class="cur">
      <img class="preview" src="<?= e(admin_img($frame['image'])) ?>" alt="">
      <label style="margin:0"><input type="checkbox" name="remove_image" value="1"> حذف الصورة الحالية</label>
    </div>
  <?php endif; ?>

  <label for="body">نص قديم يظهر فقط عندما لا يوجد عناصر (اختياري)</label>
  <textarea id="body" name="body"><?= e($frame['body']) ?></textarea>
  <div class="hint">سطر فارغ بين الفقرات يبدأ فقرة جديدة. بمجرد إضافة عناصر بالأسفل يظهر المحتوى الجديد بدلًا من هذا النص.</div>

  <label for="sort_order">الترتيب بين الإطارات (الأصغر يظهر أولًا)</label>
  <input id="sort_order" name="sort_order" type="number" value="<?= (int) $frame['sort_order'] ?>" step="1">

  <label style="margin-top:18px"><input type="checkbox" name="published" value="1"<?= $frame['published'] ? ' checked' : '' ?>> منشور على الصفحة الرئيسية</label>

  <div class="row">
    <button class="btn" type="submit">حفظ الإطار</button>
    <a class="btn g" href="index.php">رجوع للمقالات</a>
    <?php if ($id > 0): ?>
      <a class="btn g" href="<?= e(page_link_url('frame', $id, base_url('frame.php?id=' . $id))) ?>" target="_blank" rel="noopener">معاينة الصفحة</a>
    <?php endif; ?>
  </div>
</form>

<?php if ($id > 0): ?>
  <h2 style="margin-top:34px">عناصر الإطار (<?= count($items) ?>)</h2>
  <p class="hint">هذه هي العناصر التي تظهر بالترتيب داخل النافذة عند الضغط على الإطار. كل عنصر: صورة، عنوان، نص، صورة ثانية بوصف، ثم زر إن وضعت رابطًا.</p>

  <?php if ($items): ?>
    <div class="card">
      <?php foreach ($items as $i => $it): ?>
        <div class="cur" style="align-items:flex-start;border-top:1px solid #2a2a2a;padding-top:12px;margin-top:12px">
          <?php if (!empty($it['image']) || !empty($it['image2'])): ?>
            <img class="preview" src="<?= e(admin_img($it['image'] ?: $it['image2'])) ?>" alt="">
          <?php endif; ?>
          <div style="flex:1">
            <strong><?= (int) ($i + 1) ?>. <?= e($it['heading'] !== '' ? $it['heading'] : 'بدون عنوان') ?></strong>
            <?php if (!empty($it['link_url'])): ?>
              <span class="badge soon">زر: <?= e($it['button_label'] !== '' ? $it['button_label'] : 'افتح الرابط') ?></span>
            <?php else: ?>
              <span class="badge">بدون زر</span>
            <?php endif; ?>
            <small class="path" dir="ltr" style="display:block;margin-top:4px;word-break:break-all"><?= e(page_link_url('item', (int) $it['id'], base_url('item.php?id=' . (int) $it['id']))) ?></small>
            <div class="row" style="margin-top:8px">
              <a class="btn g sm" href="frame.php?id=<?= $id ?>&item=<?= (int) $it['id'] ?>">تعديل</a>
              <form method="post" action="frame.php?id=<?= $id ?>" style="margin:0">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="item_move">
                <input type="hidden" name="item_id" value="<?= (int) $it['id'] ?>">
                <input type="hidden" name="dir" value="up">
                <button class="btn g sm" type="submit"<?= $i === 0 ? ' disabled' : '' ?>>▲</button>
              </form>
              <form method="post" action="frame.php?id=<?= $id ?>" style="margin:0">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="item_move">
                <input type="hidden" name="item_id" value="<?= (int) $it['id'] ?>">
                <input type="hidden" name="dir" value="down">
                <button class="btn g sm" type="submit"<?= $i === count($items) - 1 ? ' disabled' : '' ?>>▼</button>
              </form>
              <form method="post" action="frame.php?id=<?= $id ?>" style="margin:0" onsubmit="return confirm('حذف هذا العنصر؟')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="item_delete">
                <input type="hidden" name="item_id" value="<?= (int) $it['id'] ?>">
                <button class="btn g sm" type="submit">حذف</button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="card"><p class="hint" style="margin:0">لا توجد عناصر بعد. أضف أول عنصر من النموذج بالأسفل.</p></div>
  <?php endif; ?>

  <h2 style="margin-top:30px"><?= $editing['id'] ? 'تعديل العنصر' : 'عنصر جديد' ?></h2>

  <form class="card" method="post" enctype="multipart/form-data" action="frame.php?id=<?= $id ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="item_save">
    <input type="hidden" name="item_id" value="<?= (int) $editing['id'] ?>">

    <label for="heading">العنوان</label>
    <input id="heading" name="heading" type="text" value="<?= e($editing['heading']) ?>" maxlength="255" placeholder="مثال: إطار غزي">

    <label for="it_subtitle">سطر قصير تحت العنوان (يظهر في البطاقة)</label>
    <input id="it_subtitle" name="subtitle" type="text" value="<?= e($editing['subtitle'] ?? '') ?>" maxlength="255" placeholder="مثال: قمم مكسوة بالثلج">

    <label for="it_body">البيانات / التفاصيل (كل سطر يظهر كفقرة، وتُعرض في صفحة البطاقة)</label>
    <textarea id="it_body" name="body" style="min-height:110px"><?= e($editing['body']) ?></textarea>

    <label for="it_image">الصورة الأولى (تظهر أعلى العنصر)</label>
    <input id="it_image" name="image" type="file" accept="image/jpeg,image/png,image/gif,image/webp">
    <select name="image_path">
      <option value="">بدون تغيير / بدون صورة</option>
      <?php foreach ($media as $m): ?>
        <option value="<?= e($m['path']) ?>"<?= $editing['image'] === $m['path'] ? ' selected' : '' ?>><?= e($m['name']) ?> (<?= e(human_size($m['bytes'])) ?>)</option>
      <?php endforeach; ?>
    </select>
    <?php if (!empty($editing['image'])): ?>
      <div class="cur">
        <img class="preview" src="<?= e(admin_img($editing['image'])) ?>" alt="">
        <label style="margin:0"><input type="checkbox" name="remove_image" value="1"> حذف الصورة</label>
      </div>
    <?php endif; ?>

    <label for="it_image2">الصورة الثانية (تظهر بعد النص)</label>
    <input id="it_image2" name="image2" type="file" accept="image/jpeg,image/png,image/gif,image/webp">
    <select name="image2_path">
      <option value="">بدون تغيير / بدون صورة</option>
      <?php foreach ($media as $m): ?>
        <option value="<?= e($m['path']) ?>"<?= $editing['image2'] === $m['path'] ? ' selected' : '' ?>><?= e($m['name']) ?> (<?= e(human_size($m['bytes'])) ?>)</option>
      <?php endforeach; ?>
    </select>
    <?php if (!empty($editing['image2'])): ?>
      <div class="cur">
        <img class="preview" src="<?= e(admin_img($editing['image2'])) ?>" alt="">
        <label style="margin:0"><input type="checkbox" name="remove_image2" value="1"> حذف الصورة</label>
      </div>
    <?php endif; ?>

    <label for="it_caption">وصف الصورة الثانية</label>
    <input id="it_caption" name="caption" type="text" value="<?= e($editing['caption']) ?>" maxlength="255" placeholder="سطر صغير تحت الصورة">

    <label for="it_body2">نص بعد الصورة الثانية (كل سطر يظهر كفقرة)</label>
    <textarea id="it_body2" name="body2" style="min-height:90px"><?= e($editing['body2']) ?></textarea>

    <div class="two">
      <div>
        <label for="it_link">رابط الزر (اختياري)</label>
        <input id="it_link" name="link_url" type="url" value="<?= e($editing['link_url']) ?>" maxlength="500" dir="ltr" placeholder="https://...">
        <p class="hint">بدون رابط لا يظهر الزر.</p>
      </div>
      <div>
        <label for="it_button">نص الزر</label>
        <input id="it_button" name="button_label" type="text" value="<?= e($editing['button_label']) ?>" maxlength="120" placeholder="افتح الرابط">
      </div>
    </div>

    <label for="item_sort">الترتيب</label>
    <input id="item_sort" name="sort_order" type="number" value="<?= (int) $editing['sort_order'] ?>" step="1">

    <?php link_field('item', (int) $editing['id'], $editing['id'] ? base_url('item.php?id=' . (int) $editing['id']) : '', 'card-name'); ?>

    <div class="row">
      <button class="btn" type="submit"><?= $editing['id'] ? 'حفظ العنصر' : 'إضافة العنصر' ?></button>
      <?php if ($editing['id']): ?>
        <a class="btn g" href="frame.php?id=<?= $id ?>">إلغاء التعديل</a>
      <?php endif; ?>
    </div>
  </form>
<?php endif; ?>

<?php admin_footer(); ?>
