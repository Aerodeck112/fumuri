<?php
/**
 * Instalare rapida pentru dezvoltare / teste (NU pentru productie):
 *   php tools/dev-setup.php [nume_baza_de_date] [url]
 */
declare(strict_types=1);
define('FUMURI_ROOT', dirname(__DIR__) . '/src');
require FUMURI_ROOT . '/vendor/autoload.php';

use Fumuri\Core\App;
use Fumuri\Core\Migrator;
use Fumuri\Core\Settings;
use Fumuri\Services\Setup;

$dbName = $argv[1] ?? 'fumuri_dev';
$url = $argv[2] ?? 'http://127.0.0.1:8080';
$pdo = new PDO('mysql:host=127.0.0.1', 'fumuri', 'devpass');
$pdo->exec("DROP DATABASE IF EXISTS `$dbName`");
$pdo->exec("CREATE DATABASE `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
Setup::ensureDirs(FUMURI_ROOT);
$config = [
    'db' => ['host' => '127.0.0.1', 'port' => 3306, 'name' => $dbName, 'user' => 'fumuri', 'pass' => 'devpass'],
    'app_url' => $url,
    'app_key' => bin2hex(random_bytes(32)),
    'debug' => true,
];
Setup::writeConfig(FUMURI_ROOT, $config);
App::boot($config + ['installed' => true]);
$done = (new Migrator(App::db()))->migrate(fn($m) => print($m . "\n"));
Setup::createAdmin(App::db(), 'Administrator', 'admin@fumuri.test', 'Fumuri-Dev-2026!');
Settings::set('mail.driver', 'log');
App::db()->run("UPDATE campaigns SET is_active = 1");
echo "OK: " . count($done) . " migratii. Admin: admin@fumuri.test / Fumuri-Dev-2026!\n";
