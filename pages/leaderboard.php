<?php
/** Public standings page, backed by the existing leaderboards table. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/public-functions.php';

$page_title = 'Leaderboard';
$page_description = 'Follow team standings, wins, kills and points in INFERNO LEGEND tournaments.';
$tournamentId = max(0, (int) ($_GET['tournament_id'] ?? 0));
$gameCode = strtoupper(trim((string) ($_GET['game'] ?? '')));
if (!in_array($gameCode, ['BGMI', 'FREE_FIRE', 'VALORANT'], true)) {
    $gameCode = '';
}

// Tournament choices for the filter dropdown.
$tournamentOptions = $conn->query("SELECT id, tournament_name FROM tournaments WHERE status NOT IN ('draft', 'cancelled') ORDER BY created_at DESC");

// Pull standings for all public tournaments, optionally narrowed by tournament/game.
$sql = "SELECT lb.tournament_id, lb.team_id, lb.matches_played, lb.wins,
               lb.total_kills, lb.placement_points, lb.kill_points,
               lb.bonus_points, lb.total_points, lb.current_rank,
               t.team_name, tn.tournament_name, g.game_name, g.game_code
        FROM leaderboards lb
        INNER JOIN teams t ON t.id = lb.team_id
        INNER JOIN tournaments tn ON tn.id = lb.tournament_id
        INNER JOIN games g ON g.id = tn.game_id
        WHERE tn.status NOT IN ('draft', 'cancelled')";
$params = [];
$types = '';
if ($tournamentId > 0) {
    $sql .= ' AND lb.tournament_id = ?';
    $params[] = $tournamentId;
    $types .= 'i';
}
if ($gameCode !== '') {
    $sql .= ' AND g.game_code = ?';
    $params[] = $gameCode;
    $types .= 's';
}
$sql .= ' ORDER BY tn.id DESC, COALESCE(lb.current_rank, 999999) ASC, lb.total_points DESC, lb.total_kills DESC, t.team_name ASC';
$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$standings = $stmt->get_result();

require_once __DIR__ . '/../includes/header.php';
?>
<main class="public-page">
    <section class="public-hero">
        <div class="container public-hero-inner">
            <span class="public-eyebrow"><i class="bi bi-bar-chart-line-fill" aria-hidden="true"></i> EVERY POINT COUNTS</span>
            <h1>CHASE THE <span>TOP SPOT</span></h1>
            <p>Track match performance and see which squads are climbing the INFERNO LEGEND standings.</p>
        </div>
    </section>

    <section class="container public-content">
        <form class="public-filters" method="get" action="/inferno-legend/pages/leaderboard.php">
            <label for="leaderboard-tournament">Tournament
                <select id="leaderboard-tournament" name="tournament_id">
                    <option value="0">All tournaments</option>
                    <?php if ($tournamentOptions): ?>
                        <?php while ($option = $tournamentOptions->fetch_assoc()): ?>
                            <option value="<?= (int) $option['id'] ?>" <?= $tournamentId === (int) $option['id'] ? 'selected' : '' ?>><?= il_escape($option['tournament_name']) ?></option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </label>
            <label for="leaderboard-game">Game
                <select id="leaderboard-game" name="game">
                    <option value="">All games</option>
                    <option value="BGMI" <?= $gameCode === 'BGMI' ? 'selected' : '' ?>>BGMI</option>
                    <option value="FREE_FIRE" <?= $gameCode === 'FREE_FIRE' ? 'selected' : '' ?>>FREE FIRE</option>
                    <option value="VALORANT" <?= $gameCode === 'VALORANT' ? 'selected' : '' ?>>VALORANT</option>
                </select>
            </label>
            <button class="btn btn-inferno" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Apply filters</button>
            <?php if ($tournamentId > 0 || $gameCode !== ''): ?><a class="filter-reset" href="/inferno-legend/pages/leaderboard.php">Reset</a><?php endif; ?>
        </form>

        <div class="section-heading-row">
            <div><span class="public-section-kicker">THE NUMBERS DON'T LIE</span><h2>Official standings</h2></div>
            <span class="result-count"><?= (int) $standings->num_rows ?> row<?= $standings->num_rows === 1 ? '' : 's' ?></span>
        </div>

        <div class="public-table-wrap">
            <table class="table public-table align-middle">
                <thead><tr><th scope="col">Rank</th><th scope="col">Team</th><th scope="col">Tournament</th><th scope="col">Played</th><th scope="col">Wins</th><th scope="col">Kills</th><th scope="col">Placement</th><th scope="col">Kill pts</th><th scope="col">Total pts</th></tr></thead>
                <tbody>
                    <?php if ($standings->num_rows > 0): ?>
                        <?php $displayRank = 0; $lastTournamentId = null; while ($row = $standings->fetch_assoc()): ?>
                            <?php if ($lastTournamentId !== (int) $row['tournament_id']): $displayRank = 0; $lastTournamentId = (int) $row['tournament_id']; endif; $displayRank++; $rank = (int) ($row['current_rank'] ?: $displayRank); ?>
                            <tr>
                                <td><span class="rank-badge <?= $rank <= 3 ? 'rank-' . $rank : '' ?>">#<?= $rank ?></span></td>
                                <td><strong class="table-team-name"><?= il_escape($row['team_name']) ?></strong><span class="table-subtext"><?= il_escape($row['game_name']) ?></span></td>
                                <td><?= il_escape($row['tournament_name']) ?></td>
                                <td><?= (int) $row['matches_played'] ?></td><td><?= (int) $row['wins'] ?></td><td><?= (int) $row['total_kills'] ?></td>
                                <td><?= number_format((float) $row['placement_points'], 0) ?></td><td><?= number_format((float) $row['kill_points'], 0) ?></td>
                                <td><strong class="points-total"><?= number_format((float) $row['total_points'], 2) ?></strong></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="9"><div class="public-empty compact"><i class="bi bi-bar-chart-line" aria-hidden="true"></i><h2>Standings are warming up</h2><p>Published leaderboard records will appear here once results have been recorded.</p></div></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <p class="public-note"><i class="bi bi-info-circle" aria-hidden="true"></i> Standings are displayed from the results saved for each tournament.</p>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
