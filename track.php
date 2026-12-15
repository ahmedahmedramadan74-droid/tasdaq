<?php
/**
 * عدّاد الزيارات: نقطة صغيرة يرسل إليها زر النسخ في البطاقة إشارة واحدة.
 * ترجع JSON: {"ok":true,"count":<عدد الناس الذين فتحوا البطاقة أو نسخوا منها>}
 *
 * The counter behind «عدد الزيارات». A copy click on a card reports here, so a
 * copy from outside the site's own pages still counts as one more person.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$id   = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$kind = (string) ($_POST['kind'] ?? 'copy');
if (!in_array($kind, ['open', 'copy'], true)) {
    $kind = 'copy';
}

if ($id <= 0) {
    http_response_code(400);
    echo '{"ok":false}';
    exit;
}

/* Only a card that really exists is counted. */
$exists = false;
try {
    $stmt = db()->prepare('SELECT 1 FROM frame_items WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $exists = (bool) $stmt->fetchColumn();
} catch (Throwable $e) {
    $exists = false;
}

if (!$exists) {
    http_response_code(404);
    echo '{"ok":false}';
    exit;
}

$count = item_visit($id, $kind);
echo json_encode(['ok' => true, 'count' => $count], JSON_UNESCAPED_UNICODE);
