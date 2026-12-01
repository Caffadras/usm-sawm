<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

if (vulnerable()) {
    // УЯЗВИМО: проверки нет. Ссылки на эту страницу нет в меню у обычного
    // пользователя, но по адресу /admin.php её откроет кто угодно, даже без входа.
    $user = currentUser();
} else {
    // ЗАЩИЩЕНО: сервер проверяет право на каждом запросе.
    $user = requirePermission('user.manage');
}

$error = null;
$notice = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $targetId = (int) ($_POST['id'] ?? 0);
    $role = (string) ($_POST['role'] ?? '');
    if (!in_array($role, ROLES, true)) {
        $error = 'Выберите роль из списка.';
    } elseif ($user !== null && $targetId === $user['id']) {
        $error = 'Свою роль менять нельзя, иначе можно потерять доступ к этой странице. Попросите другого администратора.';
    } else {
        $statement = db()->prepare('UPDATE user SET role = ? WHERE id = ?');
        $statement->execute([$role, $targetId]);
        if ($statement->rowCount() === 0) {
            $error = 'Пользователь не найден. Возможно, его уже удалили. Список ниже обновлён.';
        } else {
            logEvent('user.role_change', ['target_id' => $targetId, 'new_role' => $role], $user);
            $notice = 'Роль изменена.';
        }
    }
}

$users = db()->query(
    'SELECT user.id, user.username, user.role, COUNT(ticket.id) AS tickets
     FROM user LEFT JOIN ticket ON ticket.user_id = user.id
     GROUP BY user.id ORDER BY user.id'
)->fetchAll();

pageStart('Пользователи', $user);
?>
<h1>Панель администратора: пользователи</h1>
<?php if ($error !== null): ?>
    <p class="error"><?= html($error) ?></p>
<?php elseif ($notice !== null): ?>
    <p class="ok"><?= html($notice) ?></p>
<?php endif; ?>

<table>
    <tr><th>id</th><th>Логин</th><th>Заявок</th><th>Роль</th></tr>
    <?php foreach ($users as $row): ?>
        <tr>
            <td><?= (int) $row['id'] ?></td>
            <td><?= html($row['username']) ?></td>
            <td><?= (int) $row['tickets'] ?></td>
            <td>
                <form method="post">
                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                    <select name="role">
                        <?php foreach (ROLES as $role): ?>
                            <option <?= $role === $row['role'] ? 'selected' : '' ?>><?= $role ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Сохранить</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
<p class="hint">Пароли и телефоны здесь не показываются. В базе пароль хранится
как хеш Argon2id, телефон зашифрован.</p>
