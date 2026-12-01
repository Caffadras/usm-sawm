<?php
declare(strict_types=1);

// Вывод данных в страницу. Для каждого места вывода своя функция, потому
// что опасные символы в каждом месте свои. В уязвимом режиме функции
// возвращают данные как есть.

// Текст внутри HTML: <p>...</p>.
function html(string $value): string
{
    if (vulnerable()) {
        return $value;
    }

    // < > & " ' становятся &lt; &gt; &amp; &quot; &#039;. Браузер покажет их как текст.
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Значение атрибута: value="...". Опасна кавычка: она закрывает атрибут, и
// дальше можно дописать onfocus=... htmlspecialchars с ENT_QUOTES кодирует
// обе кавычки. В шаблоне атрибут всегда пишем в кавычках, иначе атрибут
// закроет простой пробел.
function attr(string $value): string
{
    return html($value);
}

// Строка внутри <script>. Здесь опасны ' " \ и </script>. htmlspecialchars
// здесь не подходит: внутри <script> браузер не раскодирует &#039;.
// json_encode делает строку JS в кавычках, флаги HEX заменяют < > & ' " на
// < и подобные. Данные не закроют ни строку, ни тег.
function js(string $value): string
{
    if (vulnerable()) {
        return "'" . $value . "'";
    }

    return json_encode(
        $value,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
    );
}

// Адрес в href. Для htmlspecialchars строка javascript:alert(1) безопасна,
// в ней нет спецсимволов. Но браузер выполнит её при клике. Поэтому
// проверяем схему: разрешены только http и https.
function url(string $value): string
{
    if (vulnerable()) {
        return $value;
    }

    return isHttpUrl($value) ? html($value) : '#';
}

function isHttpUrl(string $value): bool
{
    $scheme = parse_url($value, PHP_URL_SCHEME);

    return is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], true);
}

function pageStart(string $title, ?array $user = null): void
{
    header('Content-Type: text/html; charset=utf-8');
    // Без этого после выхода кнопка «Назад» покажет страницу из кэша.
    header('Cache-Control: no-store');
    $title = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');

    echo <<<HTML
    <!doctype html>
    <html lang="ru">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{$title}</title>
        <style>
            :root { color-scheme: light dark; font-family: system-ui, sans-serif; }
            body { max-width: 900px; margin: 0 auto 2rem; padding: 0 1rem; line-height: 1.5; }
            .mode { margin: 0 -1rem 1rem; padding: .5rem 1rem; color: #fff; }
            .mode a { color: #fff; margin-left: 1rem; }
            .safe { background: #2e7d32; }
            .vuln { background: #c62828; }
            nav { display: flex; flex-wrap: wrap; gap: .3rem 1rem; align-items: center;
                  padding-bottom: .5rem; border-bottom: 1px solid #8888; }
            nav form { margin-left: auto; }
            form { margin: .5rem 0; }
            table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
            th, td { border: 1px solid #8888; padding: .45rem; text-align: left; vertical-align: top; }
            input, select, textarea, button { padding: .4rem; font: inherit; }
            .field { display: block; width: 100%; max-width: 500px; box-sizing: border-box; margin: .2rem 0 .8rem; }
            .error { color: #c62828; font-weight: bold; }
            .ok { color: #2e7d32; font-weight: bold; }
            .hint { color: #888; font-size: .9rem; }
        </style>
    </head>
    <body>
    HTML;

    modeBanner();
    nav($user);
}

function modeBanner(): void
{
    if (vulnerable()) {
        echo '<div class="mode vuln">Режим: <b>УЯЗВИМЫЙ</b>, защита выключена'
            . '<a href="mode.php">Включить защиту</a></div>';
    } else {
        echo '<div class="mode safe">Режим: <b>защищённый</b>'
            . '<a href="mode.php">Выключить защиту</a></div>';
    }
}

// Меню только для удобства. Защиту даёт проверка прав на каждой странице:
// раздел без ссылки в меню всё равно можно открыть по адресу.
function nav(?array $user): void
{
    echo '<nav>';
    if ($user === null) {
        echo '<a href="index.php">Вход</a></nav>';
        return;
    }

    $links = [
        'my.php' => ['Моя страница', null],
        'tickets.php' => ['Все заявки', 'ticket.view_all'],
        'admin.php' => ['Пользователи', 'user.manage'],
        'logs.php' => ['Журнал действий', 'log.view'],
        'errors.php' => ['Журнал ошибок', 'error.view'],
    ];
    foreach ($links as $page => [$label, $permission]) {
        if ($permission === null || hasPermission($user, $permission)) {
            echo '<a href="' . $page . '">' . $label . '</a>';
        }
    }
    echo '<form method="post" action="logout.php">'
        . html($user['username']) . ' (' . html($user['role']) . ') '
        . '<button type="submit">Выйти</button></form>';
    echo '</nav>';
}
