<?php
/**
 * Add or edit one article: section, slug, rich text or plain text body,
 * featured image from uploads/, status (draft / scheduled / published) and
 * the SEO fields.
 */
declare(strict_types=1);

require __DIR__ . '/inc.php';

$id = (int) ($_GET['id'] ?? 0);
$article = [
    'id'               => 0,
    'section_id'       => 0,
    'title'            => '',
    'slug'             => '',
    'body'             => '',
    'body_format'      => 'html',
    'image'            => null,
    'excerpt'          => '',
    'status'           => 'draft',
    'publish_at'       => date('Y-m-d H:i:s'),
    'meta_title'       => '',
    'meta_description' => '',
];
$errors = [];
$old_slug = '';

if ($id > 0) {
    $stmt = db()->prepare('SELECT * FROM articles WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        flash('bad', 'المقال غير موجود.');
        redirect('admin/index.php');
    }
    $article = $row;
    $article['section_id'] = (int) ($article['section_id'] ?? 0);
    $old_slug = (string) $article['slug'];
}

$sections = all_sections();
$media = media_files();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $title     = trim((string) ($_POST['title'] ?? ''));
    $section_id = (int) ($_POST['section_id'] ?? 0);
    $slug_in   = trim((string) ($_POST['slug'] ?? ''));
    $excerpt   = trim((string) ($_POST['excerpt'] ?? ''));
    $body      = (string) ($_POST['body'] ?? '');
    $format    = (string) ($_POST['body_format'] ?? 'html') === 'text' ? 'text' : 'html';
    $status    = (string) ($_POST['status'] ?? 'draft');
    $publish_in = trim((string) ($_POST['publish_at'] ?? ''));
    $meta_title = trim((string) ($_POST['meta_title'] ?? ''));
    $meta_desc  = trim((string) ($_POST['meta_description'] ?? ''));
    $image      = $article['image'];

    if ($title === '') {
        $errors[] = 'العنوان مطلوب.';
    } elseif (mb_strlen($title) > 255) {
        $errors[] = 'العنوان أطول من 255 حرفًا.';
    }
    if (!in_array($status, ['draft', 'scheduled', 'published'], true)) {
        $status = 'draft';
    }
    if (mb_strlen($excerpt) > 500) {
        $errors[] = 'الوصف القصير أطول من 500 حرف.';
    }
    if (mb_strlen($meta_title) > 255) {
        $errors[] = 'عنوان SEO أطول من 255 حرفًا.';
    }
    if (mb_strlen($meta_desc) > 320) {
        $errors[] = 'وصف SEO أطول من 320 حرفًا.';
    }

    // Body: HTML is cleaned here, plain text is stored as it is.
    if ($format === 'html') {
        $body = sanitize_html($body);
        if ($body === '' && $status !== 'draft') {
            $errors[] = 'نص المقال فارغ بعد التنظيف.';
        }
    } else {
        $body = str_replace(["\r\n", "\r"], "\n", trim($body));
        if (mb_strlen($body) > 60000) {
            $errors[] = 'نص المقال طويل جدًا.';
        }
    }

    // Publish time.
    $publish_at = null;
    if ($publish_in !== '') {
        $normalized = str_replace('T', ' ', $publish_in);
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?$/', $normalized)) {
            $publish_at = strlen($normalized) === 16 ? $normalized . ':00' : $normalized;
        }
    }
    if ($status === 'scheduled' && $publish_at === null) {
        $errors[] = 'حدد وقت النشر للمقال المجدول.';
    }
    if ($status === 'published' && $publish_at === null) {
        $publish_at = date('Y-m-d H:i:s');
    }

    // Featured image: a new upload wins, then a pick from the library.
    try {
        $new_image = handle_image_upload($_FILES['image'] ?? []);
        if ($new_image !== null) {
            delete_image_file($image);
            $image = $new_image;
        }
    } catch (RuntimeException $ex) {
        $errors[] = upload_error_message($ex->getMessage());
    }
    if (isset($_POST['remove_image'])) {
        delete_image_file($image);
        $image = null;
    } elseif ($new_image === null) {
        $picked = trim((string) ($_POST['image_path'] ?? ''));
        if ($picked !== '' && $picked !== (string) $image) {
            if (preg_match('#^uploads/[A-Za-z0-9._-]+$#', $picked) && is_file(APP_ROOT . '/' . $picked)) {
                delete_image_file($image);
                $image = $picked;
            }
        }
    }

    $article['title'] = $title;
    $article['section_id'] = $section_id;
    $article['excerpt'] = $excerpt;
    $article['body'] = $body;
    $article['body_format'] = $format;
    $article['status'] = $status;
    $article['publish_at'] = $publish_at;
    $article['meta_title'] = $meta_title;
    $article['meta_description'] = $meta_desc;
    $article['image'] = $image;
    $article['slug'] = $slug_in;

    if (!$errors) {
        try {
            $slug = $slug_in === '' ? unique_slug(db(), 'articles', $title, $id > 0 ? $id : null)
                                    : unique_slug(db(), 'articles', $slug_in, $id > 0 ? $id : null);
            if ($id > 0) {
                $stmt = db()->prepare(
                    'UPDATE articles SET section_id = ?, title = ?, slug = ?, body = ?, body_format = ?,
                            image = ?, excerpt = ?, status = ?, publish_at = ?, meta_title = ?,
                            meta_description = ?, updated_at = NOW()
                      WHERE id = ?'
                );
                $stmt->execute([$section_id ?: null, $title, $slug, $body, $format, $image, $excerpt,
                    $status, $publish_at, $meta_title, $meta_desc, $id]);
                $saved_id = $id;
                flash('ok', 'تم حفظ التعديلات.');
            } else {
                $stmt = db()->prepare(
                    'INSERT INTO articles (section_id, title, slug, body, body_format, image, excerpt,
                            status, publish_at, meta_title, meta_description, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
                );
                $stmt->execute([$section_id ?: null, $title, $slug, $body, $format, $image, $excerpt,
                    $status, $publish_at, $meta_title, $meta_desc]);
                $saved_id = (int) db()->lastInsertId();
                flash('ok', $status === 'draft' ? 'تمت إضافة المقال كمسودة.' : 'تم حفظ المقال.');
            }
            /* The article's own link: made from its slug the first time, and it
               keeps following the slug until the admin gives it another word. */
            $link_word = page_link_current('article', $saved_id);
            if ($link_word === '') {
                page_link_ensure('article', $saved_id, $slug);
            } elseif ($old_slug !== '' && $link_word === $old_slug && $link_word !== $slug) {
                page_link_set('article', $saved_id, $slug);
            }
            redirect('admin/index.php');
        } catch (Throwable $e) {
            $errors[] = 'تعذّر الحفظ: ' . $e->getMessage();
        }
    }
}

$publish_value = $article['publish_at'] ? date('Y-m-d\TH:i', strtotime((string) $article['publish_at'])) : '';
$is_text_mode = ($article['body_format'] ?? 'html') === 'text';
admin_header($id > 0 ? 'تعديل مقال' : 'مقال جديد', 'index.php');
?>

<h2><?= $id > 0 ? 'تعديل مقال' : 'مقال جديد' ?></h2>

<?php foreach ($errors as $err): ?>
  <div class="flash bad"><?= e($err) ?></div>
<?php endforeach; ?>

<form class="card" method="post" enctype="multipart/form-data" action="article.php<?= $id > 0 ? '?id=' . $id : '' ?>">
  <?= csrf_field() ?>

  <label for="title">العنوان</label>
  <input id="title" name="title" type="text" value="<?= e($article['title']) ?>" maxlength="255" required>

  <div class="two">
    <div>
      <label for="section_id">القسم</label>
      <select id="section_id" name="section_id">
        <option value="0">بدون قسم</option>
        <?php foreach ($sections as $s): ?>
          <option value="<?= (int) $s['id'] ?>"<?= (int) $article['section_id'] === (int) $s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (!$sections): ?><p class="hint">لا توجد أقسام. أضفها من صفحة «الأقسام».</p><?php endif; ?>
    </div>
    <div>
      <label for="slug">الرابط (slug)</label>
      <input id="slug" name="slug" type="text" value="<?= e($article['slug']) ?>" maxlength="191" dir="ltr" placeholder="يُولَّد من العنوان إن تركته فارغًا">
      <?php if ($id > 0): ?>
        <?php link_line('article', $id, base_url(article_url($article))); ?>
        <p class="hint">هذا رابط المقال الذي ترسله. تقدر تغيّر كلمته من صفحة «الروابط» بدون تغيير الـ slug.</p>
      <?php else: ?>
        <p class="hint">كل مقال له رابط خاص به يُولَّد من العنوان، وتقدر تغيّره بعد الحفظ من صفحة «الروابط».</p>
      <?php endif; ?>
    </div>
  </div>

  <label for="excerpt">وصف قصير (يظهر في القوائم، اختياري)</label>
  <textarea id="excerpt" name="excerpt" maxlength="500" style="min-height:70px"><?= e($article['excerpt']) ?></textarea>

  <label>نص المقال</label>
  <div class="editor-modes">
    <button type="button" class="btn g sm mode on" data-mode="rich">محرر</button>
    <button type="button" class="btn g sm mode" data-mode="html">HTML</button>
    <button type="button" class="btn g sm mode" data-mode="text">نص عادي</button>
    <button type="button" class="btn g sm" id="insert-media">إدراج صورة من المكتبة</button>
  </div>

  <div id="editor-wrap">
    <div id="editor"></div>
  </div>
  <textarea id="body_source" class="source"<?= $is_text_mode ? '' : ' hidden' ?>><?= e($article['body']) ?></textarea>

  <input type="hidden" name="body" id="body_field" value="">
  <input type="hidden" name="body_format" id="body_format" value="<?= e($article['body_format']) ?>">
  <input type="hidden" id="initial_body" value="<?= e($article['body']) ?>">

  <div id="media-panel" class="media-panel" hidden>
    <div class="media-panel-head">
      <strong>اضغط صورة لإدراجها في النص</strong>
      <button type="button" class="btn g sm" id="media-close">إغلاق</button>
    </div>
    <div class="media-grid">
      <?php foreach (array_slice($media, 0, 60) as $m): ?>
        <button type="button" class="media-thumb" data-url="<?= e($m['path']) ?>" title="<?= e($m['path']) ?>">
          <img src="<?= e(admin_img($m['path'])) ?>" alt="" loading="lazy">
        </button>
      <?php endforeach; ?>
      <?php if (!$media): ?><p class="hint">لا توجد صور في المكتبة بعد. ارفع صورة من صفحة «الصور».</p><?php endif; ?>
    </div>
  </div>

  <label for="image">الصورة الرئيسية</label>
  <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/gif,image/webp">
  <p class="hint">ارفع صورة جديدة (jpg أو png أو gif أو webp، حتى 4 ميجابايت)، أو اختر من المكتبة:</p>
  <select name="image_path">
    <option value="">بدون تغيير / بدون صورة</option>
    <?php foreach ($media as $m): ?>
      <option value="<?= e($m['path']) ?>"<?= $article['image'] === $m['path'] ? ' selected' : '' ?>><?= e($m['name']) ?> (<?= e(human_size($m['bytes'])) ?>)</option>
    <?php endforeach; ?>
  </select>
  <?php if (!empty($article['image'])): ?>
    <div class="cur">
      <img class="preview" src="<?= e(admin_img($article['image'])) ?>" alt="">
      <label style="margin:0"><input type="checkbox" name="remove_image" value="1"> حذف الصورة الحالية</label>
    </div>
  <?php endif; ?>

  <div class="two">
    <div>
      <label for="status">الحالة</label>
      <select id="status" name="status">
        <option value="draft"<?= $article['status'] === 'draft' ? ' selected' : '' ?>>مسودة (غير ظاهر)</option>
        <option value="published"<?= $article['status'] === 'published' ? ' selected' : '' ?>>منشور</option>
        <option value="scheduled"<?= $article['status'] === 'scheduled' ? ' selected' : '' ?>>مجدول</option>
      </select>
    </div>
    <div>
      <label for="publish_at">وقت النشر</label>
      <input id="publish_at" name="publish_at" type="datetime-local" value="<?= e($publish_value) ?>">
      <p class="hint">المقال المجدول يظهر للزوار تلقائيًا عند هذا الوقت.</p>
    </div>
  </div>

  <label for="meta_title">عنوان SEO (اختياري)</label>
  <input id="meta_title" name="meta_title" type="text" value="<?= e($article['meta_title']) ?>" maxlength="255" placeholder="إن تركته فارغًا يُستخدم عنوان المقال">

  <label for="meta_description">وصف SEO (اختياري)</label>
  <textarea id="meta_description" name="meta_description" maxlength="320" style="min-height:70px" placeholder="إن تركته فارغًا يُستخدم أول جزء من النص"><?= e($article['meta_description']) ?></textarea>

  <div class="row">
    <button class="btn" type="submit">حفظ</button>
    <a class="btn g" href="index.php">إلغاء</a>
  </div>
</form>

<link rel="stylesheet" href="../assets/quill/quill.snow.css">
<script src="../assets/quill/quill.js"></script>
<script src="../assets/admin-editor.js"></script>

<?php admin_footer(); ?>
