<?php
ini_set('display_errors', '1'); error_reporting(E_ALL); // TEMPORARY: remove after fixing
require __DIR__ . '/config.php';
require __DIR__ . '/pdo.php';

// Logins live in the database, so they survive Render restarting.
class DbSessions implements SessionHandlerInterface {
    public function open(string $path, string $name): bool { db()->exec('CREATE TABLE IF NOT EXISTS sessions (id VARCHAR(128) PRIMARY KEY, data TEXT, seen BIGINT)'); return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false {
        $q = db()->prepare('SELECT data FROM sessions WHERE id = ? AND seen > ?'); $q->execute([$id, time() - 7200]);
        return (string)$q->fetchColumn();
    }
    public function write(string $id, string $data): bool {
        return db()->prepare('INSERT INTO sessions (id, data, seen) VALUES (?, ?, ?) ON CONFLICT (id) DO UPDATE SET data = EXCLUDED.data, seen = EXCLUDED.seen')->execute([$id, $data, time()]);
    }
    public function destroy(string $id): bool { return db()->prepare('DELETE FROM sessions WHERE id = ?')->execute([$id]); }
    public function gc(int $max): int|false { db()->prepare('DELETE FROM sessions WHERE seen < ?')->execute([time() - 7200]); return 0; }
}
session_set_save_handler(new DbSessions(), true);
ini_set('session.use_strict_mode', '1');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'cookie_secure' => true]);

function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_ok($t): bool { return is_string($t) && hash_equals(csrf(), $t); }
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function field(string $k, int $max): string {
    $v = $_POST[$k] ?? '';
    return is_string($v) ? mb_substr(mb_scrub(trim($v), 'UTF-8'), 0, $max, 'UTF-8') : '';
}
