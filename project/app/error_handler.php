<?php
declare(strict_types=1);

const ERROR_LOG_FILE = ROOT . '/logs/errors.log';
const ERROR_PAGE = ROOT . '/public/error.html';

// Одна строка на ошибку. Переводы строк в тексте заменяются пробелом,
// чтобы одна ошибка не выглядела как несколько записей.
function logError(string $level, string $message, string $file = '', int $line = 0): void
{
    rotateLog(ERROR_LOG_FILE);
    $text = sprintf(
        "[%s] %s user_id=%s %s %s | %s | %s:%d\n",
        date('c'),
        $level,
        $_SESSION['user_id'] ?? '-',
        $_SERVER['REQUEST_METHOD'] ?? '-',
        parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '-',
        preg_replace('/\s+/', ' ', $message),
        $file,
        $line
    );
    file_put_contents(ERROR_LOG_FILE, $text, FILE_APPEND | LOCK_EX);
}

// Предупреждение: пишем в журнал, страница работает дальше.
function handleWarning(int $number, string $message, string $file, int $line): bool
{
    // Ошибки под @ PHP просит не показывать. Их не пишем.
    if (!(error_reporting() & $number)) {
        return false;
    }
    $level = match ($number) {
        E_WARNING, E_USER_WARNING => 'WARNING',
        E_NOTICE, E_USER_NOTICE => 'NOTICE',
        E_DEPRECATED, E_USER_DEPRECATED => 'DEPRECATED',
        default => 'ERROR',
    };
    logError($level, $message, $file, $line);

    return true;
}

// Необработанное исключение, например ошибка SQL.
function handleException(Throwable $exception): void
{
    logError(
        'ERROR',
        get_class($exception) . ': ' . $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    );
    if (vulnerable()) {
        // УЯЗВИМО: полный текст ошибки уходит в браузер, как при display_errors=1.
        showRawError('Uncaught ' . $exception);
        return;
    }
    showErrorPage(500);
}

// Фатальную ошибку set_exception_handler не ловит. Её видно только здесь,
// после остановки скрипта.
function handleFatal(): void
{
    $error = error_get_last();
    if ($error === null || !($error['type'] & (E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR))) {
        return;
    }
    logError('FATAL', $error['message'], $error['file'], $error['line']);
    if (vulnerable()) {
        showRawError($error['message'] . ' in ' . $error['file'] . ':' . $error['line']);
        return;
    }
    showErrorPage(500);
}

function clearOutput(int $status): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
    }
}

// Пользователь получает статическую страницу без подробностей.
function showErrorPage(int $status): void
{
    clearOutput($status);
    readfile(ERROR_PAGE);
}

function showRawError(string $text): void
{
    clearOutput(500);
    echo '<pre><b>Fatal error</b>: ' . $text . '</pre>';
}
