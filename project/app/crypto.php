<?php
declare(strict_types=1);

// Телефон нужно читать обратно, поэтому он шифруется. Хеш обратно не прочитать.
// Алгоритм: XSalsa20-Poly1305 из libsodium (sodium_crypto_secretbox).
// Он шифрует и проверяет, что шифротекст никто не менял.
//
// Ключ лежит в отдельном файле вне public/ и вне базы. Кто украдёт только
// базу, телефонов не прочитает.
const KEY_FILE = ROOT . '/secret.key';

function encryptionKey(): string
{
    static $key = null;
    if ($key !== null) {
        return $key;
    }
    if (!is_file(KEY_FILE)) {
        file_put_contents(KEY_FILE, base64_encode(sodium_crypto_secretbox_keygen()));
        chmod(KEY_FILE, 0600);
    }

    return $key = base64_decode(trim(file_get_contents(KEY_FILE)));
}

// Для каждой записи новый случайный nonce. Поэтому два одинаковых телефона
// в базе выглядят по-разному. Nonce хранится вместе с шифротекстом.
function encrypt(string $plain): string
{
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

    return base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, encryptionKey()));
}

// Пустая строка, если данных нет или их подменили.
function decrypt(string $stored): string
{
    $raw = base64_decode($stored, true);
    if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
        return '';
    }
    $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, encryptionKey());

    return $plain === false ? '' : $plain;
}
