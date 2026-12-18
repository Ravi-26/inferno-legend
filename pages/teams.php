<?php
/** Public team directory. Only approved/active/verified teams are visible. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/public-functions.php';

$page_title = 'Teams';
$page_description = 'Meet teams competing in INFERNO LEGEND tournaments.';
$search = trim((string) ($_GET['q'] ?? ''));
$gameCode = strtoupper(trim((string) ($_GET['game'] ?? '')));
if (!in_array($gameCode, ['BGMI', 'FREE_FIRE', 'VALORANT'], true)) {
    $gameCode = '';
}

// Load public teams with their game name and roster count.
$sql = "SELECT t.id, t.team_name, t.team_logo, t.captain_name, t.created_at,
               g.game_name, g.game_code,
               (SELECT COUNT(*) FROM team_players tp WHERE tp.team_id = t.id) AS roster_count
        FROM teams t
        INNER JOIN games g ON g.id = t.game_id
        WHERE t.status IN ('active', 'approved', 'verified')";
$params = [];
$types = '';
if ($gameCode !== '') {
    $sql .= ' AND g.game_code = ?';
    $params[] = $gameCode;
    $types .= 's';
}
if ($search !== '') {
    $sql .= ' AND (t.team_name LIKE ? OR t.captain_name LIKE ? OR g.game_name LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
    $types .= 'sss';
}
$sql .= ' ORDER BY t.created_at DESC, t.team_name ASC';
$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$teams = $stmt->get_result();

require_once __DIR__ . '/../includes/header.php';
?>
<main class="public-page">
    <section class="public-hero">
        <div class="container public-hero-inner">
            <span class="public-eyebrow"><i class="bi bi-people-fill" aria-hidden="true"></i> BUILT BY SQUADS</span>
            <h1>MEET THE <span>TEAMS</span></h1>
            <p>Every roster has a story. Explore the squads, discover their game and see who's leading the charge.</p>
        </div>
    </section>

    <section class="container public-content">
        <form class="public-filters" method="get" action="/inferno-legend/pages/teams.php">
            <label class="filter-search" for="team-search">Search teams or captains
                <input id="team-search" type="search" name="q" value="<?= il_escape($search) ?>" placeholder="Team name or captain">
            </label>
            <label for="team-game">Game
                <select id="team-game" name="game">
                    <option value="">All games</option>
                    <option value="BGMI" <?= $gameCode === 'BGMI' ? 'selected' : '' ?>>BGMI</option>
                    <option value="FREE_FIRE" <?= $gameCode === 'FREE_FIRE' ? 'selected' : '' ?>>FREE FIRE</option>
                    <option value="VALORANT" <?= $gameCode === 'VALORANT' ? 'selected' : '' ?>>VALORANT</option>
                </select>
            </label>
            <button class="btn btn-inferno" type="submit"><i class="bi bi-search" aria-hidden="true"></i> Search teams</button>
            <?php if ($search !== '' || $gameCode !== ''): ?><a class="filter-reset" href="/inferno-legend/pages/teams.php">Reset filters</a><?php endif; ?>
        </form>

        <div class="section-heading-row">
            <div><span class="public-section-kicker">THE COMPETITORS</span><h2>Registered squads</h2></div>
            <span class="result-count"><?= (int) $teams->num_rows ?> team<?= $teams->num_rows === 1 ? '' : 's' ?></span>
        </div>

        <div class="public-card-grid team-grid">
            <?php if ($teams->num_rows > 0): ?>
                <?php while ($team = $teams->fetch_assoc()): ?>
                    <?php $logoUrl = il_public_image_url($team['team_logo']); ?>
                    <article class="public-card team-card">
                        <div class="team-card-banner">
                            <span class="team-game-chip"><?= il_escape($team['game_name']) ?></span>
                            <div class="team-logo-frame">
                                <?php if ($logoUrl !== ''): ?>
                                    <img src="<?= il_escape($logoUrl) ?>" alt="<?= il_escape($team['team_name']) ?> logo" loading="lazy" onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
                                    <i class="bi bi-shield-shaded team-logo-fallback" aria-hidden="true" hidden></i>
                                <?php else: ?>
                                    <i class="bi bi-shield-shaded team-logo-fallback" aria-hidden="true"></i>
                                <?php endif; ?>
                            </div>
                            <span class="team-card-code"><?= il_escape($team['game_code']) ?></span>
                        </div>
                        <div class="public-card-body">
                            <span class="public-section-kicker">COMPETITIVE SQUAD</span>
                            <h3><?= il_escape($team['team_name']) ?></h3>
                            <div class="team-info-row"><span><i class="bi bi-person-badge" aria-hidden="true"></i> Captain</span><strong><?= il_escape($team['captain_name']) ?></strong></div>
                            <div class="team-info-row"><span><i class="bi bi-people" aria-hidden="true"></i> Roster</span><strong><?= (int) $team['roster_count'] ?> player<?= (int) $team['roster_count'] === 1 ? '' : 's' ?></strong></div>
                            <a class="btn btn-outline-inferno w-100" href="/inferno-legend/team-details.php?id=<?= (int) $team['id'] ?>">View team profile <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="public-empty"><i class="bi bi-people" aria-hidden="true"></i><h2>No public teams found</h2><p>Approved team profiles will appear here. Try a different filter or check back later.</p><a class="btn btn-outline-light" href="/inferno-legend/pages/teams.php">Clear filters</a></div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
