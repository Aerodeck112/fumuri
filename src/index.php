<?php
/**
 * FUMURI - punct unic de intrare (front controller).
 */
declare(strict_types=1);

define('FUMURI_ROOT', __DIR__);
define('FUMURI_START', microtime(true));

if (PHP_VERSION_ID < 80300) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    exit('FUMURI necesită PHP 8.3 sau mai nou. Versiunea curentă: ' . PHP_VERSION);
}

require __DIR__ . '/app/bootstrap.php';
