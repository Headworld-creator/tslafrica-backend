<?php
function db(): PDO {
    static $pdo;
    if ($pdo) return $pdo;
    $u = parse_url(DATABASE_URL);
    if (empty($u['host'])) throw new PDOException('DATABASE_URL is missing or invalid.');
    $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s;sslmode=require', $u['host'], $u['port'] ?? 5432, ltrim($u['path'] ?? '', '/'));
    return $pdo = new PDO($dsn, urldecode($u['user'] ?? ''), urldecode($u['pass'] ?? ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

