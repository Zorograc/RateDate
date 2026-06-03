<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function mood_icon(?string $icon, string $class = ''): string
{
    $icon = trim((string) $icon);
    if (!preg_match('/^fa-[a-z0-9-]+$/', $icon)) {
        return e($icon);
    }

    $classes = trim('fa-solid ' . $icon . ' mood-icon ' . $class);

    return '<i class="' . e($classes) . '" aria-hidden="true"></i>';
}

function visibility_label(?string $visibility): string
{
    return match ($visibility) {
        'private' => 'Zasebno',
        'public_mood' => 'Javno',
        'public_full' => 'Javno z zapisom',
        default => (string) $visibility,
    };
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = db()->prepare('SELECT id, username, email, role, reminder_time FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    return $user ?: null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('Za dostop do zasebnega dela se morate prijaviti.', 'warning');
        header('Location: login.php');
        exit;
    }

    return $user;
}

function require_guest(): void
{
    if (current_user()) {
        flash('Ste že prijavljeni.', 'info');
        redirect('dashboard.php');
    }
}

function flash(string $message, string $type = 'info'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function consume_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(400);
        exit('Neveljaven varnostni žeton.');
    }
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function is_valid_date(string $date): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt && $dt->format('Y-m-d') === $date;
}

function layout_header(string $title): void
{
    header('Content-Type: text/html; charset=utf-8');
    $user = current_user();
    $fullTitle = $title === APP_NAME ? APP_NAME : $title . ' | ' . APP_NAME;
    ?>
<!doctype html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($fullTitle) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>">
    <script defer src="assets/app.js?v=<?= filemtime(__DIR__ . '/assets/app.js') ?>"></script>
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php">RateDate</a>
    <nav class="nav">
        <a href="index.php">Javno</a>
        <?php if ($user): ?>
            <a href="dashboard.php">Moj dnevnik</a>
            <a href="entry.php">Nov vnos</a>
            <a href="profile.php">Profil</a>
            <form method="post" action="logout.php" class="inline-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <button type="submit" class="link-button">Odjava</button>
            </form>
        <?php else: ?>
            <a href="login.php">Prijava</a>
            <a href="register.php">Registracija</a>
        <?php endif; ?>
    </nav>
</header>
<main class="container">
    <?php foreach (consume_flash() as $message): ?>
        <div class="flash flash-<?= e($message['type']) ?>"><?= e($message['message']) ?></div>
    <?php endforeach; ?>
    <?php
}

function layout_footer(): void
{
    ?>
</main>
<footer class="footer">
    <span>RateDate</span>
    <span>Spremljaj dneve, ne samo datumov.</span>
</footer>
</body>
</html>
    <?php
}

function get_moods(): array
{
    return db()->query('SELECT id, name, emoji, color FROM moods ORDER BY id')->fetchAll();
}

function user_can_view_entry(array $entry, ?array $user): bool
{
    if ($entry['visibility'] === 'public_mood' || $entry['visibility'] === 'public_full') {
        return true;
    }

    return $user && ((int) $entry['user_id'] === (int) $user['id'] || $user['role'] === 'admin');
}

function user_can_edit_entry(array $entry, array $user): bool
{
    return (int) $entry['user_id'] === (int) $user['id'] || $user['role'] === 'admin';
}
