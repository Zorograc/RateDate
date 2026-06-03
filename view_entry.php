<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    exit('Vnos ne obstaja.');
}

$stmt = db()->prepare(
    'SELECT de.*, u.username, m.name AS mood_name, m.emoji, m.color
     FROM day_entries de
     JOIN users u ON u.id = de.user_id
     JOIN moods m ON m.id = de.mood_id
     WHERE de.id = ?'
);
$stmt->execute([$id]);
$entry = $stmt->fetch();
$user = current_user();

if (!$entry || !user_can_view_entry($entry, $user)) {
    flash('Nimate dovoljenja za ogled tega vnosa.', 'warning');
    redirect('index.php');
}

$canEdit = $user && user_can_edit_entry($entry, $user);
$isOwner = $user && (int) $entry['user_id'] === (int) $user['id'];

$eventsStmt = db()->prepare('SELECT title, description FROM events WHERE entry_id = ? ORDER BY id');
$eventsStmt->execute([$id]);
$events = $eventsStmt->fetchAll();

$imagesStmt = db()->prepare('SELECT id, file_path, original_name FROM entry_images WHERE entry_id = ? ORDER BY id');
$imagesStmt->execute([$id]);
$images = $imagesStmt->fetchAll();

layout_header('Vnos');
?>
<article class="entry-detail">
    <header class="entry-hero" style="--mood-color: <?= e($entry['color']) ?>">
        <div>
            <p class="eyebrow"><?= e(date('d. m. Y', strtotime($entry['rating_date']))) ?></p>
            <h1><?= mood_icon($entry['emoji'], 'inline-heading-icon') ?> Dan ocenjen z <?= (int) $entry['rating'] ?>/10</h1>
            <p><?= e($entry['mood_name']) ?> - <?= e(visibility_label($entry['visibility'])) ?></p>
        </div>
        <?php if ($canEdit): ?>
            <div class="entry-actions">
                <a class="button secondary" href="entry.php?id=<?= (int) $entry['id'] ?>">Uredi</a>
                <form method="post" action="delete_entry.php" onsubmit="return confirm('Res želite izbrisati ta vnos?');">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= (int) $entry['id'] ?>">
                    <button class="button danger" type="submit">Izbriši</button>
                </form>
            </div>
        <?php endif; ?>
    </header>

    <?php if ($entry['visibility'] === 'public_full' && $entry['public_note']): ?>
        <section class="panel">
            <h2>Javni zapis</h2>
            <p><?= e($entry['public_note']) ?></p>
        </section>
    <?php endif; ?>

    <?php if ($isOwner || ($user && $user['role'] === 'admin')): ?>
        <section class="panel">
            <h2>Zasebni zapis</h2>
            <?php if ($entry['private_note']): ?>
                <p class="note-text"><?= nl2br(e($entry['private_note'])) ?></p>
            <?php else: ?>
                <p class="muted">Zasebnega zapisa ni.</p>
            <?php endif; ?>
        </section>

        <section class="section-grid">
            <div class="panel">
                <div class="section-heading">
                    <h2>Dogodki</h2>
                    <span><?= count($events) ?> vnosov</span>
                </div>
                <?php foreach ($events as $event): ?>
                    <div class="event-view">
                        <strong><?= e($event['title']) ?></strong>
                        <?php if ($event['description']): ?>
                            <p><?= e($event['description']) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if (!$events): ?>
                    <p class="muted">Dogodki niso dodani.</p>
                <?php endif; ?>
            </div>

            <div class="panel">
                <div class="section-heading">
                    <h2>Slike</h2>
                    <span><?= count($images) ?> datotek</span>
                </div>
                <div class="image-grid">
                    <?php foreach ($images as $image): ?>
                        <img src="<?= e(UPLOAD_URL . '/' . $image['file_path']) ?>" alt="<?= e($image['original_name']) ?>">
                    <?php endforeach; ?>
                </div>
                <?php if (!$images): ?>
                    <p class="muted">Slike niso dodane.</p>
                <?php endif; ?>
            </div>
        </section>
    <?php else: ?>
        <section class="panel">
            <p class="muted">Zasebni zapis, dogodki in slike so vidni samo lastniku vnosa.</p>
        </section>
    <?php endif; ?>
</article>
<?php layout_footer(); ?>
