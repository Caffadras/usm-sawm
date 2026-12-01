<?php
declare(strict_types=1);

// Журнал лежит вне public/, поэтому его нельзя скачать по URL.
const LOG_FILE = ROOT . '/logs/app.log';
// Маленький лимит, чтобы ротацию было видно на демо. В жизни это мегабайты.
const LOG_MAX_BYTES = 20 * 1024;
const LOG_KEEP_FILES = 3;

// В журнал пишем user_id и роль. Не пишем пароли, ID сессии, логин при
// неудачном входе, телефон, текст заявок и текст поиска.
// JSON экранирует перевод строки, поэтому чужие данные не подделают
// отдельную запись в журнале.
function logEvent(string $event, array $details = [], ?array $user = null): void
{
    rotateLog(LOG_FILE);

    $record = [
        'time' => date('c'),
        'event' => $event,
        'user_id' => $user['id'] ?? $_SESSION['user_id'] ?? null,
        'role' => $user['role'] ?? null,
        'ip' => maskIp($_SERVER['REMOTE_ADDR'] ?? ''),
        'method' => $_SERVER['REQUEST_METHOD'] ?? '',
        'path' => parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH),
    ] + $details;

    file_put_contents(
        LOG_FILE,
        json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n",
        FILE_APPEND | LOCK_EX
    );
}

// Последний байт IPv4 и последние 10 байт IPv6 обнуляются. Сеть видна,
// конкретный компьютер нет.
function maskIp(string $ip): string
{
    $binary = @inet_pton($ip);
    if ($binary === false) {
        return 'unknown';
    }
    $keep = strlen($binary) === 4 ? 3 : 6;

    return inet_ntop(substr($binary, 0, $keep) . str_repeat("\0", strlen($binary) - $keep));
}

// app.log -> app.log.1 -> app.log.2 -> app.log.3. Самый старый файл удаляется.
// Заодно создаёт папку logs/, если её нет.
function rotateLog(string $file): void
{
    if (!is_dir(dirname($file))) {
        mkdir(dirname($file), 0700, true);
    }
    clearstatcache(true, $file);
    if (!is_file($file) || filesize($file) < LOG_MAX_BYTES) {
        return;
    }
    for ($i = LOG_KEEP_FILES; $i > 1; $i--) {
        if (is_file($file . '.' . ($i - 1))) {
            rename($file . '.' . ($i - 1), $file . '.' . $i);
        }
    }
    rename($file, $file . '.1');
}
