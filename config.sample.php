<?php
/**
 * Copy this file to config.php and fill in your own values.
 * config.php is never committed and must never be uploaded to GitHub.
 *
 * InfinityFree gives you these values in the client area:
 *   Control panel -> MySQL Databases -> your database.
 */
return [
    'db' => [
        // Usually sqlXXX.infinityfree.com (the "MySQL host" line, not localhost)
        'host' => 'sqlXXX.infinityfree.com',
        // Example: if0_12345678_tasdaq
        'name' => 'if0_00000000_tasdaq',
        // Example: if0_12345678
        'user' => 'if0_00000000',
        'pass' => 'PUT_YOUR_DATABASE_PASSWORD_HERE',
        'port' => 3306,
    ],

    // Used for article dates and logs.
    'timezone' => 'Africa/Cairo',

    // Required once by install.php so only you can run the installer.
    // Change it to any long random text before uploading.
    'install_key' => 'change-this-to-a-long-random-text',

    // Biggest image the admin will accept.
    'uploads' => [
        'max_bytes' => 4194304, // 4 MB
    ],
];
