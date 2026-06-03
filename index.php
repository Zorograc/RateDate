<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$pdo = db();
$today = date('Y-m-d');

$todayStmt = $pdo->prepare(
    'SELECT COUNT(*) AS count_entries, AVG(rating) AS average_rating
     FROM day_entries
     WHERE rating_date = ? AND visibility IN ("public_mood", "public_full")'
);
$todayStmt->execute([$today]);
$todayStats = $todayStmt->fetch();

$moodStmt = $pdo->prepare(
    'SELECT m.emoji, m.name, COUNT(*) AS total
     FROM day_entries de
     JOIN moods m ON m.id = de.mood_id
     WHERE de.rating_date = ? AND de.visibility IN ("public_mood", "public_full")
     GROUP BY m.id
     ORDER BY total DESC
     LIMIT 1'
);
$moodStmt->execute([$today]);
$topMood = $moodStmt->fetch();

$chartStmt = $pdo->query(
    'SELECT rating_date, ROUND(AVG(rating), 1) AS average_rating, COUNT(*) AS total
     FROM day_entries
     WHERE rating_date >= DATE_SUB(CURDATE(), INTERVAL 4 DAY)
       AND visibility IN ("public_mood", "public_full")
     GROUP BY rating_date
     ORDER BY rating_date'
);
$chartRowsByDate = [];
foreach ($chartStmt->fetchAll() as $row) {
    $chartRowsByDate[$row['rating_date']] = $row;
}

$chartRows = [];
for ($daysAgo = 4; $daysAgo >= 0; $daysAgo--) {
    $date = date('Y-m-d', strtotime('-' . $daysAgo . ' days'));
    $chartRows[] = $chartRowsByDate[$date] ?? [
        'rating_date' => $date,
        'average_rating' => null,
        'total' => 0,
    ];
}

$feedStmt = $pdo->query(
    'SELECT de.id, de.rating, de.rating_date, de.visibility, de.public_note, m.emoji, m.name AS mood_name
     FROM day_entries de
     JOIN moods m ON m.id = de.mood_id
     WHERE de.visibility IN ("public_mood", "public_full")
     ORDER BY de.rating_date DESC, de.id DESC
     LIMIT 8'
);
$feed = $feedStmt->fetchAll();

layout_header(APP_NAME);
?>
<section class="hero">
    <div>
        <p class="eyebrow">Dnevnik razpoloženja</p>
        <h1>Kakšen dan imaš?</h1>
        <p>Zapiši oceno, razpoloženje in par besed, samo zase.</p>
        <div class="hero-actions">
            <a class="button primary" href="<?= current_user() ? 'dashboard.php' : 'register.php' ?>"><?= current_user() ? 'Odpri moj dnevnik' : 'Začni spremljati' ?></a>
            <a class="button secondary" href="<?= current_user() ? 'entry.php' : 'login.php' ?>"><?= current_user() ? 'Dodaj vnos' : 'Prijava' ?></a>
        </div>
    </div>
    <div class="today-card">
        <span class="today-label">Današnje povprečje</span>
        <strong><?= $todayStats['average_rating'] ? number_format((float) $todayStats['average_rating'], 1) : '-' ?>/10</strong>
          <?php
            if ($todayStats['count_entries'] == 1): 
                $stOcen = 'javna ocena';
            elseif ($todayStats['count_entries'] == 2):
                $stOcen = 'javni oceni';
            else:
                $stOcen = 'javnih ocen';
            endif;
          ?>
        <span><?= (int) $todayStats['count_entries'] ?> <?= $stOcen ?></span>
        <div class="big-emoji"><?= $topMood ? mood_icon($topMood['emoji']) : mood_icon('fa-face-smile') ?></div>
        <span><?= $topMood ? e($topMood['name']) : 'Še ni javnih vnosov' ?></span>
    </div>
</section>

<section class="section-grid">
    <article class="panel wide">
        <div class="section-heading">
            <h2>Povprečna ocena zadnjih 5 dni</h2>
            <span>Javno deljeni vnosi</span>
        </div>
        <div class="chart" data-chart='<?= e(json_encode($chartRows, JSON_UNESCAPED_UNICODE)) ?>'></div>
    </article>

    <article class="panel">
        <div class="section-heading">
            <h2>Zadnji javni občutki</h2>
            
        </div>
        <div class="feed">
            <?php if (!$feed): ?>
                <p class="muted">Zaenkrat ni javnih vnosov.</p>
            <?php endif; ?>
            <?php foreach ($feed as $entry): ?>
                <a class="feed-item" href="view_entry.php?id=<?= (int) $entry['id'] ?>">
                    <span class="feed-emoji"><?= mood_icon($entry['emoji']) ?></span>
                    <span>
                        <strong><?= (int) $entry['rating'] ?>/10</strong>
                        <small><?= e(date('d. m. Y', strtotime($entry['rating_date']))) ?> - <?= e($entry['mood_name']) ?></small>
                        <?php if ($entry['visibility'] === 'public_full' && $entry['public_note']): ?>
                            <em><?= e($entry['public_note']) ?></em>
                        <?php endif; ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </article>
</section>
<?php layout_footer(); ?>
