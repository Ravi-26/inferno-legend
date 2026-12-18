<?php

require_once "auth-check.php";
require_once "../config/database.php";

$page_title = "Manage Tournaments";

$sql = "
    SELECT
        tournaments.*,
        games.game_name,
        games.game_code,
        (
            SELECT COUNT(*)
            FROM tournament_registrations
            WHERE tournament_id = tournaments.id
              AND registration_status IN ('pending', 'approved')
        ) AS registered_teams
    FROM tournaments
    INNER JOIN games
        ON tournaments.game_id = games.id
    ORDER BY tournaments.created_at DESC
";

$result = $conn->query($sql);
$query_error = !$result;

require_once "../includes/header.php";

?>

<style>
    .registered-teams {
        color: #4da3ff;
        font-size: 16px;
        font-weight: 800;
    }

    .team-limit {
        color: #8fa9c7;
        font-size: 14px;
        font-weight: 600;
    }
</style>

<main class="admin-page">
    <div class="container py-5">

        <div class="admin-header">
            <div>
                <span class="section-label">ADMIN PANEL</span>
                <h1>Tournaments</h1>
                <p>Create and manage esports tournaments.</p>
            </div>

            <a href="create-tournament.php" class="btn btn-inferno">
                <i class="bi bi-plus-circle"></i>
                Create Tournament
            </a>
        </div>

        <div class="admin-table-wrapper mt-5">
            <div class="table-responsive">
                <table class="table admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tournament</th>
                            <th>Game</th>
                            <th>Type</th>
                            <th>Teams</th>
                            <th>Players</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if ($query_error) { ?>
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <p class="mb-0">Unable to load tournaments. Please check the database connection and try again.</p>
                            </td>
                        </tr>
                    <?php } elseif ($result->num_rows > 0) {
                        while ($tournament = $result->fetch_assoc()) {
                            $tournament_id = (int) ($tournament['id'] ?? 0);
                            $registered_teams = (int) ($tournament['registered_teams'] ?? 0);
                            $max_teams = (int) ($tournament['max_teams'] ?? 0);
                            $max_players = (int) ($tournament['max_players'] ?? 0);
                            $status_text = strtoupper(str_replace('_', ' ', (string) ($tournament['status'] ?? '')));
                    ?>
                        <tr>
                            <td>#<?= $tournament_id ?></td>

                            <td>
                                <strong><?= htmlspecialchars((string) ($tournament['tournament_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
                            </td>

                            <td>
                                <span class="admin-game-badge">
                                    <?= htmlspecialchars((string) ($tournament['game_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>

                            <td><?= htmlspecialchars((string) ($tournament['tournament_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>

                            <td>
                                <strong class="registered-teams"><?= $registered_teams ?></strong>
                                <span class="team-limit">/ <?= $max_teams ?></span>
                            </td>

                            <td><?= $max_players ?></td>

                            <td>
                                <span class="admin-status">
                                    <?= htmlspecialchars($status_text, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>

                            <td>
                                <a
                                    href="tournament-view.php?id=<?= $tournament_id ?>"
                                    class="btn btn-sm btn-outline-inferno">
                                    Manage
                                </a>
                            </td>
                        </tr>
                    <?php
                        }
                    } else {
                    ?>
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <i class="bi bi-trophy fs-1"></i>
                                <p class="mt-3">No tournaments created yet.</p>
                                <a href="create-tournament.php" class="btn btn-inferno">
                                    Create Your First Tournament
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php
if ($result instanceof mysqli_result) {
    $result->free();
}
require_once "../includes/footer.php";
?>
