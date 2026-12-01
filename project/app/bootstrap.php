<?php
declare(strict_types=1);

// Подключается первой строкой на каждой странице.

define('ROOT', dirname(__DIR__));

// Текст ошибки не идёт в браузер. Он идёт в logs/errors.log.
ini_set('display_errors', '0');
error_reporting(E_ALL);
// Буфер нужен, чтобы при ошибке выбросить начатую страницу целиком.
ob_start();

require __DIR__ . '/error_handler.php';
set_error_handler('handleWarning');
set_exception_handler('handleException');
register_shutdown_function('handleFatal');

require __DIR__ . '/log.php';
require __DIR__ . '/db.php';
require __DIR__ . '/crypto.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/output.php';

// HttpOnly: JavaScript не прочитает cookie сессии. SameSite=Strict: браузер
// не отправит её с чужого сайта. Strict mode: сервер не примет ID сессии,
// который он сам не выдавал.
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_start();

// Переключатель для отчёта. Одна и та же страница работает без защиты или с
// защитой. Хранится в сессии, меняется ссылкой в шапке (mode.php).
// В настоящем приложении такого переключателя нет.
function vulnerable(): bool
{
    return !empty($_SESSION['vulnerable']);
}
