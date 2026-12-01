<?php
declare(strict_types=1);

// База лежит вне public/, её нельзя скачать по URL.
const DB_FILE = ROOT . '/app.sqlite';

const ROLES = ['administrator', 'manager', 'user'];

const STATUS_LABEL = [
    'new' => 'Новая',
    'in_progress' => 'В работе',
    'closed' => 'Закрыта',
];

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $isNew = !is_file(DB_FILE);
    $pdo = new PDO('sqlite:' . DB_FILE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    if ($isNew) {
        createDatabase($pdo);
    }

    return $pdo;
}

function createDatabase(PDO $pdo): void
{
    $pdo->beginTransaction();

    $pdo->exec(
        "CREATE TABLE user (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            role TEXT NOT NULL CHECK (role IN ('administrator', 'manager', 'user')),
            phone_encrypted TEXT NOT NULL DEFAULT ''
        )"
    );
    $pdo->exec(
        'CREATE TABLE role_permission (
            role TEXT NOT NULL,
            permission TEXT NOT NULL,
            PRIMARY KEY (role, permission)
        )'
    );
    $pdo->exec(
        "CREATE TABLE ticket (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL REFERENCES user (id),
            subject TEXT NOT NULL,
            body TEXT NOT NULL,
            link TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'in_progress', 'closed')),
            created_at TEXT NOT NULL
        )"
    );

    $insert = $pdo->prepare(
        'INSERT INTO user (username, password_hash, role, phone_encrypted) VALUES (?, ?, ?, ?)'
    );
    foreach ([
        ['admin', 'admin123', 'administrator', '+373 22 000 001'],
        ['manager', 'manager123', 'manager', '+373 22 000 002'],
        ['ivan', 'ivan123', 'user', '+373 69 111 111'],
        ['maria', 'maria123', 'user', '+373 79 222 222'],
    ] as [$username, $password, $role, $phone]) {
        $insert->execute([$username, password_hash($password, PASSWORD_ARGON2ID), $role, encrypt($phone)]);
    }

    $insert = $pdo->prepare('INSERT INTO role_permission (role, permission) VALUES (?, ?)');
    foreach ([
        ['user', 'ticket.create'],
        ['manager', 'ticket.view_all'],
        ['manager', 'ticket.update'],
        ['administrator', 'ticket.view_all'],
        ['administrator', 'user.manage'],
        ['administrator', 'log.view'],
        ['administrator', 'error.view'],
    ] as $row) {
        $insert->execute($row);
    }

    $insert = $pdo->prepare(
        'INSERT INTO ticket (user_id, subject, body, link, status, created_at) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $now = date('Y-m-d H:i');
    foreach ([
        [3, 'Не печатает принтер', 'Принтер в кабинете 214 пишет «Нет бумаги», хотя бумага есть.', '', 'in_progress'],
        [3, 'Нужен доступ к папке «Отчёты»', 'Прошу дать доступ на чтение к общей папке «Отчёты».', '', 'new'],
        [4, 'Не могу войти в банк-клиент', 'После смены пароля не входит в банк-клиент. Договор № 4471-22. Перезвоните, пожалуйста.', '', 'new'],
    ] as [$userId, $subject, $body, $link, $status]) {
        $insert->execute([$userId, $subject, $body, $link, $status, $now]);
    }

    $pdo->commit();
}
