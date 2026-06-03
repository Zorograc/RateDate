<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$user = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metoda ni dovoljena.');
}

verify_csrf();
$id = (int) ($_POST['id'] ?? 0);

$stmt = db()->prepare('SELECT * FROM day_entries WHERE id = ?');
$stmt->execute([$id]);
$entry = $stmt->fetch();

if (!$entry || !user_can_edit_entry($entry, $user)) {
    http_response_code(403);
    exit('Nimate dovoljenja za brisanje tega vnosa.');
}

$imagesStmt = db()->prepare('SELECT file_path FROM entry_images WHERE entry_id = ?');
$imagesStmt->execute([$id]);
$images = $imagesStmt->fetchAll();

$deleteStmt = db()->prepare('DELETE FROM day_entries WHERE id = ?');
$deleteStmt->execute([$id]);

foreach ($images as $image) {
    $path = UPLOAD_DIR . '/' . $image['file_path'];
    if (is_file($path)) {
        unlink($path);
    }
}

flash('Vnos je izbrisan.', 'success');
redirect('dashboard.php');

