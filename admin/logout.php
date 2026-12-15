<?php
/**
 * Logout. POST only, so a link on another site cannot sign the admin out.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/login.php');
}
csrf_check();
logout_admin();
redirect('admin/login.php?logged_out=1');
