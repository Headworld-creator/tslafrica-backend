<?php
require __DIR__ . '/db.php';
$db = db();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok($_POST['csrf'] ?? '')) {
    $do = field('do', 20);
    if ($do === 'login') {
        $q = $db->prepare('SELECT * FROM admins WHERE username = ?');
        $q->execute([field('user', 50)]);
        $a = $q->fetch();
        if ($a && password_verify(field('pass', 200), $a['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin'] = $a['id'];
        } else { sleep(2); $msg = 'Wrong username or password.'; }
    } elseif (isset($_SESSION['admin'])) {
        if ($do === 'logout') { $_SESSION = []; session_destroy(); header('Location: admin.php'); exit; }
        if ($do === 'add' && field('name', 100) && field('quote', 2000)) {
            $db->prepare('INSERT INTO testimonials (name, exam, quote) VALUES (?,?,?)')->execute([field('name', 100), field('exam', 30), field('quote', 2000)]);
        }
        if ($do === 'del_t') $db->prepare('DELETE FROM testimonials WHERE id = ?')->execute([(int)field('id', 10)]);
        if ($do === 'del_e') $db->prepare('DELETE FROM enquiries WHERE id = ?')->execute([(int)field('id', 10)]);
        header('Location: admin.php'); exit;
    }
}
function hidden(string $do, $id = ''): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf()) . '"><input type="hidden" name="do" value="' . e($do) . '"><input type="hidden" name="id" value="' . e($id) . '">';
}
$in = isset($_SESSION['admin']);
$enq = $in ? $db->query('SELECT * FROM enquiries ORDER BY id DESC LIMIT 100')->fetchAll() : [];
$tes = $in ? $db->query('SELECT * FROM testimonials ORDER BY id DESC')->fetchAll() : [];
$total = $in ? $db->query('SELECT COUNT(*) FROM enquiries')->fetchColumn() : 0;
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin | The Success Lab Africa</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Plus+Jakarta+Sans:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin.css">
</head>
<body>
<header><div class="w"><b>The Success Lab Africa</b><a href="index.html">View website</a>
<?php if ($in): ?><a href="index.html#appearance">Colours</a><form method="post"><?= hidden('logout') ?><button class="ghost">Log out</button></form><?php endif; ?>
</div></header>
<main class="w">
<?php if ($msg): ?><p class="card alert" role="alert"><?= e($msg) ?></p><?php endif; ?>
<?php if (!$in): ?>
<form method="post" class="card login"><h1>Welcome back</h1><p class="muted">Log in to manage your website.</p><?= hidden('login') ?>
<label>Username<input name="user" autocomplete="username" required></label>
<label>Password<input type="password" name="pass" autocomplete="current-password" required></label>
<button>Log in</button><p><a href="reset.php">Forgot password?</a></p></form>
<?php else: ?>
<h1>Dashboard</h1><p><a class="btn gold" href="manage.php">Edit website, photos and security</a></p>
<?php if (!$db->query("SELECT 1 FROM settings WHERE name='recovery'")->fetchColumn()): ?><p class="card alert">Create a recovery code on the edit page, in case you forget your password.</p><?php endif; ?>
<div class="stats"><a class="card" href="#enquiries"><strong><?= (int)$total ?></strong>Enquiries</a><a class="card" href="#testimonials"><strong><?= count($tes) ?></strong>Testimonials</a></div>
<section id="enquiries"><h2>Enquiries</h2><p class="muted">Newest first. Up to 100 are shown.</p>
<?php if (!$enq): ?><p class="card">No enquiries yet. New ones from your website will appear here.</p><?php endif; ?>
<?php foreach ($enq as $r): ?>
<article class="card"><b><?= e($r['name']) ?></b><br><span class="tag"><?= e($r['exam']) ?></span><span class="tag"><?= e($r['format']) ?></span>
<p><?= nl2br(e($r['message'])) ?></p><p class="muted"><?= e($r['phone']) ?><br><?= e($r['email']) ?><br>Received <?= e($r['created']) ?></p>
<div class="row"><a class="btn gold" href="tel:<?= e($r['phone']) ?>">Call</a><a class="btn ghost" href="mailto:<?= e($r['email']) ?>">Email</a>
<form method="post" onsubmit="return confirm('Delete this enquiry permanently?')"><?= hidden('del_e', $r['id']) ?><button class="ghost">Delete</button></form></div></article>
<?php endforeach; ?></section>
<section id="testimonials"><h2>Testimonials</h2>
<form method="post" class="card"><?= hidden('add') ?><p class="muted">Publish only real testimonials that the student has agreed to share.</p>
<label>Student name<input name="name" maxlength="100" required></label>
<label>Examination<input name="exam" maxlength="30" placeholder="WAEC"></label>
<label>Their words<textarea name="quote" rows="4" maxlength="2000" required></textarea></label>
<button>Publish testimonial</button></form>
<?php if (!$tes): ?><p class="card">No testimonials published yet.</p><?php endif; ?>
<?php foreach ($tes as $t): ?>
<article class="card"><p>“<?= e($t['quote']) ?>”</p><b><?= e($t['name']) ?></b> <span class="tag"><?= e($t['exam']) ?></span>
<form method="post" class="row" onsubmit="return confirm('Remove this testimonial?')"><?= hidden('del_t', $t['id']) ?><button class="ghost">Delete</button></form></article>
<?php endforeach; ?></section>
<?php endif; ?>
</main>
</body>
</html>
$db = db();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok($_POST['csrf'] ?? '')) {
    $do = field('do', 20);
    if ($do === 'login') {
        $q = $db->prepare('SELECT * FROM admins WHERE username = ?');
        $q->execute([field('user', 50)]);
        $a = $q->fetch();
        if ($a && password_verify(field('pass', 200), $a['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin'] = $a['id'];
        } else { sleep(2); $msg = 'Wrong username or password.'; }
    } elseif (isset($_SESSION['admin'])) {
        if ($do === 'logout') { $_SESSION = []; session_destroy(); header('Location: admin.php'); exit; }
        if ($do === 'add' && field('name', 100) && field('quote', 2000)) {
            $db->prepare('INSERT INTO testimonials (name, exam, quote) VALUES (?,?,?)')->execute([field('name', 100), field('exam', 30), field('quote', 2000)]);
        }
        if ($do === 'del_t') $db->prepare('DELETE FROM testimonials WHERE id = ?')->execute([(int)field('id', 10)]);
        if ($do === 'del_e') $db->prepare('DELETE FROM enquiries WHERE id = ?')->execute([(int)field('id', 10)]);
        header('Location: admin.php'); exit;
    }
}
function hidden(string $do, $id = ''): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf()) . '"><input type="hidden" name="do" value="' . e($do) . '"><input type="hidden" name="id" value="' . e($id) . '">';
}
$in = isset($_SESSION['admin']);
$enq = $in ? $db->query('SELECT * FROM enquiries ORDER BY id DESC LIMIT 100')->fetchAll() : [];
$tes = $in ? $db->query('SELECT * FROM testimonials ORDER BY id DESC')->fetchAll() : [];
$total = $in ? $db->query('SELECT COUNT(*) FROM enquiries')->fetchColumn() : 0;
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin | The Success Lab Africa</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Plus+Jakarta+Sans:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin.css">
</head>
<body>
<header><div class="w"><b>The Success Lab Africa</b><a href="index.html">View website</a>
<?php if ($in): ?><a href="index.html#appearance">Colours</a><form method="post"><?= hidden('logout') ?><button class="ghost">Log out</button></form><?php endif; ?>
</div></header>
<main class="w">
<?php if ($msg): ?><p class="card alert" role="alert"><?= e($msg) ?></p><?php endif; ?>
<?php if (!$in): ?>
<form method="post" class="card login"><h1>Welcome back</h1><p class="muted">Log in to manage your website.</p><?= hidden('login') ?>
<label>Username<input name="user" autocomplete="username" required></label>
<label>Password<input type="password" name="pass" autocomplete="current-password" required></label>
<button>Log in</button><p><a href="reset.php">Forgot password?</a></p></form>
<?php else: ?>
<h1>Dashboard</h1><p><a class="btn gold" href="manage.php">Edit website, photos and security</a></p>
<?php if (!$db->query("SELECT 1 FROM settings WHERE name='recovery'")->fetchColumn()): ?><p class="card alert">Create a recovery code on the edit page, in case you forget your password.</p><?php endif; ?>
<div class="stats"><a class="card" href="#enquiries"><strong><?= (int)$total ?></strong>Enquiries</a><a class="card" href="#testimonials"><strong><?= count($tes) ?></strong>Testimonials</a></div>
<section id="enquiries"><h2>Enquiries</h2><p class="muted">Newest first. Up to 100 are shown.</p>
<?php if (!$enq): ?><p class="card">No enquiries yet. New ones from your website will appear here.</p><?php endif; ?>
<?php foreach ($enq as $r): ?>
<article class="card"><b><?= e($r['name']) ?></b><br><span class="tag"><?= e($r['exam']) ?></span><span class="tag"><?= e($r['format']) ?></span>
<p><?= nl2br(e($r['message'])) ?></p><p class="muted"><?= e($r['phone']) ?><br><?= e($r['email']) ?><br>Received <?= e($r['created']) ?></p>
<div class="row"><a class="btn gold" href="tel:<?= e($r['phone']) ?>">Call</a><a class="btn ghost" href="mailto:<?= e($r['email']) ?>">Email</a>
<form method="post" onsubmit="return confirm('Delete this enquiry permanently?')"><?= hidden('del_e', $r['id']) ?><button class="ghost">Delete</button></form></div></article>
<?php endforeach; ?></section>
<section id="testimonials"><h2>Testimonials</h2>
<form method="post" class="card"><?= hidden('add') ?><p class="muted">Publish only real testimonials that the student has agreed to share.</p>
<label>Student name<input name="name" maxlength="100" required></label>
<label>Examination<input name="exam" maxlength="30" placeholder="WAEC"></label>
<label>Their words<textarea name="quote" rows="4" maxlength="2000" required></textarea></label>
<button>Publish testimonial</button></form>
<?php if (!$tes): ?><p class="card">No testimonials published yet.</p><?php endif; ?>
<?php foreach ($tes as $t): ?>
<article class="card"><p>“<?= e($t['quote']) ?>”</p><b><?= e($t['name']) ?></b> <span class="tag"><?= e($t['exam']) ?></span>
<form method="post" class="row" onsubmit="return confirm('Remove this testimonial?')"><?= hidden('del_t', $t['id']) ?><button class="ghost">Delete</button></form></article>
<?php endforeach; ?></section>
<?php endif; ?>
</main>
</body>
</html>
