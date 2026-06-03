<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$user = require_login();
$year = (int) ($_GET['year'] ?? date('Y'));
if ($year < 2000 || $year > 2100) {
    $year = (int) date('Y');
}

$stmt = db()->prepare(
    'SELECT de.id, de.rating, de.rating_date, de.visibility, m.emoji, m.color
     FROM day_entries de
     JOIN moods m ON m.id = de.mood_id
     WHERE de.user_id = ? AND YEAR(de.rating_date) = ?
     ORDER BY de.rating_date'
);
$stmt->execute([$user['id'], $year]);
$entries = [];
foreach ($stmt->fetchAll() as $entry) {
    $entries[$entry['rating_date']] = $entry;
}

$statsStmt = db()->prepare(
    'SELECT COUNT(*) AS total, ROUND(AVG(rating), 1) AS average_rating, MAX(rating) AS best_rating, MIN(rating) AS worst_rating
     FROM day_entries
     WHERE user_id = ? AND YEAR(rating_date) = ?'
);
$statsStmt->execute([$user['id'], $year]);
$stats = $statsStmt->fetch();

$todayEntry = $entries[date('Y-m-d')] ?? null;
$showReminder = $year === (int) date('Y') && !$todayEntry && $user['reminder_time'] && date('H:i:s') >= $user['reminder_time'];

layout_header('Moj dnevnik');
?>
<section class="dashboard-head">
    <div>
        <p class="eyebrow">Zasebni del</p>
        <h1>Moj letni pregled <?= $year ?></h1>
        <p>Vsak kvadratek je en dan. Barva in številka pokažeta, kako je bil dan ocenjen.</p>
    </div>
    <div class="year-switcher">
        <a class="button secondary" href="dashboard.php?year=<?= $year - 1 ?>">Prejšnje leto</a>
        <a class="button secondary" href="dashboard.php?year=<?= $year + 1 ?>">Naslednje leto</a>
        <?php if ($todayEntry): ?>
            <a class="button primary" href="entry.php?id=<?= (int) $todayEntry['id'] ?>">Uredi danes</a>
        <?php else: ?>
            <a class="button primary" href="entry.php">Dodaj danes</a>
        <?php endif; ?>
    </div>
</section>

<?php if ($showReminder): ?>
    <div class="flash flash-warning">Opomnik: za danes še nimate vnosa. <a href="entry.php">Dodajte oceno dneva</a>.</div>
<?php endif; ?>

<section class="stats-row">
    <div class="stat-box"><strong><?= (int) $stats['total'] ?></strong><span>vnosov</span></div>
    <div class="stat-box"><strong><?= $stats['average_rating'] ?: '-' ?></strong><span>povprečje</span></div>
    <div class="stat-box"><strong><?= $stats['best_rating'] ?: '-' ?></strong><span>najboljši dan</span></div>
    <div class="stat-box"><strong><?= $stats['worst_rating'] ?: '-' ?></strong><span>najtežji dan</span></div>
</section>

<section class="calendar-wrap">
    <?php
    $start = new DateTime($year . '-01-01');
    $end = new DateTime($year . '-12-31');
    $interval = new DateInterval('P1D');
    $period = new DatePeriod($start, $interval, $end->modify('+1 day'));
    $month = '';
    ?>
    <div class="calendar-grid">
        <?php foreach ($period as $day): ?>
            <?php
            $date = $day->format('Y-m-d');
            $entry = $entries[$date] ?? null;
            $newMonth = $day->format('m') !== $month;
            $month = $day->format('m');
            ?>
            <?php if ($newMonth): ?>
                <div class="month-label"><?= e($day->format('M')) ?></div>
            <?php endif; ?>
            <a
                class="day-cell <?= $entry ? 'filled' : '' ?>"
                style="<?= $entry ? '--mood-color:' . e($entry['color']) : '' ?>; "
                href="<?= $entry ? 'view_entry.php?id=' . (int) $entry['id'] : 'entry.php?date=' . e($date) ?>"
                title="<?= e($day->format('d. m. Y')) ?>"
            >
                <span><?= (int) $day->format('j') ?></span>
                <?php if ($entry): ?>
                    <strong class="entry-rating"><?= (int) $entry['rating'] ?></strong>
                    <em><?= mood_icon($entry['emoji']) ?></em>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="panel">
    <div class="section-heading">
        <h2>Moji zadnji vnosi</h2>
        <span>Vidni so samo vam, razen če jih delite.</span>
    </div>
    <?php
    $latestStmt = db()->prepare(
        'SELECT de.id, de.rating, de.rating_date, de.private_note, de.visibility, m.emoji, m.name AS mood_name
         FROM day_entries de
         JOIN moods m ON m.id = de.mood_id
         WHERE de.user_id = ?
         ORDER BY de.rating_date DESC, de.id DESC
         LIMIT 6'
    );
    $latestStmt->execute([$user['id']]);
    $latest = $latestStmt->fetchAll();
    ?>
    <div class="entry-list">
        <?php foreach ($latest as $entry): ?>
            <a class="entry-row" href="view_entry.php?id=<?= (int) $entry['id'] ?>">
                <span class="feed-emoji"><?= mood_icon($entry['emoji']) ?></span>
                <span>
                    <strong><?= e(date('d. m. Y', strtotime($entry['rating_date']))) ?> - <?= (int) $entry['rating'] ?>/10</strong>
                    <small><?= e($entry['mood_name']) ?> - <?= e(visibility_label($entry['visibility'])) ?></small>
                </span>
            </a>
        <?php endforeach; ?>
        <?php if (!$latest): ?>
            <p class="muted">Vnosov še ni. Prvi dan čaka na oceno.</p>
        <?php endif; ?>
    </div>
</section>
<?php layout_footer(); ?>
