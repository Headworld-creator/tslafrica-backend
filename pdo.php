<?php
function db(): PDO {
    static $pdo;
    if ($pdo) return $pdo;
    $u = parse_url(DATABASE_URL);
    if (empty($u['host'])) throw new PDOException('DATABASE_URL is missing or invalid.');
    $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s;sslmode=require', $u['host'] ?? '127.0.0.1', $u['port'] ?? 5432, ltrim($u['path'] ?? '', '/'));
    return $pdo = new PDO($dsn, urldecode($u['user'] ?? 'root'), urldecode($u['pass'] ?? ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

