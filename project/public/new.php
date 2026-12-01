<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$user = requirePermission('ticket.create');
$error = null;
$subject = trim((string) ($_POST['subject'] ?? ''));
$body = trim((string) ($_POST['body'] ?? ''));
$link = trim((string) ($_POST['link'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Проверка на сервере. Проверку в браузере легко обойти, например через curl.
    // Флаг u: считаем символы. Русская буква занимает 2 байта, strlen посчитал бы байты.
    if (!preg_match('/^.{1,100}$/su', $subject)) {
        $error = 'Тема нужна, до 100 символов. Исправьте и отправьте снова.';
    } elseif (!preg_match('/^.{1,2000}$/su', $body)) {
        $error = 'Описание нужно, до 2000 символов. Исправьте и отправьте снова.';
    } elseif (!vulnerable() && $link !== '' && !isHttpUrl($link)) {
        $error = 'Ссылка должна начинаться с http:// или https://. Исправьте или оставьте поле пустым.';
    } else {
        $statement = db()->prepare(
            'INSERT INTO ticket (user_id, subject, body, link, created_at) VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([$user['id'], $subject, $body, $link, date('Y-m-d H:i')]);
        $id = (int) db()->lastInsertId();
        // Номер заявки пишем, текст заявки нет.
        logEvent('ticket.create', ['ticket_id' => $id], $user);
        redirect('ticket.php?id=' . $id);
    }
}

pageStart('Новая заявка', $user);
?>
<h1>Новая заявка</h1>
<?php if ($error !== null): ?>
    <p class="error"><?= html($error) ?></p>
<?php endif; ?>
<form method="post">
    <label>Тема
        <input class="field" name="subject" value="<?= attr($subject) ?>" required>
    </label>
    <label>Описание проблемы
        <textarea class="field" name="body" rows="6" required><?= html($body) ?></textarea>
    </label>
    <label>Ссылка на скриншот (необязательно)
        <input class="field" name="link" value="<?= attr($link) ?>" placeholder="https://...">
    </label>
    <button type="submit">Отправить</button>
</form>
