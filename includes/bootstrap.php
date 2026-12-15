<?php
/**
 * Tasdaq w Ansar - shared bootstrap.
 *
 * Loads config.php, opens the database connection and defines the small set of
 * helpers the pages use (escaping, URLs, settings, sessions, CSRF, uploads).
 * No Composer, no build step: plain PHP 8.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

$config_path = APP_ROOT . '/config.php';
if (!is_file($config_path)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "config.php is missing.\n\nCopy config.sample.php to config.php, fill in the database details, then reload.\n";
    exit;
}

/** @var array<string,mixed> $CONFIG */
$CONFIG = require $config_path;

date_default_timezone_set((string) ($CONFIG['timezone'] ?? 'Africa/Cairo'));

require_once __DIR__ . '/sanitize.php';

/** SQL condition for an article a visitor is allowed to see right now. */
function visible_sql(string $alias = ''): string
{
    $p = $alias === '' ? '' : $alias . '.';
    return $p . "status IN ('published','scheduled') AND (" . $p . 'publish_at IS NULL OR ' . $p . 'publish_at <= NOW())';
}

/** The blocks of the front page, in the order the admin chose. */
const BLOCK_KEYS = ['hero', 'frames', 'latest', 'sections'];

/* ---------------------------------------------------------------------
   Database
   --------------------------------------------------------------------- */

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    global $CONFIG;
    $db  = $CONFIG['db'] ?? [];
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        (string) ($db['host'] ?? 'localhost'),
        (int) ($db['port'] ?? 3306),
        (string) ($db['name'] ?? '')
    );
    $pdo = new PDO($dsn, (string) ($db['user'] ?? ''), (string) ($db['pass'] ?? ''), [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    // Make NOW() in MySQL agree with the site's timezone, so a scheduled post
    // opens at the hour the admin typed and not two hours off. The numeric
    // offset always works, even when the host has no timezone tables loaded.
    try {
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    } catch (Throwable $e) {
        // A host that refuses it still works; times then follow the server.
    }
    return $pdo;
}

/** True when the tables exist and are reachable. */
function db_ready(): bool
{
    try {
        db()->query('SELECT 1 FROM settings LIMIT 1');
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/* ---------------------------------------------------------------------
   Output and URLs
   --------------------------------------------------------------------- */

/** Escape anything that goes into HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Absolute path of the app from the domain root, without a trailing slash.
 * Works when the site sits at /  or in a subfolder such as /tasdaq/.
 */
function base_url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $dir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/')));
        if (basename($dir) === 'admin') {
            $dir = dirname($dir);
        }
        $base = rtrim($dir, '/');
        if ($base === '.' || $base === '\\') {
            $base = '';
        }
    }
    return $base . '/' . ltrim($path, '/');
}

/** Convert a stored site image path into a stable URL from any page depth. */
function public_image_url(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    if (preg_match('#^https://#i', $path)) {
        return $path;
    }
    $path = ltrim(str_replace('\\', '/', $path), '/');
    if (!safe_image($path)) {
        return '';
    }
    $segments = array_map('rawurlencode', explode('/', $path));
    return base_url(implode('/', $segments));
}

function redirect(string $path): never
{
    header('Location: ' . base_url($path));
    exit;
}

/* ---------------------------------------------------------------------
   Settings (hero text, Telegram link, ...)
   --------------------------------------------------------------------- */

/** @return array<string,string> */
function settings(bool $reload = false): array
{
    static $cache = null;
    if ($cache === null || $reload) {
        $cache = [];
        try {
            foreach (db()->query('SELECT name, value FROM settings') as $row) {
                $cache[(string) $row['name']] = (string) $row['value'];
            }
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    return $cache;
}

function setting(string $name, string $default = ''): string
{
    $all = settings();
    return isset($all[$name]) && trim($all[$name]) !== '' ? $all[$name] : $default;
}

function save_setting(string $name, string $value): void
{
    $stmt = db()->prepare(
        'INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)'
    );
    $stmt->execute([$name, $value]);
}

/* ---------------------------------------------------------------------
   Session, CSRF, login
   --------------------------------------------------------------------- */

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $https,
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('tasdaq_sid');
    session_start();
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    start_session();
    $sent = $_POST['csrf'] ?? '';
    $kept = $_SESSION['csrf'] ?? '';
    if (!is_string($sent) || $sent === '' || !is_string($kept) || $kept === '' || !hash_equals($kept, $sent)) {
        http_response_code(419);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Invalid or expired form token. Go back, reload the page and try again.";
        exit;
    }
}

function admin_logged_in(): bool
{
    start_session();
    if (empty($_SESSION['admin'])) {
        return false;
    }
    // End an unattended admin session after 30 seconds without a request.
    $now  = time();
    $last = (int) ($_SESSION['last_seen'] ?? $now);
    if ($now - $last > 30) {
        logout_admin();
        return false;
    }
    $_SESSION['last_seen'] = $now;
    return true;
}

function admin_no_cache_headers(): void
{
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private');
    header('Pragma: no-cache');
    header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
}

function require_admin(): void
{
    admin_no_cache_headers();
    if (!admin_logged_in()) {
        redirect('admin/login.php');
    }
}

/** The stored hash of the single admin login, or null before installation. */
function admin_hash(): ?string
{
    try {
        $row = db()->query('SELECT password_hash FROM admin_user ORDER BY id ASC LIMIT 1')->fetch();
    } catch (Throwable $e) {
        return null;
    }
    return $row ? (string) $row['password_hash'] : null;
}

function set_admin_password(string $password): void
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    db()->prepare('DELETE FROM admin_user')->execute();
    db()->prepare('INSERT INTO admin_user (id, password_hash, created_at) VALUES (1, ?, NOW())')
        ->execute([$hash]);
}

/** @return array{ok:bool,wait:int} */
/** Where the wrong-password log for one IP lives (a dotfile the web cannot serve). */
function login_attempts_file(string $ip): string
{
    return __DIR__ . '/../data/.login-' . sha1($ip) . '.txt';
}

/** Seconds this IP must wait, or 0 when it may try now (10 wrong tries / 15 minutes). */
function login_wait_for(string $ip): int
{
    $file = login_attempts_file($ip);
    if (!is_file($file)) {
        return 0;
    }
    $now  = time();
    $hits = [];
    foreach (preg_split('/\s+/', trim((string) @file_get_contents($file))) as $t) {
        if ($t !== '' && (int) $t > $now - 900) {
            $hits[] = (int) $t;
        }
    }
    if (count($hits) >= 10) {
        return max(1, 900 - ($now - min($hits)));
    }
    return 0;
}

/** Remember one wrong password for this IP. */
function login_note_failure(string $ip): void
{
    $file = login_attempts_file($ip);
    $now  = time();
    $hits = [];
    if (is_file($file)) {
        foreach (preg_split('/\s+/', trim((string) @file_get_contents($file))) as $t) {
            if ($t !== '' && (int) $t > $now - 900) {
                $hits[] = (int) $t;
            }
        }
    }
    $hits[] = $now;
    @file_put_contents($file, implode(' ', array_slice($hits, -20)), LOCK_EX);
}

function login_clear_failures(string $ip): void
{
    @unlink(login_attempts_file($ip));
}

function try_admin_login(string $password): array
{
    start_session();
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $ip_wait = login_wait_for($ip);
    if ($ip_wait > 0) {
        return ['ok' => false, 'wait' => $ip_wait];
    }
    $fails = (int) ($_SESSION['login_fails'] ?? 0);
    $until = (int) ($_SESSION['login_until'] ?? 0);
    if ($until > time()) {
        return ['ok' => false, 'wait' => $until - time()];
    }
    $hash = admin_hash();
    if ($hash !== null && $password !== '' && password_verify($password, $hash)) {
        session_regenerate_id(true);
        $_SESSION['admin']   = true;
        $_SESSION['csrf']    = bin2hex(random_bytes(32));
        $_SESSION['login_fails'] = 0;
        $_SESSION['last_seen']   = time();
        login_clear_failures($ip);
        return ['ok' => true, 'wait' => 0];
    }
    login_note_failure($ip);
    $_SESSION['login_fails'] = $fails + 1;
    if ($fails + 1 >= 5) {
        // Slow down guessing: five wrong tries cost a minute.
        $_SESSION['login_until'] = time() + 60;
        $_SESSION['login_fails'] = 0;
    }
    return ['ok' => false, 'wait' => 0];
}

function logout_admin(): void
{
    start_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'] ?: '/',
            'domain'   => $p['domain'] ?? '',
            'secure'   => (bool) ($p['secure'] ?? false),
            'httponly' => (bool) ($p['httponly'] ?? true),
            'samesite' => $p['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}

/* ---------------------------------------------------------------------
   Flash messages (one message survives one redirect)
   --------------------------------------------------------------------- */

function flash(string $kind, string $message): void
{
    start_session();
    $_SESSION['flash'] = ['kind' => $kind, 'message' => $message];
}

/** @return array{kind:string,message:string}|null */
function take_flash(): ?array
{
    start_session();
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($f) ? $f : null;
}

/* ---------------------------------------------------------------------
   Images
   --------------------------------------------------------------------- */

function upload_max_bytes(): int
{
    global $CONFIG;
    return (int) ($CONFIG['uploads']['max_bytes'] ?? 4 * 1024 * 1024);
}

/**
 * Validates and stores one uploaded image. Returns the stored path
 * ("uploads/abc123.jpg") or null when no file was sent.
 *
 * @param array<string,mixed> $file one entry of $_FILES
 * @throws RuntimeException with a short code when the file is not acceptable
 */
function handle_image_upload(array $file): ?string
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('upload_error');
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > upload_max_bytes()) {
        throw new RuntimeException('too_large');
    }
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new RuntimeException('upload_error');
    }

    $original = (string) ($file['name'] ?? '');
    $ext      = strtolower(pathinfo($original, PATHINFO_EXTENSION));

    // Allowed extension -> image type reported by getimagesize()
    $allowed = [
        'jpg'  => IMAGETYPE_JPEG,
        'jpeg' => IMAGETYPE_JPEG,
        'png'  => IMAGETYPE_PNG,
        'gif'  => IMAGETYPE_GIF,
        'webp' => IMAGETYPE_WEBP,
    ];
    $mime_allowed = [
        IMAGETYPE_JPEG => ['image/jpeg', 'image/pjpeg'],
        IMAGETYPE_PNG  => ['image/png', 'image/x-png'],
        IMAGETYPE_GIF  => ['image/gif'],
        IMAGETYPE_WEBP => ['image/webp'],
    ];

    if (!isset($allowed[$ext])) {
        throw new RuntimeException('bad_extension');
    }
    $info = @getimagesize($tmp);
    if (!$info || !isset($info[2]) || $info[2] !== $allowed[$ext]) {
        throw new RuntimeException('bad_image');
    }
    $mime = '';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = (string) $finfo->file($tmp);
    }
    if ($mime !== '' && !in_array($mime, $mime_allowed[$allowed[$ext]], true)) {
        throw new RuntimeException('bad_mime');
    }

    $dir = APP_ROOT . '/uploads';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('no_folder');
    }
    $name = bin2hex(random_bytes(12)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($tmp, $dest)) {
        throw new RuntimeException('move_failed');
    }
    @chmod($dest, 0644);
    return 'uploads/' . $name;
}

/** Human message for an upload error code (Arabic, as the admin is Arabic). */
function upload_error_message(string $code): string
{
    $map = [
        'too_large'     => 'الصورة أكبر من الحد المسموح (4 ميجابايت).',
        'bad_extension' => 'امتداد الصورة غير مسموح. استخدم jpg أو png أو gif أو webp.',
        'bad_image'     => 'الملف ليس صورة صالحة أو أن امتداده لا يطابق محتواه.',
        'bad_mime'      => 'نوع الملف لا يطابق صورة مسموحة.',
        'no_folder'     => 'تعذّر إنشاء مجلد uploads. أنشئه من لوحة الاستضافة واضبط صلاحياته.',
        'move_failed'   => 'تعذّر حفظ الصورة على السيرفر. تحقق من صلاحيات مجلد uploads.',
        'upload_error'  => 'فشل رفع الملف. جرّب صورة أصغر أو أعد المحاولة.',
    ];
    return $map[$code] ?? 'فشل رفع الصورة.';
}

/** Removes a stored upload (only inside uploads/). */
function delete_image_file(?string $path): void
{
    if (!$path) {
        return;
    }
    $path = ltrim(str_replace('\\', '/', $path), '/');
    if (!str_starts_with($path, 'uploads/')) {
        return;
    }
    $name = basename($path);
    if ($name === '' || $name === '.' || $name === '..') {
        return;
    }
    $file = APP_ROOT . '/uploads/' . $name;
    if (is_file($file)) {
        @unlink($file);
    }
}

/**
 * Escapes text and keeps its line breaks, as one paragraph per blank-line block.
 * Used for the plain-text mode of an article and for frame bodies.
 */
function paragraphs(?string $text): string
{
    $text = trim((string) $text);
    if ($text === '') {
        return '';
    }
    $blocks = preg_split('/\n\s*\n/', $text) ?: [];
    $out    = '';
    foreach ($blocks as $block) {
        $out .= '<p>' . nl2br(e(trim($block)), false) . '</p>' . "\n";
    }
    return $out;
}

/* ---------------------------------------------------------------------
   Front-page blocks
   --------------------------------------------------------------------- */

/** @return string[] block keys in the order the admin picked */
function block_order(): array
{
    $raw   = setting('block_order', 'hero,frames,latest,sections');
    $order = [];
    foreach (explode(',', $raw) as $key) {
        $key = trim($key);
        if (in_array($key, BLOCK_KEYS, true) && !in_array($key, $order, true)) {
            $order[] = $key;
        }
    }
    foreach (BLOCK_KEYS as $key) {
        if (!in_array($key, $order, true)) {
            $order[] = $key;
        }
    }
    return $order;
}

function block_limit(string $name, int $default, int $max = 30): int
{
    $value = (int) setting($name, (string) $default);
    if ($value < 1) {
        return $default;
    }
    return min($value, $max);
}

/* ---------------------------------------------------------------------
   Media library
   --------------------------------------------------------------------- */

/**
 * Every image file in uploads/, newest first.
 *
 * @return array<int,array{path:string,name:string,bytes:int,mtime:int}>
 */
function media_files(): array
{
    $dir = APP_ROOT . '/uploads';
    $out = [];
    if (!is_dir($dir)) {
        return $out;
    }
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    foreach (scandir($dir) ?: [] as $name) {
        if ($name === '.' || $name === '..' || str_starts_with($name, '.')) {
            continue;
        }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            continue;
        }
        $file = $dir . '/' . $name;
        if (!is_file($file)) {
            continue;
        }
        $out[] = [
            'path'  => 'uploads/' . $name,
            'name'  => $name,
            'bytes' => (int) filesize($file),
            'mtime' => (int) filemtime($file),
        ];
    }
    usort($out, static fn (array $a, array $b): int => $b['mtime'] <=> $a['mtime']);
    return $out;
}

/**
 * Where a stored image is used, so deleting it is never a surprise.
 *
 * @return array{articles:array,frames:array}
 */
function media_usage(string $path): array
{
    $usage = ['articles' => [], 'frames' => [], 'items' => []];
    try {
        $stmt = db()->prepare('SELECT id, title FROM articles WHERE image = ? OR body LIKE ? LIMIT 50');
        $stmt->execute([$path, '%' . $path . '%']);
        $usage['articles'] = $stmt->fetchAll();

        $stmt = db()->prepare('SELECT id, title FROM frames WHERE image = ? OR body LIKE ? LIMIT 50');
        $stmt->execute([$path, '%' . $path . '%']);
        $usage['frames'] = $stmt->fetchAll();

        $stmt = db()->prepare(
            'SELECT i.id, i.heading, i.frame_id, f.title AS frame_title
               FROM frame_items i
               LEFT JOIN frames f ON f.id = i.frame_id
              WHERE i.image = ? OR i.image2 = ? OR i.body LIKE ? OR i.body2 LIKE ?
              LIMIT 50'
        );
        $stmt->execute([$path, $path, '%' . $path . '%', '%' . $path . '%']);
        $usage['items'] = $stmt->fetchAll();
    } catch (Throwable $e) {
        // leave empty
    }
    return $usage;
}

function human_size(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024) . ' KB';
    }
    return $bytes . ' B';
}

/** "2026-12-08 21:30" for display, from a MySQL datetime. */
function format_dt(?string $value, string $format = 'Y-m-d H:i'): string
{
    if (!$value) {
        return '';
    }
    $ts = strtotime($value);
    return $ts ? date($format, $ts) : (string) $value;
}

/* ---------------------------------------------------------------------
   Articles and sections
   --------------------------------------------------------------------- */

/** Sections that have at least one article a visitor can see, in admin order. */
function sections_with_articles(): array
{
    try {
        $sql = 'SELECT s.id, s.name, s.slug, s.sort_order, COUNT(a.id) AS total
                  FROM sections s
                  JOIN articles a ON a.section_id = s.id
                 WHERE ' . visible_sql('a') . '
                 GROUP BY s.id, s.name, s.slug, s.sort_order
                 ORDER BY s.sort_order ASC, s.id ASC';
        return db()->query($sql)->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

/* ---------------------------------------------------------------------
   Frames and the items inside them
   --------------------------------------------------------------------- */

/**
 * Every frame item, grouped by frame id, in the order the admin set.
 * The site is small, so one query for all of them is cheaper than a query
 * per frame on the front page.
 *
 * @return array<int,array<int,array<string,mixed>>>
 */
function frame_items_by_frame(): array
{
    $out = [];
    try {
        $rows = db()->query(
            'SELECT * FROM frame_items ORDER BY frame_id ASC, sort_order ASC, id ASC'
        )->fetchAll();
    } catch (Throwable $e) {
        return $out;
    }
    foreach ($rows as $row) {
        $out[(int) $row['frame_id']][] = $row;
    }
    return $out;
}

/** The items of one frame, in order. */
function frame_items(int $frame_id): array
{
    try {
        $stmt = db()->prepare(
            'SELECT * FROM frame_items WHERE frame_id = ? ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute([$frame_id]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

/** A link the admin typed for a frame button, or '' when it is not http(s). */
function frame_link(?string $url): string
{
    $url = trim((string) $url);
    if ($url === '' || !preg_match('#^https?://#i', $url) || !safe_link($url)) {
        return '';
    }
    return $url;
}

/** Text of a frame item split into paragraphs, escaped (one paragraph per line). */
function item_paragraphs(?string $text): string
{
    $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $text));
    if ($text === '') {
        return '';
    }
    $out = '';
    foreach (preg_split('/\n\s*/', $text) ?: [] as $line) {
        $line = trim($line);
        if ($line !== '') {
            $out .= '<p>' . e($line) . '</p>' . "\n";
        }
    }
    return $out;
}

/** All sections in admin order (used by the admin screens). */
function all_sections(): array
{
    try {
        return db()->query('SELECT id, name, slug, sort_order FROM sections ORDER BY sort_order ASC, id ASC')->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * The body of an article as HTML safe to print: stored HTML is sanitised again
 * on the way out, stored plain text is escaped and keeps its line breaks.
 */
function article_body_html(array $article): string
{
    if (($article['body_format'] ?? 'html') === 'text') {
        return paragraphs((string) $article['body']);
    }
    return sanitize_html((string) $article['body']);
}

/** Short text for cards and meta tags. */
function article_excerpt(array $article, int $limit = 220): string
{
    $custom = trim((string) ($article['excerpt'] ?? ''));
    if ($custom !== '') {
        return plain_text($custom, $limit);
    }
    return plain_text((string) $article['body'], $limit);
}

/** Where an article lives on the site. */
function article_url(array $article): string
{
    return 'article.php?slug=' . rawurlencode((string) $article['slug']);
}

/* ---------------------------------------------------------------------
   Page links: one editable word per page (روابط الصفحات)

   Every page of the site can be opened by a short word of its own, such as
   /accounts or /my-page. The word lives in the `page_links` table. When the
   admin changes a word the old one stays in the table as an alias, so a link
   that was already sent still works and sends the visitor to the new word.
   --------------------------------------------------------------------- */

/** Words that already mean something on this site, so they cannot be a page link. */
function reserved_link_words(): array
{
    static $list = null;
    if ($list === null) {
        $list = [
            'admin', 'assets', 'data', 'images', 'includes', 'templates', 'uploads',
            'index', 'item', 'frame', 'article', 'section', 'search', 'style',
            'script', 'dynamic', 'translate', 'config', 'install', 'upgrade',
            'favicon', 'accounts', 'boycott',
        ];
        // The words the two built-in pages answer to right now (and their older
        // ones) belong to those pages too, so no other page may take them.
        foreach (['link_accounts', 'link_boycott'] as $key) {
            $words = page_slug_list(setting($key, '') . ',' . setting($key . '_alias', ''));
            foreach ($words as $word) {
                if ($word !== '' && !in_array($word, $list, true)) {
                    $list[] = $word;
                }
            }
        }
    }
    return $list;
}

/** The page kinds that get a link word, in the order the admin lists them. */
function page_link_types(): array
{
    return [
        'frame'   => 'الإطارات',
        'item'    => 'البطاقات داخل الإطارات',
        'section' => 'الأقسام',
        'article' => 'المقالات',
    ];
}

/** Creates the `page_links` table the first time it is needed. */
function page_links_ready(): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    try {
        db()->query('SELECT 1 FROM page_links LIMIT 1');
        $ready = true;
    } catch (Throwable $e) {
        try {
            db()->exec(
                'CREATE TABLE IF NOT EXISTS `page_links` (
                  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `target_type` VARCHAR(16) NOT NULL,
                  `target_id`   INT UNSIGNED NOT NULL,
                  `word`        VARCHAR(64) NOT NULL,
                  `is_current`  TINYINT(1) NOT NULL DEFAULT 1,
                  `created_at`  DATETIME NOT NULL,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `uq_page_links_word` (`word`),
                  KEY `idx_page_links_target` (`target_type`, `target_id`, `is_current`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            $ready = true;
        } catch (Throwable $e2) {
            $ready = false;
        }
    }
    return $ready;
}

/** Every word of one page: the current one first, then the older ones. */
function page_link_rows(string $type, int $id): array
{
    if (!page_links_ready()) {
        return [];
    }
    try {
        $stmt = db()->prepare(
            'SELECT word, is_current FROM page_links
              WHERE target_type = ? AND target_id = ?
              ORDER BY is_current DESC, id DESC'
        );
        $stmt->execute([$type, $id]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

/** The word a page answers to right now, or '' when it has none yet. */
function page_link_current(string $type, int $id): string
{
    foreach (page_link_rows($type, $id) as $row) {
        if ((int) $row['is_current'] === 1) {
            return (string) $row['word'];
        }
    }
    return '';
}

/** The full address of a page: its own word, or $fallback when it has none. */
function page_link_url(string $type, int $id, string $fallback = ''): string
{
    $word = page_link_current($type, $id);
    if ($word !== '') {
        return base_url($word);
    }
    return $fallback !== '' ? $fallback : base_url('');
}

/** The table row of a word, whatever state it is in, or null when no page has it. */
function page_link_row(string $word): ?array
{
    if (!page_links_ready()) {
        return null;
    }
    $word = page_slug($word, '');
    if ($word === '') {
        return null;
    }
    try {
        $stmt = db()->prepare('SELECT target_type, target_id, word, is_current FROM page_links WHERE word = ? LIMIT 1');
        $stmt->execute([$word]);
        $row = $stmt->fetch();
        return $row ? $row : null;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Which page a word opens, or null when no page answers to it.
 * An old link that the admin switched off answers to nothing, so the address
 * gets the same 404 as any address that belongs to no page.
 */
function page_link_find(string $word): ?array
{
    $word = page_slug($word, '');
    if ($word === '' || link_is_off($word)) {
        return null;
    }
    return page_link_row($word);
}

/** The other page that already uses a word, or null when the word is free. */
function page_link_owner(string $word, string $type, int $id): ?array
{
    $hit = page_link_row($word);
    if ($hit === null) {
        return null;
    }
    if ((string) $hit['target_type'] === $type && (int) $hit['target_id'] === $id) {
        return null;
    }
    return $hit;
}

/**
 * Gives a page a new link word. The word it had stays as an alias that
 * redirects, so nothing that was already shared breaks.
 * Returns an error message for the admin, or null when it saved.
 */
function page_link_set(string $type, int $id, string $word): ?string
{
    if (!page_links_ready()) {
        return 'جدول الروابط غير جاهز. حدّث الصفحة وحاول مرة أخرى.';
    }
    $word = page_slug($word, '');
    if ($word === '') {
        return 'كلمة الرابط يجب أن تحتوي حروفًا إنجليزية أو أرقامًا، مثل: my-page';
    }
    if (mb_strlen($word) < 2) {
        return 'كلمة الرابط قصيرة جدًا.';
    }
    if (in_array($word, reserved_link_words(), true)) {
        return 'الكلمة «' . $word . '» محجوزة لصفحة أخرى في الموقع. اختر كلمة غيرها.';
    }
    if (page_link_owner($word, $type, $id) !== null) {
        return 'الكلمة «' . $word . '» مستخدمة بالفعل في صفحة أخرى. اختر كلمة غيرها.';
    }
    if (page_link_current($type, $id) === $word) {
        return null;
    }
    try {
        db()->beginTransaction();
        db()->prepare('UPDATE page_links SET is_current = 0 WHERE target_type = ? AND target_id = ? AND is_current = 1')
            ->execute([$type, $id]);
        $find = db()->prepare('SELECT id FROM page_links WHERE word = ? LIMIT 1');
        $find->execute([$word]);
        $row = $find->fetch();
        if ($row) {
            db()->prepare('UPDATE page_links SET is_current = 1 WHERE id = ?')->execute([(int) $row['id']]);
        } else {
            db()->prepare('INSERT INTO page_links (target_type, target_id, word, is_current, created_at) VALUES (?, ?, ?, 1, NOW())')
                ->execute([$type, $id, $word]);
        }
        db()->commit();
    } catch (Throwable $e) {
        try {
            db()->rollBack();
        } catch (Throwable $e2) {
        }
        return 'تعذّر حفظ الرابط: ' . $e->getMessage();
    }
    // A word that becomes the page's address always works, even if the admin had
    // switched it off while it was only an old link.
    if (link_is_off($word)) {
        link_off_set($word, false);
    }
    return null;
}

/**
 * Makes sure a page has a link word, creating one from $suggested when it has
 * none. Used when a page is created, so every new page has its own link at once.
 */
function page_link_ensure(string $type, int $id, string $suggested, string $prefix = ''): string
{
    $current = page_link_current($type, $id);
    if ($current !== '') {
        return $current;
    }
    $base = page_slug($suggested, '');
    if ($base === '') {
        $base = page_slug($prefix !== '' ? $prefix : 'page', '') . '-' . $id;
    }
    $word = $base;
    $n = 2;
    while ($n < 200) {
        $free = !in_array($word, reserved_link_words(), true) && page_link_owner($word, $type, $id) === null;
        if ($free) {
            break;
        }
        $word = $base . '-' . $n;
        $n++;
    }
    return page_link_set($type, $id, $word) === null ? $word : '';
}

/** Drops every word of a page that no longer exists. */
function page_link_forget(string $type, int $id): void
{
    if (!page_links_ready()) {
        return;
    }
    try {
        db()->prepare('DELETE FROM page_links WHERE target_type = ? AND target_id = ?')->execute([$type, $id]);
    } catch (Throwable $e) {
    }
}

/**
 * The page a word opens, with the row a page script needs: type, id, slug.
 * Returns null when the word belongs to no page.
 */
function page_link_target(string $word): ?array
{
    $hit = page_link_find($word);
    if ($hit === null || (int) $hit['is_current'] !== 1) {
        return null;
    }
    $type = (string) $hit['target_type'];
    $id   = (int) $hit['target_id'];
    $slug = '';
    if ($type === 'article' || $type === 'section') {
        try {
            $stmt = db()->prepare('SELECT slug FROM ' . ($type === 'article' ? 'articles' : 'sections') . ' WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $slug = (string) ($stmt->fetchColumn() ?: '');
        } catch (Throwable $e) {
            $slug = '';
        }
    }
    return ['type' => $type, 'id' => $id, 'slug' => $slug];
}

/* ---------------------------------------------------------------------
   Old links: on or off (تشغيل وتعطيل الرابط القديم)

   When a page gets a new word, the word it had stays as an old link that
   sends the visitor on to the new one. The admin can switch any of those old
   links off: the address then gets the same "not found" page as an address
   that belongs to nothing, and switching it on again brings the redirect
   back. A page's current word is its own address, so it is never switched
   off from here.
   --------------------------------------------------------------------- */

/** Creates the `link_disabled` table the first time it is needed. */
function link_off_ready(): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    try {
        db()->query('SELECT 1 FROM link_disabled LIMIT 1');
        $ready = true;
    } catch (Throwable $e) {
        try {
            db()->exec(
                'CREATE TABLE IF NOT EXISTS `link_disabled` (
                  `word`       VARCHAR(64) NOT NULL,
                  `created_at` DATETIME NOT NULL,
                  PRIMARY KEY (`word`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            $ready = true;
        } catch (Throwable $e2) {
            $ready = false;
        }
    }
    return $ready;
}

/** Every old link the admin switched off, as word => true. */
function link_off_words(bool $reload = false): array
{
    static $set = null;
    if ($set !== null && !$reload) {
        return $set;
    }
    $set = [];
    if (link_off_ready()) {
        try {
            foreach (db()->query('SELECT word FROM link_disabled') as $row) {
                $set[(string) $row['word']] = true;
            }
        } catch (Throwable $e) {
            $set = [];
        }
    }
    return $set;
}

/** Is this word an old link that the admin switched off? */
function link_is_off(string $word): bool
{
    $word = page_slug($word, '');
    if ($word === '') {
        return false;
    }
    $off = link_off_words();
    return isset($off[$word]);
}

/**
 * Switches one old link off or on.
 * Returns an error message for the admin, or null when it saved.
 */
function link_off_set(string $word, bool $off): ?string
{
    $word = page_slug($word, '');
    if ($word === '') {
        return 'الرابط غير صالح.';
    }
    if (!link_off_ready()) {
        return 'جدول الروابط غير جاهز. حدّث الصفحة وحاول مرة أخرى.';
    }
    try {
        if ($off) {
            db()->prepare('INSERT IGNORE INTO link_disabled (word, created_at) VALUES (?, NOW())')->execute([$word]);
        } else {
            db()->prepare('DELETE FROM link_disabled WHERE word = ?')->execute([$word]);
        }
    } catch (Throwable $e) {
        return 'تعذّر حفظ حالة الرابط: ' . $e->getMessage();
    }
    link_off_words(true);
    return null;
}

/**
 * Every word that opens one of the two built-in pages: the current word first,
 * then the old words that are still switched on.
 *
 * @return string[]
 */
function builtin_link_words(string $key, string $default): array
{
    $current = page_slug(setting($key, $default), $default);
    $words   = [$current];
    foreach (page_slug_list(setting($key . '_alias', '')) as $word) {
        if ($word !== $current && !link_is_off($word)) {
            $words[] = $word;
        }
    }
    return array_values(array_unique($words));
}


/* ---------------------------------------------------------------------
   عدّاد الزيارات — صور الأفاتار (بطاقات الإطارات)
   ---------------------------------------------------------------------
   Each card keeps a count of the people who opened it or copied from it.
   One visitor is one browser (a cookie), so refreshing does not inflate the
   number and the same person is counted once per card. The site shows the
   number under the label «عدد الزيارات».
   --------------------------------------------------------------------- */

/** Creates the `item_views` table the first time it is needed. */
function item_views_ready(): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    try {
        db()->query('SELECT 1 FROM item_views LIMIT 1');
        $ready = true;
    } catch (Throwable $e) {
        try {
            db()->exec(
                'CREATE TABLE IF NOT EXISTS `item_views` (
                  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `item_id`    INT UNSIGNED NOT NULL,
                  `visitor`    CHAR(32) NOT NULL,
                  `opens`      INT UNSIGNED NOT NULL DEFAULT 0,
                  `copies`     INT UNSIGNED NOT NULL DEFAULT 0,
                  `first_seen` DATETIME NOT NULL,
                  `last_seen`  DATETIME NOT NULL,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `uq_item_views_visitor` (`item_id`, `visitor`),
                  KEY `idx_item_views_item` (`item_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            $ready = true;
        } catch (Throwable $e2) {
            $ready = false;
        }
    }
    return $ready;
}

/** The visitor's own id: a long-lived cookie, so one person counts once. */
function item_visitor_id(): string
{
    $cookie = (string) ($_COOKIE['tv'] ?? '');
    if (preg_match('/^[a-f0-9]{32}$/', $cookie) === 1) {
        return $cookie;
    }
    try {
        $id = bin2hex(random_bytes(16));
    } catch (Throwable $e) {
        $id = md5(uniqid('tv', true));
    }
    if (!headers_sent()) {
        setcookie('tv', $id, [
            'expires'  => time() + 31536000,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
    }
    $_COOKIE['tv'] = $id;
    return $id;
}

/** A card was opened or copied: note the visit and return the people count. */
function item_visit(int $item_id, string $kind = 'open'): int
{
    if ($item_id <= 0 || !item_views_ready()) {
        return 0;
    }
    $visitor = item_visitor_id();
    try {
        if ($kind === 'copy') {
            db()->prepare(
                'INSERT INTO item_views (item_id, visitor, opens, copies, first_seen, last_seen)
                 VALUES (?, ?, 0, 1, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE copies = copies + 1, last_seen = NOW()'
            )->execute([$item_id, $visitor]);
        } else {
            db()->prepare(
                'INSERT INTO item_views (item_id, visitor, opens, copies, first_seen, last_seen)
                 VALUES (?, ?, 1, 0, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE opens = opens + 1, last_seen = NOW()'
            )->execute([$item_id, $visitor]);
        }
    } catch (Throwable $e) {
        return 0;
    }
    item_views_all(true);
    return item_view_count($item_id);
}

/**
 * How many people opened or copied each card: item id => number.
 *
 * @return array<int,int>
 */
function item_views_all(bool $reload = false): array
{
    static $counts = null;
    if ($counts !== null && !$reload) {
        return $counts;
    }
    $counts = [];
    if (!item_views_ready()) {
        return $counts;
    }
    try {
        foreach (db()->query('SELECT item_id, COUNT(*) AS people FROM item_views GROUP BY item_id') as $row) {
            $counts[(int) $row['item_id']] = (int) $row['people'];
        }
    } catch (Throwable $e) {
        $counts = [];
    }
    return $counts;
}

/** The number of people who opened or copied one card. */
function item_view_count(int $item_id): int
{
    return (int) (item_views_all()[$item_id] ?? 0);
}

/**
 * The «عدد الزيارات» line for one card, ready to print.
 * Pass $count when the number was just read from the visit that made it.
 */
function views_badge(int $item_id, ?int $count = null): string
{
    if ($item_id <= 0) {
        return '';
    }
    $n = $count ?? item_view_count($item_id);
    return '<span class="views-badge" data-item="' . $item_id . '">'
        . '<svg class="icon" aria-hidden="true"><use href="#i-eye"/></svg>'
        . '<span class="views-label" data-i18n="views">عدد الزيارات</span>'
        . '<b class="views-n">' . e(number_format($n)) . '</b>'
        . '</span>';
}

/** Clears the counter: one card, or every card when $item_id is 0. */
function item_views_reset(int $item_id = 0): bool
{
    if (!item_views_ready()) {
        return false;
    }
    try {
        if ($item_id > 0) {
            db()->prepare('DELETE FROM item_views WHERE item_id = ?')->execute([$item_id]);
        } else {
            db()->exec('DELETE FROM item_views');
        }
    } catch (Throwable $e) {
        return false;
    }
    item_views_all(true);
    return true;
}

/**
 * The admin's view of the counter: item id => people / opens / copies.
 *
 * @return array<int,array{people:int,opens:int,copies:int}>
 */
function item_views_detail(): array
{
    $out = [];
    if (!item_views_ready()) {
        return $out;
    }
    try {
        $sql = 'SELECT item_id, COUNT(*) AS people,
                       COALESCE(SUM(opens), 0) AS opens,
                       COALESCE(SUM(copies), 0) AS copies
                  FROM item_views
                 GROUP BY item_id';
        foreach (db()->query($sql) as $row) {
            $out[(int) $row['item_id']] = [
                'people' => (int) $row['people'],
                'opens'  => (int) $row['opens'],
                'copies' => (int) $row['copies'],
            ];
        }
    } catch (Throwable $e) {
        $out = [];
    }
    return $out;
}


/* ---------------------------------------------------------------------
   عدّاد زيارات الموقع
   ---------------------------------------------------------------------
   Every page a visitor opens is one visit. The counter keeps one row per
   person per day (hits + the visitor's id), so the numbers stay exact and
   the table stays small however long the site runs.
   --------------------------------------------------------------------- */

/** Creates the `site_visits` table the first time it is needed. */
function site_visits_ready(): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    try {
        db()->query('SELECT 1 FROM site_visits LIMIT 1');
        $ready = true;
    } catch (Throwable $e) {
        try {
            db()->exec(
                'CREATE TABLE IF NOT EXISTS `site_visits` (
                  `id`      INT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `day`     DATE NOT NULL,
                  `visitor` CHAR(32) NOT NULL,
                  `hits`    INT UNSIGNED NOT NULL DEFAULT 0,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `uq_site_visits_day_visitor` (`day`, `visitor`),
                  KEY `idx_site_visits_day` (`day`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            $ready = true;
        } catch (Throwable $e2) {
            $ready = false;
        }
    }
    return $ready;
}

/** True for crawlers, link previews and monitors: they are not people. */
function site_visitor_is_bot(): bool
{
    $ua = strtolower((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    if (trim($ua) === '') {
        return true;
    }
    $needles = [
        'bot', 'crawl', 'spider', 'slurp', 'facebookexternalhit', 'telegrambot',
        'whatsapp', 'preview', 'headless', 'phantom', 'curl', 'wget',
        'python-requests', 'python-urllib', 'go-http', 'java/', 'okhttp',
        'monitor', 'uptime', 'pingdom', 'lighthouse', 'scrapy', 'ahrefs', 'semrush',
    ];
    foreach ($needles as $needle) {
        if (strpos($ua, $needle) !== false) {
            return true;
        }
    }
    return false;
}

/** One page was opened: add it to today's numbers for this visitor. */
function site_visit_note(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        return;
    }
    if (site_visitor_is_bot() || !site_visits_ready()) {
        return;
    }
    try {
        db()->prepare(
            'INSERT INTO site_visits (day, visitor, hits) VALUES (CURDATE(), ?, 1)
             ON DUPLICATE KEY UPDATE hits = hits + 1'
        )->execute([item_visitor_id()]);
    } catch (Throwable $e) {
        // The counter must never break the page.
    }
}

/**
 * The numbers the admin reads: total visits, today, and how many different
 * people, plus the last seven days.
 *
 * @return array{total:int,today:int,today_people:int,visitors:int,days:array<int,array{day:string,hits:int,people:int}>}
 */
function site_visit_stats(): array
{
    $out = ['total' => 0, 'today' => 0, 'today_people' => 0, 'visitors' => 0, 'days' => []];
    if (!site_visits_ready()) {
        return $out;
    }
    try {
        $row = db()->query(
            'SELECT COALESCE(SUM(hits), 0) AS total, COUNT(DISTINCT visitor) AS people FROM site_visits'
        )->fetch();
        $out['total']    = (int) ($row['total'] ?? 0);
        $out['visitors'] = (int) ($row['people'] ?? 0);

        $row = db()->query(
            'SELECT COALESCE(SUM(hits), 0) AS hits, COUNT(*) AS people
               FROM site_visits WHERE day = CURDATE()'
        )->fetch();
        $out['today']        = (int) ($row['hits'] ?? 0);
        $out['today_people'] = (int) ($row['people'] ?? 0);

        $by_day = [];
        foreach (db()->query(
            'SELECT day, SUM(hits) AS hits, COUNT(*) AS people
               FROM site_visits
              WHERE day >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
              GROUP BY day'
        ) as $r) {
            $by_day[(string) $r['day']] = ['hits' => (int) $r['hits'], 'people' => (int) $r['people']];
        }
        for ($i = 6; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime('-' . $i . ' days'));
            $out['days'][] = [
                'day'    => $day,
                'hits'   => $by_day[$day]['hits'] ?? 0,
                'people' => $by_day[$day]['people'] ?? 0,
            ];
        }
    } catch (Throwable $e) {
        // keep whatever was read so far
    }
    return $out;
}

/** Clears the site visit counter back to zero. */
function site_visits_reset(): bool
{
    if (!site_visits_ready()) {
        return false;
    }
    try {
        db()->exec('DELETE FROM site_visits');
    } catch (Throwable $e) {
        return false;
    }
    return true;
}
