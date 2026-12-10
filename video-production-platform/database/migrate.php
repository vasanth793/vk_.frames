<?php
declare(strict_types=1);

/**
 * CLI installer. Run on the server:
 *   php database/migrate.php                 # install schema
 *   php database/migrate.php --with-demo     # install schema + demo data
 * Credentials come from config/config.php (or environment variables).
 */

if (PHP_SAPI !== 'cli') { exit("CLI only.\n"); }

require_once __DIR__ . '/../includes/init.php';

$withDemo = in_array('--with-demo', $argv, true);
$pdo = DB::pdo();

foreach (['schema.sql', $withDemo ? 'seed.sql' : null] as $file) {
    if (!$file) continue;
    $path = __DIR__ . '/' . $file;
    echo "Applying {$file}…\n";
    $sql = file_get_contents($path);
    try {
        $pdo->exec($sql);
        echo "  OK\n";
    } catch (PDOException $e) {
        echo "  FAILED: " . $e->getMessage() . "\n";
        echo "  (If tables already exist, the schema was probably installed before.)\n";
        exit(1);
    }
}

echo "\nDone.\n";
if ($withDemo) {
    echo "Demo logins:\n";
    echo "  owner@vkframes.test / Owner@123    (Business Owner)\n";
    echo "  admin@vkframes.test / Admin@123    (Super Admin)\n";
    echo "  editor@vkframes.test / Editor@123  (Video Editor)\n";
    echo "  finance@vkframes.test / Finance@123 (Finance Manager)\n";
    echo "  client@airestudio.test / Client@123 (Client portal)\n";
    echo "\nChange these passwords immediately after first login.\n";
}
echo "Next: sign in at login.php and set up your business settings.\n";
