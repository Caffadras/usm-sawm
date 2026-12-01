<?php
declare(strict_types=1);

// Показывает, как таблица user выглядит в самой базе. Для скриншота в отчёте.
// Запуск из корня репозитория: php project/tools/show_users.php

$pdo = new PDO('sqlite:' . __DIR__ . '/../app.sqlite');
foreach ($pdo->query('SELECT id, username, role, password_hash, phone_encrypted FROM user') as $row) {
    echo "id:              {$row['id']}\n";
    echo "username:        {$row['username']} ({$row['role']})\n";
    echo "password_hash:   {$row['password_hash']}\n";
    echo "phone_encrypted: {$row['phone_encrypted']}\n\n";
}
