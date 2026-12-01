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
        <link rel="icon" href="/logo.svg">
        <style>
            :root {
                --bg: #f4f6fb; --card: #fff; --text: #1f2937; --muted: #6b7280;
                --line: #e5e7eb; --accent: #2563eb; --on-accent: #fff;
                --red: #c62828; --green: #2e7d32;
                color-scheme: light dark; font-family: system-ui, sans-serif;
            }
            @media (prefers-color-scheme: dark) {
                :root {
                    --bg: #111827; --card: #1f2937; --text: #e5e7eb; --muted: #9ca3af;
                    --line: #374151; --accent: #60a5fa; --on-accent: #111827;
                }
            }
            body { margin: 0; background: var(--bg); color: var(--text); line-height: 1.5; }
            a { color: var(--accent); }

            .mode { padding: .4rem 1rem; color: #fff; text-align: center; font-size: .9rem; }
            .mode a { color: #fff; margin-left: 1rem; font-weight: bold; }
            .safe { background: var(--green); }
            .vuln { background: var(--red); }

            header { background: var(--card); border-bottom: 1px solid var(--line); }
            .bar { max-width: 960px; margin: 0 auto; padding: .6rem 1rem; display: flex;
                   flex-wrap: wrap; align-items: center; gap: .5rem 1rem; }
            .brand { display: flex; align-items: center; gap: .5rem; font-weight: 700;
                     font-size: 1.1rem; color: var(--text); text-decoration: none; }
            nav { display: flex; flex-wrap: wrap; gap: .25rem; }
            nav a { padding: .35rem .7rem; border-radius: 6px; color: var(--text); text-decoration: none; }
            nav a:hover { background: var(--bg); }
            nav a.active { background: var(--bg); color: var(--accent); font-weight: 600; }
            .who { margin: 0 0 0 auto; display: flex; align-items: center; gap: .5rem;
                   color: var(--muted); font-size: .9rem; }

            main { max-width: 960px; margin: 1.5rem auto; padding: 1.5rem; box-sizing: border-box;
                   background: var(--card); border: 1px solid var(--line); border-radius: 10px; }
            @media (max-width: 1000px) { main { margin: 1rem; } }
            h1 { margin-top: 0; font-size: 1.5rem; }
            h2 { font-size: 1.15rem; margin-top: 2rem; }

            table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
            th, td { border-bottom: 1px solid var(--line); padding: .55rem; text-align: left; vertical-align: top; }
            th { color: var(--muted); font-weight: 600; font-size: .9rem; }

            form { margin: .5rem 0; }
            input, select, textarea { padding: .5rem; font: inherit; color: var(--text);
                   background: var(--bg); border: 1px solid var(--line); border-radius: 6px; }
            button, .button { display: inline-block; padding: .5rem 1rem; font: inherit; cursor: pointer;
                   border: 0; border-radius: 6px; background: var(--accent); color: var(--on-accent);
                   text-decoration: none; }
            .who button { padding: .3rem .7rem; background: transparent; color: var(--text);
                   border: 1px solid var(--line); }
            .field { display: block; width: 100%; max-width: 500px; box-sizing: border-box; margin: .2rem 0 .8rem; }

            .error { color: var(--red); font-weight: bold; }
            .ok { color: var(--green); font-weight: bold; }
            .hint { color: var(--muted); font-size: .9rem; }
            .badge { display: inline-block; padding: .1rem .6rem; border-radius: 999px; font-size: .85rem; }
            .badge.new { background: #dbeafe; color: #1e40af; }
            .badge.in_progress { background: #fef3c7; color: #92400e; }
            .badge.closed { background: #e5e7eb; color: #374151; }
        </style>
    </head>
    <body>
    HTML;

    modeBanner();
    pageHeader($user);
    echo '<main>';
}

// Метка статуса заявки цветом.
function statusBadge(string $status): string
{
    return '<span class="badge ' . html($status) . '">' . html(STATUS_LABEL[$status] ?? $status) . '</span>';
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
function pageHeader(?array $user): void
{
    echo '<header><div class="bar">';
    echo '<a class="brand" href="/"><img src="/logo.svg" width="32" height="32" alt="">Служба поддержки</a>';
    if ($user === null) {
        echo '</div></header>';
        return;
    }

    $current = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $links = [
        'my.php' => ['Моя страница', null],
        'tickets.php' => ['Все заявки', 'ticket.view_all'],
        'admin.php' => ['Пользователи', 'user.manage'],
        'logs.php' => ['Журнал действий', 'log.view'],
        'errors.php' => ['Журнал ошибок', 'error.view'],
    ];
    echo '<nav>';
    foreach ($links as $page => [$label, $permission]) {
        if ($permission === null || hasPermission($user, $permission)) {
            $class = $page === $current ? ' class="active"' : '';
            echo '<a href="' . $page . '"' . $class . '>' . $label . '</a>';
        }
    }
    echo '</nav>';
    echo '<form class="who" method="post" action="logout.php">'
        . html($user['username']) . ' · ' . html($user['role'])
        . ' <button type="submit">Выйти</button></form>';
    echo '</div></header>';
}
