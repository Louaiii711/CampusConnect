<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (str_starts_with($path, '/api/')) {
    require __DIR__ . '/api.php';
    return true;
}
if (in_array($path, ['/', '/index.php', '/style.css', '/app.js', '/api.php'], true)) return false;
http_response_code(404);
echo 'Page introuvable.';
return true;
