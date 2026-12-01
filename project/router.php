<?php
declare(strict_types=1);

// Роутер для встроенного сервера PHP. Существующие файлы из public/ сервер
// отдаёт сам. На любой другой адрес отвечаем 404 и страницей error.html.
// На Apache то же делает строка «ErrorDocument 404 /error.html».

$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if ($path === '/' || is_file(__DIR__ . '/public' . $path)) {
    return false;
}

require __DIR__ . '/app/bootstrap.php';
logError('NOT_FOUND', '404: нет такой страницы');
showErrorPage(404);
