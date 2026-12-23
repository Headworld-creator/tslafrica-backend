<?php
require __DIR__ . '/db.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok($_POST['csrf'] ?? '')) {
    $db = db();
    $q = $db->prepare('SELECT id FROM admins WHERE username = ?'); $q->execute([field('user', 50)]);
    $id = $q->fetchColumn();
    $hash = (string)$db->query("SELECT value FROM settings WHERE name='recovery'")->fetchColumn();
    if (strlen(field('new', 200)) >= 10 && $id && password_verify(strtolower(field('code', 40)), $hash)) {
        $db->prepare('UPDATE admins SET password = ? WHERE id = ?')->execute([password_hash(field('new', 200), PASSWORD_DEFAULT), $id]);
        $db->exec("DELETE FROM settings WHERE name='recovery'");
        $msg = 'Password changed. Log in, then create a new recovery code.';
    } else { sleep(3); $msg = 'Those details did not match.'; }
}
?>
<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Reset password</title><link rel="stylesheet" href="admin.css">
<main class="w"><form method="post" class="card login"><h1>Forgot password</h1><p role="alert"><?= e($msg) ?></p><input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
<label>Username<input name="user" required></label><label>Recovery code<input name="code" required></label><label>New password<input type="password" name="new" minlength="10" required></label>
<button>Reset password</button><p><a href="admin.php">Back to login</a></p></form></main>
