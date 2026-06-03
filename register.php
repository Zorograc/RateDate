<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

require_guest();

$errors = [];
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordRepeat = $_POST['password_repeat'] ?? '';

    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        $errors[] = 'Uporabniško ime naj ima 3-30 znakov in lahko vsebuje črke, številke ter podčrtaj.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Vnesite veljaven e-postni naslov.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Geslo mora imeti vsaj 8 znakov.';
    }
    if ($password !== $passwordRepeat) {
        $errors[] = 'Gesli se ne ujemata.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
        $errors[] = 'Uporabniško ime ali e-pošta je že v uporabi.';
        }
    }

    if (!$errors) {
        $stmt = db()->prepare(
            'INSERT INTO users (username, email, password_hash, role, reminder_time) VALUES (?, ?, ?, "user", "20:00:00")'
        );
        $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
        $_SESSION['user_id'] = (int) db()->lastInsertId();
        flash('Registracija je uspela. Dobrodošli v RateDate!', 'success');
        redirect('dashboard.php');
    }
}

layout_header('Registracija');
?>
<section class="auth-shell">
    <form method="post" class="form-card" novalidate>
        <h1>Ustvari račun</h1>
        <?php foreach ($errors as $error): ?>
            <div class="form-error"><?= e($error) ?></div>
        <?php endforeach; ?>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>Uporabniško ime
            <input name="username" value="<?= e($username) ?>" required minlength="3" maxlength="30" pattern="[A-Za-z0-9_]+">
        </label>
        <label>E-posta
            <input name="email" type="email" value="<?= e($email) ?>" required>
        </label>
        <label>Geslo
            <input name="password" type="password" required minlength="8">
        </label>
        <label>Ponovi geslo
            <input name="password_repeat" type="password" required minlength="8">
        </label>
        <button class="button primary full" type="submit">Registracija</button>
        <p class="muted">Že imate račun? <a href="login.php">Prijavite se</a>.</p>
    </form>
</section>
<?php layout_footer(); ?>
