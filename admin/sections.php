<?php
/**
 * Sections: add, rename, reorder, delete.
 * Deleting a section keeps its articles, they become "بدون قسم".
 */
declare(strict_types=1);

require __DIR__ . '/inc.php';

$editing = null;
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save') {
        $id    = (int) ($_POST['id'] ?? 0);
        $name  = trim((string) ($_POST['name'] ?? ''));
        $order = (int) ($_POST['sort_order'] ?? 0);

        if ($name === '') {
            $errors[] = 'اسم القسم مطلوب.';
        } elseif (mb_strlen($name) > 120) {
            $errors[] = 'اسم القسم أطول من 120 حرفًا.';
        }

        if (!$errors) {
            try {
                if ($id > 0) {
                    $current = db()->prepare('SELECT slug FROM sections WHERE id = ?');
                    $current->execute([$id]);
                    $row = $current->fetch();
                    $slug = $row ? (string) $row['slug'] : unique_slug(db(), 'sections', $name);
                    db()->prepare('UPDATE sections SET name = ?, sort_order = ?, updated_at = NOW() WHERE id = ?')
                        ->execute([$name, $order, $id]);
                    $saved_id = $id;
                    flash('ok', 'تم حفظ القسم.');
                } else {
                    $slug = unique_slug(db(), 'sections', $name);
                    db()->prepare('INSERT INTO sections (name, slug, sort_order, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())')
                        ->execute([$name, $slug, $order]);
                    $saved_id = (int) db()->lastInsertId();
                    flash('ok', 'تمت إضافة القسم.');
                }
                // Every section gets its own link, made from its name when new.
                $link_err = save_link_word('section', $saved_id, (string) ($_POST['link_word'] ?? ''), $name);
                if ($link_err !== null) {
                    flash('bad', 'تم حفظ القسم، لكن الرابط لم يُحفظ: ' . $link_err);
                }
                redirect('admin/sections.php');
            } catch (Throwable $e) {
                $errors[] = 'تعذّر الحفظ: ' . $e->getMessage();
            }
        } else {
            $editing = ['id' => $id, 'name' => $name, 'sort_order' => $order, 'slug' => ''];
        }
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                db()->prepare('UPDATE articles SET section_id = NULL WHERE section_id = ?')->execute([$id]);
                db()->prepare('DELETE FROM sections WHERE id = ?')->execute([$id]);
                page_link_forget('section', $id);
                flash('ok', 'تم حذف القسم. مقالاته بقيت بدون قسم.');
            } catch (Throwable $e) {
                flash('bad', 'تعذّر الحذف: ' . $e->getMessage());
            }
        }
        redirect('admin/sections.php');
    }

    if ($action === 'move') {
        $id  = (int) ($_POST['id'] ?? 0);
        $dir = (string) ($_POST['dir'] ?? '');
        $list = all_sections();
        $index = null;
        foreach ($list as $i => $s) {
            if ((int) $s['id'] === $id) {
                $index = $i;
                break;
            }
        }
        if ($index !== null) {
            $swap = $dir === 'up' ? $index - 1 : $index + 1;
            if (isset($list[$swap])) {
                // Rewrite the whole order, so the numbers stay tidy.
                $ordered = $list;
                [$ordered[$index], $ordered[$swap]] = [$ordered[$swap], $ordered[$index]];
                $update = db()->prepare('UPDATE sections SET sort_order = ? WHERE id = ?');
                foreach ($ordered as $pos => $row) {
                    $update->execute([$pos, (int) $row['id']]);
                }
            }
        }
        redirect('admin/sections.php');
    }
}

if (isset($_GET['id'])) {
    $stmt = db()->prepare('SELECT id, name, slug, sort_order FROM sections WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_GET['id']]);
    $editing = $stmt->fetch() ?: null;
}

$sections = all_sections();
$counts = [];
try {
    foreach (db()->query('SELECT section_id, COUNT(*) AS total FROM articles GROUP BY section_id') as $row) {
        $counts[(int) $row['section_id']] = (int) $row['total'];
    }
} catch (Throwable $e) {
}

admin_header('الأقسام', 'sections.php');
?>

<h2>الأقسام (<?= count($sections) ?>)</h2>
<p class="hint">كل مقال ينتمي إلى قسم واحد. الأقسام التي فيها مقالات منشورة تظهر كشريط تنقل أعلى الصفحة الرئيسية.</p>

<?php foreach ($errors as $err): ?>
  <div class="flash bad"><?= e($err) ?></div>
<?php endforeach; ?>

<form class="card" method="post" action="sections.php">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">

  <label for="name"><?= $editing ? 'تعديل اسم القسم' : 'قسم جديد' ?></label>
  <input id="name" name="name" type="text" value="<?= e($editing['name'] ?? '') ?>" maxlength="120" required>

  <label for="sort_order">الترتيب (الأصغر أولًا)</label>
  <input id="sort_order" name="sort_order" type="number" value="<?= (int) ($editing['sort_order'] ?? (count($sections) + 1)) ?>" step="1">

  <?php
  $edit_id = (int) ($editing['id'] ?? 0);
  link_field('section', $edit_id, $edit_id > 0 && !empty($editing['slug']) ? base_url('section.php?slug=' . rawurlencode((string) $editing['slug'])) : '', 'section-name');
  ?>

  <div class="row">
    <button class="btn" type="submit"><?= $editing ? 'حفظ' : 'إضافة' ?></button>
    <?php if ($editing): ?>
      <a class="btn g" href="sections.php">إلغاء</a>
    <?php endif; ?>
  </div>
</form>

<?php if (!$sections): ?>
  <p><small>لا توجد أقسام بعد.</small></p>
<?php endif; ?>

<?php foreach ($sections as $i => $s): ?>
  <div class="item">
    <div class="grow">
      <strong><?= e($s['name']) ?></strong>
      <small class="path"><?= e($s['slug']) ?> · <?= (int) ($counts[(int) $s['id']] ?? 0) ?> مقال</small>
      <small class="path" dir="ltr" style="display:block;word-break:break-all"><?= e(page_link_url('section', (int) $s['id'], base_url('section.php?slug=' . rawurlencode((string) $s['slug'])))) ?></small>
    </div>
    <div class="acts">
      <form method="post" action="sections.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="move">
        <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
        <input type="hidden" name="dir" value="up">
        <button class="btn g sm" type="submit"<?= $i === 0 ? ' disabled' : '' ?>>▲</button>
      </form>
      <form method="post" action="sections.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="move">
        <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
        <input type="hidden" name="dir" value="down">
        <button class="btn g sm" type="submit"<?= $i === count($sections) - 1 ? ' disabled' : '' ?>>▼</button>
      </form>
      <a class="btn g sm" href="sections.php?id=<?= (int) $s['id'] ?>">تعديل</a>
      <a class="btn g sm" href="<?= e(page_link_url('section', (int) $s['id'], base_url('section.php?slug=' . rawurlencode((string) $s['slug'])))) ?>" target="_blank" rel="noopener">عرض</a>
      <form method="post" action="sections.php" onsubmit="return confirm('حذف القسم؟ المقالات ستبقى لكن بدون قسم.')">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
        <button class="btn d sm" type="submit">حذف</button>
      </form>
    </div>
  </div>
<?php endforeach; ?>

<?php admin_footer(); ?>
