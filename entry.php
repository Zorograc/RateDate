<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$user = require_login();
$moods = get_moods();
$pdo = db();
$entryId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$entry = null;
$events = [];
$errors = [];

if ($entryId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM day_entries WHERE id = ?');
    $stmt->execute([$entryId]);
    $entry = $stmt->fetch();
    if (!$entry || !user_can_edit_entry($entry, $user)) {
        flash('Nimate dovoljenja za urejanje tega vnosa.', 'warning');
        redirect('index.php');
    }
    $eventsStmt = $pdo->prepare('SELECT title, description FROM events WHERE entry_id = ? ORDER BY id');
    $eventsStmt->execute([$entryId]);
    $events = $eventsStmt->fetchAll();
}

$ratingDate = $_GET['date'] ?? date('Y-m-d');
$dateSpecified = array_key_exists('date', $_GET);
if ($entry) {
    $ratingDate = $entry['rating_date'];
} elseif ($dateSpecified && is_valid_date($ratingDate)) {
    $existingStmt = $pdo->prepare('SELECT id FROM day_entries WHERE user_id = ? AND rating_date = ?');
    $existingStmt->execute([$user['id'], $ratingDate]);
    $existingEntry = $existingStmt->fetch();
    if ($existingEntry) {
        redirect('entry.php?id=' . (int) $existingEntry['id']);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $ratingDate = trim($_POST['rating_date'] ?? '');
    $rating = (int) ($_POST['rating'] ?? 0);
    $moodId = (int) ($_POST['mood_id'] ?? 0);
    $privateNote = trim($_POST['private_note'] ?? '');
    $publicNote = trim($_POST['public_note'] ?? '');
    $visibility = $_POST['visibility'] ?? 'private';
    $eventTitles = $_POST['event_title'] ?? [];
    $eventDescriptions = $_POST['event_description'] ?? [];

    if ($entry) {
        $ratingDate = $entry['rating_date'];
    }

    if (!is_valid_date($ratingDate)) {
        $errors[] = 'Datum ni veljaven.';
    }
    if ($rating < 1 || $rating > 10) {
        $errors[] = 'Ocena mora biti med 1 in 10.';
    }
    if (!array_filter($moods, fn ($mood) => (int) $mood['id'] === $moodId)) {
        $errors[] = 'Izberite veljavno razpoloženje.';
    }
    if (!in_array($visibility, ['private', 'public_mood', 'public_full'], true)) {
        $errors[] = 'Vidnost ni veljavna.';
    }
    if (mb_strlen($privateNote) > 5000) {
        $errors[] = 'Zasebni zapis je predolg.';
    }
    if (mb_strlen($publicNote) > 240) {
        $errors[] = 'Javni zapis naj ima najvec 240 znakov.';
    }

    $duplicateStmt = $pdo->prepare('SELECT id FROM day_entries WHERE user_id = ? AND rating_date = ? AND id <> ?');
    $duplicateStmt->execute([$user['id'], $ratingDate, $entryId]);
    if ($duplicateStmt->fetch()) {
        $errors[] = 'Za ta datum že obstaja vnos.';
    }

    if (!$errors) {
        $pdo->beginTransaction();
        if ($entry) {
            $stmt = $pdo->prepare(
                'UPDATE day_entries
                 SET rating_date = ?, rating = ?, mood_id = ?, private_note = ?, public_note = ?, visibility = ?
                 WHERE id = ?'
            );
            $stmt->execute([$ratingDate, $rating, $moodId, $privateNote, $publicNote, $visibility, $entryId]);
            $savedId = $entryId;
            $pdo->prepare('DELETE FROM events WHERE entry_id = ?')->execute([$savedId]);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO day_entries (user_id, mood_id, rating_date, rating, private_note, public_note, visibility)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$user['id'], $moodId, $ratingDate, $rating, $privateNote, $publicNote, $visibility]);
            $savedId = (int) $pdo->lastInsertId();
        }

        $eventStmt = $pdo->prepare('INSERT INTO events (entry_id, title, description) VALUES (?, ?, ?)');
        foreach ($eventTitles as $idx => $title) {
            $title = trim((string) $title);
            $description = trim((string) ($eventDescriptions[$idx] ?? ''));
            if ($title !== '') {
                $eventStmt->execute([$savedId, mb_substr($title, 0, 120), mb_substr($description, 0, 1000)]);
            }
        }

        if (!empty($_FILES['images']['name'][0])) {
            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0775, true);
            }
            $imageStmt = $pdo->prepare('INSERT INTO entry_images (entry_id, file_path, original_name) VALUES (?, ?, ?)');
            foreach ($_FILES['images']['name'] as $idx => $name) {
                if ($_FILES['images']['error'][$idx] !== UPLOAD_ERR_OK) {
                    continue;
                }
                $tmpName = $_FILES['images']['tmp_name'][$idx];
                $size = (int) $_FILES['images']['size'][$idx];
                $mime = mime_content_type($tmpName);
                if ($size > 2_000_000 || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
                    continue;
                }
                $extension = pathinfo($name, PATHINFO_EXTENSION);
                $fileName = 'entry_' . $savedId . '_' . bin2hex(random_bytes(8)) . '.' . strtolower($extension);
                $target = UPLOAD_DIR . '/' . $fileName;
                if (move_uploaded_file($tmpName, $target)) {
                    $imageStmt->execute([$savedId, $fileName, mb_substr((string) $name, 0, 180)]);
                }
            }
        }

        $pdo->commit();
        flash('Vnos je shranjen.', 'success');
        redirect('view_entry.php?id=' . $savedId);
    }
}

$form = [
    'rating_date' => $_POST['rating_date'] ?? $ratingDate,
    'rating' => $_POST['rating'] ?? ($entry['rating'] ?? 7),
    'mood_id' => $_POST['mood_id'] ?? ($entry['mood_id'] ?? ($moods[0]['id'] ?? 1)),
    'private_note' => $_POST['private_note'] ?? ($entry['private_note'] ?? ''),
    'public_note' => $_POST['public_note'] ?? ($entry['public_note'] ?? ''),
    'visibility' => $_POST['visibility'] ?? ($entry['visibility'] ?? 'private'),
];

layout_header($entry ? 'Uredi vnos' : 'Nov vnos');
?>
<section class="form-layout">
    <form method="post" enctype="multipart/form-data" class="form-card wide-form" novalidate>
        <h1><?= $entry ? 'Uredi vnos' : 'Nov dnevni vnos' ?></h1>
        <?php foreach ($errors as $error): ?>
            <div class="form-error"><?= e($error) ?></div>
        <?php endforeach; ?>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="form-grid">
            <label>Datum
                <?php if ($entry): ?>
                    <input type="date" value="<?= e((string) $form['rating_date']) ?>" readonly>
                    <input type="hidden" name="rating_date" value="<?= e((string) $form['rating_date']) ?>">
                <?php else: ?>
                    <input type="date" name="rating_date" value="<?= e((string) $form['rating_date']) ?>" required>
                <?php endif; ?>
            </label>
            <label>Ocena dneva
                <input type="number" name="rating" min="1" max="10" value="<?= e((string) $form['rating']) ?>" required>
            </label>
        </div>

        <label>Občutek
            <select name="mood_id" required>
                <?php foreach ($moods as $mood): ?>
                    <option value="<?= (int) $mood['id'] ?>" <?= (int) $form['mood_id'] === (int) $mood['id'] ? 'selected' : '' ?>>
                        <?= e($mood['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Misli in občutki (vidno samo vam)
            <textarea name="private_note" rows="7" maxlength="5000" placeholder="Kaj se je zgodilo in zakaj je bil dan tak?"><?= e((string) $form['private_note']) ?></textarea>
        </label>

        <label>Deli svoje počutje (vidno vsem)
            <input name="public_note" maxlength="240" value="<?= e((string) $form['public_note']) ?>" placeholder="Npr. Miren produktiven dan">
        </label>

        <label>Vidnost
            <select name="visibility">
                <option value="private" <?= $form['visibility'] === 'private' ? 'selected' : '' ?>>Zasebno</option>
                <option value="public_mood" <?= $form['visibility'] === 'public_mood' ? 'selected' : '' ?>>Javna samo ocena in občutek</option>
                <option value="public_full" <?= $form['visibility'] === 'public_full' ? 'selected' : '' ?>>Javna ocena, občutek ter misli in občutki</option>
            </select>
        </label>

        <div class="events-editor">
            <div class="section-heading">
                <h2>Dogodki dneva</h2>
                <button class="button secondary small" type="button" data-add-event>Dodaj dogodek</button>
            </div>
            <div data-events>
                <?php $eventRows = $_POST['event_title'] ?? array_column($events, 'title') ?: ['']; ?>
                <?php foreach ($eventRows as $idx => $title): ?>
                    <?php $desc = $_POST['event_description'][$idx] ?? ($events[$idx]['description'] ?? ''); ?>
                    <div class="event-row">
                        <input name="event_title[]" maxlength="120" value="<?= e((string) $title) ?>" placeholder="Naslov dogodka">
                        <input name="event_description[]" maxlength="1000" value="<?= e((string) $desc) ?>" placeholder="Kratek opis">
                        <button class="button danger small event-remove" type="button" data-remove-event title="Odstrani dogodek" aria-label="Odstrani dogodek">
                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <label>Slike
            <input type="file" name="images[]" accept="image/png,image/jpeg,image/webp,image/gif" multiple>
        </label>

        <div class="form-actions">
            <button class="button primary" type="submit">Shrani</button>
            <a class="button secondary" href="dashboard.php">Prekliči</a>
        </div>
    </form>
</section>
<?php layout_footer(); ?>
