<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);
$done = [];
try {
    require __DIR__ . '/db.php';
    $done[] = 'Connection and session OK';
    foreach (['admins','enquiries','testimonials','settings','sessions'] as $t) {
        $n = db()->query("SELECT COUNT(*) FROM $t")->fetchColumn();
        $done[] = "$t: $n";
    }
    session_regenerate_id(true);
    $_SESSION['test'] = 1;
    session_write_close();
    $done[] = 'Login session step OK';
} catch (Throwable $x) {
    $done[] = 'ERROR: ' . $x->getMessage() . ' in ' . basename($x->getFile()) . ' line ' . $x->getLine();
}
header('Content-Type: text/plain');
echo implode("\n", $done);
