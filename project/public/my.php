<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$user = requireLogin();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = trim((string) ($_POST['phone'] ?? ''));
    if ($phone !== '' && !preg_match('/^\+?[0-9 ()-]{5,20}$/', $phone)) {
        $error = 'Телефон может содержать только цифры, пробелы, скобки, дефис и + в начале. Исправьте и нажмите «Сохранить».';
    } else {
        $statement = db()->prepare('UPDATE user SET phone_encrypted = ? WHERE id = ?');
        $statement->execute([$phone === '' ? '' : encrypt($phone), $user['id']]);
        // Сам телефон в журнал не пишем.
        logEvent('profile.phone_change', [], $user);
        redirect('my.php?saved=1');
    }
}

$canCreate = hasPermission($user, 'ticket.create');
$query = trim((string) ($_GET['q'] ?? ''));
$tickets = [];

if ($canCreate) {
    if (vulnerable()) {
        // УЯЗВИМО: текст поиска вставлен прямо в SQL. Кавычка в поиске
        // закрывает строку, и дальше идёт уже чужой SQL.
        $sql = "SELECT id, subject, status, created_at FROM ticket
                WHERE user_id = {$user['id']} AND subject LIKE '%$query%'
                ORDER BY id DESC";
        $tickets = db()->query($sql)->fetchAll();
    } else {
        // ЗАЩИЩЕНО: SQL и данные идут в базу отдельно. Весь текст поиска
        // база считает одним значением. Частью запроса он не станет.
        $statement = db()->prepare(
            'SELECT id, subject, status, created_at FROM ticket
             WHERE user_id = ? AND subject LIKE ?
             ORDER BY id DESC'
        );
        $statement->execute([$user['id'], '%' . $query . '%']);
        $tickets = $statement->fetchAll();
    }
    if ($query !== '') {
        // Текст поиска не пишем: в нём могут быть личные данные.
        logEvent('ticket.search', ['found' => count($tickets)], $user);
    }
}

pageStart('Моя страница', $user);
?>
<h1>Моя страница</h1>

<table>
    <tr><th>Логин</th><td><?= html($user['username']) ?></td></tr>
    <tr><th>Роль</th><td><?= html($user['role']) ?></td></tr>
</table>

<h2>Телефон для связи</h2>
<?php if ($error !== null): ?>
    <p class="error"><?= html($error) ?></p>
<?php elseif (isset($_GET['saved'])): ?>
    <p class="ok">Телефон сохранён.</p>
<?php endif; ?>
<form method="post">
    <input class="field" name="phone" value="<?= attr(decrypt($user['phone_encrypted'])) ?>" placeholder="+373 ...">
    <button type="submit">Сохранить</button>
</form>
<p class="hint">Телефон хранится в базе в зашифрованном виде. Его видят только вы и менеджер поддержки.</p>

<?php if ($canCreate): ?>
    <h2>Мои заявки</h2>
    <p><a href="new.php">+ Новая заявка</a></p>

    <form method="get">
        <input name="q" value="<?= attr($query) ?>" placeholder="Поиск по теме">
        <button type="submit">Найти</button>
    </form>

    <?php if ($tickets === []): ?>
        <p>Заявок не найдено.</p>
    <?php else: ?>
        <table>
            <tr><th>№</th><th>Тема</th><th>Статус</th><th>Создана</th></tr>
            <?php foreach ($tickets as $ticket): ?>
                <tr>
                    <td><?= (int) $ticket['id'] ?></td>
                    <td><a href="ticket.php?id=<?= (int) $ticket['id'] ?>"><?= html((string) $ticket['subject']) ?></a></td>
                    <td><?= html(STATUS_LABEL[$ticket['status']] ?? (string) $ticket['status']) ?></td>
                    <td><?= html((string) $ticket['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
<?php endif; ?>
