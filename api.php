<?php
require __DIR__ . '/db.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
function out(array $d, int $code = 200) { http_response_code($code); echo json_encode($d); exit; }

try {
    $db = db();
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $theme = $db->query("SELECT value FROM settings WHERE name='theme'")->fetchColumn();
        out([
            'theme' => $theme ? json_decode($theme) : null,
            'testimonials' => $db->query('SELECT name, exam, quote FROM testimonials ORDER BY id DESC')->fetchAll(),
            'content' => json_decode((string)$db->query("SELECT value FROM settings WHERE name='content'")->fetchColumn()),
            'csrf' => isset($_SESSION['admin']) ? csrf() : null,
        ]);
    }
    $action = $_GET['action'] ?? '';
    if ($action === 'theme') {
        if (!isset($_SESSION['admin']) || !csrf_ok($_SERVER['HTTP_X_CSRF'] ?? '')) out(['error' => 'Log in on the Admin page first.'], 403);
        $t = json_decode(file_get_contents('php://input'), true);
        $valid = is_array($t) && count($t) === 7;
        foreach ($valid ? $t : [] as $c) $valid = $valid && is_string($c) && preg_match('/^#[0-9a-f]{6}$/i', $c);
        if (!$valid) out(['error' => 'Invalid colours.'], 422);
        $db->prepare("INSERT INTO settings (name, value) VALUES ('theme', ?) ON CONFLICT (name) DO UPDATE SET value = EXCLUDED.value")->execute([json_encode(array_values($t))]);
        out(['ok' => true]);
    }
    if ($action === 'enquiry') {
        $row = [field('Name', 100), field('Phone', 30), field('Email', 150), field('Exam', 30), field('Format', 40), field('Message', 3000)];
        if (in_array('', $row, true) || !filter_var($row[2], FILTER_VALIDATE_EMAIL) || !preg_match('/^[+0-9 ()-]{10,}$/', $row[1])) out(['error' => 'Please check your details.'], 422);
        $ip = substr($_SERVER['HTTP_X_NF_CLIENT_CONNECTION_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '', 0, 45);
        $q = $db->prepare('SELECT COUNT(*) FROM enquiries WHERE ip = ? AND created > NOW() - INTERVAL \'1 hour\'');
        $q->execute([$ip]);
        if ($q->fetchColumn() >= 10) out(['error' => 'Too many enquiries. Try again later.'], 429);
        $db->prepare('INSERT INTO enquiries (name, phone, email, exam, format, message, ip) VALUES (?,?,?,?,?,?,?)')->execute([...$row, $ip]);
        out(['ok' => true]);
    }
    out(['error' => 'Not found.'], 404);
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    out(['error' => 'The server could not complete this request.'], 500);
}
