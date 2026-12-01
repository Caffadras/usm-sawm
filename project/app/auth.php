<?php
declare(strict_types=1);

// Вошедший пользователь или null. В сессии лежит только user_id. Роль
// читаем из базы на каждом запросе, так смена роли действует сразу.
function currentUser(): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    $statement = db()->prepare('SELECT id, username, role, phone_encrypted FROM user WHERE id = ?');
    $statement->execute([$_SESSION['user_id']]);
    $user = $statement->fetch();
    if ($user === false) {
        logout('session.user_deleted');
    }
    $user['id'] = (int) $user['id'];

    return $user;
}

function requireLogin(): array
{
    $user = currentUser();
    if ($user === null) {
        logEvent('access.no_session');
        redirect('index.php');
    }

    return $user;
}

function hasPermission(?array $user, string $permission): bool
{
    if ($user === null) {
        return false;
    }
    $statement = db()->prepare('SELECT 1 FROM role_permission WHERE role = ? AND permission = ?');
    $statement->execute([$user['role'], $permission]);

    return $statement->fetchColumn() !== false;
}

function requirePermission(string $permission): array
{
    $user = requireLogin();
    if (!hasPermission($user, $permission)) {
        forbidden($user, $permission);
    }

    return $user;
}

// Ответ 403. Причину пишем в журнал, пользователю её не показываем.
// Частые отказы в журнале могут значить, что кто-то перебирает страницы.
function forbidden(array $user, string $reason): never
{
    logEvent('access.denied', ['reason' => $reason], $user);
    http_response_code(403);
    pageStart('403 Доступ запрещён', $user);
    echo '<h1>403 Доступ запрещён</h1>';
    echo '<p>У вас нет доступа к этой странице. Если он нужен вам для работы, обратитесь к администратору.</p>';
    echo '<p><a href="my.php">Вернуться на мою страницу</a></p>';
    exit;
}

function logout(string $event = 'logout'): never
{
    if (isset($_SESSION['user_id'])) {
        logEvent($event);
    }
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $params['path'],
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_destroy();
    redirect('index.php');
}

function redirect(string $page): never
{
    header('Location: ' . $page);
    exit;
}
