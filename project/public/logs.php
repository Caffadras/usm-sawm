<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$user = requirePermission('log.view');
logEvent('log.view', [], $user);

$lines = is_file(LOG_FILE) ? file(LOG_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
$records = array_reverse(array_slice($lines, -200));
$base = ['time', 'event', 'user_id', 'role', 'ip', 'method', 'path'];

pageStart('Журнал действий', $user);
?>
<h1>Журнал действий</h1>
<p>Файл <code>logs/app.log</code>, последние 200 записей, новые сверху.
При размере больше <?= LOG_MAX_BYTES / 1024 ?> КБ файл переименовывается в
<code>app.log.1</code>. Хранятся <?= LOG_KEEP_FILES ?> старых файла.</p>

<table>
    <tr><th>Время</th><th>Событие</th><th>user_id</th><th>Роль</th><th>IP</th><th>Запрос</th><th>Детали</th></tr>
    <?php foreach ($records as $line): ?>
        <?php $r = json_decode($line, true) ?? []; ?>
        <tr>
            <td><?= html((string) ($r['time'] ?? '')) ?></td>
            <td><?= html((string) ($r['event'] ?? '')) ?></td>
            <td><?= html((string) ($r['user_id'] ?? '—')) ?></td>
            <td><?= html((string) ($r['role'] ?? '')) ?></td>
            <td><?= html((string) ($r['ip'] ?? '')) ?></td>
            <td><?= html(($r['method'] ?? '') . ' ' . ($r['path'] ?? '')) ?></td>
            <td><?= html(json_encode(array_diff_key($r, array_flip($base)), JSON_UNESCAPED_UNICODE)) ?></td>
        </tr>
    <?php endforeach; ?>
</table>
