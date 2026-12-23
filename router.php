<?php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rawurldecode($path);

$blocked = ['#^/(config|database|includes|data|build|dist)(/|$)#i', '#^/\.#', '#/\.#'];
foreach ($blocked as $pattern) {
    if (preg_match($pattern, $path)) {
        http_response_code(403);
        exit('Forbidden');
    }
}

if (preg_match('/\.(sql|ini|log|sqlite|sqlite3|db|md|lock|json|cs|sed|zip)$/i', $path)) {
    http_response_code(403);
    exit('Forbidden');
}

$file = __DIR__ . $path;
if ($path !== '/' && is_file($file)) {
    return false;
}

if ($path === '/' || is_dir($file)) {
    $index = rtrim($file, '/') . '/index.php';
    if (is_file($index)) {
        require $index;
        return true;
    }
}

http_response_code(404);
exit('Not found');