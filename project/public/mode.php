<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

// Только для показа «до и после». В настоящем приложении этой страницы нет.
$_SESSION['vulnerable'] = !vulnerable();
logEvent('mode.change', ['vulnerable' => vulnerable()]);

// Возвращаемся на ту же страницу. Берём из Referer только путь и запрос,
// чтобы ссылка с чужого сайта не увела пользователя наружу.
$referer = $_SERVER['HTTP_REFERER'] ?? '';
$back = parse_url($referer, PHP_URL_PATH) ?: '/';
$query = parse_url($referer, PHP_URL_QUERY);
if (!str_starts_with($back, '/') || str_starts_with($back, '//')) {
    $back = '/';
}
redirect($back . ($query ? '?' . $query : ''));
