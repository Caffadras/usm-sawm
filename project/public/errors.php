<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$user = requirePermission('error.view');
logEvent('errors.view', [], $user);

$lines = is_file(ERROR_LOG_FILE) ? file(ERROR_LOG_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
$lines = array_reverse(array_slice($lines, -200));

pageStart('Журнал ошибок', $user);
?>
<h1>Журнал ошибок</h1>
<p>Файл <code>logs/errors.log</code>, последние 200 строк, новые сверху.</p>
<?php if ($lines === []): ?>
    <p>Ошибок пока нет.</p>
<?php else: ?>
    <pre style="white-space: pre-wrap"><?php foreach ($lines as $line): ?><?= html($line) . "\n" ?><?php endforeach; ?></pre>
<?php endif; ?>
