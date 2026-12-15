<?php
/**
 * Delete one article or frame (POST only, CSRF checked).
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

if ($id > 0 && ($type === 'article' || $type === 'frame')) {
    $table = $type === 'article' ? 'articles' : 'frames';
    try {
        $stmt = db()->prepare('SELECT image FROM ' . $table . ' WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            if ($type === 'frame') {
                // A frame goes away completely: its items and their images go too,
                // so nothing is left behind in the database.
                $items = db()->prepare('SELECT id, image, image2 FROM frame_items WHERE frame_id = ?');
                $items->execute([$id]);
                foreach ($items->fetchAll() as $it) {
                    delete_image_file($it['image'] ?? null);
                    delete_image_file($it['image2'] ?? null);
                    page_link_forget('item', (int) $it['id']);
                }
                db()->prepare('DELETE FROM frame_items WHERE frame_id = ?')->execute([$id]);
                page_link_forget('frame', $id);
            }
            db()->prepare('DELETE FROM ' . $table . ' WHERE id = ?')->execute([$id]);
            page_link_forget($type, $id);
            delete_image_file($row['image'] ?? null);
            flash('ok', $type === 'article' ? 'تم حذف المقال.' : 'تم حذف الإطار.');
        } else {
            flash('bad', 'العنصر غير موجود.');
        }
    } catch (Throwable $e) {
        flash('bad', 'تعذّر الحذف: ' . $e->getMessage());
    }
} else {
    flash('bad', 'طلب غير صالح.');
}

redirect('admin/index.php');
