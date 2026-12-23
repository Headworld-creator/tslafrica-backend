<?php
require __DIR__ . '/db.php';
require __DIR__ . '/defaults.php';
if (!isset($_SESSION['admin'])) { header('Location: admin.php'); exit; }
$db = db();
function get_json(PDO $db, string $n): array {
    $q = $db->prepare('SELECT value FROM settings WHERE name = ?'); $q->execute([$n]);
    return json_decode((string)$q->fetchColumn(), true) ?: [];
}
function put(PDO $db, string $n, string $v): void { $db->prepare('INSERT INTO settings (name, value) VALUES (?, ?) ON CONFLICT (name) DO UPDATE SET value = EXCLUDED.value')->execute([$n, $v]); }
function hidden(string $do): string { return '<input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="do" value="'.e($do).'">'; }
$c = get_json($db, 'content');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $msg = 'Saved.';
    $do = field('do', 20);
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $msg = 'Nothing saved. Reload the page, and use a smaller file if you were uploading.';
    } elseif ($do === 'content') {
        foreach (TEXTS as $k => $t) $c['text'][$k] = field("t_$k", 2000);
        foreach (CONTACT as $k => $v) $c['contact'][$k] = field("c_$k", 200) ?: $v;
        $c['banner'] = field('banner', 300);
        $c['courses'] = [];
        for ($i = 0; $i < 6; $i++) {
            if (field("title$i", 80) === '') continue;
            $c['courses'][] = [field("title$i", 80), field("desc$i", 300), field("learn$i", 1500), field("goal$i", 500), field("exams$i", 100)];
        }
        put($db, 'content', json_encode($c));
    } elseif ($do === 'photo' || $do === 'unphoto') {
        $slot = field('slot', 5) === 'tutor' ? 'tutor' : 'hero';
        $new = '';
        if ($do === 'photo') {
            $f = $_FILES['photo'] ?? null;
            $info = ($f && $f['error'] === UPLOAD_ERR_OK && $f['size'] <= 2097152) ? @getimagesize($f['tmp_name']) : false;
            $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$info['mime'] ?? ''] ?? '';
            if ($ext) {
                $db->prepare('INSERT INTO photos (slot, mime, data) VALUES (?, ?, ?) ON CONFLICT (slot) DO UPDATE SET mime = EXCLUDED.mime, data = EXCLUDED.data')
                   ->execute([$slot, $info['mime'], base64_encode(file_get_contents($f['tmp_name']))]);
                $new = "photo.php?s=$slot&v=" . time();
            }
        }
        if ($do === 'photo' && !$new) {
            $msg = 'Upload failed. Use a JPG, PNG or WebP under 2 MB.';
        } else {
            if ($do === 'unphoto') $db->prepare('DELETE FROM photos WHERE slot = ?')->execute([$slot]);
            $c['photos'][$slot] = $new;
            put($db, 'content', json_encode($c));
        }
    } elseif ($do === 'password') {
        $q = $db->prepare('SELECT password FROM admins WHERE id = ?'); $q->execute([$_SESSION['admin']]);
        if (!password_verify(field('old', 200), (string)$q->fetchColumn()) || strlen(field('new', 200)) < 10) $msg = 'Check your current password. The new one needs at least 10 characters.';
        else $db->prepare('UPDATE admins SET password = ? WHERE id = ?')->execute([password_hash(field('new', 200), PASSWORD_DEFAULT), $_SESSION['admin']]);
    } elseif ($do === 'recovery') {
        $code = bin2hex(random_bytes(8));
        put($db, 'recovery', password_hash($code, PASSWORD_DEFAULT));
        $msg = "Your recovery code is $code . Write it down now. It is shown only once.";
    } elseif ($do === 'backup') {
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="backup-' . date('Y-m-d') . '.json"');
        echo json_encode([
            'content' => $c, 'theme' => get_json($db, 'theme'),
            'testimonials' => $db->query('SELECT * FROM testimonials')->fetchAll(),
            'enquiries' => $db->query('SELECT * FROM enquiries')->fetchAll(),
        ]);
        exit;
    } elseif ($do === 'restore') {
        $b = json_decode((string)@file_get_contents($_FILES['backup']['tmp_name'] ?? ''), true);
        if (!is_array($b) || !isset($b['testimonials'], $b['enquiries'])) {
            $msg = 'That is not a valid backup file.';
        } else {
            try {
                $db->beginTransaction();
                foreach (['testimonials'=>['id','name','exam','quote'], 'enquiries'=>['id','name','phone','email','exam','format','message','ip','created']] as $table => $cols) {
                    $q = $db->prepare("INSERT INTO $table (" . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ') ON CONFLICT (id) DO NOTHING');
                    foreach ($b[$table] as $row) $q->execute(array_map(fn($k) => $row[$k] ?? '', $cols));
                }
                foreach (['testimonials', 'enquiries'] as $t) $db->query("SELECT setval(pg_get_serial_sequence('$t', 'id'), COALESCE((SELECT MAX(id) FROM $t), 0) + 1, false)");
                if (!empty($b['content'])) put($db, 'content', json_encode($b['content']));
                $t = $b['theme'] ?? [];
                if (count($t) === 7 && count(preg_grep('/^#[0-9a-f]{6}$/i', $t)) === 7) put($db, 'theme', json_encode(array_values($t)));
                $db->commit();
                $msg = 'Backup restored.';
            } catch (Throwable $ex) { $db->rollBack(); $msg = 'Restore failed. Nothing was changed.'; }
        }
    }
    $_SESSION['flash'] = $msg;
    header('Location: manage.php'); exit;
}
$msg = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
$courses = $c['courses'] ?? COURSES;
?>
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Edit website</title><link rel="stylesheet" href="admin.css">
<header><div class="w"><b>Edit website</b><a href="admin.php">Dashboard</a><a href="index.html">View website</a></div></header>
<main class="w">
<?php if ($msg): ?><p class="card alert" role="alert"><?= e($msg) ?></p><?php endif; ?>
<form method="post"><?= hidden('content') ?>
<details class="card" open><summary>Page text</summary>
<label>Announcement bar (leave empty to hide)<input name="banner" value="<?= e($c['banner'] ?? '') ?>"></label>
<?php foreach (TEXTS as $k => [$label, $orig]): ?><label><?= e($label) ?><textarea name="t_<?= e($k) ?>" rows="3"><?= e(($c['text'][$k] ?? '') ?: $orig) ?></textarea></label><?php endforeach; ?>
</details>
<details class="card"><summary>Contact details</summary>
<?php foreach (CONTACT as $k => $v): ?><label><?= e(ucfirst($k)) ?><input name="c_<?= e($k) ?>" value="<?= e($c['contact'][$k] ?? $v) ?>"></label><?php endforeach; ?>
</details>
<details class="card"><summary>Courses</summary><p class="muted">Up to six. Clear a title to delete that course.</p>
<?php for ($i = 0; $i < 6; $i++): $x = $courses[$i] ?? ['','','','','']; ?>
<h2>Course <?= $i + 1 ?></h2>
<label>Title<input name="title<?= $i ?>" value="<?= e($x[0]) ?>"></label>
<label>Short description<textarea name="desc<?= $i ?>"><?= e($x[1]) ?></textarea></label>
<label>What students learn (one per line)<textarea name="learn<?= $i ?>" rows="4"><?= e($x[2]) ?></textarea></label>
<label>Objective<textarea name="goal<?= $i ?>"><?= e($x[3]) ?></textarea></label>
<label>Examinations<input name="exams<?= $i ?>" value="<?= e($x[4]) ?>"></label>
<?php endfor; ?></details>
<button class="gold">Save text, contacts and courses</button></form>
<h2>Photos</h2>
<?php foreach (['hero'=>'Home page photo','tutor'=>'Tutor portrait'] as $slot => $label): $p = $c['photos'][$slot] ?? ''; ?>
<div class="card"><b><?= e($label) ?></b><?php if ($p): ?><img src="<?= e($p) ?>" alt="" style="display:block;max-width:160px"><?php endif; ?>
<form method="post" enctype="multipart/form-data"><?= hidden('photo') ?><input type="hidden" name="slot" value="<?= $slot ?>"><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required><button>Upload</button></form>
<?php if ($p): ?><form method="post" class="row" onsubmit="return confirm('Delete this photo permanently?')"><?= hidden('unphoto') ?><input type="hidden" name="slot" value="<?= $slot ?>"><button class="ghost">Delete photo</button></form><?php endif; ?></div>
<?php endforeach; ?>
<h2>Security</h2>
<form method="post" class="card"><?= hidden('password') ?><label>Current password<input type="password" name="old" required></label><label>New password<input type="password" name="new" minlength="10" required></label><button>Change password</button></form>
<form method="post" class="card"><?= hidden('recovery') ?><p>A recovery code lets you reset a forgotten password. Creating a new one cancels the old one.</p><button>Create recovery code</button></form>
<h2>Backup</h2>
<form method="post" class="card"><?= hidden('backup') ?><p class="muted">Keep this file private: it contains students’ details. Photos are not included, so keep your own copies.</p><button>Download backup</button></form>
<form method="post" class="card" enctype="multipart/form-data" onsubmit="return confirm('Restore? Current text and colours will be replaced by the backup.')"><?= hidden('restore') ?><input type="file" name="backup" accept=".json" required><button class="ghost">Restore backup</button></form>
</main>
