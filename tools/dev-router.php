<?php
// Router pentru serverul de dezvoltare: php -S 127.0.0.1:8080 -t src tools/dev-router.php
// Reproduce regulile din .htaccess (directoare protejate + front controller).
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$root = rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/') ?: dirname(__DIR__) . '/src';
if (preg_match('#^/(app|storage|vendor)(/|$)#', $path) || preg_match('#^/(composer\.(json|lock)|.*\.(sql|log|sh|bak|dist|ini|md))$#', $path) || preg_match('#/\.#', $path) || preg_match('#^/uploads/.*\.(php\d?|phtml|phar)$#i', $path)) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}
if ($path !== '/' && is_file($root . $path) && !preg_match('#\.php$#', $path)) {
    return false;
}
if (str_starts_with($path, '/install')) {
    $_SERVER['SCRIPT_NAME'] = '/install/index.php';
    require $root . '/install/index.php';
    return true;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $root . '/index.php';
return true;
