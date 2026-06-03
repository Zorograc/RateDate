<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$user = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $reminderTime = trim($_POST['reminder_time'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($reminderTime !== '' && !preg_match('/^\d{2}:\d{2}$/', $reminderTime)) {
        $errors[] = 'Ura opomnika ni veljavna.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'E-pošta ni veljavna.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
        $stmt->execute([$email, $user['id']]);
        if ($stmt->fetch()) {
            $errors[] = 'Ta e-pošta je že uporabljena.';
        }
    }

    if (!$errors) {
        $timeForDb = $reminderTime === '' ? null : $reminderTime . ':00';
        $stmt = db()->prepare('UPDATE users SET email = ?, reminder_time = ? WHERE id = ?');
        $stmt->execute([$email, $timeForDb, $user['id']]);
        flash('Profil je posodobljen.', 'success');
        redirect('profile.php');
    }
}

$user = require_login();
layout_header('Profil');
?>
<section class="auth-shell">
    <form method="post" class="form-card" novalidate>
        <h1>Profil</h1>
        <?php foreach ($errors as $error): ?>
            <div class="form-error"><?= e($error) ?></div>
        <?php endforeach; ?>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>Uporabniško ime
            <input value="<?= e($user['username']) ?>" disabled>
        </label>
        <label>E-pošta
            <input type="email" name="email" value="<?= e($user['email']) ?>" required>
        </label>
        <label>Dnevni opomnik
            <input type="time" name="reminder_time" value="<?= e($user['reminder_time'] ? substr($user['reminder_time'], 0, 5) : '') ?>">
        </label>
        <button class="button primary full" type="submit">Shrani profil</button>
    </form>
</section>
<?php layout_footer(); ?>
