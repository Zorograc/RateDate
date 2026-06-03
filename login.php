<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

require_guest();

$errors = [];
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {
        $errors[] = 'Vnesite uporabniško ime/e-pošto in geslo.';
    } else {
        $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            flash('Uspešno ste prijavljeni.', 'success');
            redirect('dashboard.php');
        }

        $errors[] = 'Prijava ni uspela. Preverite podatke.';
    }
}

layout_header('Prijava');
?>
<section class="auth-shell">
    <form method="post" class="form-card" novalidate>
        <h1>Prijava</h1>
        <?php foreach ($errors as $error): ?>
            <div class="form-error"><?= e($error) ?></div>
        <?php endforeach; ?>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>Uporabniško ime ali e-pošta
            <input name="login" value="<?= e($login) ?>" required>
        </label>
        <label>Geslo
            <input name="password" type="password" required>
        </label>
        <button class="button primary full" type="submit">Prijava</button>
        <p class="muted">Nimate računa? <a href="register.php">Registrirajte se</a>.</p>
    </form>
</section>
<?php layout_footer(); ?>
