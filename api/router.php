<?php
/**
 * Front controller untuk runtime serverless PHP di Vercel.
 * Menjalankan entrypoint root yang diizinkan dan memblokir akses langsung ke folder internal/privat.
 */
$rootDir = dirname(__DIR__);
$uriPath = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$path = trim((string)$uriPath, '/');

if (
    $path !== '' && (
        preg_match('#^(includes|views|database|assets/uploads/proposals)(/|$)#i', $path) === 1
        || str_starts_with(basename($path), '.')
        || str_contains($path, '..')
    )
) {
    http_response_code(403);
    exit('403 Forbidden');
}

$routes = [
    '' => 'index.php',
    'index.php' => 'index.php',
    'login.php' => 'login.php',
    'login' => 'login.php',
    'register.php' => 'register.php',
    'register' => 'register.php',
    'logout.php' => 'logout.php',
    'logout' => 'logout.php',
    'dashboard.php' => 'dashboard.php',
    'dashboard' => 'dashboard.php',
    'eo.php' => 'eo.php',
    'eo' => 'eo.php',
    'company.php' => 'company.php',
    'company' => 'company.php',
    'admin.php' => 'admin.php',
    'admin' => 'admin.php',
    'file.php' => 'file.php',
    'report.php' => 'report.php',
    'report' => 'report.php',
    'sdg.php' => 'sdg.php',
    'sdg' => 'sdg.php',
];

if (!isset($routes[$path])) {
    http_response_code(404);
    exit('404 Not Found');
}

$target = $routes[$path];
$targetFile = $rootDir . '/' . $target;
if (!is_file($targetFile)) {
    http_response_code(404);
    exit('404 Not Found');
}

chdir($rootDir);
$_SERVER['SCRIPT_FILENAME'] = $targetFile;
$_SERVER['SCRIPT_NAME'] = '/' . $target;
$_SERVER['PHP_SELF'] = '/' . $target;

require $targetFile;
