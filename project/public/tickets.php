<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$user = requirePermission('ticket.view_all');

$tickets = db()->query(
    'SELECT ticket.id, ticket.subject, ticket.status, ticket.created_at, user.username
     FROM ticket JOIN user ON user.id = ticket.user_id
     ORDER BY ticket.id DESC'
)->fetchAll();

pageStart('Все заявки', $user);
?>
<h1>Все заявки</h1>
<table>
    <tr><th>№</th><th>Тема</th><th>Автор</th><th>Статус</th><th>Создана</th></tr>
    <?php foreach ($tickets as $ticket): ?>
        <tr>
            <td><?= (int) $ticket['id'] ?></td>
            <td><a href="ticket.php?id=<?= (int) $ticket['id'] ?>"><?= html($ticket['subject']) ?></a></td>
            <td><?= html($ticket['username']) ?></td>
            <td><?= html(STATUS_LABEL[$ticket['status']]) ?></td>
            <td><?= html($ticket['created_at']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>
