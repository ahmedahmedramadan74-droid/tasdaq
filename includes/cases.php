<?php
/**
 * بلّغ عن حالة محتاجة — الحالات التي يرسلها زوار الموقع.
 *
 * A visitor describes a person who needs a donation. Nothing of what he sends
 * is ever printed on the public site: the rows live in one table and only the
 * admin area reads them, behind the admin login (admin/cases.php).
 */
declare(strict_types=1);

/** The kinds of help the form offers, in the order they appear. */
function case_help_types(): array
{
    return [
        'money'     => 'تبرع مالي',
        'food'      => 'طعام ومياه',
        'clothes'   => 'ملابس',
        'medicine'  => 'علاج ودواء',
        'housing'   => 'سكن وإيواء',
        'education' => 'تعليم ومستلزمات دراسة',
        'other'     => 'حاجة أخرى',
    ];
}

/**
 * The form's own token: a signature of the time the form was opened.
 *
 * The session cookie is not used here on purpose. A visitor filling in the form
 * may have cookies blocked, and a lost session would throw away a case he just
 * typed. The token only proves the form came from this site, and it stays valid
 * for six hours.
 */
function case_form_secret(): string
{
    static $secret = null;
    if ($secret !== null) {
        return $secret;
    }
    $secret = '';
    try {
        $stored = setting('case_form_secret', '');
        if ($stored === '' || strlen($stored) < 32) {
            $stored = bin2hex(random_bytes(24));
            save_setting('case_form_secret', $stored);
        }
        $secret = $stored;
    } catch (Throwable $e) {
        $secret = '';
    }
    return $secret;
}

/** The token printed inside the form. */
function case_form_token(): string
{
    $secret = case_form_secret();
    $stamp  = (string) time();
    if ($secret === '') {
        return '';
    }
    return $stamp . '.' . hash_hmac('sha256', $stamp, $secret);
}

/** True when the token is this site's own and not older than six hours. */
function case_form_token_ok(string $token): bool
{
    $secret = case_form_secret();
    if ($secret === '' || $token === '') {
        return false;
    }
    $parts = explode('.', $token);
    if (count($parts) !== 2 || !ctype_digit($parts[0]) || $parts[1] === '') {
        return false;
    }
    $age = time() - (int) $parts[0];
    if ($age < 0 || $age > 6 * 3600) {
        return false;
    }
    return hash_equals(hash_hmac('sha256', $parts[0], $secret), $parts[1]);
}

/** The Arabic label of one kind of help, or an empty string. */
function case_help_label(string $key): string
{
    $all = case_help_types();
    return $all[$key] ?? '';
}

/** Creates the `case_reports` table the first time it is needed. */
function case_reports_ready(): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    try {
        db()->query('SELECT 1 FROM case_reports LIMIT 1');
        $ready = true;
    } catch (Throwable $e) {
        try {
            db()->exec(
                'CREATE TABLE IF NOT EXISTS `case_reports` (
                  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `name`       VARCHAR(120) NOT NULL,
                  `contact`    VARCHAR(160) NOT NULL,
                  `country`    VARCHAR(120) NOT NULL DEFAULT \'\',
                  `help_type`  VARCHAR(40)  NOT NULL DEFAULT \'\',
                  `details`    TEXT         NOT NULL,
                  `link`       VARCHAR(300) NOT NULL DEFAULT \'\',
                  `ip_hash`    CHAR(64)     NOT NULL DEFAULT \'\',
                  `status`     VARCHAR(16)  NOT NULL DEFAULT \'new\',
                  `created_at` DATETIME     NOT NULL,
                  `seen_at`    DATETIME     NULL DEFAULT NULL,
                  PRIMARY KEY (`id`),
                  KEY `idx_case_reports_status` (`status`),
                  KEY `idx_case_reports_created` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            $ready = true;
        } catch (Throwable $e2) {
            $ready = false;
        }
    }
    if ($ready) {
        case_reports_add_columns();
    }
    return $ready;
}

/**
 * Adds the two reporter columns to a table created by an earlier version, so
 * the form keeps working after this upload without anyone touching the
 * database by hand. Silently does nothing when they are already there.
 */
function case_reports_add_columns(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $wanted = [
        'reporter_name'  => "VARCHAR(120) NOT NULL DEFAULT ''",
        'reporter_phone' => "VARCHAR(60) NOT NULL DEFAULT ''",
    ];
    try {
        $have = [];
        foreach (db()->query('SHOW COLUMNS FROM case_reports') as $row) {
            $have[(string) $row['Field']] = true;
        }
        foreach ($wanted as $name => $definition) {
            if (!isset($have[$name])) {
                db()->exec('ALTER TABLE case_reports ADD COLUMN `' . $name . '` ' . $definition);
            }
        }
    } catch (Throwable $e) {
        // An older MySQL that refuses it still keeps the rest of the form working.
    }
}

/**
 * A stable fingerprint of the sender's device, used only to slow spam down.
 * The address itself is never stored.
 */
function case_ip_hash(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    return hash('sha256', 'tasdaq-case|' . $ip);
}

/** How many cases this device sent in the last hour. */
function case_reports_recent_from_device(int $minutes = 60): int
{
    if (!case_reports_ready()) {
        return 0;
    }
    try {
        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM case_reports WHERE ip_hash = ? AND created_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)'
        );
        $stmt->execute([case_ip_hash(), max(1, $minutes)]);
        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Stores one case. Returns its id, or 0 when it could not be saved.
 *
 * @param array{name:string,contact:string,country:string,help_type:string,details:string,link:string,reporter_name:string,reporter_phone:string} $data
 */
function case_report_save(array $data): int
{
    if (!case_reports_ready()) {
        return 0;
    }
    try {
        $stmt = db()->prepare(
            'INSERT INTO case_reports (name, contact, country, help_type, details, link, reporter_name, reporter_phone, ip_hash, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'new\', NOW())'
        );
        $stmt->execute([
            $data['name'],
            $data['contact'],
            $data['country'],
            $data['help_type'],
            $data['details'],
            $data['link'],
            $data['reporter_name'] ?? '',
            $data['reporter_phone'] ?? '',
            case_ip_hash(),
        ]);
        return (int) db()->lastInsertId();
    } catch (Throwable $e) {
        return 0;
    }
}

/** @return array{total:int,new:int,done:int} */
function case_reports_counts(): array
{
    $out = ['total' => 0, 'new' => 0, 'done' => 0];
    if (!case_reports_ready()) {
        return $out;
    }
    try {
        foreach (db()->query('SELECT status, COUNT(*) AS n FROM case_reports GROUP BY status') as $row) {
            $n = (int) $row['n'];
            $out['total'] += $n;
            if ((string) $row['status'] === 'done') {
                $out['done'] += $n;
            } else {
                $out['new'] += $n;
            }
        }
    } catch (Throwable $e) {
        // keep the zeros
    }
    return $out;
}

/**
 * The cases the admin reads, newest first.
 *
 * @param string $filter all|new|done
 * @return array<int,array<string,mixed>>
 */
function case_reports_list(string $filter = 'all', int $limit = 300): array
{
    if (!case_reports_ready()) {
        return [];
    }
    $where = '';
    $params = [];
    if ($filter === 'new' || $filter === 'done') {
        $where = 'WHERE status = ?';
        $params[] = $filter;
    }
    try {
        $stmt = db()->prepare(
            'SELECT id, name, contact, country, help_type, details, link,
                    reporter_name, reporter_phone, status, created_at, seen_at
               FROM case_reports ' . $where . '
              ORDER BY created_at DESC, id DESC
              LIMIT ' . max(1, min(1000, $limit))
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

/** Marks a case as reviewed, or puts it back among the new ones. */
function case_report_set_status(int $id, string $status): bool
{
    if ($id < 1 || !in_array($status, ['new', 'done'], true) || !case_reports_ready()) {
        return false;
    }
    try {
        $stmt = db()->prepare(
            'UPDATE case_reports SET status = ?, seen_at = ' . ($status === 'done' ? 'NOW()' : 'NULL') . ' WHERE id = ?'
        );
        $stmt->execute([$status, $id]);
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/** Removes one case for good. */
function case_report_delete(int $id): bool
{
    if ($id < 1 || !case_reports_ready()) {
        return false;
    }
    try {
        db()->prepare('DELETE FROM case_reports WHERE id = ?')->execute([$id]);
        return true;
    } catch (Throwable $e) {
        return false;
    }
}
