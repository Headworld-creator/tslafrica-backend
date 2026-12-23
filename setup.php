<?php
require __DIR__ . '/db.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = field('user', 50);
    $pass = field('pass', 200);
    if (SETUP_KEY === 'change-me' || !hash_equals(SETUP_KEY, field('key', 200))) {
        $msg = 'Set your own SETUP_KEY in config.php, then enter it here.';
    } elseif ($user === '' || strlen($pass) < 10) {
        $msg = 'Enter a username and a password of at least 10 characters.';
    } else {
        $db = db();
        $db->exec('CREATE TABLE IF NOT EXISTS admins (id SERIAL PRIMARY KEY, username VARCHAR(50) UNIQUE, password VARCHAR(255))');
        $db->exec('CREATE TABLE IF NOT EXISTS enquiries (id SERIAL PRIMARY KEY, name VARCHAR(100), phone VARCHAR(30), email VARCHAR(150), exam VARCHAR(30), format VARCHAR(40), message TEXT, ip VARCHAR(45), created TIMESTAMP DEFAULT CURRENT_TIMESTAMP)');
        $db->exec('CREATE TABLE IF NOT EXISTS testimonials (id SERIAL PRIMARY KEY, name VARCHAR(100), exam VARCHAR(30), quote TEXT)');
        $db->exec('CREATE TABLE IF NOT EXISTS settings (name VARCHAR(30) PRIMARY KEY, value TEXT)');
        $db->exec('CREATE TABLE IF NOT EXISTS photos (slot VARCHAR(10) PRIMARY KEY, mime VARCHAR(30), data TEXT)');
        if ($db->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0) {
            $msg = 'An admin already exists. Delete setup.php.';
        } else {
            $db->prepare('INSERT INTO admins (username, password) VALUES (?, ?)')->execute([$user, password_hash($pass, PASSWORD_DEFAULT)]);
            $msg = 'Done. Now delete setup.php and open admin.php.';
        }
    }
}
?>
<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><title>Setup</title>
<body style="font-family:sans-serif;max-width:420px;margin:30px auto;padding:0 16px">
<h1>Setup</h1><p><?= e($msg) ?></p>
<form method="post">
<p>Setup key<br><input type="password" name="key" required></p>
<p>Admin username<br><input name="user" required></p>
<p>Admin password<br><input type="password" name="pass" minlength="10" required></p>
<button>Create</button></form>
