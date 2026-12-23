<?php
require __DIR__ . '/config.php';
require __DIR__ . '/pdo.php';
$q = db()->prepare('SELECT mime, data FROM photos WHERE slot = ?');
$q->execute([($_GET['s'] ?? '') === 'tutor' ? 'tutor' : 'hero']);
$p = $q->fetch();
if (!$p) { http_response_code(404); exit; }
header('Content-Type: ' . $p['mime']);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=86400');
echo base64_decode($p['data']);
