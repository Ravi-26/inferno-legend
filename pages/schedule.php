<?php
/** Public match schedule, including upcoming, live, and completed matches. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/public-functions.php';

$page_title = 'Match Schedule';
$page_description = 'See upcoming and completed INFERNO LEGEND esports matches.';
$gameCode = strtoupper(trim((string) ($_GET['game'] ?? '')));
$matchStatus = strtolower(trim((string) ($_GET['status'] ?? '')));
if (!in_array($gameCode, ['BGMI', 'FREE_FIRE', 'VALORANT'], true)) $gameCode = '';
if (!in_array($matchStatus, ['scheduled', 'live', 'completed', 'cancelled'], true)) $matchStatus = '';

// Match details are read from the existing matches/tournaments/games tables.
$sql = "SELECT m.id, m.match_name, m.match_number, m.match_date, m.map_name,
               m.room_id, m.status AS match_status, t.id AS tournament_id,
               t.tournament_name, t.tournament_type, g.game_name, g.game_code
        FROM matches m
        INNER JOIN tournaments t ON t.id = m.tournament_id
        INNER JOIN games g ON g.id = t.game_id
        WHERE t.status NOT IN ('draft', 'cancelled')";
$params = [];
$types = '';
if ($gameCode !== '') { $sql .= ' AND g.game_code = ?'; $params[] = $gameCode; $types .= 's'; }
if ($matchStatus !== '') { $sql .= ' AND m.status = ?'; $params[] = $matchStatus; $types .= 's'; }
$sql .= " ORDER BY CASE m.status WHEN 'live' THEN 0 WHEN 'scheduled' THEN 1 WHEN 'completed' THEN 2 ELSE 3 END, (m.match_date IS NULL) ASC, m.match_date ASC, m.id DESC";
$stmt = $conn->prepare($sql);
if ($types !== '') $stmt->bind_param($types, ...$params);
$stmt->execute();
$matches = $stmt->get_result();

require_once __DIR__ . '/../includes/header.php';
?>
<main class="public-page">
    <section class="public-hero">
        <div class="container public-hero-inner">
            <span class="public-eyebrow"><i class="bi bi-calendar2-week-fill" aria-hidden="true"></i> KNOW WHEN TO DROP IN</span>
            <h1>MATCH <span>SCHEDULE</span></h1>
            <p>Keep your squad ready. Find match times, maps and the latest match status in one place.</p>
        </div>
    </section>

    <section class="container public-content">
        <form class="public-filters" method="get" action="/inferno-legend/pages/schedule.php">
            <label for="schedule-game">Game
                <select id="schedule-game" name="game"><option value="">All games</option><option value="BGMI" <?= $gameCode === 'BGMI' ? 'selected' : '' ?>>BGMI</option><option value="FREE_FIRE" <?= $gameCode === 'FREE_FIRE' ? 'selected' : '' ?>>FREE FIRE</option><option value="VALORANT" <?= $gameCode === 'VALORANT' ? 'selected' : '' ?>>VALORANT</option></select>
            </label>
            <label for="schedule-status">Match status
                <select id="schedule-status" name="status"><option value="">All statuses</option><option value="scheduled" <?= $matchStatus === 'scheduled' ? 'selected' : '' ?>>Scheduled</option><option value="live" <?= $matchStatus === 'live' ? 'selected' : '' ?>>Live</option><option value="completed" <?= $matchStatus === 'completed' ? 'selected' : '' ?>>Completed</option><option value="cancelled" <?= $matchStatus === 'cancelled' ? 'selected' : '' ?>>Cancelled</option></select>
            </label>
            <button class="btn btn-inferno" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Filter matches</button>
            <?php if ($gameCode !== '' || $matchStatus !== ''): ?><a class="filter-reset" href="/inferno-legend/pages/schedule.php">Reset filters</a><?php endif; ?>
        </form>

        <div class="section-heading-row"><div><span class="public-section-kicker">UP NEXT / RIGHT NOW / FINAL SCORES</span><h2>Match board</h2></div><span class="result-count"><?= (int) $matches->num_rows ?> match<?= $matches->num_rows === 1 ? '' : 'es' ?></span></div>

        <div class="schedule-list">
            <?php if ($matches->num_rows > 0): ?>
                <?php while ($match = $matches->fetch_assoc()): ?>
                    <article class="schedule-item">
                        <div class="schedule-date"><i class="bi bi-calendar-event" aria-hidden="true"></i><strong><?= $match['match_date'] ? il_escape(il_format_date($match['match_date'], 'd')) : '--' ?></strong><span><?= $match['match_date'] ? il_escape(il_format_date($match['match_date'], 'M Y')) : 'Date TBA' ?></span><small><?= $match['match_date'] ? il_escape(il_format_date($match['match_date'], 'h:i A')) : '' ?></small></div>
                        <div class="schedule-main"><div class="schedule-tags"><span class="public-game-tag"><?= il_escape($match['game_name']) ?></span><span class="status-pill status-<?= il_escape($match['match_status']) ?>"><?= il_escape(il_status_label($match['match_status'])) ?></span></div><h3><?= il_escape($match['match_name']) ?></h3><p><?= il_escape($match['tournament_name']) ?><?= $match['map_name'] ? ' · Map: ' . il_escape($match['map_name']) : '' ?></p></div>
                        <div class="schedule-side"><span><?= $match['match_number'] ? 'Match #' . (int) $match['match_number'] : il_escape($match['tournament_type']) ?></span><a href="/inferno-legend/tournament-details.php?id=<?= (int) $match['tournament_id'] ?>">Tournament details <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></div>
                    </article>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="public-empty"><i class="bi bi-calendar-x" aria-hidden="true"></i><h2>No matches to show</h2><p>Match schedules will appear here when the tournament team creates them.</p><a class="btn btn-outline-light" href="/inferno-legend/pages/schedule.php">Show all matches</a></div>
            <?php endif; ?>
        </div>
        <p class="public-note"><i class="bi bi-shield-lock" aria-hidden="true"></i> Private room passwords are not shown on the public schedule.</p>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
