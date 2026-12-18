<?php
/** Public tournament directory: search, filter by game/status, and open details. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/public-functions.php';

$page_title = 'Tournaments';
$page_description = 'Browse BGMI, FREE FIRE and VALORANT tournaments hosted by INFERNO LEGEND.';
$search = trim((string) ($_GET['q'] ?? ''));
$gameCode = strtoupper(trim((string) ($_GET['game'] ?? '')));
$allowedGames = ['BGMI', 'FREE_FIRE', 'VALORANT'];
if (!in_array($gameCode, $allowedGames, true)) {
    $gameCode = '';
}

// Fetch tournament cards. Draft and cancelled tournaments are not public listings.
$sql = "SELECT t.id, t.tournament_name, t.tournament_type, t.description,
               t.banner, t.entry_fee, t.prize_pool, t.max_teams,
               t.players_per_team, t.substitutes_per_team, t.status,
               t.registration_end, t.tournament_start,
               g.game_name, g.game_code,
               (SELECT COUNT(*) FROM tournament_registrations tr
                WHERE tr.tournament_id = t.id AND tr.registration_status = 'approved') AS registered_teams
        FROM tournaments t
        INNER JOIN games g ON g.id = t.game_id
        WHERE t.status NOT IN ('draft', 'cancelled')";
$params = [];
$types = '';
if ($gameCode !== '') {
    $sql .= ' AND g.game_code = ?';
    $params[] = $gameCode;
    $types .= 's';
}
if ($search !== '') {
    $sql .= ' AND (t.tournament_name LIKE ? OR t.tournament_type LIKE ? OR g.game_name LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
    $types .= 'sss';
}
$sql .= " ORDER BY CASE t.status WHEN 'ongoing' THEN 0 WHEN 'registration_open' THEN 1 WHEN 'registration_closed' THEN 2 WHEN 'completed' THEN 3 ELSE 4 END, t.created_at DESC";
$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$tournaments = $stmt->get_result();

require_once __DIR__ . '/../includes/header.php';
?>
<main class="public-page">
    <!-- Page introduction -->
    <section class="public-hero">
        <div class="container public-hero-inner">
            <span class="public-eyebrow"><i class="bi bi-lightning-charge-fill" aria-hidden="true"></i> THE NEXT MATCH STARTS HERE</span>
            <h1>FIND YOUR <span>ARENA</span></h1>
            <p>Discover upcoming competitions, assemble your squad and compete for the top of the table.</p>
            <div class="public-hero-stats" aria-label="Supported games">
                <span><b>03</b> competitive games</span><span><b>01</b> place to compete</span>
            </div>
        </div>
    </section>

    <section class="container public-content">
        <!-- Filters use GET so a filtered page can be bookmarked or shared. -->
        <form class="public-filters" method="get" action="/inferno-legend/pages/tournaments.php">
            <label class="filter-search" for="tournament-search">Search tournaments
                <input id="tournament-search" type="search" name="q" value="<?= il_escape($search) ?>" placeholder="Tournament name or format">
            </label>
            <label for="tournament-game">Game
                <select id="tournament-game" name="game">
                    <option value="">All games</option>
                    <option value="BGMI" <?= $gameCode === 'BGMI' ? 'selected' : '' ?>>BGMI</option>
                    <option value="FREE_FIRE" <?= $gameCode === 'FREE_FIRE' ? 'selected' : '' ?>>FREE FIRE</option>
                    <option value="VALORANT" <?= $gameCode === 'VALORANT' ? 'selected' : '' ?>>VALORANT</option>
                </select>
            </label>
            <button class="btn btn-inferno" type="submit"><i class="bi bi-search" aria-hidden="true"></i> Find tournaments</button>
            <?php if ($search !== '' || $gameCode !== ''): ?>
                <a class="filter-reset" href="/inferno-legend/pages/tournaments.php">Reset filters</a>
            <?php endif; ?>
        </form>

        <div class="section-heading-row">
            <div><span class="public-section-kicker">OPEN THE BRACKET</span><h2>Available tournaments</h2></div>
            <span class="result-count"><?= (int) $tournaments->num_rows ?> result<?= $tournaments->num_rows === 1 ? '' : 's' ?></span>
        </div>

        <div class="public-card-grid">
            <?php if ($tournaments->num_rows > 0): ?>
                <?php while ($tournament = $tournaments->fetch_assoc()): ?>
                    <?php $bannerUrl = il_public_image_url($tournament['banner']); ?>
                    <article class="public-card tournament-card">
                        <div class="public-card-image tournament-art<?= $bannerUrl === '' ? ' image-placeholder' : '' ?>" <?php if ($bannerUrl !== ''): ?>style="background-image: linear-gradient(180deg, rgba(5,10,22,.05), rgba(5,10,22,.72)), url('<?= il_escape($bannerUrl) ?>')"<?php endif; ?>>
                            <?php if ($bannerUrl === ''): ?><i class="bi bi-trophy-fill" aria-hidden="true"></i><span><?= il_escape($tournament['game_code']) ?></span><?php endif; ?>
                            <span class="status-pill status-<?= il_escape($tournament['status']) ?>"><?= il_escape(il_status_label($tournament['status'])) ?></span>
                        </div>
                        <div class="public-card-body">
                            <div class="public-card-meta"><span><?= il_escape($tournament['game_name']) ?></span><small><?= il_escape($tournament['tournament_type']) ?></small></div>
                            <h3><?= il_escape($tournament['tournament_name']) ?></h3>
                            <p><?= il_escape(il_excerpt($tournament['description'] ?: 'Details, schedule and tournament rules are available on the tournament page.', 120)) ?></p>
                            <div class="tournament-metrics">
                                <div><small>Prize pool</small><strong>₹<?= number_format((float) $tournament['prize_pool'], 0) ?></strong></div>
                                <div><small>Entry fee</small><strong><?= (float) $tournament['entry_fee'] > 0 ? '₹' . number_format((float) $tournament['entry_fee'], 0) : 'Free' ?></strong></div>
                                <div><small>Teams</small><strong><?= (int) $tournament['registered_teams'] ?> / <?= (int) $tournament['max_teams'] ?></strong></div>
                            </div>
                            <div class="card-footer-action"><span><i class="bi bi-calendar3" aria-hidden="true"></i> <?= il_escape(il_format_date($tournament['tournament_start'], 'd M Y')) ?></span><a class="text-link" href="/inferno-legend/tournament-details.php?id=<?= (int) $tournament['id'] ?>">View details <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></div>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="public-empty"><i class="bi bi-search" aria-hidden="true"></i><h2>No tournaments found</h2><p>Try another search or check back when a new competition is announced.</p><a class="btn btn-outline-light" href="/inferno-legend/pages/tournaments.php">Show all tournaments</a></div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
