<?php
/** Public team profile and roster. Only public/approved teams may be viewed. */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/public-functions.php';

$teamId = max(0, (int) ($_GET['id'] ?? 0));
$team = null;
$players = [];
if ($teamId > 0) {
    $teamStatement = $conn->prepare("SELECT t.id, t.team_name, t.team_logo, t.captain_name, t.status, t.created_at, g.game_name, g.game_code
        FROM teams t LEFT JOIN games g ON g.id = t.game_id
        WHERE t.id = ? AND t.status IN ('active', 'approved', 'verified') LIMIT 1");
    $teamStatement->bind_param('i', $teamId);
    $teamStatement->execute();
    $team = $teamStatement->get_result()->fetch_assoc();

    if ($team) {
        $rosterStatement = $conn->prepare("SELECT p.player_name, p.in_game_name, tp.role_name, tp.is_captain, tp.is_substitute
            FROM team_players tp INNER JOIN players p ON p.id = tp.player_id
            WHERE tp.team_id = ? ORDER BY tp.is_captain DESC, tp.is_substitute ASC, tp.id ASC");
        $rosterStatement->bind_param('i', $teamId);
        $rosterStatement->execute();
        $rosterResult = $rosterStatement->get_result();
        while ($player = $rosterResult->fetch_assoc()) $players[] = $player;
    }
}

$page_title = $team ? $team['team_name'] : 'Team not found';
$page_description = $team ? 'View the ' . $team['team_name'] . ' roster and game profile.' : 'This team profile is unavailable.';
require_once __DIR__ . '/includes/header.php';
?>
<main class="public-page">
    <section class="public-hero">
        <div class="container public-hero-inner">
            <span class="public-eyebrow"><i class="bi bi-shield-shaded" aria-hidden="true"></i> SQUAD PROFILE</span>
            <h1>TEAM <span>PROFILE</span></h1>
            <p>Meet the players and roles behind the squad.</p>
        </div>
    </section>

    <section class="container public-content">
        <?php if (!$team): ?>
            <div class="public-empty"><i class="bi bi-shield-exclamation" aria-hidden="true"></i><h2>Team profile unavailable</h2><p>This team may not be public yet, or the link may be incorrect.</p><a class="btn btn-inferno" href="/inferno-legend/pages/teams.php">Browse teams</a></div>
        <?php else: ?>
            <?php $logoUrl = il_public_image_url($team['team_logo']); ?>
            <article class="team-profile">
                <a class="back-link" href="/inferno-legend/pages/teams.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to teams</a>
                <div class="team-profile-head">
                    <div class="team-logo-frame team-profile-logo">
                        <?php if ($logoUrl !== ''): ?><img src="<?= il_escape($logoUrl) ?>" alt="<?= il_escape($team['team_name']) ?> logo" onerror="this.hidden=true; this.nextElementSibling.hidden=false;"><i class="bi bi-shield-shaded team-logo-fallback" aria-hidden="true" hidden></i><?php else: ?><i class="bi bi-shield-shaded team-logo-fallback" aria-hidden="true"></i><?php endif; ?>
                    </div>
                    <div class="team-profile-title"><span class="public-game-tag"><?= il_escape($team['game_name'] ?? 'Game not assigned') ?></span><h2><?= il_escape($team['team_name']) ?></h2><p><i class="bi bi-person-badge" aria-hidden="true"></i> Captain: <?= il_escape($team['captain_name']) ?></p><span class="team-joined">Team profile · Created <?= il_escape(il_format_date($team['created_at'], 'd M Y')) ?></span></div>
                </div>
                <div class="section-heading-row team-roster-heading"><div><span class="public-section-kicker">THE LINE-UP</span><h3>Team roster</h3></div><span class="result-count"><?= count($players) ?> player<?= count($players) === 1 ? '' : 's' ?></span></div>
                <div class="public-table-wrap"><table class="table public-table align-middle"><thead><tr><th scope="col">Player</th><th scope="col">In-game name</th><th scope="col">Role</th></tr></thead><tbody>
                    <?php if ($players): foreach ($players as $player): ?>
                        <tr><td><strong><?= il_escape($player['player_name']) ?></strong><?php if ((int) $player['is_captain'] === 1): ?><span class="roster-badge">Captain</span><?php endif; ?></td><td><?= il_escape($player['in_game_name']) ?></td><td><?= il_escape($player['role_name']) ?><?php if ((int) $player['is_substitute'] === 1): ?> <span class="table-subtext">Substitute</span><?php endif; ?></td></tr>
                    <?php endforeach; else: ?><tr><td colspan="3">Roster details have not been added yet.</td></tr><?php endif; ?>
                </tbody></table></div>
            </article>
        <?php endif; ?>
    </section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
