<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$user = requireLogin();
$id = (int) ($_GET['id'] ?? 0);

$statement = db()->prepare(
    'SELECT ticket.*, user.username, user.phone_encrypted
     FROM ticket JOIN user ON user.id = ticket.user_id
     WHERE ticket.id = ?'
);
$statement->execute([$id]);
$ticket = $statement->fetch();

if ($ticket === false) {
    http_response_code(404);
    pageStart('Заявка не найдена', $user);
    echo '<h1>Заявка не найдена</h1>';
    echo '<p>Заявки №' . $id . ' нет. Проверьте номер или выберите заявку из списка.</p>';
    echo '<p><a href="my.php">Вернуться на мою страницу</a></p>';
    exit;
}

$isOwner = (int) $ticket['user_id'] === $user['id'];
if (vulnerable()) {
    // УЯЗВИМО: проверки нет. Любой вошедший пользователь откроет чужую
    // заявку, если поменяет номер в адресе: ticket.php?id=3.
} elseif (!$isOwner && !hasPermission($user, 'ticket.view_all')) {
    // ЗАЩИЩЕНО: свою заявку видит автор, все заявки видят только роли с правом.
    forbidden($user, 'ticket.foreign');
}

$canUpdate = hasPermission($user, 'ticket.update');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePermission('ticket.update');
    $status = (string) ($_POST['status'] ?? '');
    if (isset(STATUS_LABEL[$status])) {
        db()->prepare('UPDATE ticket SET status = ? WHERE id = ?')->execute([$status, $id]);
        logEvent('ticket.status', ['ticket_id' => $id, 'status' => $status], $user);
    }
    redirect('ticket.php?id=' . $id);
}

logEvent('ticket.view', ['ticket_id' => $id, 'own' => $isOwner], $user);

pageStart('Заявка №' . $id, $user);
?>
<h1>Заявка №<?= $id ?>: <?= html($ticket['subject']) ?></h1>

<table>
    <tr><th>Автор</th><td><?= html($ticket['username']) ?></td></tr>
    <?php if ($canUpdate): ?>
        <tr><th>Телефон автора</th><td><?= html(decrypt($ticket['phone_encrypted'])) ?: 'не указан' ?></td></tr>
    <?php endif; ?>
    <tr><th>Статус</th><td><?= html(STATUS_LABEL[$ticket['status']]) ?></td></tr>
    <tr><th>Создана</th><td><?= html($ticket['created_at']) ?></td></tr>
</table>

<h2>Описание</h2>
<p><?= nl2br(html($ticket['body'])) ?></p>

<?php if ($ticket['link'] !== ''): ?>
    <p>Скриншот: <a href="<?= url($ticket['link']) ?>">открыть ссылку</a></p>
<?php endif; ?>

<?php if ($canUpdate): ?>
    <h2>Изменить статус</h2>
    <form method="post">
        <select name="status">
            <?php foreach (STATUS_LABEL as $value => $label): ?>
                <option value="<?= $value ?>" <?= $value === $ticket['status'] ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Сохранить</button>
    </form>
<?php endif; ?>

<script>
    // Тема заявки в заголовке вкладки. Пример вывода данных внутри JavaScript.
    document.title = 'Заявка: ' + <?= js($ticket['subject']) ?>;
</script>
