<?php
/**
 * Quick publish / unpublish from the lists (POST only, CSRF checked).
 * Articles move between draft and published; frames flip their flag.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/index.php');
}
csrf_check();

$type = (string) ($_POST['type'] ?? '');
$id   = (int) ($_POST['id'] ?? 0);

try {
    if ($id > 0 && $type === 'article') {
        $stmt = db()->prepare('SELECT status FROM articles WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            flash('bad', 'المقال غير موجود.');
        } elseif ($row['status'] === 'published') {
            db()->prepare("UPDATE articles SET status = 'draft', updated_at = NOW() WHERE id = ?")->execute([$id]);
            flash('ok', 'أصبح المقال مسودة.');
        } else {
            db()->prepare("UPDATE articles SET status = 'published', publish_at = NOW(), updated_at = NOW() WHERE id = ?")
                ->execute([$id]);
            flash('ok', 'تم نشر المقال الآن.');
        }
    } elseif ($id > 0 && $type === 'frame') {
        db()->prepare('UPDATE frames SET published = 1 - published, updated_at = NOW() WHERE id = ?')->execute([$id]);
        flash('ok', 'تم تغيير حالة الإطار.');
    } else {
        flash('bad', 'طلب غير صالح.');
    }
} catch (Throwable $e) {
    flash('bad', 'تعذّر التحديث: ' . $e->getMessage());
}

redirect('admin/index.php');
