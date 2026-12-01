<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

if (currentUser() !== null) {
    redirect('my.php');
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $statement = db()->prepare('SELECT id, password_hash, role FROM user WHERE username = ?');
    $statement->execute([trim((string) ($_POST['username'] ?? ''))]);
    $user = $statement->fetch();

    // password_verify сам берёт соль и параметры Argon2id из хеша.
    if ($user !== false && password_verify((string) ($_POST['password'] ?? ''), $user['password_hash'])) {
        // Новый ID сессии после входа. Старый ID, если его кто-то знал, больше не работает.
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        logEvent('login.success', [], $user);
        redirect('my.php');
    }
    // Введённый логин не пишем: люди иногда вводят пароль в поле логина.
    logEvent('login.failed');
    // Не говорим, что именно неверно: иначе можно узнать, какие логины есть.
    $error = 'Неверный логин или пароль. Проверьте раскладку и Caps Lock и попробуйте снова.';
}

pageStart('Вход');
?>
<h1>Служба поддержки</h1>
<p>Войдите, чтобы создать заявку или посмотреть свои заявки.</p>
<?php if ($error !== null): ?>
    <p class="error"><?= html($error) ?></p>
<?php endif; ?>
<form method="post">
    <label>Логин <input class="field" name="username" required autofocus></label>
    <label>Пароль <input class="field" name="password" type="password" required></label>
    <button type="submit">Войти</button>
</form>
<p class="hint">Тестовые учётки: admin / admin123, manager / manager123,
ivan / ivan123, maria / maria123.</p>
