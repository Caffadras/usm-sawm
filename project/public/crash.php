<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

// Только для показа обработки ошибок. В настоящем приложении этой страницы нет.
// Ошибка в имени таблицы: в базе таблица ticket, а здесь tickets.

$user = currentUser();
pageStart('Статистика', $user);
$count = db()->query('SELECT COUNT(*) FROM tickets')->fetchColumn();
echo '<h1>Статистика</h1><p>Всего заявок: ' . (int) $count . '</p>';
