<?php

date_default_timezone_set('Asia/Kolkata');

session_start();

require_once "config/database.php";
/* ==========================================
   GET TOURNAMENT ID
========================================== */

$tournament_id = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($tournament_id <= 0) {
    die("Invalid tournament.");
}


/* ==========================================
   GET TOURNAMENT
========================================== */

$stmt = $conn->prepare("
    SELECT
        t.*,
        g.game_name
    FROM tournaments t
    LEFT JOIN games g
        ON t.game_id = g.id
    WHERE t.id = ?
    LIMIT 1
");

$stmt->bind_param("i", $tournament_id);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    die("Tournament not found.");
}

$tournament = $result->fetch_assoc();

$stmt->close();
// =====================================================
// GET TOURNAMENT MATCHES
// =====================================================

$matches_stmt = $conn->prepare("
    SELECT
        id,
        match_name,
        match_number,
        match_date,
        map_name,
        status
    FROM matches
    WHERE tournament_id = ?
    ORDER BY match_number ASC
");

$matches_stmt->bind_param(
    "i",
    $tournament_id
);

$matches_stmt->execute();

$matches_result =
    $matches_stmt->get_result();

$matches = [];

while (
    $row = $matches_result->fetch_assoc()
) {

    $matches[] = $row;

}

$matches_stmt->close();

// =====================================================
// GET REGISTERED TEAMS
// =====================================================

$registered_teams_stmt = $conn->prepare("
    SELECT
        t.id AS team_id,
        t.team_name,
        tr.registration_status
    FROM tournament_registrations tr
    INNER JOIN teams t
        ON tr.team_id = t.id
    WHERE tr.tournament_id = ?
      AND tr.registration_status IN ('pending', 'approved')
    ORDER BY tr.id DESC
");

$registered_teams_stmt->bind_param(
    "i",
    $tournament_id
);

$registered_teams_stmt->execute();

$registered_teams_result =
    $registered_teams_stmt->get_result();

$registered_teams = [];

while ($row = $registered_teams_result->fetch_assoc()) {
    $registered_teams[] = $row;
}

$registered_teams_stmt->close();

// =====================================================
// GET TOURNAMENT LEADERBOARD
// =====================================================

$leaderboard_stmt = $conn->prepare("
    SELECT
        lb.team_id,
        t.team_name,
        lb.matches_played,
        lb.wins,
        lb.total_kills,
        lb.placement_points,
        lb.kill_points,
        lb.bonus_points,
        lb.total_points,
        lb.current_rank

    FROM leaderboards lb

    INNER JOIN teams t
        ON lb.team_id = t.id

    WHERE lb.tournament_id = ?

    ORDER BY
        lb.current_rank ASC,
        lb.total_points DESC

    LIMIT 50
");

$leaderboard_stmt->bind_param(
    "i",
    $tournament_id
);

$leaderboard_stmt->execute();

$leaderboard_result =
    $leaderboard_stmt->get_result();

$leaderboard = [];

while (
    $row = $leaderboard_result->fetch_assoc()
) {

    $leaderboard[] = $row;

}

$leaderboard_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($tournament['tournament_name']) ?>
        | INFERNO LEGEND
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        rel="stylesheet"
        href="assets/css/style.css">

</head>

<body>

<?php include("includes/navbar.php"); ?>

<main class="container py-5 tournament-page">

    <!-- TOURNAMENT HEADER -->

<div class="tournament-header">

    <div class="tournament-game">
        <?= htmlspecialchars($tournament['game_name'] ?? 'ESPORTS') ?>
    </div>

    <h1 class="tournament-title">
        <?= htmlspecialchars($tournament['tournament_name']) ?>
    </h1>

    <div class="tournament-type">
        <?= htmlspecialchars($tournament['tournament_type']) ?>
    </div>

</div>


    <div class="row g-4">

        <!-- LEFT SIDE -->

        <div class="col-lg-8">

            <div class="card p-4 mb-4">

                <h3>
                    About Tournament
                </h3>

                <p>

                    <?= nl2br(
                        htmlspecialchars(
                            $tournament['description']
                            ?? 'Tournament information will be announced soon.'
                        )
                    ) ?>

                </p>

            </div>


            <div class="card p-4 mb-4">

                <h3>
                    Tournament Rules
                </h3>

                <p>

                    <?= nl2br(
                        htmlspecialchars(
                            $tournament['rules']
                            ?? 'Tournament rules will be announced soon.'
                        )
                    ) ?>

                </p>

            </div>

        </div>

        <!-- MATCHES -->

<div class="card p-4 mb-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h3 class="mb-0">

            <i class="bi bi-controller"></i>

            Matches

        </h3>

        <span class="text-secondary">

            <?= count($matches) ?> Matches

        </span>

    </div>


    <?php if (!empty($matches)) { ?>


        <?php foreach ($matches as $match) { ?>

            <div class="match-card mb-3">

                <div class="d-flex justify-content-between align-items-center">

                    <div>

                        <div class="match-number">

                            MATCH #<?= (int)
                                $match['match_number'] ?>

                        </div>


                        <div class="match-name">

                            <?= htmlspecialchars(
                                $match['match_name']
                            ) ?>

                        </div>

                         <div class="match-info">

                            <?= htmlspecialchars(
                                $match['map_name']
                                ?? 'Map not specified'
                            ) ?>

                            <?php if (
                                !empty(
                                    $match['match_date']
                                )
                            ) { ?>

                                &nbsp; • &nbsp;

                                <?= date(
                                    'd M Y, h:i A',
                                    strtotime(
                                        $match['match_date']
                                    )
                                ) ?>

                            <?php } ?>

                        </div>

                    </div>


                    <span
                        style="
                            background:#0b1f3a;
                            border:1px solid #24415f;
                            color:#4da3ff;
                            padding:6px 10px;
                            border-radius:20px;
                            font-size:11px;
                            font-weight:700;
                            text-transform:uppercase;
                        "
                    >

                        <span class="match-status">
                         <?= htmlspecialchars($match['status']) ?>
                        </span>                   

                    </span>

                </div>

            </div>

        <?php } ?>


    <?php } else { ?>

        <div
            style="
                padding:25px;
                text-align:center;
                color:#7fa4ce;
                border:1px dashed #24415f;
                border-radius:10px;
            "
        >

            No matches have been scheduled yet.

        </div>

    <?php } ?>

</div>

<!-- LEADERBOARD -->

<!-- REGISTERED TEAMS -->

<div class="card p-4 mb-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h3 class="mb-0">
            <i class="bi bi-people-fill"></i>
            Registered Teams
        </h3>

        <span class="text-secondary">
            <?= count($registered_teams) ?> Teams
        </span>

    </div>

    <?php if (!empty($registered_teams)) { ?>

        <div class="row g-3">

            <?php foreach ($registered_teams as $team) { ?>

                <div class="col-md-6">

                    <div class="match-card p-3">

                        <div class="d-flex justify-content-between align-items-center">

                            <div>

                                <h5 class="mb-2">
                                    <?= htmlspecialchars($team['team_name']) ?>
                                </h5>

                                <small class="text-secondary">
                                    Team ID: <?= (int) $team['team_id'] ?>
                                </small>

                            </div>

                            <span class="match-status">
                                <?= htmlspecialchars(
                                    strtoupper($team['registration_status'])
                                ) ?>
                            </span>

                        </div>

                    </div>

                </div>

            <?php } ?>

        </div>

    <?php } else { ?>

        <div class="text-center p-4">

            <p class="text-secondary mb-0">
                No teams have registered for this tournament yet.
            </p>

        </div>

    <?php } ?>

</div>

<div class="card p-4 mb-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h3 class="mb-0">

            <i class="bi bi-trophy-fill"></i>

            Leaderboard

        </h3>

        <span class="text-secondary">

            Overall Standings

        </span>

    </div>


    <?php if (!empty($leaderboard)) { ?>


        <div class="table-responsive">

                     <table class="table align-middle tournament-leaderboard">
                <thead>

                    <tr>

                        <th>#</th>

                        <th>Team</th>

                        <th>Matches</th>

                        <th>Kills</th>

                        <th>Total Points</th>

                    </tr>

                </thead>


                <tbody>


                <?php foreach (
                    $leaderboard
                    as $row
                ) { ?>


                    <tr>

                        <td>

                            <strong class="rank-number">

                                <?= (int)
                                    $row['current_rank'] ?>

                            </strong>

                        </td>


                        <td>

                            <strong>

                                <?= htmlspecialchars(
                                    $row['team_name']
                                ) ?>

                            </strong>

                        </td>


                        <td>

                            <?= (int)
                                $row['matches_played'] ?>

                        </td>


                        <td>

                            <?= (int)
                                $row['total_kills'] ?>

                        </td>


                        <td>

                            <strong
                                style="
                                    color:#4ade80;
                                "
                            >

                                <?= number_format(
                                    (float)
                                    $row['total_points'],
                                    2
                                ) ?>

                            </strong>

                        </td>

                    </tr>


                <?php } ?>


                </tbody>

            </table>

        </div>


    <?php } else { ?>

        <div
            style="
                padding:25px;
                text-align:center;
                color:#7fa4ce;
                border:1px dashed #24415f;
                border-radius:10px;
            "
        >

            No leaderboard data is available yet.

            <br>

            Results will appear here after matches
            are completed.

        </div>

    <?php } ?>

</div>


        <!-- RIGHT SIDE -->

        <div class="col-lg-4">

            <div class="card p-4 tournament-info-card">

<h3 class="mb-4">
    Tournament Information
</h3>


<!-- GAME -->

<div class="info-item">

    <span class="info-label">
        Game
    </span>

    <div class="info-value">
        <?= htmlspecialchars(
            $tournament['game_name'] ?? 'N/A'
        ) ?>
    </div>

</div>


<!-- TOURNAMENT TYPE -->

<div class="info-item">

    <span class="info-label">
        Tournament Type
    </span>

    <div class="info-value">
        <?= htmlspecialchars(
            $tournament['tournament_type']
        ) ?>
    </div>

</div>


<!-- ENTRY FEE -->

<div class="info-item">

    <span class="info-label">
        Entry Fee
    </span>

    <div class="info-value">
        ₹<?= number_format(
            (float) $tournament['entry_fee'],
            2
        ) ?>
    </div>

</div>


<!-- PRIZE POOL -->

<div class="info-item">

    <span class="info-label">
        Prize Pool
    </span>

    <div class="info-value">
        ₹<?= number_format(
            (float) $tournament['prize_pool'],
            2
        ) ?>
    </div>

</div>


<!-- REGISTER BUTTON -->

<a
    href="team/register.php?tournament_id=<?= $tournament['id'] ?>"
    class="register-btn">

    <i class="bi bi-person-plus-fill"></i>

    Register Now

</a>


            </div>

        </div>

    </div>

</main>


<?php include("includes/footer.php"); ?> 

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>

</body>

</html>